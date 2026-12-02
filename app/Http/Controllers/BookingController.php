<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\UserNotification;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

        return view('bookings.create', compact('destination', 'destinations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination_id'      => 'required|integer|exists:destinations,id',
            'customer_name'      => 'required|string|max:100',
            'address'            => 'nullable|string|max:255',
            'phone'        => 'required|string|max:20',
            'email'             => 'required|email|max:100',
            'visit_date' => 'required|date|after_or_equal:today',
            'ticket_quantity'      => 'required|integer|min:1|max:20',
        ]);

        $destination  = Destination::active()->findOrFail($validated['destination_id']);
        if ($destination->isTemporarilyClosed()) {
            return back()
                ->withInput()
                ->withErrors(['destination_id' => __('app.dest_closed_booking_error')]);
        }
        $totalAmount = $destination->ticket_price * $validated['ticket_quantity'];
        $paymentDeadline = now()->addHours(24);

        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => auth()->id(),
            'destination_id' => $destination->id,
            'customer_name' => $validated['customer_name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'visit_date' => $validated['visit_date'],
            'ticket_quantity' => $validated['ticket_quantity'],
            'total_amount' => $totalAmount,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => $paymentDeadline,
        ]);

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
            ->with(['destination.photos', 'paymentAttempts', 'payments.paymentAccount', 'review'])
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking->update(['status' => Booking::STATUS_EXPIRED]);
            $booking->refresh();
        }

        return view('bookings.show', compact('booking'));
    }

    public function status(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $status = $booking->isExpired()
            ? Booking::STATUS_EXPIRED
            : $booking->status;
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
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->with('destination')
            ->firstOrFail();

        if ($booking->isExpired()) {
            $booking->update(['status' => Booking::STATUS_EXPIRED]);
            return response()->json(['message' => 'Batas waktu pembayaran sudah habis.'], 422);
        }

        if ($booking->status !== Booking::STATUS_AWAITING_PAYMENT) {
            return response()->json(['message' => 'Pemesanan tidak menunggu pembayaran.'], 422);
        }

        $pendingAttempt = $booking->paymentAttempts()
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->latest()
            ->first();

        if ($pendingAttempt) {
            return response()->json([
                'snap_token' => $pendingAttempt->snap_token,
                'redirect_url' => $pendingAttempt->snap_redirect_url,
            ]);
        }

        $serverKey = config('midtrans.server_key');
        $clientKey = config('midtrans.client_key');
        if (!is_string($serverKey) || $serverKey === '') {
            return response()->json(['message' => 'Konfigurasi pembayaran belum tersedia.'], 503);
        }
        if (!is_string($clientKey) || $clientKey === '') {
            return response()->json(['message' => 'Konfigurasi pembayaran belum tersedia.'], 503);
        }
        $isProduction = (bool) config('midtrans.is_production');
        $expectedServerPrefix = $isProduction ? 'Mid-server-' : 'SB-Mid-server-';
        $expectedClientPrefix = $isProduction ? 'Mid-client-' : 'SB-Mid-client-';
        $serverKeyMatchesEnvironment = str_starts_with($serverKey, $expectedServerPrefix);
        $clientKeyMatchesEnvironment = str_starts_with($clientKey, $expectedClientPrefix);

        if (!$serverKeyMatchesEnvironment || !$clientKeyMatchesEnvironment) {
            Log::warning('Midtrans credentials do not match the selected environment.', [
                'is_production' => $isProduction,
                'server_key_environment_matches' => $serverKeyMatchesEnvironment,
                'client_key_environment_matches' => $clientKeyMatchesEnvironment,
            ]);

            return response()->json([
                'message' => 'Konfigurasi pembayaran tidak sesuai dengan lingkungan yang dipilih.',
            ], 503);
        }

        do {
            $orderId = 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16)
                . '-' . Str::upper(Str::random(10));
        } while (PaymentAttempt::where('order_id', $orderId)->exists());

        $grossAmount = (float) $booking->total_amount;

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $grossAmount,
            'status' => 'pending',
        ]);

        $baseUrl = config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withBasicAuth($serverKey, '')
                ->post($baseUrl . '/transactions', [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => (int) round($grossAmount),
                    ],
                    'callbacks' => [
                        'finish' => rtrim((string) config('app.url'), '/')
                            . route('bookings.show', ['code' => $booking->booking_code], false),
                    ],
                    'customer_details' => [
                        'first_name' => $booking->customer_name,
                        'email' => $booking->email,
                        'phone' => $booking->phone,
                    ],
                    'item_details' => [[
                        'id' => (string) $booking->destination_id,
                        'price' => (int) round((float) $booking->destination->ticket_price),
                        'quantity' => (int) $booking->ticket_quantity,
                        'name' => (string) $booking->destination->name,
                    ]],
                ]);
        } catch (Throwable $exception) {
            $attempt->update(['status' => 'failed']);
            Log::error('Midtrans Snap transaction request failed.', [
                'order_id' => $orderId,
                'exception' => $exception::class,
            ]);
            return response()->json(['message' => 'Layanan pembayaran sedang tidak tersedia. Silakan coba lagi.'], 502);
        }

        if (!$response->successful() || !is_string($response->json('token')) || $response->json('token') === '') {
            $attempt->update(['status' => 'failed']);
            Log::warning('Midtrans Snap transaction API rejected request.', [
                'order_id' => $orderId,
                'http_status' => $response->status(),
                'error' => $response->json('error'),
            ]);
            return response()->json(['message' => 'Pembayaran belum dapat dibuat. Silakan coba lagi.'], 502);
        }

        $attempt->update([
            'snap_token' => $response->json('token'),
            'snap_redirect_url' => $response->json('redirect_url'),
        ]);

        return response()->json([
            'snap_token' => $attempt->snap_token,
            'redirect_url' => $attempt->snap_redirect_url,
        ]);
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
        if (!is_string($signatureKey) || $signatureKey === '') {
            return response()->json(['message' => 'Signature configuration unavailable.'], 503);
        }

        $expectedSignature = hash(
            'sha512',
            $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $signatureKey
        );

        if (!hash_equals($expectedSignature, $payload['signature_key'])) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $attempt = PaymentAttempt::where('order_id', $payload['order_id'])->first();
        if (!$attempt) {
            return response()->json(['message' => 'Unknown order.'], 404);
        }

        $payloadGross = number_format((float) $payload['gross_amount'], 2, '.', '');
        $attemptGross = number_format((float) $attempt->gross_amount, 2, '.', '');
        if (!hash_equals($attemptGross, $payloadGross)) {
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
            if (!empty($payload['settlement_time'])) {
                try {
                    $settlementTime = Carbon::parse($payload['settlement_time']);
                } catch (\Throwable) {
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
                UserNotification::send(
                    $booking->user_id,
                    __('app.booking_payment_verified_notif_title'),
                    __('app.booking_payment_verified_notif_body', ['code' => $booking->booking_code]),
                    $booking->id
                );
            } elseif ($newStatus === 'expired') {
                $booking->update(['status' => Booking::STATUS_EXPIRED]);
            } elseif ($newStatus === 'cancelled') {
                $booking->update(['status' => Booking::STATUS_CANCELLED]);
            }
        });

        return response()->json(['status' => 'ok']);
    }

    public function cancel(string $code)
    {
        $booking = Booking::where('booking_code', $code)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (! $booking->canBeCancelledByCustomer()) {
            return back()->with('error', __('app.booking_cancel_unavailable'));
        }

        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'reason' => __('app.booking_cancelled_by_customer_reason'),
        ]);
        $booking->paymentAttempts()
            ->whereIn('status', ['pending'])
            ->update(['status' => 'cancelled']);

        UserNotification::send(
            auth()->id(),
            __('app.booking_cancelled_notif_title'),
            __('app.booking_cancelled_notif_body', ['code' => $booking->booking_code]),
            $booking->id
        );

        return redirect()->route('profile.bookings')->with('success', __('app.booking_cancel_success'));
    }
}
