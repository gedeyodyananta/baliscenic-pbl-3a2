<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Lang;

final class NotificationText
{
    public static function render(array $text, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $values = $text['values'];
        if (isset($values['deadline_at'])) {
            $values['deadline'] = CarbonImmutable::parse($values['deadline_at'])
                ->timezone(BaliTime::TIMEZONE)->locale($locale)->translatedFormat('d M Y H:i').' WITA';
        }
        if ($values['refunded'] ?? false) {
            $values['details'] = trim(($values['details'] ?? '').' '.__('app.booking_refund_issued_notif_detail', [], $locale));
        }

        return [
            'title' => __($text['title'], $values, $locale),
            'message' => trim(__($text['message'], $values, $locale).' '.($values['details'] ?? '')),
        ];
    }

    public static function fromLegacy(string $title, string $message): ?array
    {
        $bookingTypes = [
            ['booking_created_notif_title', 'booking_created_notif_body'],
            ['booking_payment_verified_notif_title', 'booking_payment_verified_notif_body'],
            ['booking_cancelled_notif_title', 'booking_cancelled_notif_body'],
            ['booking_completed_notif_title', 'booking_completed_notif_body'],
            ['booking_status_notif_title', 'booking_completed_notif_body'],
            ['booking_status_notif_title', 'booking_cancelled_admin_notif_body'],
            ['booking_status_notif_title', 'booking_expired_notif_body'],
        ];
        $reviewTypes = [
            ['submitted', 'pending_notice'], ['resubmitted', 'pending_notice'],
            ['automatically_approved', 'approved_notice'], ['automatically_approved', 'reward_issued'],
            ['approved', 'approved_notice'], ['approved', 'reward_issued'],
            ['rejected', 'rejected_notice'], ['reward_revoked', 'reward_revoked_notice'],
        ];

        foreach (['app' => $bookingTypes, 'review' => $reviewTypes] as $group => $types) {
            foreach ($types as [$titleName, $messageName]) {
                $titleKey = $group.'.'.$titleName;
                $messageKey = $group.'.'.$messageName;
                foreach (['en', 'id'] as $locale) {
                    if ($title !== $titleKey && self::match($title, Lang::get($titleKey, [], $locale)) === null) {
                        continue;
                    }
                    $adminCancel = $messageName === 'booking_cancelled_admin_notif_body';
                    $values = self::match($message, Lang::get($messageKey, [], $locale), $adminCancel);
                    if ($values === null) {
                        continue;
                    }
                    if (isset($values['deadline']) && preg_match('/^\d{2} [A-Za-z]{3} \d{4} \d{2}:\d{2}( WITA)?$/D', $values['deadline'])) {
                        $inBali = str_ends_with($values['deadline'], ' WITA');
                        $date = $inBali ? substr($values['deadline'], 0, -5) : $values['deadline'];
                        $deadline = DateTimeImmutable::createFromFormat('!d M Y H:i', $date, new DateTimeZone($inBali ? BaliTime::TIMEZONE : 'UTC'));
                        if ($deadline !== false) {
                            $values['deadline_at'] = $deadline->format(DATE_ATOM);
                        }
                    }
                    if ($adminCancel) {
                        $refund = Lang::get('app.booking_refund_issued_notif_detail', [], $locale);
                        if (str_ends_with($values['details'], $refund)) {
                            $values['refunded'] = true;
                            $values['details'] = rtrim(substr($values['details'], 0, -strlen($refund)));
                        }
                    }

                    return ['title' => $titleKey, 'message' => $messageKey, 'values' => $values];
                }
            }
        }

        $originalIndonesian = [
            ['Pembayaran Berhasil', 'Pembayaran #:code telah terverifikasi. E-Ticket telah tersedia.', 'booking_payment_verified_notif_title', 'booking_payment_verified_notif_body'],
            ['Update Pemesanan #:code', 'Pembayaran #:code telah diverifikasi. Sampai jumpa di lokasi!', 'booking_status_notif_title', 'booking_payment_verified_notif_body'],
            ['Update Pemesanan #:code', 'Pemesanan #:code selesai. Terima kasih!', 'booking_completed_notif_title', 'booking_completed_notif_body'],
            ['Update Pemesanan #:code', 'Pemesanan #:code dibatalkan.', 'booking_status_notif_title', 'booking_cancelled_admin_notif_body'],
            ['Update Pemesanan #:code', 'Pemesanan #:code kedaluwarsa.', 'booking_status_notif_title', 'booking_expired_notif_body'],
        ];
        foreach ($originalIndonesian as [$oldTitle, $oldMessage, $titleName, $messageName]) {
            $details = $messageName === 'booking_cancelled_admin_notif_body';
            if (self::match($title, $oldTitle) !== null && ($values = self::match(rtrim($message), $oldMessage, $details)) !== null) {
                return ['title' => 'app.'.$titleName, 'message' => 'app.'.$messageName, 'values' => $values];
            }
        }

        return null;
    }

    private static function match(string $value, string $template, bool $withDetails = false): ?array
    {
        $pattern = strtr(preg_quote($template, '~'), [
            '\\:code' => '(?<code>[^\s]+?)',
            '\\:deadline' => '(?<deadline>.+?)',
            '\\:reason' => '(?<reason>.+?)',
        ]);
        $pattern .= $withDetails ? '(?: (?<details>.*))?' : '';

        return preg_match('~^'.$pattern.'$~siDu', $value, $matches)
            ? array_filter($matches + ($withDetails ? ['details' => ''] : []), 'is_string', ARRAY_FILTER_USE_KEY)
            : null;
    }
}
