<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_test/proxy-check', function (Request $request) {
            return response()->json(['secure' => $request->isSecure()]);
        });
    }

    public function test_wildcard_trusted_proxies_honors_x_forwarded_proto_https(): void
    {
        config(['app.trusted_proxies' => '*']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/proxy-check')
            ->assertOk()
            ->assertJson(['secure' => true]);
    }

    public function test_empty_trusted_proxies_ignores_x_forwarded_proto_https(): void
    {
        config(['app.trusted_proxies' => '']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/proxy-check')
            ->assertOk()
            ->assertJson(['secure' => false]);
    }

    public function test_specific_ip_list_only_trusts_matching_proxy(): void
    {
        config(['app.trusted_proxies' => '10.0.0.1, 10.0.0.2']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/proxy-check')
            ->assertOk()
            ->assertJson(['secure' => true]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/proxy-check')
            ->assertOk()
            ->assertJson(['secure' => false]);
    }
}
