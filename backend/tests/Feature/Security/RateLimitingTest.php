<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: Rate limiting — AB-29.
 *
 * Seluruh test ini berhenti di lapisan throttle/validasi sehingga tidak butuh
 * MongoDB. (Throttle berjalan sebelum controller & lookup database.)
 */
#[Group('security')]
#[Group('rate-limit')]
class RateLimitingTest extends TestCase
{
    /**
     * Reset cache (termasuk rate limiter) sebelum setiap test agar state
     * throttle dari test sebelumnya tidak memengaruhi test berikutnya.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    // =========================================================================
    // LOGIN — anti brute-force
    // =========================================================================

    #[Test]
    public function login_is_blocked_after_five_attempts_per_email(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'korban@test.com'])
                ->assertStatus(422);
        }

        $this->postJson('/api/auth/login', ['email' => 'korban@test.com'])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    #[Test]
    public function throttled_response_includes_retry_after_header(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'korban@test.com']);
        }

        $response = $this->postJson('/api/auth/login', ['email' => 'korban@test.com'])->assertStatus(429);

        $this->assertNotEmpty($response->headers->get('Retry-After'));
        $this->assertSame('0', $response->headers->get('X-RateLimit-Remaining'));
    }

    #[Test]
    public function login_block_is_per_email_so_other_emails_are_not_affected(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'korban@test.com']);
        }

        $this->postJson('/api/auth/login', ['email' => 'lain@test.com'])->assertStatus(422);
    }

    #[Test]
    public function login_email_is_case_insensitive_for_throttling(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'Korban@Test.com']);
        }

        $this->postJson('/api/auth/login', ['email' => 'korban@test.com'])->assertStatus(429);
    }

    #[Test]
    public function rotating_emails_from_one_ip_is_blocked_by_ip_limit(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/api/auth/login', ['email' => "user{$i}@test.com"])->assertStatus(422);
        }

        $this->postJson('/api/auth/login', ['email' => 'user21@test.com'])->assertStatus(429);
    }

    // =========================================================================
    // CLIENT (share_token)
    // =========================================================================

    #[Test]
    public function client_endpoint_is_blocked_after_120_requests_per_minute(): void
    {
        for ($i = 1; $i <= 120; $i++) {
            $this->getJson('/api/client/session')->assertStatus(401);
        }

        $this->getJson('/api/client/session')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    // =========================================================================
    // KONFIGURASI MIDDLEWARE PER ROUTE
    // =========================================================================

    public static function throttledRouteProvider(): array
    {
        return [
            'login' => ['POST', 'api/auth/login', 'throttle:login'],
            'share publik' => ['GET', 'api/share/{token}', 'throttle:public'],
            'client session' => ['GET', 'api/client/session', 'throttle:client'],
            'client decoration' => ['PATCH', 'api/client/session/decoration', 'throttle:client'],
            'client invoice' => ['GET', 'api/client/session/invoice', 'throttle:client'],
            'webhook midtrans' => ['POST', 'api/webhooks/midtrans', 'throttle:webhook'],
        ];
    }

    #[Test]
    #[DataProvider('throttledRouteProvider')]
    public function public_and_login_routes_have_throttle_middleware(string $method, string $uri, string $expected): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === $uri && in_array($method, $r->methods(), true));

        $this->assertNotNull($route, "Route {$method} {$uri} tidak ditemukan.");
        $this->assertContains($expected, $route->gatherMiddleware());
    }

    #[Test]
    public function client_throttle_runs_before_client_token_middleware(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'api/client/session' && in_array('GET', $r->methods(), true));

        $middleware = array_values($route->gatherMiddleware());

        $this->assertLessThan(
            array_search('client.token', $middleware, true),
            array_search('throttle:client', $middleware, true),
            'Throttle harus berjalan sebelum lookup share_token ke database.'
        );
    }

    #[Test]
    public function health_endpoint_is_not_throttled(): void
    {
        for ($i = 1; $i <= 130; $i++) {
            $this->getJson('/api/health')->assertStatus(200);
        }
    }
}
