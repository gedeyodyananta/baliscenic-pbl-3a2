<?php

namespace App\Services\Moderation;

use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Normalizer;
use RuntimeException;
use Throwable;

final class ReviewModeration
{
    private const SHORTENERS = ['bit.ly', 'tinyurl.com', 't.co', 'cutt.ly', 's.id', 'is.gd', 'rb.gy'];

    public function __construct(private readonly ModerationSettings $settings) {}

    /**
     * Records an advisory decision. The submission workflow owns publication and voucher issuance.
     */
    public function decideAndRecord(Review $review): array
    {
        $settings = null;
        try {
            $settings = $this->settings->current();
            $recent = [];
            if ($settings['mode'] === 'hybrid' && $settings['rules']['duplicates']['enabled']) {
                $customerId = $review->booking()->value('user_id');
                if ($customerId !== null) {
                    $recent = Review::where('booking_id', '!=', $review->booking_id)
                        ->whereHas('booking', fn ($booking) => $booking->where('user_id', $customerId))
                        ->where('updated_at', '>=', now()->subDays(30))
                        ->whereNotNull('comment')->latest('updated_at')->limit(20)->pluck('comment');
                }
            }
            $decision = $this->evaluate($review->comment ?? '', $settings, $recent);
        } catch (Throwable) {
            $decision = $this->result('flag', 'fallback', 'analysis_failed', $settings['rule_version'] ?? null);
        }

        DB::table('review_moderation_events')->insert([
            'review_id' => $review->id,
            'booking_id' => $review->booking_id,
            'action' => 'moderation_decision_'.$decision['decision'],
            'decision_source' => $decision['source'],
            'previous_state' => $review->moderationState(),
            'new_state' => $review->moderationState(),
            'reason' => $decision['reason'],
            'rule_version' => $decision['rule_version'],
            'matched_rules' => json_encode($decision['matched_rules'], JSON_THROW_ON_ERROR),
        ]);

        return $decision;
    }

    public function evaluate(string $text, array $settings, iterable $recentComments = []): array
    {
        $version = $settings['rule_version'] ?? null;
        if ($settings['mode'] === 'manual') {
            return $this->result('flag', 'manual', 'manual_mode', $version);
        }

        try {
            if ($settings['mode'] !== 'hybrid') {
                throw new RuntimeException('Unknown moderation mode.');
            }
            $matched = $this->matchRules($text, $settings['rules'], $recentComments);

            return $matched === []
                ? $this->result('approve', 'automatic', 'no_rules_matched', $version)
                : $this->result('flag', 'automatic', 'rules_matched', $version, $matched);
        } catch (Throwable) {
            return $this->result('flag', 'fallback', 'analysis_failed', $version);
        }
    }

    private function matchRules(string $text, array $rules, iterable $recent): array
    {
        $normalized = $this->normalize($text);
        $words = $this->words($normalized);
        $matched = [];

        if ($rules['profanity']['enabled'] && $this->hasProfanity($normalized, $words, $rules['profanity'])) {
            $matched[] = 'profanity';
        }

        $links = $rules['links']['enabled'] ? $this->externalLinks($normalized) : [];
        $promotions = 0;
        if ($rules['promotion']['enabled']) {
            foreach ($this->keywords($rules['promotion']) as $phrase) {
                $promotions += (int) str_contains($words, ' '.$phrase.' ');
            }
            if ($promotions >= $rules['promotion']['threshold'] || ($promotions > 0 && $links !== [])) {
                $matched[] = 'promotion';
            }
        }

        if (in_array(true, $links, true) || count($links) >= $rules['links']['threshold']) {
            $matched[] = 'links';
        }

        if ($rules['repetition']['enabled'] && $this->isRepetitive($words, (int) $rules['repetition']['threshold'])) {
            $matched[] = 'repetition';
        }

        // Repeat visits can prompt the same legitimate review. Require an independent promotion or link signal.
        if ($rules['duplicates']['enabled'] && ($promotions > 0 || $links !== [])) {
            $copies = 0;
            foreach ($recent as $comment) {
                if ($words === $this->words($this->normalize($comment)) && ++$copies >= $rules['duplicates']['threshold']) {
                    $matched[] = 'duplicates';
                    break;
                }
            }
        }

        return $matched;
    }

    private function normalize(string $text): string
    {
        $normalized = Normalizer::normalize($text, Normalizer::FORM_KD);
        if ($normalized === false) {
            throw new RuntimeException('Invalid review text encoding.');
        }

        return mb_strtolower(preg_replace('/[\p{Mn}\p{Cf}]/u', '', $normalized) ?? throw new RuntimeException('Review normalization failed.'));
    }

    private function words(string $text): string
    {
        return ' '.trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? throw new RuntimeException('Review tokenization failed.')).' ';
    }

    private function keywords(array $rule): array
    {
        return array_unique(array_map(fn ($word) => trim($this->words($this->normalize($word))), [...$rule['en'], ...$rule['id']]));
    }

    private function hasProfanity(string $text, string $words, array $rule): bool
    {
        $substituted = strtr($text, [
            '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's',
            'а' => 'a', 'е' => 'e', 'і' => 'i', 'о' => 'o', 'с' => 'c', 'к' => 'k',
        ]);
        foreach ($this->keywords($rule) as $keyword) {
            if (str_contains($words, ' '.$keyword.' ')) {
                return true;
            }
            if (str_contains($keyword, ' ') || mb_strlen($keyword) < 4) {
                continue;
            }

            $letters = array_map(fn ($letter) => preg_quote($letter, '~'), mb_str_split($keyword));
            $variants = [implode('[._*\-]{0,2}', $letters), implode('\h+', $letters)];
            for ($index = 1; count($letters) <= 24 && $index < count($letters) - 1; $index++) {
                $masked = $letters;
                $masked[$index] = '\*';
                $variants[] = implode('', $masked);
            }
            if ($this->matches('~(?<![\p{L}\p{N}])(?:'.implode('|', $variants).')(?![\p{L}\p{N}])~u', $substituted)) {
                return true;
            }
        }

        return false;
    }

    private function externalLinks(string $text): array
    {
        $shorteners = implode('|', array_map(fn ($host) => preg_quote($host, '~'), self::SHORTENERS));
        $pattern = '~(?<![\p{L}\p{N}.])(?:(?:https?|hxxps?)://|www\.|(?=(?:'.$shorteners.')/))[^\s<>]+~u';
        if (preg_match_all($pattern, $text, $matches) === false) {
            throw new RuntimeException('Link detection failed.');
        }

        $links = [];
        foreach (array_unique($matches[0]) as $link) {
            $parts = parse_url(str_contains($link, '://') ? $link : 'https://'.$link);
            $host = rtrim($parts['host'] ?? '', '.');
            if (in_array($host, ['baliscenic.web.id', 'www.baliscenic.web.id'], true)
                && ! isset($parts['user']) && ! str_starts_with($link, 'hxxp')) {
                continue;
            }
            $links[] = $host === '' || in_array(preg_replace('/^www\./', '', $host), self::SHORTENERS, true)
                || isset($parts['user']) || str_starts_with($link, 'hxxp')
                || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;
        }

        return $links;
    }

    private function isRepetitive(string $words, int $threshold): bool
    {
        $repeats = $threshold - 1;

        return $this->matches('~(?<!\p{L})(\p{L}{3,})\b(?: \1){'.$repeats.',}\b~u', $words)
            || $this->matches('~(?<!\p{L})(\p{L}+(?: \p{L}+){1,3})\b(?: \1){'.$repeats.',}\b~u', $words)
            || $this->matches('~(\p{L})\1{'.($threshold + 1).',}~u', $words);
    }

    private function matches(string $pattern, string $text): bool
    {
        $matched = preg_match($pattern, $text);
        if ($matched === false) {
            throw new RuntimeException('Moderation pattern failed.');
        }

        return $matched === 1;
    }

    private function result(string $decision, string $source, string $reason, ?int $version, array $matched = []): array
    {
        return [
            'decision' => $decision, 'source' => $source, 'reason' => $reason,
            'rule_version' => $version, 'matched_rules' => $matched,
        ];
    }
}
