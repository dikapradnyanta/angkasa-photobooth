<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: Enforcement 401 & kebocoran kredensial — AB-89.
 *
 * Seluruh test berhenti di lapisan middleware/auth sehingga tidak butuh MongoDB.
 */
#[Group('security')]
class AuthEnforcementTest extends TestCase
{
    /** Semua endpoint admin harus 401 tanpa Bearer token. */
    public static function adminEndpointProvider(): array
    {
        $routes = [
            ['GET', '/api/admin/me'],
            ['POST', '/api/admin/logout'],
            ['GET', '/api/admin/assets'],
            ['POST', '/api/admin/assets'],
            ['GET', '/api/admin/assets/x'],
            ['DELETE', '/api/admin/assets/x'],
            ['GET', '/api/admin/dashboard/summary'],
            ['GET', '/api/admin/dashboard/top-presets'],
            ['GET', '/api/admin/dashboard/trend'],
            ['GET', '/api/admin/invoices'],
            ['GET', '/api/admin/invoices/x'],
            ['GET', '/api/admin/invoices/by-session/x'],
            ['POST', '/api/admin/invoices/x/mark-paid'],
            ['POST', '/api/admin/invoices/x/cancel'],
            ['GET', '/api/admin/payments'],
            ['POST', '/api/admin/payments/charge'],
            ['GET', '/api/admin/payments/x'],
            ['POST', '/api/admin/payments/x/cancel'],
            ['GET', '/api/admin/payments/x/status'],
            ['GET', '/api/admin/presets'],
            ['POST', '/api/admin/presets'],
            ['GET', '/api/admin/presets/x'],
            ['PUT', '/api/admin/presets/x'],
            ['DELETE', '/api/admin/presets/x'],
            ['POST', '/api/admin/presets/x/duplicate'],
            ['GET', '/api/admin/sessions'],
            ['POST', '/api/admin/sessions'],
            ['GET', '/api/admin/sessions/list'],
            ['GET', '/api/admin/sessions/live-status'],
            ['GET', '/api/admin/sessions/x'],
            ['DELETE', '/api/admin/sessions/x'],
            ['PATCH', '/api/admin/sessions/x/status'],
            ['GET', '/api/admin/settings'],
            ['GET', '/api/admin/settings/x'],
            ['PUT', '/api/admin/settings/x'],
            ['DELETE', '/api/admin/settings/x'],
        ];

        $data = [];
        foreach ($routes as [$method, $uri]) {
            $data["$method $uri"] = [$method, $uri];
        }

        return $data;
    }

    #[Test]
    #[DataProvider('adminEndpointProvider')]
    public function admin_endpoint_without_bearer_returns_401(string $method, string $uri): void
    {
        $this->json($method, $uri)
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function client_endpoint_without_token_returns_401(): void
    {
        $this->getJson('/api/client/session')->assertStatus(401);
        $this->getJson('/api/client/session/decoration')->assertStatus(401);
        $this->patchJson('/api/client/session/decoration', ['decoration_data' => []])->assertStatus(401);
        $this->getJson('/api/client/session/invoice')->assertStatus(401);
    }

    /** @return array<string, string> kredensial yang tidak boleh muncul di response */
    private function secrets(): array
    {
        return array_filter([
            'midtrans server key' => config('services.midtrans.server_key'),
            'cloudinary api secret' => config('services.cloudinary.api_secret'),
            'cloudinary api key' => config('services.cloudinary.api_key'),
            'app key' => config('app.key'),
            'mongodb uri' => config('database.connections.mongodb.dsn'),
        ], fn ($v) => is_string($v) && strlen($v) >= 6);
    }

    #[Test]
    public function public_and_error_responses_do_not_leak_credentials(): void
    {
        $bodies = [
            $this->getJson('/api/health')->getContent(),
            $this->getJson('/api/endpoint-tidak-ada')->getContent(),
            $this->getJson('/api/admin/me')->getContent(),
            $this->getJson('/api/client/session')->getContent(),
            $this->postJson('/api/auth/login', [])->getContent(),
            $this->postJson('/api/webhooks/midtrans', [])->getContent(),
            $this->postJson('/api/webhooks/midtrans', [
                'order_id' => 'X', 'status_code' => '200', 'gross_amount' => '1',
                'signature_key' => 'salah',
            ])->getContent(),
        ];

        foreach ($bodies as $body) {
            foreach ($this->secrets() as $label => $secret) {
                $this->assertStringNotContainsString($secret, (string) $body, "Response membocorkan {$label}.");
            }
        }
    }

    #[Test]
    public function error_responses_never_expose_stack_traces_or_file_paths(): void
    {
        $body = $this->postJson('/api/webhooks/midtrans', ['x' => 'y'])->getContent();

        $this->assertStringNotContainsString('vendor/', $body);
        $this->assertStringNotContainsString('.php', $body);
    }

    #[Test]
    public function env_example_contains_only_placeholder_credentials(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        // Tidak boleh ada kredensial asli: URI Atlas berisi user:password sungguhan,
        // kunci produksi Midtrans (tanpa prefix SB-), atau APP_KEY terisi.
        $this->assertDoesNotMatchRegularExpression('/^APP_KEY=base64:/m', $example);
        $this->assertDoesNotMatchRegularExpression('/^MIDTRANS_SERVER_KEY=Mid-server-/m', $example);
        $this->assertMatchesRegularExpression('/^MONGODB_URI=.*YOUR_(USER|PASSWORD)/m', $example);
    }

    #[Test]
    public function real_env_files_are_gitignored(): void
    {
        $gitignore = file_get_contents(base_path('.gitignore'));

        $this->assertMatchesRegularExpression('/^\.env$/m', $gitignore);
    }
}
