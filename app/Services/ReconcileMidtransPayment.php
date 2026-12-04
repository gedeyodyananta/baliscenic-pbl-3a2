<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Models\Voucher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ReconcileMidtransPayment
{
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
            if (($locked->transaction_id !== null && $locked->transaction_id !== $status['transaction_id'])
                || PaymentAttempt::where('transaction_id', $status['transaction_id'])->whereKeyNot($locked->id)->exists()) {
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
            $locked->fill([
                'transaction_id' => $status['transaction_id'],
                'transaction_status' => $status['transaction_status'],
                'payment_type' => $status['payment_type'] ?? $locked->payment_type,
                'fraud_status' => $status['fraud_status'] ?? null,
                'settlement_time' => $locked->settlement_time ?? $settlementTime,
                'notified_at' => now(),
                'notification_payload' => $status,
            ]);

            if ($newStatus === 'reversed') {
                $locked->update(['status' => 'cancelled', 'reconciliation_issue' => 'payment_reversed']);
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
                $locked->update(['status' => 'paid', 'reconciliation_issue' => $issue]);

                return;
            }

            $locked->update(['status' => $newStatus]);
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
