<?php

namespace Tests\Feature\Security;

use App\Models\AdminUser;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: Penolakan NoSQL/operator injection — AB-89.
 *
 * Request ditolak oleh middleware SanitizeApiInput (400 INVALID_INPUT) sebelum
 * menyentuh controller/database, sehingga tidak butuh MongoDB.
 */
#[Group('security')]
class InjectionRejectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Admin in-memory (tanpa DB): auth berjalan lebih dulu dari sanitasi input,
        // jadi request harus terautentikasi agar sampai ke SanitizeApiInput.
        Sanctum::actingAs(AdminUser::factory()->make());
    }

    public static function injectedQueryProvider(): array
    {
        return [
            'sessions kiosk_id $ne' => ['/api/admin/sessions?kiosk_id[$ne]=x'],
            'sessions status $ne' => ['/api/admin/sessions?status[$ne]=DONE'],
            'sessions list preset_id $gt' => ['/api/admin/sessions/list?preset_id[$gt]='],
            'payments session_id $regex' => ['/api/admin/payments?session_id[$regex]=.*'],
            'invoices search array' => ['/api/admin/invoices?search[$ne]=1'],
            'live status kiosk $ne' => ['/api/admin/sessions/live-status?kiosk_id[$ne]=x'],
            'dashboard summary kiosk $ne' => ['/api/admin/dashboard/summary?kiosk_id[$ne]=x'],
            'client share_token $ne' => ['/api/client/session?share_token[$ne]=x'],
            'client decoration share_token $gt' => ['/api/client/session/decoration?share_token[$gt]='],
        ];
    }

    #[Test]
    #[DataProvider('injectedQueryProvider')]
    public function operator_injection_in_query_string_is_rejected(string $uri): void
    {
        $this->getJson($uri)
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_INPUT');
    }

    #[Test]
    public function operator_injection_in_login_body_is_rejected(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => ['$ne' => null],
            'password' => ['$ne' => null],
        ])->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_INPUT');
    }

    #[Test]
    public function operator_injection_in_json_body_is_rejected(): void
    {
        $this->postJson('/api/admin/sessions', [
            'kiosk_id' => ['$ne' => 'x'],
            'preset_id' => ['$ne' => 'x'],
        ])->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_INPUT');
    }

    #[Test]
    public function unauthenticated_request_still_gets_401_before_input_checks(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/admin/sessions?kiosk_id[$ne]=x')->assertStatus(401);
    }

    #[Test]
    public function injection_response_does_not_leak_internals(): void
    {
        $body = $this->getJson('/api/admin/sessions?kiosk_id[$ne]=x')->getContent();

        $this->assertStringNotContainsString('Mongo', $body);
        $this->assertStringNotContainsString('vendor/', $body);
        $this->assertStringNotContainsString('stack', strtolower($body));
    }
}
