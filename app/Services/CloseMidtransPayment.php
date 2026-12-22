<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CloseMidtransPayment
{
    public function __construct(
        private MidtransPaymentStatus $gateway,
        private ReconcileMidtransPayment $reconciler,
    ) {}

    public function cancelBooking(Booking $booking): string
    {
        $result = DB::transaction(function () use ($booking): string {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canBeCancelledByCustomer() || $locked->isExpired() || $this->hasPayment($locked)) {
                return 'unavailable';
            }

            if ($locked->payment_cancel_requested_at === null) {
                $locked->update(['payment_cancel_requested_at' => now(), 'payment_cancel_locale' => app()->getLocale()]);
            }

            if ($locked->paymentAttempts()->awaitingClosure()->doesntExist()) {
                $this->finishCancellation($locked);

                return 'cancelled';
            }

            return 'pending';
        }, 3);

        if ($result !== 'pending') {
            return $result;
        }

        $attempt = $booking->paymentAttempts()->awaitingClosure()->whereNotNull('snap_token')->oldest('id')->first();
        if ($attempt !== null) {
            $this->reconcile($attempt, close: true);
        }

        $booking->refresh();

        return match (true) {
            $booking->status === Booking::STATUS_CANCELLED => 'cancelled',
            $this->hasPayment($booking) => 'unavailable',
            default => 'pending',
        };
    }

    public function reconcileOpenOrders(): void
    {
        PaymentAttempt::query()->whereHas('booking')->with('booking')
            ->where(function ($query): void {
                $query->where(fn ($orders) => $orders->awaitingClosure()->whereNotNull('snap_token'))
                    ->orWhereHas('transactions', fn ($transactions) => $transactions->where('status', 'pending'));
            })
            ->chunkById(50, function ($attempts): void {
                foreach ($attempts as $attempt) {
                    $booking = $attempt->booking;
                    $this->reconcile($attempt, close: $booking->payment_cancel_requested_at !== null
                        || $attempt->replacement_requested_at !== null
                        || ($attempt->replaces_attempt_id !== null
                            && $booking->paymentAttempts()->where('status', 'paid')->whereKeyNot($attempt->id)->exists())
                        || $booking->payment_deadline?->lte(now())
                        || in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true));
                }
            });
    }

    public function reconcile(PaymentAttempt $attempt, bool $close): void
    {
        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 120);
        if (! $lock->get()) {
            return;
        }

        try {
            $attempt->refresh();
            $closing = $close && $attempt->closed_at === null && $attempt->status !== 'paid';
            $isReplacementClosure = $attempt->replacement_requested_at !== null
                || ($attempt->replaces_attempt_id !== null && $attempt->booking->payment_cancel_requested_at === null);
            $snapClosedNow = false;
            if ($closing && $attempt->snap_closed_at === null) {
                $snapClosedNow = $this->closeSession($attempt);
            }

            $orderStatusData = $this->fetchOrder($attempt);
            $orderStatus = $orderStatusData['attempt_status'] ?? null;
            $verifiedTransactionClosure = false;
            $transactions = $attempt->transactions()->where('status', 'pending')->get();
            foreach ($transactions as $transaction) {
                try {
                    $status = ($orderStatusData !== null && ($orderStatusData['transaction_id'] ?? null) === $transaction->transaction_id)
                        ? $orderStatusData
                        : $this->gateway->fetch($attempt, $transaction->transaction_id, $transaction->payment_type);
                    if ($status !== $orderStatusData) {
                        $this->reconciler->apply($attempt, $status);
                    }
                    // BCA VA and QRIS are verified for active replacement. Other channels can provide terminal status independently.
                    $canVoidForReplacement = ! $isReplacementClosure
                        || (($status['payment_type'] ?? null) === 'bank_transfer' && ($status['bank'] ?? null) === 'bca')
                        || ($status['payment_type'] ?? null) === 'qris';
                    if ($closing && $status['attempt_status'] === 'pending' && $canVoidForReplacement) {
                        $this->gateway->cancelPendingTransaction($attempt, $status);
                        $status = $this->gateway->fetch($attempt, $transaction->transaction_id, $transaction->payment_type);
                        $this->reconciler->apply($attempt, $status);
                        $orderStatus = $status['attempt_status'];
                    }
                    if ($attempt->snap_closed_at !== null && in_array($status['attempt_status'], ['cancelled', 'expired', 'reversed'], true)) {
                        $verifiedTransactionClosure = true;
                    }
                } catch (HttpException $exception) {
                    if ($exception->getStatusCode() !== 404) {
                        throw $exception;
                    }
                    // A missing lookup cannot close a previously observed transaction.
                }
            }

            if ($closing) {
                $attempt->refresh();
                if (! $snapClosedNow && $attempt->snap_closed_at === null && $attempt->status !== 'paid' && $this->closeSession($attempt)) {
                    $orderStatusData = $this->fetchOrder($attempt);
                    $orderStatus = $orderStatusData['attempt_status'] ?? $orderStatus;
                }
                $this->finishClosure($attempt, $orderStatus, $verifiedTransactionClosure);
            }
        } catch (HttpException $exception) {
            Log::warning('Midtrans order could not be reconciled.', [
                'payment_attempt_id' => $attempt->id,
                'http_status' => $exception->getStatusCode(),
            ]);
        } finally {
            $lock->release();
        }
    }

    private function closeSession(PaymentAttempt $attempt): bool
    {
        if ($attempt->snap_closed_at !== null) {
            return true;
        }
        if ($attempt->snap_token === null
            || (! $attempt->snap_expires_at?->lte(now()) && ! $this->gateway->cancelSession($attempt))) {
            return false;
        }

        $attempt->update(['snap_closed_at' => now()]);

        return true;
    }

    private function fetchOrder(PaymentAttempt $attempt): ?array
    {
        try {
            $status = $this->gateway->fetch($attempt);
            $this->reconciler->apply($attempt, $status);

            return $status;
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 404) {
                throw $exception;
            }
        }

        return null;
    }

    private function finishClosure(PaymentAttempt $attempt, ?string $orderStatus, bool $verifiedTransactionClosure): void
    {
        DB::transaction(function () use ($attempt, $orderStatus, $verifiedTransactionClosure): void {
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if (in_array($orderStatus, ['pending', 'paid'], true) || $locked->status === 'paid'
                || $locked->closed_at !== null || $locked->snap_closed_at === null
                || $locked->transactions()->where('status', 'pending')->exists()) {
                return;
            }

            // Some enabled channels may require a transaction ID and remain invisible to order-ID lookup.
            if (! in_array($orderStatus, ['cancelled', 'expired', 'reversed'], true)
                && ! config('midtrans.order_status_covers_enabled_channels')
                && ! $verifiedTransactionClosure) {
                $locked->update(['reconciliation_issue' => $locked->reconciliation_issue ?? 'closure_unverified']);

                return;
            }

            $closedStatus = $booking->payment_cancel_requested_at !== null || $locked->replacement_requested_at !== null
                ? 'cancelled' : 'expired';
            $locked->update([
                'status' => $locked->status === 'pending' ? $closedStatus : $locked->status,
                'closed_at' => now(),
                'reconciliation_issue' => $locked->reconciliation_issue === 'closure_unverified' ? null : $locked->reconciliation_issue,
            ]);

            if ($booking->payment_cancel_requested_at !== null && ! $this->hasPayment($booking)
                && $booking->paymentAttempts()->awaitingClosure()->doesntExist()
                && in_array($booking->status, [Booking::STATUS_AWAITING_PAYMENT, Booking::STATUS_EXPIRED], true)) {
                $this->finishCancellation($booking);
            } elseif ($booking->isExpired() || in_array($booking->status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true)) {
                if ($booking->isExpired()) {
                    $booking->update(['status' => Booking::STATUS_EXPIRED]);
                }
                $booking->releaseVoucherReservation();
            }
        }, 3);
    }

    private function hasPayment(Booking $booking): bool
    {
        return $booking->hasReviewPaymentEvidence() || $booking->paymentAttempts()->where('status', 'paid')->exists();
    }

    private function finishCancellation(Booking $booking): void
    {
        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'reason' => __('app.booking_cancelled_by_customer_reason', locale: $booking->payment_cancel_locale),
        ]);
        $booking->releaseVoucherReservation();
        UserNotification::forBooking($booking, 'cancelled');
    }
}
