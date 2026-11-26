<?php

namespace App\Http\Controllers;

use App\Models\Destinasi;
use App\Models\Notifikasi;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use App\Models\RekeningPembayaran;
use App\Models\PaymentAttempt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PemesananController extends Controller
{
    public function create(Request $request)
    {
        $destinasi = $request->filled('destinasi_id')
            ? Destinasi::aktif()->findOrFail($request->destinasi_id)
            : null;

        $semuaDestinasi = Destinasi::aktif()->orderBy('nama_destinasi')->get();

        return view('pemesanan.create', compact('destinasi', 'semuaDestinasi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'destinasi_id'      => 'required|integer|exists:destinasi,id',
            'nama_pemesan'      => 'required|string|max:100',
            'alamat'            => 'nullable|string|max:255',
            'no_telepon'        => 'required|string|max:20',
            'email'             => 'required|email|max:100',
            'tanggal_kunjungan' => 'required|date|after_or_equal:today',
            'jumlah_tiket'      => 'required|integer|min:1',
        ]);

        $destinasi  = Destinasi::findOrFail($validated['destinasi_id']);
        $totalBayar = $destinasi->harga_tiket * $validated['jumlah_tiket'];
        $batasWaktu = now()->addHours(24);

        $pemesanan = Pemesanan::create([
            'kode_booking'           => Pemesanan::generateKode(),
            'user_id'                => auth()->id(),
            'destinasi_id'           => $destinasi->id,
            'nama_pemesan'           => $validated['nama_pemesan'],
            'alamat'                 => $validated['alamat'] ?? null,
            'no_telepon'             => $validated['no_telepon'],
            'email'                  => $validated['email'],
            'tanggal_kunjungan'      => $validated['tanggal_kunjungan'],
            'jumlah_tiket'           => $validated['jumlah_tiket'],
            'total_pembayaran'       => $totalBayar,
            'status'                 => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran' => $batasWaktu,
        ]);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Berhasil Dibuat',
            "Pemesanan #{$pemesanan->kode_booking} berhasil. Silakan bayar sebelum {$batasWaktu->format('d M Y H:i')}.",
            $pemesanan->id
        );

        return redirect()->route('pemesanan.show', $pemesanan->kode_booking)
            ->with('success', "Pemesanan berhasil! Kode booking: {$pemesanan->kode_booking}");
    }

    public function show(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->with(['destinasi.foto', 'paymentAttempts', 'pembayaran.rekening', 'ulasan'])
            ->firstOrFail();

        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            $pemesanan->refresh();
        }

        return view('pemesanan.show', compact('pemesanan'));
    }

    public function status(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $status = $pemesanan->isExpired()
            ? Pemesanan::STATUS_KEDALUWARSA
            : $pemesanan->status;

        return response()->json(['status' => $status]);
    }

    public function createPaymentToken(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->with('destinasi')
            ->firstOrFail();

        if ($pemesanan->isExpired()) {
            $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            return response()->json(['message' => 'Batas waktu pembayaran sudah habis.'], 422);
        }

        if ($pemesanan->status !== Pemesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            return response()->json(['message' => 'Pemesanan tidak menunggu pembayaran.'], 422);
        }

        $pendingAttempt = $pemesanan->paymentAttempts()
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
        if (!config('midtrans.is_production')
            && (!str_starts_with($serverKey, 'SB-') || !str_starts_with($clientKey, 'Mid-client-'))) {
            Log::warning('Midtrans Sandbox configuration key type mismatch.');
            return response()->json(['message' => 'Konfigurasi Sandbox pembayaran tidak valid.'], 503);
        }

        do {
            $orderId = 'BS-' . substr(str_replace('-', '', $pemesanan->kode_booking), 0, 16)
                . '-' . Str::upper(Str::random(10));
        } while (PaymentAttempt::where('order_id', $orderId)->exists());

        $grossAmount = (float) $pemesanan->total_pembayaran;

        $attempt = PaymentAttempt::create([
            'pemesanan_id' => $pemesanan->id,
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
                            . route('pemesanan.show', ['kode' => $pemesanan->kode_booking], false),
                    ],
                    'customer_details' => [
                        'first_name' => $pemesanan->nama_pemesan,
                        'email' => $pemesanan->email,
                        'phone' => $pemesanan->no_telepon,
                    ],
                    'item_details' => [[
                        'id' => (string) $pemesanan->destinasi_id,
                        'price' => (int) round((float) $pemesanan->destinasi->harga_tiket),
                        'quantity' => (int) $pemesanan->jumlah_tiket,
                        'name' => (string) $pemesanan->destinasi->nama_destinasi,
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
            $pemesanan = Pemesanan::whereKey($attempt->pemesanan_id)->lockForUpdate()->firstOrFail();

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
                $pemesanan->update(['status' => Pemesanan::STATUS_DIBAYAR]);
                Notifikasi::kirim(
                    $pemesanan->user_id,
                    'Pembayaran Berhasil',
                    "Pembayaran #{$pemesanan->kode_booking} telah terverifikasi. E-Ticket telah tersedia.",
                    $pemesanan->id
                );
            } elseif ($newStatus === 'expired') {
                $pemesanan->update(['status' => Pemesanan::STATUS_KEDALUWARSA]);
            } elseif ($newStatus === 'cancelled') {
                $pemesanan->update(['status' => Pemesanan::STATUS_DIBATALKAN]);
            }
        });

        return response()->json(['status' => 'ok']);
    }

    public function batalkan(string $kode)
    {
        $pemesanan = Pemesanan::where('kode_booking', $kode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (! $pemesanan->bolehDibatalkanCustomer()) {
            return back()->with('error', 'Pemesanan hanya bisa dibatalkan saat status Menunggu Pembayaran.');
        }

        $pemesanan->update(['status' => Pemesanan::STATUS_DIBATALKAN, 'alasan' => 'Dibatalkan oleh customer.']);
        $pemesanan->paymentAttempts()
            ->whereIn('status', ['pending'])
            ->update(['status' => 'cancelled']);

        Notifikasi::kirim(
            auth()->id(),
            'Pemesanan Dibatalkan',
            "Pemesanan #{$pemesanan->kode_booking} telah dibatalkan.",
            $pemesanan->id
        );

        return redirect()->route('profile.pemesanan')->with('success', 'Pemesanan berhasil dibatalkan.');
    }
}
