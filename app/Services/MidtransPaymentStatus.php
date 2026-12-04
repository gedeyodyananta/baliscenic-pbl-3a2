<?php

namespace App\Services;

use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class MidtransPaymentStatus
{
    public static function amountMatches(string $amount, string $expected): bool
    {
        if (preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $amount, $parts) !== 1) {
            return false;
        }

        return (ltrim($parts[1], '0') ?: '0').'.'.str_pad($parts[2] ?? '', 2, '0') === $expected;
    }

    public function fetch(PaymentAttempt $attempt): array
    {
        $key = config('midtrans.server_key');
        if (! is_string($key) || $key === '') {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        $origin = config('midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        // SeaBank VA requires transaction_id with SNAP_API header (per Midtrans docs)
        // Other payment methods (QRIS, bank_transfer, e-wallets) use order_id
        $isSeaBank = $attempt->payment_type === 'seabank_va';

        if ($isSeaBank && $attempt->transaction_id !== null) {
            $identifier = $attempt->transaction_id;
            $headers = ['Accept' => 'application/json', 'transaction-source' => 'SNAP_API'];
        } else {
            $identifier = $attempt->order_id;
            $headers = ['Accept' => 'application/json'];
        }

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($key, '')
                ->withHeaders($headers)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(8)
                ->get($origin.'/v2/'.rawurlencode($identifier).'/status');
        } catch (ConnectionException) {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        // Handle 404 status_code (transaction not found yet - Midtrans returns HTTP 200 with status_code: "404")
        $json = $response->json();
        if (isset($json['status_code']) && $json['status_code'] === '404') {
            throw new HttpException(404, 'Transaction not found.');
        }

        $validator = Validator::make($json, [
            'order_id' => 'required|string|max:100',
            'status_code' => 'required|string|in:200,201,202,407',
            'gross_amount' => 'required|string|max:30',
            'currency' => 'sometimes|required|in:IDR',
            'transaction_id' => 'required|string|max:100',
            'transaction_status' => ['required', Rule::in([
                'settlement', 'capture', 'pending', 'authorize', 'expire', 'cancel', 'deny',
                'failure', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback',
            ])],
            'payment_type' => 'nullable|string|max:50',
            'fraud_status' => 'nullable|in:accept,challenge,deny',
            'settlement_time' => 'nullable|date_format:Y-m-d H:i:s',
        ]);
        if ($validator->fails()) {
            throw new HttpException(503, 'Invalid payment verification response.');
        }
        $status = $validator->validated();
        if ($status['order_id'] !== $attempt->order_id || ! self::amountMatches($status['gross_amount'], $attempt->gross_amount)) {
            throw new HttpException(422, 'Payment verification does not match the order.');
        }

        $codes = match ($status['transaction_status']) {
            'pending', 'authorize' => ['200', '201'],
            'cancel', 'deny', 'failure' => ['200', '202'],
            'expire' => ['200', '407'],
            default => ['200'],
        };
        if (! in_array($status['status_code'], $codes, true)) {
            throw new HttpException(503, 'Inconsistent payment verification response.');
        }

        $fraud = $status['fraud_status'] ?? null;
        $paymentType = $status['payment_type'] ?? null;
        $status['attempt_status'] = match ($status['transaction_status']) {
            'settlement' => $fraud === 'accept' || ($fraud === null && $paymentType !== null && $paymentType !== 'credit_card') ? 'paid' : 'pending',
            'capture' => $fraud === 'accept' || ($fraud === null && $paymentType !== null && $paymentType !== 'credit_card') ? 'paid' : 'pending',
            'expire' => 'expired',
            'cancel', 'deny', 'failure' => 'cancelled',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'reversed',
            default => 'pending',
        };

        return $status;
    }
}
