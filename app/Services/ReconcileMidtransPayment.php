<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MidtransTransaction;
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

                if ($current->fresh()->status === 'pending') {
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
                    $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
                    if (! $lock->get()) {
                        continue;
                    }
                    try {
                        $this->apply($attempt, $gateway->fetch($attempt, $attempt->transaction_id));
                    } catch (HttpException $exception) {
                        Log::warning('Deferred Midtrans reconciliation could not verify the order.', [
                            'payment_attempt_id' => $attempt->id, 'status' => $exception->getStatusCode(),
                        ]);
                    } finally {
                        $lock->release();
                    }
                }
            });
    }

    public function apply(PaymentAttempt $attempt, array $status): void
    {
        DB::transaction(function () use ($attempt, $status): void {
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            $verifiedTransactionId = $status['transaction_id'];
            $transaction = MidtransTransaction::where('transaction_id', $verifiedTransactionId)->first();
            if (($transaction !== null && $transaction->payment_attempt_id !== $locked->id)
                || PaymentAttempt::where('transaction_id', $verifiedTransactionId)->whereKeyNot($locked->id)->exists()) {
                throw new HttpException(422, 'Payment verification does not match the transaction.');
            }
            $transaction ??= $locked->transactions()->make(['transaction_id' => $verifiedTransactionId]);

            $newStatus = $status['attempt_status'];
            $previousStatus = $transaction->status;
            if ($previousStatus === 'paid' && (
                ($transaction->provider_status === 'capture' && $status['transaction_status'] === 'cancel')
                || ($transaction->provider_status === 'settlement' && $status['transaction_status'] === 'deny')
            )) {
                $newStatus = 'reversed';
            }
            if ($previousStatus === 'reversed'
                || ($previousStatus === 'paid' && ! in_array($newStatus, ['paid', 'reversed'], true))
                || ($transaction->provider_status === 'settlement' && $status['transaction_status'] === 'capture')
                || ($newStatus === 'pending' && ! in_array($previousStatus, [null, 'pending'], true))) {
                return;
            }

            $transaction->fill([
                'status' => $newStatus,
                'provider_status' => $status['transaction_status'],
                'payment_type' => $status['payment_type'] ?? $transaction->payment_type,
                'settlement_time' => $transaction->settlement_time ?? ($status['transaction_status'] === 'settlement'
                    ? $this->providerTime($status['settlement_time'] ?? null) : null),
            ]);

            $isDisplayedTransaction = $locked->transaction_id === $verifiedTransactionId;
            $accepted = $transaction->accepted_booking_id === $booking->id
                || ($isDisplayedTransaction && $locked->status === 'paid' && $locked->reconciliation_issue === null);
            if ($accepted) {
                $transaction->accepted_booking_id = $booking->id;
            }

            if ($newStatus === 'reversed') {
                $transaction->reconciliation_issue = 'payment_reversed';
                if ($accepted) {
                    $booking->update([
                        'status' => Booking::STATUS_CANCELLED,
                        'refund_issued' => $booking->refund_issued || in_array($status['transaction_status'], ['refund', 'partial_refund'], true),
                        'refunded_at' => $booking->refunded_at ?? now(),
                    ]);
                }
            } elseif ($newStatus === 'paid' && ! $accepted && in_array($transaction->reconciliation_issue, [null, 'voucher_unavailable', 'payment_time_unknown'], true)) {
                $transaction->reconciliation_issue = $this->applySettlement($booking, $transaction, $status);
                if ($transaction->reconciliation_issue === null) {
                    $transaction->accepted_booking_id = $booking->id;
                }
            }
            $transaction->save();

            // Keep the accepted payment in the existing order summary. Other transactions remain in the ledger.
            if (! $isDisplayedTransaction && $transaction->accepted_booking_id === null
                && ($locked->status === 'paid' || $locked->reconciliation_issue === 'payment_reversed')) {
                return;
            }

            $update = [
                'transaction_id' => $verifiedTransactionId,
                'transaction_status' => $transaction->provider_status,
                'payment_type' => $transaction->payment_type,
                'fraud_status' => $status['fraud_status'] ?? null,
                'settlement_time' => $transaction->settlement_time,
                'notified_at' => now(),
                'notification_payload' => $status,
            ];

            if ($newStatus === 'reversed') {
                $update['status'] = 'cancelled';
                $update['reconciliation_issue'] = 'payment_reversed';
            } elseif ($newStatus === 'paid') {
                $update['status'] = 'paid';
                $update['reconciliation_issue'] = $transaction->reconciliation_issue;
            } elseif ($newStatus === 'pending' && $locked->closed_at !== null) {
                $update['closed_at'] = null;
                $update['status'] = 'pending';
            }
            $locked->update($update);

            if (in_array($booking->status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true)) {
                $booking->releaseVoucherReservation();
            }
        }, 3);
    }

    private function applySettlement(Booking $booking, MidtransTransaction $transaction, array $status): ?string
    {
        if ($booking->refund_issued || $booking->refunded_at !== null) {
            return 'booking_refunded';
        }
        if (MidtransTransaction::where('accepted_booking_id', $booking->id)->exists() || $booking->hasReviewPaymentEvidence()) {
            return 'additional_payment';
        }
        if ($booking->status === Booking::STATUS_CANCELLED) {
            return 'payment_after_cancellation';
        }
        if ($booking->payment_deadline !== null) {
            $settlementTime = $transaction->settlement_time;
            $startedAt = $this->providerTime($status['transaction_time'] ?? null);
            $isCard = $transaction->payment_type === 'credit_card';
            if ($startedAt?->gt($booking->payment_deadline)
                || (! $isCard && $settlementTime?->gt($booking->payment_deadline))) {
                return 'late_payment';
            }
            // Card settlement can follow a successful capture by a day. A late observation alone cannot date the capture.
            if (now()->gt($booking->payment_deadline) && ($settlementTime === null || ($isCard && $settlementTime->gt($booking->payment_deadline)))) {
                return 'payment_time_unknown';
            }
        }
        if ($booking->voucher_id !== null && ! $this->redeemVoucher($booking)) {
            return 'voucher_unavailable';
        }

        if ($booking->status !== Booking::STATUS_COMPLETED) {
            $booking->update(['status' => Booking::STATUS_PAID, 'payment_cancel_requested_at' => null, 'payment_cancel_locale' => null]);
        }
        UserNotification::forBooking($booking, 'payment_verified');

        return null;
    }

    private function providerTime(?string $time): ?CarbonImmutable
    {
        return $time === null ? null : CarbonImmutable::createFromFormat('Y-m-d H:i:s', $time, 'Asia/Jakarta')->utc();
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

        // A verified on-time payment can arrive after the voucher expires.
        $voucher->update([
            'current_booking_id' => $booking->id,
            'reserved_at' => $voucher->reserved_at ?? now(),
            'redeemed_at' => now(),
        ]);

        return true;
    }
}
