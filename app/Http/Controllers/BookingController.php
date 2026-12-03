<?php

namespace App\Http\Controllers;

use App\Actions\CompleteEligibleBookings;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Models\Voucher;
use App\Services\BookingPriceCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $destination = $request->filled('destination_id')
            ? Destination::active()->findOrFail($request->destination_id)
            : null;

        if ($destination && $destination->isTemporarilyClosed()) {
            return redirect()->route('destinations.show', $destination->slug)
                ->with('error', __('app.dest_closed_booking_error'));
        }

        $destinations = Destination::active()->available()->orderBy('name')->get();

        $availableVouchers = $request->user()->vouchers()
            ->available()
            ->orderBy('expires_at')
            ->get();

        return view('bookings.create', compact('destination', 'destinations', 'availableVouchers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination_id' => 'required|integer|exists:destinations,id',
            'customer_name' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:100',
            'visit_date' => 'required|date|after_or_equal:today',
            'ticket_quantity' => 'required|integer|min:1|max:20',
            'voucher_id' => 'nullable|integer|exists:vouchers,id',
        ]);

        $destination = Destination::active()->findOrFail($validated['destination_id']);
        if ($destination->isTemporarilyClosed()) {
            return back()
                ->withInput()
                ->withErrors(['destination_id' => __('app.dest_closed_booking_error')]);
        }
        $booking = DB::transaction(function () use ($validated, $destination) {
            $voucher = null;
            if (! empty($validated['voucher_id'])) {
                $voucher = Voucher::whereKey($validated['voucher_id'])
                    ->where('user_id', auth()->id())
                    ->lockForUpdate()
                    ->first();

                if ($voucher === null || ! $voucher->isAvailable()) {
                    throw ValidationException::withMessages([
                        'voucher_id' => __('app.voucher_unavailable'),
                    ]);
                }
            }

            $amounts = app(BookingPriceCalculator::class)->calculate(
                $destination->ticket_price,
                (int) $validated['ticket_quantity'],
                $voucher
            );
            $paymentDeadline = now()->addHours(24);
            if ($voucher !== null && $voucher->expires_at->isBefore($paymentDeadline)) {
                $paymentDeadline = $voucher->expires_at;
            }

            $booking = Booking::create(array_merge($amounts, [
                'booking_code' => Booking::generateCode(),
                'user_id' => auth()->id(),
                'destination_id' => $destination->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'visit_date' => $validated['visit_date'],
                'ticket_quantity' => $validated['ticket_quantity'],
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_deadline' => $paymentDeadline,
            ]));

            if ($voucher !== null) {
                $reserved = Voucher::whereKey($voucher->id)
                    ->where('user_id', auth()->id())
                    ->whereNull('current_booking_id')
                    ->whereNull('redeemed_at')
                    ->where('expires_at', '>', now())
                    ->update([
                        'current_booking_id' => $booking->id,
                        'reserved_at' => now(),
                    ]);

                if ($reserved !== 1) {
                    throw ValidationException::withMessages([
                        'voucher_id' => __('app.voucher_unavailable'),
                    ]);
                }
            }

            return $booking;
        });

        $paymentDeadline = $booking->payment_deadline;

        UserNotification::send(
            auth()->id(),
            __('app.booking_created_notif_title'),
            __('app.booking_created_notif_body', [
                'code' => $booking->booking_code,
                'deadline' => $paymentDeadline->format('d M Y H:i'),
            ]),
            $booking->id
        );

        return redirect()->route('bookings.show', $booking->booking_code)
            ->with('success', __('app.booking_created_success', ['code' => $booking->booking_code]));
    }

    public function show(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking = $this->expireBookingIfNeeded($booking->id);
        }

        // Auto-complete: if paid and visit_date has arrived, mark as completed.
        if ($booking->status === Booking::STATUS_PAID) {
            $booking = app(CompleteEligibleBookings::class)->completeIfEligible($booking);
        }

        $booking->load(['destination.photos', 'paymentAttempts', 'payments.paymentAccount', 'review', 'voucher']);

        return view('bookings.show', compact('booking'));
    }

    public function status(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking = $this->expireBookingIfNeeded($booking->id);
        }

        $status = $booking->status;
        $paymentConfirmed = in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true)
            && $booking->hasVerifiedPayment();
        $terminal = in_array($status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true);

        return response()->json([
            'status' => $status,
            'payment_confirmed' => $paymentConfirmed,
            'terminal' => $terminal,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function createPaymentToken(string $code)
    {
        $userId = auth()->id();
        $serverKey = config('midtrans.server_key');
        $clientKey = config('midtrans.client_key');

        $creation = DB::transaction(function () use ($code, $userId, $serverKey, $clientKey): array {
            $booking = Booking::where('booking_code', $code)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->isExpired()) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->releaseVoucherReservation();

                return ['response' => response()->json(['message' => 'Batas waktu pembayaran sudah habis.'], 422)];
            }

            if ($booking->status !== Booking::STATUS_AWAITING_PAYMENT) {
                return ['response' => response()->json(['message' => 'Pemesanan tidak menunggu pembayaran.'], 422)];
            }

            $pendingAttempt = $booking->paymentAttempts()
                ->where('status', 'pending')
                ->latest()
                ->first();

            if ($pendingAttempt !== null) {
                if (is_string($pendingAttempt->snap_token) && $pendingAttempt->snap_token !== '') {
                    return ['response' => response()->json([
                        'snap_token' => $pendingAttempt->snap_token,
                        'redirect_url' => $pendingAttempt->snap_redirect_url,
                    ])];
                }

                return ['response' => response()->json([
                    'message' => 'Pembayaran sedang diproses. Silakan coba kembali sebentar lagi.',
                ], 409)];
            }

            if (! is_string($serverKey) || $serverKey === '') {
                return ['response' => response()->json(['message' => 'Konfigurasi pembayaran belum tersedia.'], 503)];
            }
            if (! is_string($clientKey) || $clientKey === '') {
                return ['response' => response()->json(['message' => 'Konfigurasi pembayaran belum tersedia.'], 503)];
            }

            $isProduction = (bool) config('midtrans.is_production');
            $expectedServerPrefix = $isProduction ? 'Mid-server-' : 'SB-Mid-server-';
            $expectedClientPrefix = $isProduction ? 'Mid-client-' : 'SB-Mid-client-';
            $serverKeyMatchesEnvironment = str_starts_with($serverKey, $expectedServerPrefix);
            $clientKeyMatchesEnvironment = str_starts_with($clientKey, $expectedClientPrefix);

            if (! $serverKeyMatchesEnvironment || ! $clientKeyMatchesEnvironment) {
                Log::warning('Midtrans credentials do not match the selected environment.', [
                    'is_production' => $isProduction,
                    'server_key_environment_matches' => $serverKeyMatchesEnvironment,
                    'client_key_environment_matches' => $clientKeyMatchesEnvironment,
                ]);

                return ['response' => response()->json([
                    'message' => 'Konfigurasi pembayaran tidak sesuai dengan lingkungan yang dipilih.',
                ], 503)];
            }

            do {
                $orderId = 'BS-'.substr(str_replace('-', '', $booking->booking_code), 0, 16)
                    .'-'.Str::upper(Str::random(10));
            } while (PaymentAttempt::where('order_id', $orderId)->exists());

            $grossAmount = (float) $booking->total_amount;
            $attempt = PaymentAttempt::create([
                'booking_id' => $booking->id,
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
                'subtotal_amount' => $booking->subtotal_amount,
                'discount_amount' => $booking->discount_amount,
                'destination_revenue_amount' => $booking->destination_revenue_amount,
                'commission_amount' => $booking->commission_amount,
                'status' => 'pending',
            ]);

            return [
                'booking' => $booking,
                'attempt' => $attempt,
                'gross_amount' => $grossAmount,
                'is_production' => $isProduction,
            ];
        });

        if (isset($creation['response'])) {
            return $creation['response'];
        }

        $booking = $creation['booking'];
        $attempt = $creation['attempt'];
        $grossAmount = $creation['gross_amount'];
        $baseUrl = $creation['is_production']
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withBasicAuth($serverKey, '')
                ->post($baseUrl.'/transactions', [
                    'transaction_details' => [
                        'order_id' => $attempt->order_id,
                        'gross_amount' => (int) round($grossAmount),
                    ],
                    'callbacks' => [
                        'finish' => rtrim((string) config('app.url'), '/')
                            .route('bookings.show', ['code' => $booking->booking_code], false),
                    ],
                    'customer_details' => [
                        'first_name' => $booking->customer_name,
                        'email' => $booking->email,
                        'phone' => $booking->phone,
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::error('Midtrans Snap transaction request failed.', [
                'order_id' => $attempt->order_id,
                'exception' => $exception::class,
            ]);

            // A transport error is ambiguous: Midtrans may still notify this order later.
            return response()->json(['message' => 'Layanan pembayaran sedang tidak tersedia. Silakan coba lagi.'], 502);
        }

        $snapToken = $response->json('token');
        if (! $response->successful() || ! is_string($snapToken) || $snapToken === '') {
            Log::warning('Midtrans Snap transaction API did not return a usable token.', [
                'order_id' => $attempt->order_id,
                'http_status' => $response->status(),
                'error' => $response->json('error'),
            ]);

            $definitiveRejection = in_array($response->status(), [400, 401, 403, 404, 422], true);
            if ($definitiveRejection && ! $this->markPaymentAttemptFailedUnlessNotified($attempt->id)) {
                return response()->json(['message' => 'Pemesanan tidak menunggu pembayaran.'], 409);
            }

            return response()->json(['message' => 'Pembayaran belum dapat dibuat. Silakan coba lagi.'], 502);
        }

        $redirectUrl = $response->json('redirect_url');
        $canContinue = DB::transaction(function () use ($attempt, $snapToken, $redirectUrl): bool {
            $lockedAttempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($lockedAttempt->booking_id)->lockForUpdate()->firstOrFail();

            if ($booking->isExpired()) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->releaseVoucherReservation();
            }

            $lockedAttempt->update([
                'snap_token' => $snapToken,
                'snap_redirect_url' => $redirectUrl,
            ]);

            return $lockedAttempt->status === 'pending'
                && $booking->status === Booking::STATUS_AWAITING_PAYMENT;
        });

        if (! $canContinue) {
            return response()->json(['message' => 'Pemesanan tidak menunggu pembayaran.'], 409);
        }

        return response()->json([
            'snap_token' => $snapToken,
            'redirect_url' => $redirectUrl,
        ]);
    }

    private function markPaymentAttemptFailedUnlessNotified(int $attemptId): bool
    {
        return DB::transaction(function () use ($attemptId): bool {
            $attempt = PaymentAttempt::whereKey($attemptId)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();

            if ($attempt->status !== 'pending' || $attempt->notified_at !== null) {
                return false;
            }

            $attempt->update(['status' => 'failed']);
            if (in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true)) {
                $booking->releaseVoucherReservation();
            }

            return true;
        });
    }

    public function midtransNotification(Request $request)
    {
        $payload = $request->validate([
            'order_id' => 'required|string|max:100',
            'status_code' => 'required|string|max:10',
            'gross_amount' => 'required|string|max:30',
            'signature_key' => 'required|string|max:128',
            'transaction_status' => 'required|string|max:30',
            'transaction_id' => 'nullable|string|max:100',
            'payment_type' => 'nullable|string|max:50',
            'fraud_status' => 'nullable|string|max:30',
            'settlement_time' => 'nullable|string|max:30',
        ]);

        $signatureKey = config('midtrans.signature_key');
        if (! is_string($signatureKey) || $signatureKey === '') {
            return response()->json(['message' => 'Signature configuration unavailable.'], 503);
        }

        $expectedSignature = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey
        );

        if (! hash_equals($expectedSignature, $payload['signature_key'])) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $attempt = PaymentAttempt::where('order_id', $payload['order_id'])->first();
        if (! $attempt) {
            return response()->json(['message' => 'Unknown order.'], 404);
        }

        $payloadGross = number_format((float) $payload['gross_amount'], 2, '.', '');
        $attemptGross = number_format((float) $attempt->gross_amount, 2, '.', '');
        if (! hash_equals($attemptGross, $payloadGross)) {
            return response()->json(['message' => 'Invalid gross amount.'], 422);
        }

        DB::transaction(function () use ($attempt, $payload) {
            $attempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();

            if (in_array($attempt->status, ['paid', 'expired', 'cancelled', 'failed'], true)) {
                $attempt->update([
                    'notification_payload' => $payload,
                    'notified_at' => now(),
                ]);

                return;
            }

            $transactionStatus = $payload['transaction_status'];
            $fraudStatus = $payload['fraud_status'] ?? null;
            $newStatus = 'pending';

            if (($transactionStatus === 'settlement' && ($fraudStatus === null || $fraudStatus === 'accept'))
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                $newStatus = 'paid';
            } elseif ($transactionStatus === 'pending') {
                $newStatus = 'pending';
            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $newStatus = $transactionStatus === 'expire' ? 'expired' : 'cancelled';
            }

            $settlementTime = null;
            if (! empty($payload['settlement_time'])) {
                try {
                    $settlementTime = Carbon::parse($payload['settlement_time']);
                } catch (Throwable) {
                    $settlementTime = null;
                }
            }

            $attempt->update([
                'transaction_id' => $payload['transaction_id'] ?? null,
                'transaction_status' => $transactionStatus,
                'payment_type' => $payload['payment_type'] ?? null,
                'fraud_status' => $fraudStatus,
                'status' => $newStatus,
                'settlement_time' => $settlementTime,
                'notified_at' => now(),
                'notification_payload' => $payload,
            ]);

            if ($newStatus === 'paid') {
                $booking->update(['status' => Booking::STATUS_PAID]);
                if ($booking->voucher_id !== null) {
                    Voucher::whereKey($booking->voucher_id)
                        ->where('current_booking_id', $booking->id)
                        ->whereNull('redeemed_at')
                        ->update(['redeemed_at' => now()]);
                }
                UserNotification::send(
                    $booking->user_id,
                    __('app.booking_payment_verified_notif_title'),
                    __('app.booking_payment_verified_notif_body', ['code' => $booking->booking_code]),
                    $booking->id
                );
            } elseif ($newStatus === 'expired') {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->releaseVoucherReservation();
            } elseif ($newStatus === 'cancelled') {
                $booking->update(['status' => Booking::STATUS_CANCELLED]);
                $booking->releaseVoucherReservation();
            }
        });

        return response()->json(['status' => 'ok']);
    }

    private function expireBookingIfNeeded(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId): Booking {
            $booking = Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();

            if ($booking->isExpired()) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->releaseVoucherReservation();
            }

            return $booking;
        });
    }

    public function cancel(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (! $booking->canBeCancelledByCustomer()) {
            return back()->with('error', __('app.booking_cancel_unavailable'));
        }

        $cancelled = DB::transaction(function () use ($booking): bool {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! $booking->canBeCancelledByCustomer()) {
                return false;
            }
            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'reason' => __('app.booking_cancelled_by_customer_reason'),
            ]);
            $booking->releaseVoucherReservation();

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', __('app.booking_cancel_unavailable'));
        }

        UserNotification::send(
            auth()->id(),
            __('app.booking_cancelled_notif_title'),
            __('app.booking_cancelled_notif_body', ['code' => $booking->booking_code]),
            $booking->id
        );

        return redirect()->route('profile.bookings')->with('success', __('app.booking_cancel_success'));
    }
}
