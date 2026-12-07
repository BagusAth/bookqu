<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Every response carries the baseline browser security headers; HSTS only over HTTPS in
 * production (BQ-176).
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_sends_security_headers(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertBaselineHeaders($response);
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_webhook_error_response_sends_security_headers(): void
    {
        $response = $this->postJson('/midtrans/webhook', [])->assertStatus(400);

        $this->assertBaselineHeaders($response);
    }

    public function test_customer_access_page_keeps_its_stricter_referrer_policy(): void
    {
        $response = $this->get('/access');

        $this->assertBaselineHeaders($response);
        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_hsts_is_sent_over_https_in_production_without_subdomains(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://localhost/up')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', SecurityHeaders::HSTS);
    }

    public function test_hsts_is_not_sent_over_plain_http_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('http://localhost/up')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    private function assertBaselineHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }
}
