<?php

namespace App\Http\Controllers;

use App\Actions\CompleteEligibleBookings;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Models\Voucher;
use App\Rules\PhoneNumber;
use App\Services\BookingPriceCalculator;
use App\Services\CloseMidtransPayment;
use App\Services\ETicketPdf;
use App\Services\MidtransPaymentStatus;
use App\Services\ReconcileMidtransPayment;
use App\Support\BaliTime;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $availableVoucherCount = $request->user()->vouchers()->availableForCheckout()->count();

        return view('bookings.create', compact('destination', 'destinations', 'availableVoucherCount'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination_id' => 'required|integer|exists:destinations,id',
            'customer_name' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'phone' => ['bail', 'required', new PhoneNumber],
            'visit_date' => 'required|date_format:Y-m-d|after_or_equal:'.BaliTime::today(),
            'ticket_quantity' => 'required|integer|min:1|max:20',
            'use_voucher' => 'sometimes|boolean',
            'voucher_id' => 'nullable|integer|prohibits:use_voucher',
            'terms' => 'accepted',
        ]);

        $destination = Destination::active()->findOrFail($validated['destination_id']);
        if ($destination->isTemporarilyClosed()) {
            return back()
                ->withInput()
                ->withErrors(['destination_id' => __('app.dest_closed_booking_error')]);
        }
        $user = $request->user();
        $legacyVoucherId = $validated['voucher_id'] ?? null;
        $useVoucher = $request->boolean('use_voucher') || $legacyVoucherId !== null;
        $voucherErrorField = $legacyVoucherId === null ? 'use_voucher' : 'voucher_id';

        $booking = DB::transaction(function () use ($validated, $destination, $user, $useVoucher, $legacyVoucherId, $voucherErrorField) {
            $voucher = null;
            if ($useVoucher) {
                $user = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
                $voucher = $user->vouchers()->availableForCheckout()
                    ->orderBy('expires_at')->orderBy('id')
                    ->first();

                if ($voucher === null || ($legacyVoucherId !== null && $voucher->id !== (int) $legacyVoucherId)) {
                    throw ValidationException::withMessages([
                        $voucherErrorField => __('app.voucher_unavailable'),
                    ]);
                }
            }

            if (Validator::make(['email' => $user->email], ['email' => 'required|email|max:100'])->fails()) {
                throw ValidationException::withMessages(['account_email' => __('app.booking_account_email_required')]);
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
                'user_id' => $user->id,
                'destination_id' => $destination->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'],
                'email' => $user->email,
                'visit_date' => $validated['visit_date'],
                'ticket_quantity' => $validated['ticket_quantity'],
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_deadline' => $paymentDeadline,
            ]));

            if ($voucher !== null) {
                $reserved = $user->vouchers()->availableForCheckout()->whereKey($voucher->id)
                    ->update([
                        'current_booking_id' => $booking->id,
                        'reserved_at' => now(),
                    ]);

                if ($reserved !== 1) {
                    throw ValidationException::withMessages([
                        $voucherErrorField => __('app.voucher_unavailable'),
                    ]);
                }
            }

            return $booking;
        }, 3);

        UserNotification::forBooking($booking, 'created', [
            'deadline_at' => $booking->payment_deadline->toIso8601String(),
        ]);

        return redirect()->route('bookings.show', $booking->booking_code);
    }

    public function show(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking = $this->expireBookingIfNeeded($booking->id);
        }

        // Close verified visits after the Bali visit date ends.
        if ($booking->status === Booking::STATUS_PAID) {
            $booking = app(CompleteEligibleBookings::class)->completeIfEligible($booking);
        }

        $booking->load(['destination.photos', 'paymentAttempts', 'payments.paymentAccount', 'review', 'voucher']);
        $methodChange = $this->paymentMethodChange($booking, $booking->paymentAttempts->sortByDesc('id')->first());

        return view('bookings.show', compact('booking', 'methodChange'));
    }

    public function downloadTicket(string $code, ETicketPdf $ticket)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        abort_unless($booking->hasEntryTicket(), 404);

        return response($ticket->render($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Bali-Scenic-' . $booking->booking_code . '.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function status(Request $request, string $code, MidtransPaymentStatus $gateway, ReconcileMidtransPayment $reconciler)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking = $this->expireBookingIfNeeded($booking->id);
        }

        // If payment not yet confirmed, check Midtrans Status API as fallback for missed webhooks
        // Check pending attempts with snap_token (payment initiated) even if notified_at is set,
        // in case webhook was received but reconciliation failed
        if (in_array($booking->status, [Booking::STATUS_AWAITING_PAYMENT, Booking::STATUS_EXPIRED], true)) {
            $pendingAttempt = $booking->paymentAttempts()
                ->where('status', 'pending')
                ->whereNull('reconciliation_issue')
                ->whereNull('replacement_requested_at')
                ->latest()
                ->first();

            if ($pendingAttempt) {
                // Throttle: max one Status API check per attempt every 10 seconds
                $lastCheck = cache()->get("payment_status_check:{$pendingAttempt->id}");
                $elapsedSeconds = $lastCheck === null ? null : $lastCheck->diffInSeconds(now());
                if ($lastCheck === null || $elapsedSeconds >= 10) {
                    $lock = Cache::lock("midtrans_attempt_reconcile:{$pendingAttempt->id}", 15);
                    if ($lock->get()) {
                        cache()->put("payment_status_check:{$pendingAttempt->id}", now(), 60);

                        try {
                            $status = $gateway->fetch($pendingAttempt);
                            $reconciler->apply($pendingAttempt, $status);
                            $booking->refresh();
                        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                            // 404: Transaction not found yet in Midtrans (payment still processing) - retry on next poll
                            // 503: Status API unavailable or inconsistent - retry on next poll
                            if (! in_array($exception->getStatusCode(), [404, 503], true)) {
                                Log::warning('Payment status polling encountered unexpected HTTP error.', [
                                    'booking_code' => $booking->booking_code,
                                    'payment_attempt_id' => $pendingAttempt->id,
                                    'status_code' => $exception->getStatusCode(),
                                    'message' => $exception->getMessage(),
                                ]);
                            }
                        } catch (\Throwable $exception) {
                            Log::warning('Payment status polling failed to verify Midtrans transaction.', [
                                'booking_code' => $booking->booking_code,
                                'payment_attempt_id' => $pendingAttempt->id,
                                'exception' => $exception::class,
                                'message' => $exception->getMessage(),
                            ]);
                        } finally {
                            $lock->release();
                        }
                    }
                }
            }
        }

        $status = $booking->status;
        $paymentConfirmed = in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true)
            && $booking->hasVerifiedPayment();
        $terminal = in_array($status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true);

        $response = [
            'status' => $status,
            'payment_confirmed' => $paymentConfirmed,
            'terminal' => $terminal,
        ];
        if ($request->boolean('payment_method')) {
            $booking->load('paymentAttempts');
            $response['method_change'] = $this->paymentMethodChange($booking, $booking->paymentAttempts->sortByDesc('id')->first());
            $response['payment_under_review'] = ! $paymentConfirmed && $booking->paymentAttempts->contains('status', 'paid');
        }

        return response()->json($response)->header('Cache-Control', 'private, no-store');
    }

    public function replacePaymentMethod(string $code, int $attempt, CloseMidtransPayment $payments): JsonResponse
    {
        $source = DB::transaction(function () use ($code, $attempt): PaymentAttempt|JsonResponse {
            $booking = Booking::where('booking_code', $code)->where('user_id', auth()->id())->lockForUpdate()->firstOrFail();
            $source = $booking->paymentAttempts()->findOrFail($attempt);
            $latest = $booking->paymentAttempts()->latest('id')->first();

            if ($booking->paymentAttempts()->where('status', 'paid')->exists()) {
                return response()->json(['message' => __('app.booking_payment_review_pending')], 409);
            }
            if ($source->id !== $latest->id || $booking->status !== Booking::STATUS_AWAITING_PAYMENT
                || $booking->payment_cancel_requested_at !== null || $source->snap_token === null
                || ($source->replacement_requested_at === null && ($source->closed_at !== null || $source->status !== 'pending'))) {
                return response()->json(['message' => __('app.booking_payment_change_unavailable')], 409);
            }
            if ($this->snapExpiry($booking) === null) {
                return response()->json(['message' => __('app.booking_payment_deadline_too_close')], 422);
            }
            if (! $this->paymentCredentialsMatchEnvironment(config('midtrans.server_key'), config('midtrans.client_key'))
                || ($source->gateway_is_production !== null && $source->gateway_is_production !== (bool) config('midtrans.is_production'))) {
                return response()->json(['message' => __('app.booking_payment_temporarily_unavailable')], 503);
            }
            if ($source->gross_amount !== $booking->total_amount || ! $this->hasValidPaymentReservation($booking)) {
                return response()->json(['message' => __('app.booking_payment_quote_unavailable')], 409);
            }
            if ($booking->paymentAttempts()->awaitingClosure()->whereKeyNot($source->id)->exists()) {
                return response()->json(['message' => __('app.booking_payment_change_pending')], 409);
            }

            if ($source->replacement_requested_at === null) {
                $source->update(['replacement_requested_at' => now()]);
            }

            return $source;
        }, 3);

        if (! $source instanceof PaymentAttempt) {
            return $source;
        }
        if ($source->closed_at === null) {
            $payments->reconcile($source, close: true);
        }

        $booking = $source->booking()->with('paymentAttempts')->firstOrFail();
        if (in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true) && $booking->hasVerifiedPayment()) {
            return response()->json(['payment_confirmed' => true]);
        }
        if ($booking->paymentAttempts->contains('status', 'paid')) {
            return response()->json(['message' => __('app.booking_payment_review_pending')], 409);
        }

        $methodChange = $this->paymentMethodChange($booking, $booking->paymentAttempts->sortByDesc('id')->first());
        if ($methodChange === null) {
            return response()->json(['message' => __('app.booking_payment_change_unavailable')], 409);
        }

        return response()->json(['method_change' => $methodChange], $methodChange['state'] === 'pending' ? 202 : 200);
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

            if ($booking->payment_cancel_requested_at !== null) {
                return ['response' => response()->json(['message' => __('app.booking_cancel_verifying')], 409)];
            }

            if ($booking->paymentAttempts()->where('status', 'paid')->exists()) {
                return ['response' => response()->json(['message' => __('app.booking_payment_review_pending')], 409)];
            }

            if (! $this->hasValidPaymentReservation($booking)) {
                return ['response' => response()->json(['message' => __('app.booking_payment_quote_unavailable')], 409)];
            }

            $latest = $booking->paymentAttempts()->latest('id')->first();
            $pendingAttempt = $booking->paymentAttempts()
                ->awaitingClosure()
                ->latest('id')
                ->first();

            if ($latest?->replacement_requested_at !== null
                && ($latest->closed_at === null || $latest->snap_closed_at === null || $pendingAttempt !== null)) {
                return ['response' => response()->json(['message' => __('app.booking_payment_change_pending')], 409)];
            }

            if ($pendingAttempt !== null) {
                if ($pendingAttempt->replaces_attempt_id !== null
                    && $booking->paymentAttempts()->awaitingClosure()->whereKeyNot($pendingAttempt->id)->exists()) {
                    return ['response' => response()->json(['message' => __('app.booking_payment_change_pending')], 409)];
                }
                if ($pendingAttempt->gross_amount !== $booking->total_amount) {
                    return ['response' => response()->json(['message' => __('app.booking_payment_quote_unavailable')], 409)];
                }

                if ($pendingAttempt->status === 'pending' && $pendingAttempt->snap_closed_at === null
                    && ! $pendingAttempt->snap_expires_at?->lte(now())
                    && $pendingAttempt->snap_token !== null
                    && ($pendingAttempt->gateway_is_production === null
                        || $pendingAttempt->gateway_is_production === (bool) config('midtrans.is_production'))) {
                    return ['response' => response()->json([
                        'snap_token' => $pendingAttempt->snap_token,
                        'redirect_url' => $pendingAttempt->snap_redirect_url,
                        'method_change' => $this->paymentMethodChange($booking, $pendingAttempt),
                    ])];
                }

                return ['response' => response()->json([
                    'message' => __('app.booking_payment_verifying'),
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

            if (! $this->paymentCredentialsMatchEnvironment($serverKey, $clientKey)) {
                Log::warning('Midtrans credentials do not match the selected environment.', [
                    'is_production' => $isProduction,
                    'server_key_environment_matches' => $serverKeyMatchesEnvironment,
                    'client_key_environment_matches' => $clientKeyMatchesEnvironment,
                ]);

                return ['response' => response()->json([
                    'message' => 'Konfigurasi pembayaran tidak sesuai dengan lingkungan yang dipilih.',
                ], 503)];
            }

            $expiry = $this->snapExpiry($booking);
            if ($expiry === null) {
                return ['response' => response()->json(['message' => __('app.booking_payment_deadline_too_close')], 422)];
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
                'gateway_is_production' => $isProduction,
                'replaces_attempt_id' => $latest?->replacement_requested_at !== null ? $latest->id : null,
            ]);

            return [
                'booking' => $booking,
                'attempt' => $attempt,
                'gross_amount' => $grossAmount,
                'is_production' => $isProduction,
            ] + $expiry;
        }, 3);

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
                ->withoutRedirecting()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withBasicAuth($serverKey, '')
                ->post($baseUrl.'/transactions', [
                    'transaction_details' => [
                        'order_id' => $attempt->order_id,
                        'gross_amount' => (int) round($grossAmount),
                    ],
                    'expiry' => $creation['expiry'],
                    'page_expiry' => ['duration' => $creation['page_minutes'], 'unit' => 'minute'],
                    'callbacks' => [
                        'finish' => rtrim((string) config('app.url'), '/')
                            .route('bookings.show', ['code' => $booking->booking_code], false),
                    ],
                    'customer_details' => [
                        'first_name' => $booking->customer_name,
                        'email' => $booking->email,
                        'phone' => PhoneNumber::international($booking->phone) ?? $booking->phone,
                    ],
                ]);
        } catch (ConnectionException $exception) {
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
            ]);

            if ($attempt->fresh()->status === 'paid') {
                return response()->json(['message' => __('app.booking_payment_verifying')], 409);
            }

            return response()->json(['message' => 'Pembayaran belum dapat dibuat. Silakan coba lagi.'], 502);
        }

        $redirectUrl = $response->json('redirect_url');
        $snapExpiresAt = now()->addMinutes($creation['page_minutes']);
        $paymentError = DB::transaction(function () use ($attempt, $snapToken, $redirectUrl, $snapExpiresAt): ?string {
            $booking = Booking::whereKey($attempt->booking_id)->lockForUpdate()->firstOrFail();
            $lockedAttempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($booking->isExpired()) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                $booking->releaseVoucherReservation();
            }

            $lockedAttempt->update([
                'snap_token' => $snapToken,
                'snap_redirect_url' => $redirectUrl,
                'snap_expires_at' => $snapExpiresAt,
            ]);

            if ($booking->payment_cancel_requested_at !== null) {
                return __('app.booking_cancel_verifying');
            }
            if ($lockedAttempt->status !== 'pending' || $lockedAttempt->replacement_requested_at !== null
                || $booking->status !== Booking::STATUS_AWAITING_PAYMENT
                || $booking->paymentAttempts()->where('status', 'paid')->exists()) {
                return 'Pemesanan tidak menunggu pembayaran.';
            }

            if ($lockedAttempt->gross_amount !== $booking->total_amount || ! $this->hasValidPaymentReservation($booking)) {
                return __('app.booking_payment_quote_unavailable');
            }

            if ($lockedAttempt->replaces_attempt_id !== null && $booking->paymentAttempts()->awaitingClosure()->whereKeyNot($lockedAttempt->id)->exists()) {
                return __('app.booking_payment_change_pending');
            }

            return null;
        }, 3);

        if ($paymentError !== null) {
            return response()->json(['message' => $paymentError], 409);
        }

        return response()->json([
            'snap_token' => $snapToken,
            'redirect_url' => $redirectUrl,
            'method_change' => $this->paymentMethodChange($booking, $attempt->refresh()),
        ]);
    }

    private function paymentMethodChange(Booking $booking, ?PaymentAttempt $attempt): ?array
    {
        if ($attempt === null || $booking->status !== Booking::STATUS_AWAITING_PAYMENT || $booking->isExpired()
            || $booking->payment_cancel_requested_at !== null
            || ($booking->relationLoaded('paymentAttempts') && $booking->paymentAttempts->contains('status', 'paid'))) {
            return null;
        }

        if ($attempt->replacement_requested_at !== null) {
            if ($attempt->closed_at !== null && $attempt->snap_closed_at !== null && $booking->paymentAttempts()->awaitingClosure()->doesntExist()) {
                return ['state' => 'ready'];
            }
            $state = 'pending';
        } elseif ($attempt->status === 'pending' && $attempt->closed_at === null && $attempt->snap_token !== null) {
            $state = 'available';
        } else {
            return null;
        }

        return ['state' => $state, 'url' => route('bookings.payment.replace', ['code' => $booking->booking_code, 'attempt' => $attempt->id])];
    }

    private function paymentCredentialsMatchEnvironment(?string $serverKey, ?string $clientKey): bool
    {
        $prefix = config('midtrans.is_production') ? 'Mid-' : 'SB-Mid-';

        return str_starts_with($serverKey ?? '', $prefix.'server-') && str_starts_with($clientKey ?? '', $prefix.'client-');
    }

    private function snapExpiry(Booking $booking): ?array
    {
        if ($booking->payment_deadline === null) {
            return null;
        }
        $startedAt = now()->setMicrosecond(0);
        // The Snap page's relative expiry leaves room for the token request timeout.
        $remainingMinutes = (int) floor($startedAt->diffInSeconds($booking->payment_deadline, false) / 60);
        $pageMinutes = (int) floor($startedAt->copy()->addSeconds(16)->diffInSeconds($booking->payment_deadline, false) / 60);
        if ($remainingMinutes < 5 || $pageMinutes < 1) {
            return null;
        }

        return [
            'expiry' => [
                'start_time' => $startedAt->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'duration' => min($remainingMinutes, 7 * 24 * 60),
                'unit' => 'minute',
            ],
            'page_minutes' => min($pageMinutes, 7 * 24 * 60),
        ];
    }

    private function hasValidPaymentReservation(Booking $booking): bool
    {
        if ($booking->voucher_id === null) {
            return (float) $booking->discount_amount === 0.0;
        }

        $voucher = Voucher::whereKey($booking->voucher_id)->lockForUpdate()->first();

        return $voucher !== null
            && $voucher->user_id === $booking->user_id
            && $voucher->current_booking_id === $booking->id
            && $voucher->reserved_at !== null
            && $voucher->redeemed_at === null
            && $voucher->expires_at->isFuture()
            && ! $voucher->isRevoked();
    }

    public function midtransNotification(Request $request, MidtransPaymentStatus $gateway, ReconcileMidtransPayment $reconciler)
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

        // MQ-02: Since Oct 28 2026, Midtrans uses separate Signature Secret Key for notification verification:
        // SHA512(order_id+status_code+gross_amount+SignatureSecretKey)
        // https://docs.midtrans.com/docs/access-keys
        // Server Key is used for API authorization, Signature Secret Key for webhook signature.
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

        if (! MidtransPaymentStatus::amountMatches($payload['gross_amount'], $attempt->gross_amount)) {
            return response()->json(['message' => 'Invalid gross amount.'], 422);
        }

        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
        if (! $lock->get()) {
            return response()->json(['message' => 'Payment verification in progress.'], 503);
        }

        try {
            // A webhook transaction ID is only a lookup hint. Use the authenticated response for all state changes.
            $status = $gateway->fetch($attempt, $payload['transaction_id'] ?? null, $payload['payment_type'] ?? null);
            $reconciler->apply($attempt, $status);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->getStatusCode());
        } finally {
            $lock->release();
        }

        return response()->json(['status' => 'ok']);
    }

    private function expireBookingIfNeeded(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId): Booking {
            $booking = Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();

            if ($booking->isExpired()) {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
                // MQ-03: Don't auto-release vouchers on expiry if ambiguous payment attempts exist
                // Wait for authoritative terminal notification from Midtrans
                $booking->releaseVoucherReservation();
            }

            return $booking;
        });
    }

    public function cancel(string $code, CloseMidtransPayment $payments)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return match ($payments->cancelBooking($booking)) {
            'cancelled' => redirect()->route('profile.bookings'),
            'pending' => back()->with('error', __('app.booking_cancel_verifying')),
            default => back()->with('error', __('app.booking_cancel_unavailable')),
        };
    }
}
