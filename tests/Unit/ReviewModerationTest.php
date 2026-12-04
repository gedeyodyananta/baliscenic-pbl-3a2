<?php

namespace Tests\Unit;

use App\Services\Moderation\ModerationRules;
use App\Services\Moderation\ModerationSettings;
use App\Services\Moderation\ReviewModeration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReviewModerationTest extends TestCase
{
    #[DataProvider('ruleCases')]
    public function test_hybrid_rules_flag_signals_without_flagging_legitimate_criticism(string $text, array $rules): void
    {
        $decision = $this->evaluate($text);

        $this->assertSame($rules === [] ? 'approve' : 'flag', $decision['decision']);
        $this->assertSame($rules, $decision['matched_rules']);
        $this->assertSame('automatic', $decision['source']);
    }

    public static function ruleCases(): array
    {
        return [
            'short negative' => ['Awful.', []],
            'negative Indonesian' => ['Kecewa. Tiket mahal, antre lama, dan jalannya rusak.', []],
            'whole words and ordinary local language' => ['Kelas memasak shiitake dan anjing yang ramah.', []],
            'no accidental English substring' => ['The classic passage was disappointing.', []],
            'ordinary external link' => ['The trail map was useful: https://maps.example.test/trail.', []],
            'English profanity' => ['This was fucking unsafe.', ['profanity']],
            'Indonesian profanity' => ['Dasar anjing!', ['profanity']],
            'fullwidth and zero-width text' => ["Ｂａｎｇ\u{200B}ｓａｔ!", ['profanity']],
            'leet punctuation' => ['Dasar b.4.n.g.s.a.t!', ['profanity']],
            'mixed alphabet' => ['Dasar bаngsat!', ['profanity']],
            'spaced English' => ['f u c k', ['profanity']],
            'masked English' => ['What the f*ck?', ['profanity']],
            'promotion EN' => ['Buy now and use my promo code.', ['promotion']],
            'promotion ID' => ['Pesan sekarang dengan kode promo saya.', ['promotion']],
            'promotion with a link' => ['Pesan sekarang di https://example.test/tickets.', ['promotion']],
            'shortened link' => ['Open bit.ly/trip.', ['links']],
            'host masquerade' => ['See https://baliscenic.web.id@somewhere.example/test.', ['links']],
            'multiple external links' => ['https://one.example/a https://two.example/b', ['links']],
            'repetition' => ['Bagus bagus bagus bagus bagus bagus.', ['repetition']],
            'repeated phrase' => ['ke sana ke sana ke sana ke sana ke sana ke sana', ['repetition']],
        ];
    }

    public function test_duplicates_need_independent_evidence_and_obey_configured_threshold(): void
    {
        $plain = 'The queue was long and the facilities were disappointing.';
        $this->assertSame('approve', $this->evaluate($plain, [$plain, $plain])['decision']);
        $withLink = 'Check my itinerary at https://example.test/itinerary.';
        $this->assertSame('approve', $this->evaluate($withLink, [$withLink])['decision']);
        $this->assertSame(['duplicates'], $this->evaluate($withLink, [$withLink, $withLink])['matched_rules']);
        $this->assertSame('approve', $this->evaluate($withLink, [$withLink, $withLink], ['duplicates' => ['threshold' => 3]])['decision']);
    }

    public function test_manual_mode_disabled_rules_and_analysis_failure(): void
    {
        $engine = new ReviewModeration(new ModerationSettings);
        $this->assertSame('manual_mode', $engine->evaluate('A good walk.', ['mode' => 'manual', 'rule_version' => 3])['reason']);
        $this->assertSame('approve', $this->evaluate('Fuck.', [], ['profanity' => ['enabled' => false]])['decision']);
        $this->assertSame('flag', $this->evaluate("\xFF")['decision']);
        $this->assertSame('fallback', $this->evaluate("\xFF")['source']);
        $this->assertSame('analysis_failed', $this->evaluate("\xFF")['reason']);
    }

    private function evaluate(string $text, array $recent = [], array $overrides = []): array
    {
        return (new ReviewModeration(new ModerationSettings))->evaluate($text, [
            'mode' => 'hybrid',
            'rule_version' => 1,
            'rules' => ModerationRules::merge(ModerationRules::DEFAULTS, $overrides),
        ], $recent);
    }
}
