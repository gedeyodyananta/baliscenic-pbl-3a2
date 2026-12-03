<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DomainConfigurationTest extends TestCase
{
    public function test_loopback_tunnel_headers_generate_https_urls_and_secure_cookies(): void
    {
        Route::middleware('web')->get('/_domain-configuration-test', function (Request $request) {
            return response()->json([
                'secure' => $request->isSecure(),
                'url' => url('/probe'),
                'asset' => asset('css/app.css'),
            ])->cookie('domain-test', 'value');
        });

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_FORWARDED_HOST' => 'baliscenic.web.id',
            'HTTP_X_FORWARDED_PORT' => '443',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/_domain-configuration-test');

        $response->assertOk()->assertExactJson([
            'secure' => true,
            'url' => 'https://baliscenic.web.id/probe',
            'asset' => 'https://baliscenic.web.id/css/app.css',
        ]);

        $this->assertStringContainsString('secure', strtolower((string) $response->headers->get('set-cookie')));
    }

    public function test_plain_localhost_keeps_http_urls_and_compatible_cookies(): void
    {
        Route::middleware('web')->get('/_localhost-configuration-test', function (Request $request) {
            return response()->json([
                'secure' => $request->isSecure(),
                'url' => url('/probe'),
                'asset' => asset('css/app.css'),
            ])->cookie('domain-test', 'value');
        });

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'localhost',
        ])->get('http://localhost/_localhost-configuration-test');

        $response->assertOk()->assertExactJson([
            'secure' => false,
            'url' => 'http://localhost/probe',
            'asset' => 'http://localhost/css/app.css',
        ]);

        $this->assertStringNotContainsString('; secure', strtolower((string) $response->headers->get('set-cookie')));
    }

    public function test_trusted_host_patterns_are_explicit_and_do_not_accept_subdomains(): void
    {
        $patterns = config('app.trusted_hosts');

        foreach (['baliscenic.web.id', 'localhost', '127.0.0.1', '[::1]', 'baliscenic.test'] as $host) {
            $this->assertTrue($this->matchesAnyPattern($host, $patterns), $host.' should be trusted.');
        }

        foreach (['www.baliscenic.web.id', 'evil.example', 'baliscenic.web.id.evil.example'] as $host) {
            $this->assertFalse($this->matchesAnyPattern($host, $patterns), $host.' should not be trusted.');
        }
    }

    private function matchesAnyPattern(string $host, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match('{'.$pattern.'}i', $host) === 1) {
                return true;
            }
        }

        return false;
    }
}
