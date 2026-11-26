<?php

namespace Tests\Feature\Auth;

use App\Models\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: Siklus Status Sesi & Token Sesi Client
 *
 * Memastikan:
 * 1. Hanya sesi ACTIVE / CAPTURING / DECORATING yang bisa diakses client
 * 2. Sesi PENDING → 410 (SESSION_NOT_STARTED)
 * 3. Sesi DONE / EXPIRED / CANCELLED → 410 (SESSION_ENDED), kecuali GET status pembayaran/invoice
 * 4. Token hilang → 401, token tidak valid → 403
 * 5. Session di-inject ke request setelah token valid
 * 6. Isolasi antar sesi — token A tidak bisa membaca sesi B
 */
class SessionStatusCycleTest extends TestCase
{
    use RefreshMongoDatabase;

    // =========================================================================
    // STATUS YANG ACCESSIBLE (ACTIVE, CAPTURING, DECORATING)
    // =========================================================================

    #[Test]
    public function active_session_is_accessible_via_token(): void
    {
        Session::factory()->withToken('tok-active')->active()->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-active',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.share_token', 'tok-active');
    }

    #[Test]
    public function capturing_session_is_accessible_via_token(): void
    {
        Session::factory()->withToken('tok-capturing')->capturing()->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-capturing',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'CAPTURING');
    }

    #[Test]
    public function decorating_session_is_accessible_via_token(): void
    {
        Session::factory()->decorating()->withToken('tok-decorating')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-decorating',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'DECORATING');
    }

    // =========================================================================
    // STATUS PENDING — BELUM BISA DIAKSES CLIENT
    // =========================================================================

    #[Test]
    public function pending_session_returns_410_with_session_not_started(): void
    {
        // Sesi PENDING belum dimulai — client tidak boleh mengaksesnya
        Session::factory()->withToken('tok-pending')->pending()->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-pending',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_NOT_STARTED');
    }

    // =========================================================================
    // STATUS TERMINAL — SESI SUDAH BERAKHIR (DONE, EXPIRED, CANCELLED)
    // =========================================================================

    #[Test]
    public function done_session_returns_410_with_session_ended(): void
    {
        Session::factory()->done()->withToken('tok-done')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-done',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    #[Test]
    public function expired_session_returns_410_with_session_ended(): void
    {
        Session::factory()->expired()->withToken('tok-expired')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-expired',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    #[Test]
    public function cancelled_session_returns_410_with_session_ended(): void
    {
        Session::factory()->cancelled()->withToken('tok-cancelled')->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-cancelled',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    // =========================================================================
    // DATA PROVIDER — SEMUA STATUS TERMINAL SEKALIGUS
    // =========================================================================

    public static function terminalStatusProvider(): array
    {
        return [
            'DONE' => ['DONE',      'SESSION_ENDED'],
            'EXPIRED' => ['EXPIRED',   'SESSION_ENDED'],
            'CANCELLED' => ['CANCELLED', 'SESSION_ENDED'],
        ];
    }

    #[Test]
    #[DataProvider('terminalStatusProvider')]
    public function terminal_status_always_returns_410(string $status, string $errorCode): void
    {
        $token = 'tok-terminal-'.strtolower($status);
        Session::factory()->withToken($token)->state(['status' => $status])->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => $token,
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('error.code', $errorCode);
    }

    // =========================================================================
    // VALIDASI TOKEN — MISSING / INVALID
    // =========================================================================

    #[Test]
    public function missing_token_returns_401_token_missing(): void
    {
        $response = $this->getJson('/api/client/session');

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'TOKEN_MISSING');
    }

    #[Test]
    public function invalid_token_not_in_db_returns_403_token_invalid(): void
    {
        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'token-yang-tidak-ada-di-db',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'TOKEN_INVALID');
    }

    // =========================================================================
    // QUERY PARAM SEBAGAI ALTERNATIF HEADER
    // =========================================================================

    #[Test]
    public function token_via_query_param_works_for_active_session(): void
    {
        Session::factory()->withToken('qp-token-active')->active()->create();

        $response = $this->getJson('/api/client/session?share_token=qp-token-active');

        $response->assertStatus(200)
            ->assertJsonPath('data.share_token', 'qp-token-active');
    }

    #[Test]
    public function token_via_query_param_still_blocks_terminal_session(): void
    {
        Session::factory()->expired()->withToken('qp-token-expired')->create();

        $response = $this->getJson('/api/client/session?share_token=qp-token-expired');

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    // =========================================================================
    // SESSION DATA INJECTION — MEMASTIKAN DATA BENAR TERSEDIA DI RESPONSE
    // =========================================================================

    #[Test]
    public function valid_token_injects_correct_session_data_into_response(): void
    {
        Session::factory()->withToken('tok-inject-check')->active()->state([
            'amount_idr' => 50000,
        ])->create();

        $response = $this->getJson('/api/client/session', [
            'X-Client-Token' => 'tok-inject-check',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.share_token', 'tok-inject-check')
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.amount_idr', 50000);
    }

    // =========================================================================
    // ISOLASI ANTAR SESI — TOKEN SATU TIDAK BISA AKSES SESI LAIN
    // =========================================================================

    #[Test]
    public function token_of_session_a_cannot_access_session_b_data(): void
    {
        Session::factory()->withToken('tok-session-a')->active()->create();
        Session::factory()->withToken('tok-session-b')->active()->create();

        // Token A hanya mengembalikan data sesi A
        $this->getJson('/api/client/session', ['X-Client-Token' => 'tok-session-a'])
            ->assertStatus(200)
            ->assertJsonPath('data.share_token', 'tok-session-a');

        // Token B hanya mengembalikan data sesi B
        $this->getJson('/api/client/session', ['X-Client-Token' => 'tok-session-b'])
            ->assertStatus(200)
            ->assertJsonPath('data.share_token', 'tok-session-b');
    }

    // =========================================================================
    // MODEL HELPERS — isAccessible() & isTerminal()
    // =========================================================================

    #[Test]
    public function model_is_accessible_returns_true_for_active_states(): void
    {
        foreach (['ACTIVE', 'CAPTURING', 'DECORATING'] as $status) {
            $session = new Session(['status' => $status]);
            $this->assertTrue(
                $session->isAccessible(),
                "Status {$status} seharusnya accessible"
            );
        }
    }

    #[Test]
    public function model_is_accessible_returns_false_for_non_active_states(): void
    {
        foreach (['PENDING', 'DONE', 'EXPIRED', 'CANCELLED'] as $status) {
            $session = new Session(['status' => $status]);
            $this->assertFalse(
                $session->isAccessible(),
                "Status {$status} seharusnya TIDAK accessible"
            );
        }
    }

    #[Test]
    public function model_is_terminal_returns_true_for_done_expired_cancelled(): void
    {
        foreach (['DONE', 'EXPIRED', 'CANCELLED'] as $status) {
            $session = new Session(['status' => $status]);
            $this->assertTrue(
                $session->isTerminal(),
                "Status {$status} seharusnya terminal"
            );
        }
    }

    #[Test]
    public function model_is_terminal_returns_false_for_non_terminal_states(): void
    {
        foreach (['PENDING', 'ACTIVE', 'CAPTURING', 'DECORATING'] as $status) {
            $session = new Session(['status' => $status]);
            $this->assertFalse(
                $session->isTerminal(),
                "Status {$status} seharusnya bukan terminal"
            );
        }
    }
}
