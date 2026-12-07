<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Models\Voucher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

final class ReconcileMidtransPayment
{
    public const TOKENLESS_RECOVERY_ISSUE = 'tokenless_unresolved';

    public const MAX_TOKENLESS_RETRIES = 3;

    public const TOKENLESS_RETRY_COOLDOWN_SECONDS = 300;

    public const TOKENLESS_AMBIGUITY_GRACE_SECONDS = 60;

    public function recoverTokenlessPendingAttempts(
        MidtransPaymentStatus $gateway,
        int $maxRetries = self::MAX_TOKENLESS_RETRIES,
        int $retryCooldownSeconds = self::TOKENLESS_RETRY_COOLDOWN_SECONDS,
        int $graceSeconds = self::TOKENLESS_AMBIGUITY_GRACE_SECONDS,
    ): int {
        $processed = 0;

        PaymentAttempt::query()
            ->where('status', 'pending')
            ->whereNull('snap_token')
            ->whereNull('reconciliation_issue')
            ->where('created_at', '<=', now()->subSeconds($graceSeconds))
            ->orderBy('id')
            ->chunkById(20, function ($attempts) use ($gateway, $maxRetries, $retryCooldownSeconds, &$processed): void {
                foreach ($attempts as $attempt) {
                    if ($this->recoverTokenlessAttempt($attempt, $gateway, $maxRetries, $retryCooldownSeconds)) {
                        $processed++;
                    }
                }
            });

        return $processed;
    }

    private function recoverTokenlessAttempt(
        PaymentAttempt $attempt,
        MidtransPaymentStatus $gateway,
        int $maxRetries,
        int $retryCooldownSeconds,
    ): bool {
        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
        if (! $lock->get()) {
            return false;
        }

        try {
            $current = PaymentAttempt::find($attempt->id);
            if ($current === null
                || $current->status !== 'pending'
                || $current->snap_token !== null
                || $current->reconciliation_issue !== null) {
                return false;
            }

            $recovery = $this->recoveryState($current);
            $retryCount = $recovery['attempts'];
            $lastCheckedAt = $recovery['last_checked_at'];

            if ($retryCount >= $maxRetries) {
                $this->escalateUnresolvedTokenlessAttempt($current->id, $retryCount, $recovery['last_status_code'], $maxRetries);

                return true;
            }

            if ($lastCheckedAt !== null && $lastCheckedAt->diffInSeconds(now()) < $retryCooldownSeconds) {
                return false;
            }

            try {
                $status = $gateway->fetch($current);
                $this->apply($current, $status);

                if ($status['attempt_status'] === 'pending') {
                    $this->recordTokenlessRecoveryCheck($current->id, $retryCount + 1, 200, $maxRetries);
                }

                return true;
            } catch (Throwable $exception) {
                $statusCode = $exception instanceof HttpException ? $exception->getStatusCode() : 0;
                $this->recordTokenlessRecoveryCheck($current->id, $retryCount + 1, $statusCode, $maxRetries);

                Log::warning('Scheduled tokenless payment recovery check did not resolve attempt.', [
                    'payment_attempt_id' => $current->id,
                    'booking_id' => $current->booking_id,
                    'attempt_number' => $retryCount + 1,
                    'max_retries' => $maxRetries,
                    'status_code' => $statusCode,
                    'escalated' => ($retryCount + 1) >= $maxRetries,
                ]);

                return true;
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{attempts: int, last_checked_at: ?CarbonImmutable, last_status_code: int}
     */
    private function recoveryState(PaymentAttempt $attempt): array
    {
        $payload = is_array($attempt->notification_payload) ? $attempt->notification_payload : [];
        $recovery = is_array($payload['_recovery'] ?? null) ? $payload['_recovery'] : [];

        return [
            'attempts' => (int) ($recovery['attempts'] ?? 0),
            'last_checked_at' => isset($recovery['last_checked_at'])
                ? CarbonImmutable::parse((string) $recovery['last_checked_at'])
                : null,
            'last_status_code' => (int) ($recovery['last_status_code'] ?? 0),
        ];
    }

    private function recordTokenlessRecoveryCheck(int $attemptId, int $attempts, int $statusCode, int $maxRetries): void
    {
        DB::transaction(function () use ($attemptId, $attempts, $statusCode, $maxRetries): void {
            $locked = PaymentAttempt::whereKey($attemptId)->lockForUpdate()->first();
            if ($locked === null
                || $locked->status !== 'pending'
                || $locked->snap_token !== null
                || $locked->reconciliation_issue !== null) {
                return;
            }

            $payload = is_array($locked->notification_payload) ? $locked->notification_payload : [];
            $payload['_recovery'] = [
                'attempts' => $attempts,
                'last_checked_at' => now()->toIso8601String(),
                'last_status_code' => $statusCode,
            ];

            $update = ['notification_payload' => $payload];
            if ($attempts >= $maxRetries) {
                $update['reconciliation_issue'] = self::TOKENLESS_RECOVERY_ISSUE;
            }

            $locked->update($update);
        }, 3);
    }

    private function escalateUnresolvedTokenlessAttempt(int $attemptId, int $attempts, int $statusCode, int $maxRetries): void
    {
        $this->recordTokenlessRecoveryCheck($attemptId, max($attempts, $maxRetries), $statusCode, $maxRetries);
    }

    public function retryReleasedReservations(MidtransPaymentStatus $gateway): void
    {
        PaymentAttempt::where('status', 'paid')->where('reconciliation_issue', 'voucher_unavailable')
            ->whereHas('booking.voucher', fn ($voucher) => $voucher
                ->whereNull('current_booking_id')->whereNull('redeemed_at')->withoutRevocation())
            ->chunkById(20, function ($attempts) use ($gateway): void {
                foreach ($attempts as $attempt) {
                    try {
                        $this->apply($attempt, $gateway->fetch($attempt));
                    } catch (HttpException $exception) {
                        Log::warning('Deferred Midtrans reconciliation could not verify the order.', [
                            'payment_attempt_id' => $attempt->id, 'status' => $exception->getStatusCode(),
                        ]);
                    }
                }
            });
    }

    public function apply(PaymentAttempt $attempt, array $status): void
    {
        DB::transaction(function () use ($attempt, $status): void {
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            // Verify transaction_id consistency before any state transition
            $verifiedTransactionId = $status['transaction_id'];
            if ($locked->transaction_id !== null && $locked->transaction_id !== $verifiedTransactionId) {
                throw new HttpException(422, 'Payment verification does not match the transaction.');
            }
            if (PaymentAttempt::where('transaction_id', $verifiedTransactionId)->whereKeyNot($locked->id)->exists()) {
                throw new HttpException(422, 'Payment verification does not match the transaction.');
            }

            $newStatus = $status['attempt_status'];
            if ($locked->reconciliation_issue === 'payment_reversed'
                || ($locked->status === 'paid' && ! in_array($newStatus, ['paid', 'reversed'], true))
                || ($newStatus === 'pending' && $locked->status !== 'pending')) {
                return;
            }

            $alreadyApplied = $locked->status === 'paid' && $locked->reconciliation_issue === null && $locked->transaction_id !== null;
            $settlementTime = isset($status['settlement_time'])
                ? CarbonImmutable::createFromFormat('Y-m-d H:i:s', $status['settlement_time'], 'Asia/Jakarta')->utc()
                : null;

            // Build verified update data including transaction_id
            $verifiedUpdate = [
                'transaction_id' => $verifiedTransactionId,
                'transaction_status' => $status['transaction_status'],
                'payment_type' => $status['payment_type'] ?? $locked->payment_type,
                'fraud_status' => $status['fraud_status'] ?? null,
                'settlement_time' => $locked->settlement_time ?? $settlementTime,
                'notified_at' => now(),
                'notification_payload' => $status,
            ];

            if ($newStatus === 'reversed') {
                $locked->update(array_merge($verifiedUpdate, [
                    'status' => 'cancelled',
                    'reconciliation_issue' => 'payment_reversed',
                ]));
                if ($alreadyApplied) {
                    $booking->update([
                        'status' => Booking::STATUS_CANCELLED,
                        'refund_issued' => $booking->refund_issued || in_array($status['transaction_status'], ['refund', 'partial_refund'], true),
                        'refunded_at' => $booking->refunded_at ?? now(),
                    ]);
                }
                $booking->releaseVoucherReservation();

                return;
            }

            if ($newStatus === 'paid') {
                $issue = $alreadyApplied ? null : $this->applySettlement($booking);
                $locked->update(array_merge($verifiedUpdate, [
                    'status' => 'paid',
                    'reconciliation_issue' => $issue,
                ]));

                return;
            }

            $locked->update(array_merge($verifiedUpdate, [
                'status' => $newStatus,
                'reconciliation_issue' => $newStatus === 'pending' ? $locked->reconciliation_issue : null,
            ]));
            if ($newStatus !== 'pending' && $booking->status === Booking::STATUS_AWAITING_PAYMENT
                && ! $booking->paymentAttempts()->where('status', 'pending')->exists()) {
                $booking->update(['status' => $newStatus === 'expired' ? Booking::STATUS_EXPIRED : Booking::STATUS_CANCELLED]);
            }
            if (in_array($booking->status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true)) {
                $booking->releaseVoucherReservation();
            }
        }, 3);
    }

    private function applySettlement(Booking $booking): ?string
    {
        if ($booking->refund_issued || $booking->refunded_at !== null) {
            return 'booking_refunded';
        }
        if ($booking->hasReviewPaymentEvidence()) {
            return 'additional_payment';
        }
        if ($booking->voucher_id !== null && ! $this->redeemVoucher($booking)) {
            return 'voucher_unavailable';
        }

        if ($booking->status !== Booking::STATUS_COMPLETED) {
            $booking->update(['status' => Booking::STATUS_PAID]);
        }
        UserNotification::forBooking($booking, 'payment_verified');

        return null;
    }

    private function redeemVoucher(Booking $booking): bool
    {
        $voucher = Voucher::whereKey($booking->voucher_id)->lockForUpdate()->first();
        if ($voucher === null || $voucher->user_id !== $booking->user_id) {
            return false;
        }
        if ($voucher->redeemed_at !== null) {
            return $voucher->current_booking_id === $booking->id;
        }
        if (($voucher->current_booking_id !== null && $voucher->current_booking_id !== $booking->id) || $voucher->isRevoked()) {
            return false;
        }

        // A late settlement honors the existing discounted quote even after voucher expiry.
        $voucher->update([
            'current_booking_id' => $booking->id,
            'reserved_at' => $voucher->reserved_at ?? now(),
            'redeemed_at' => now(),
        ]);

        return true;
    }
}
