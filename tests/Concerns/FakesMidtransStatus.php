<?php

namespace Tests\Concerns;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

trait FakesMidtransStatus
{
    private array $midtransStatuses = [];

    private function fakeMidtransStatusRequests(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (! preg_match('~^https://api(?:\.sandbox)?\.midtrans\.com/v2/([^/]+)/status$~D', $request->url(), $matches)) {
                return null;
            }

            [$body, $code] = $this->midtransStatuses[rawurldecode($matches[1])] ?? [[], 404];

            return Http::response($body, $code);
        });
    }

    private function postMidtransFixture(array $callback, ?array $provider = null, int $httpStatus = 200): TestResponse
    {
        $provider ??= $callback;
        unset($provider['signature_key']);
        $response = $provider + ['transaction_id' => 'MIDTRANS-'.$callback['order_id'], 'currency' => 'IDR', 'payment_type' => 'bank_transfer'];

        // Index by order_id (always present)
        $this->midtransStatuses[$callback['order_id']] = [$response, $httpStatus];

        // Index by webhook's transaction_id (if present) so fetch can find it when attempt has this ID stored
        if (isset($callback['transaction_id']) && $callback['transaction_id'] !== null) {
            $this->midtransStatuses[$callback['transaction_id']] = [$response, $httpStatus];
        }

        // Index by response's transaction_id (if different and present) for future fetches
        if (isset($response['transaction_id']) && $response['transaction_id'] !== null && $response['transaction_id'] !== ($callback['transaction_id'] ?? null)) {
            $this->midtransStatuses[$response['transaction_id']] = [$response, $httpStatus];
        }

        return $this->postJson(route('midtrans.notification'), $callback);
    }
}
