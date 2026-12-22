<?php

namespace App\Services;

use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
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

    private function request(PaymentAttempt $attempt): PendingRequest
    {
        $key = config('midtrans.server_key');
        $production = (bool) config('midtrans.is_production');
        if (! is_string($key) || $key === ''
            || ($attempt->gateway_is_production !== null && $attempt->gateway_is_production !== $production)) {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        return Http::acceptJson()->withBasicAuth($key, '')->withoutRedirecting()->connectTimeout(3)->timeout(8);
    }

    private function coreUrl(string $identifier, string $action): string
    {
        $origin = config('midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        return $origin.'/v2/'.rawurlencode($identifier).'/'.$action;
    }

    public function cancelSession(PaymentAttempt $attempt): bool
    {
        $origin = config('midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        try {
            $response = $this->request($attempt)->send('POST', $origin.'/snap/v1/transactions/'.rawurlencode($attempt->snap_token).'/cancel');
        } catch (ConnectionException) {
            return false;
        }

        return ($response->successful() && is_string($response->json('canceled_at')) && $response->json('canceled_at') !== '')
            || (($response->successful() || $response->clientError())
                && in_array('token already canceled', (array) $response->json('error_messages'), true));
    }

    public function cancelPendingTransaction(PaymentAttempt $attempt, array $status): void
    {
        // Midtrans documents cancellation for these pending Snap channels. Card authorizations and other channels must be reconciled.
        $channel = $status['payment_type'] ?? null;
        $bank = $status['bank'] ?? null;
        $supported = $channel === 'bank_transfer' ? in_array($bank, ['bca', 'bni', 'bri', 'cimb', 'permata'], true) : in_array($channel, [
            'permata_va', 'echannel', 'bca_klikpay', 'bca_klikbca', 'bri_epay', 'seabank_va',
            'qris', 'gopay', 'shopeepay', 'shopee_pay', 'cstore', 'akulaku', 'kredivo',
        ], true);
        if ($status['transaction_status'] !== 'pending' || ! $supported) {
            return;
        }

        try {
            $request = $this->request($attempt);
            if ($channel === 'seabank_va') {
                $request->withHeader('transaction-source', 'SNAP_API');
            }
            $action = $channel === 'qris' ? 'expire' : 'cancel';
            $request->send('POST', $this->coreUrl($status['transaction_id'], $action));
        } catch (ConnectionException) {
            // The request outcome is ambiguous. The caller checks the authoritative status.
        }
    }

    public function fetch(PaymentAttempt $attempt, ?string $transactionId = null, ?string $paymentType = null): array
    {
        $request = $this->request($attempt);
        if ($transactionId !== null && ($paymentType ?? $attempt->payment_type) === 'seabank_va') {
            $request->withHeader('transaction-source', 'SNAP_API');
        }

        try {
            $response = $request->get($this->coreUrl($transactionId ?? $attempt->order_id, 'status'));
        } catch (ConnectionException) {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        if ($response->status() === 404) {
            throw new HttpException(404, 'Transaction not found.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new HttpException(503, 'Payment verification unavailable.');
        }

        // Handle 404 status_code (transaction not found yet - Midtrans returns HTTP 200 with status_code: "404")
        $json = $response->json();
        if (isset($json['status_code']) && $json['status_code'] === '404') {
            throw new HttpException(404, 'Transaction not found.');
        }

        if (is_string($json['transaction_status'] ?? null)) {
            $json['transaction_status'] = strtolower($json['transaction_status']);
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
            'bank' => 'nullable|string|max:50',
            'va_numbers' => 'sometimes|array',
            'va_numbers.*.bank' => 'required_with:va_numbers|string|max:50',
            'fraud_status' => 'nullable|in:accept,challenge,deny',
            'settlement_time' => 'nullable|date_format:Y-m-d H:i:s',
            'transaction_time' => 'nullable|date_format:Y-m-d H:i:s',
        ]);
        if ($validator->fails()) {
            throw new HttpException(503, 'Invalid payment verification response.');
        }
        $status = $validator->validated();
        $status['bank'] = $status['va_numbers'][0]['bank'] ?? $status['bank'] ?? null;
        unset($status['va_numbers']);
        if ($status['order_id'] !== $attempt->order_id || ! self::amountMatches($status['gross_amount'], $attempt->gross_amount)) {
            throw new HttpException(422, 'Payment verification does not match the order.');
        }
        if ($transactionId !== null && $status['transaction_id'] !== $transactionId) {
            throw new HttpException(422, 'Payment verification does not match the transaction.');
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
            'cancel' => 'cancelled',
            'deny', 'failure' => 'declined',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'reversed',
            default => 'pending',
        };

        return $status;
    }
}
