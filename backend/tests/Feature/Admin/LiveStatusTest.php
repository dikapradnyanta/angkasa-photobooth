<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Session;
use Carbon\Carbon;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\RefreshMongoDatabase;

/**
 * Test suite untuk AB-23: GET /api/admin/sessions/live-status
 *
 * Polling endpoint yang mengembalikan snapshot sesi aktif per kiosk.
 * Mendukung ETag / 304 Not Modified untuk efisiensi bandwidth.
 */
#[Group('live-status')]
#[Group('ab23')]
class LiveStatusTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['photo_sessions', 'admin_users']);

        // Buat admin dan token autentikasi
        $this->admin = AdminUser::create([
            'name'     => 'Admin Test',
            'email'    => 'admin-live@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);
        $this->token = $this->admin->createToken('test')->plainTextToken;
    }

    // =========================================================================
    // Helper
    // =========================================================================

    private function authHeader(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    private function makeSession(array $overrides = []): Session
    {
        // Pisahkan timestamps agar tidak di-override Eloquent
        $customCreatedAt = $overrides['created_at'] ?? null;
        $customStartedAt = $overrides['started_at'] ?? null;
        unset($overrides['created_at'], $overrides['started_at']);

        $data = array_merge([
            'kiosk_id'        => 'kiosk-live-test',
            'preset_id'       => 'preset-live-test',
            'status'          => 'PENDING',
            'session_number'  => rand(100, 9999),
            'amount_idr'      => 50000,
            'photos'          => [],
            'decoration_data' => [],
        ], $overrides);

        $session = Session::withoutTimestamps(fn () => Session::create($data));

        $rawUpdate = [];
        $toUtcDt = fn ($val) => $val instanceof UTCDateTime
            ? $val
            : new UTCDateTime((int) Carbon::parse($val)->getPreciseTimestamp(3));

        if ($customCreatedAt !== null) {
            $rawUpdate['created_at'] = $toUtcDt($customCreatedAt);
        }
        if ($customStartedAt !== null) {
            $rawUpdate['started_at'] = $toUtcDt($customStartedAt);
        }
        if (! empty($rawUpdate)) {
            Session::where('_id', $session->_id)->update($rawUpdate);
        }

        return $session->refresh();
    }

    // =========================================================================
    // A. Autentikasi & Otorisasi
    // =========================================================================

    #[Test]
    public function unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status');
        $response->assertStatus(401);
    }

    #[Test]
    public function authenticated_admin_dapat_akses_live_status(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());
        $response->assertStatus(200);
    }

    // =========================================================================
    // B. Response Structure
    // =========================================================================

    #[Test]
    public function response_memiliki_struktur_data_yang_benar(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'as_of',
                    'active_count',
                    'kiosks',
                ],
            ]);
    }

    #[Test]
    public function response_ketika_tidak_ada_sesi_aktif(): void
    {
        // DB kosong — tidak ada sesi
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 0)
            ->assertJsonPath('data.kiosks', []);
    }

    #[Test]
    public function response_berisi_sesi_pending_aktif(): void
    {
        $this->makeSession(['status' => 'PENDING', 'kiosk_id' => 'kiosk-A']);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 1);

        $kiosks = $response->json('data.kiosks');
        $this->assertCount(1, $kiosks);
        $this->assertEquals('kiosk-A', $kiosks[0]['kiosk_id']);
        $this->assertEquals('PENDING', $kiosks[0]['status']);
    }

    #[Test]
    public function response_berisi_sesi_active_capturing_decorating(): void
    {
        $this->makeSession(['status' => 'ACTIVE',     'kiosk_id' => 'kiosk-B1']);
        $this->makeSession(['status' => 'CAPTURING',  'kiosk_id' => 'kiosk-B2']);
        $this->makeSession(['status' => 'DECORATING', 'kiosk_id' => 'kiosk-B3']);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 3);
    }

    #[Test]
    public function sesi_terminal_tidak_muncul_di_live_status(): void
    {
        // Terminal states: tidak boleh muncul
        $this->makeSession(['status' => 'DONE',      'kiosk_id' => 'kiosk-done']);
        $this->makeSession(['status' => 'CANCELLED', 'kiosk_id' => 'kiosk-cancel']);
        $this->makeSession(['status' => 'EXPIRED',   'kiosk_id' => 'kiosk-expired']);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 0)
            ->assertJsonPath('data.kiosks', []);
    }

    #[Test]
    public function setiap_kiosk_memiliki_field_yang_lengkap(): void
    {
        $this->makeSession([
            'status'         => 'ACTIVE',
            'kiosk_id'       => 'kiosk-full',
            'preset_id'      => 'preset-full',
            'session_number' => 999,
            'started_at'     => now()->subMinutes(5),
        ]);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $kiosks = $response->json('data.kiosks');
        $this->assertCount(1, $kiosks);

        $k = $kiosks[0];
        $this->assertArrayHasKey('kiosk_id',         $k);
        $this->assertArrayHasKey('session_id',        $k);
        $this->assertArrayHasKey('session_number',    $k);
        $this->assertArrayHasKey('status',            $k);
        $this->assertArrayHasKey('preset_id',         $k);
        $this->assertArrayHasKey('started_at',        $k);
        $this->assertArrayHasKey('duration_seconds',  $k);
        $this->assertArrayHasKey('updated_at',        $k);
    }

    #[Test]
    public function duration_seconds_terhitung_untuk_sesi_active(): void
    {
        $this->makeSession([
            'status'     => 'ACTIVE',
            'kiosk_id'   => 'kiosk-dur',
            'started_at' => now()->subMinutes(10),
        ]);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $kiosks = $response->json('data.kiosks');
        $duration = $kiosks[0]['duration_seconds'];

        // Toleransi ±5 detik untuk variasi waktu eksekusi test
        $this->assertGreaterThanOrEqual(590, $duration, 'Durasi harus sekitar 600 detik (10 menit)');
        $this->assertLessThanOrEqual(620, $duration);
    }

    #[Test]
    public function duration_seconds_fallback_ke_created_at_jika_started_at_null(): void
    {
        // Status PENDING: belum ada started_at
        $this->makeSession([
            'status'     => 'PENDING',
            'kiosk_id'   => 'kiosk-fallback',
            'created_at' => now()->subMinutes(5),
        ]);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $kiosks = $response->json('data.kiosks');
        $duration = $kiosks[0]['duration_seconds'];

        // Toleransi ±5 detik
        $this->assertGreaterThanOrEqual(290, $duration);
        $this->assertLessThanOrEqual(310, $duration);
    }

    // =========================================================================
    // C. Filter kiosk_id
    // =========================================================================

    #[Test]
    public function filter_kiosk_id_hanya_mengembalikan_sesi_kiosk_itu(): void
    {
        $this->makeSession(['status' => 'ACTIVE', 'kiosk_id' => 'kiosk-filter-X']);
        $this->makeSession(['status' => 'ACTIVE', 'kiosk_id' => 'kiosk-filter-Y']);

        $response = $this->getJson(
            '/api/admin/sessions/live-status?kiosk_id=kiosk-filter-X',
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 1);

        $kiosks = $response->json('data.kiosks');
        $this->assertEquals('kiosk-filter-X', $kiosks[0]['kiosk_id']);
    }

    #[Test]
    public function filter_kiosk_id_yang_tidak_ada_mengembalikan_kosong(): void
    {
        $this->makeSession(['status' => 'ACTIVE', 'kiosk_id' => 'kiosk-exists']);

        $response = $this->getJson(
            '/api/admin/sessions/live-status?kiosk_id=kiosk-tidak-ada',
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 0)
            ->assertJsonPath('data.kiosks', []);
    }

    // =========================================================================
    // D. ETag / 304 Not Modified
    // =========================================================================

    #[Test]
    public function response_menyertakan_etag_header(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200);
        $this->assertNotEmpty($response->headers->get('ETag'));
    }

    #[Test]
    public function response_menyertakan_x_poll_interval_header(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200);
        $this->assertEquals('60', $response->headers->get('X-Poll-Interval'));
    }

    #[Test]
    public function permintaan_dengan_etag_yang_sama_mengembalikan_304(): void
    {
        // Ambil ETag dari response pertama
        $first = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());
        $etag  = $first->headers->get('ETag');

        $this->assertNotEmpty($etag);

        // Kirim request kedua dengan If-None-Match
        $second = $this->withHeaders(array_merge($this->authHeader(), [
            'If-None-Match' => $etag,
        ]))->getJson('/api/admin/sessions/live-status');

        $second->assertStatus(304);
    }

    #[Test]
    public function etag_berbeda_setelah_ada_perubahan_sesi(): void
    {
        // ETag pertama: tidak ada sesi
        $first = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());
        $etag1 = $first->headers->get('ETag');

        // Tambah sesi baru
        $this->makeSession(['status' => 'ACTIVE', 'kiosk_id' => 'kiosk-etag-change']);

        // ETag kedua: harus berbeda
        $second = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());
        $etag2  = $second->headers->get('ETag');

        $this->assertNotEquals($etag1, $etag2, 'ETag harus berubah setelah ada sesi baru');
    }

    #[Test]
    public function permintaan_dengan_etag_lama_mengembalikan_200_bukan_304(): void
    {
        // ETag pertama
        $first = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());
        $etag  = $first->headers->get('ETag');

        // Tambah sesi baru → konten berubah
        $this->makeSession(['status' => 'PENDING', 'kiosk_id' => 'kiosk-new-data']);

        // Request dengan ETag lama → server harus kembalikan 200 + data baru
        $second = $this->withHeaders(array_merge($this->authHeader(), [
            'If-None-Match' => $etag,
        ]))->getJson('/api/admin/sessions/live-status');

        $second->assertStatus(200)
            ->assertJsonPath('data.active_count', 1);
    }

    // =========================================================================
    // E. Data Integrity
    // =========================================================================

    #[Test]
    public function as_of_adalah_timestamp_iso8601_yang_valid(): void
    {
        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $asOf = $response->json('data.as_of');
        $this->assertNotNull($asOf);

        // Harus bisa di-parse oleh Carbon
        $parsed = Carbon::parse($asOf);
        $this->assertInstanceOf(Carbon::class, $parsed);

        // Harus dekat dengan waktu sekarang (toleransi 10 detik)
        $this->assertLessThanOrEqual(10, now()->diffInSeconds($parsed));
    }

    #[Test]
    public function session_id_adalah_string_valid(): void
    {
        $session = $this->makeSession(['status' => 'ACTIVE', 'kiosk_id' => 'kiosk-id-check']);

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $sessionId = $response->json('data.kiosks.0.session_id');
        $this->assertIsString($sessionId);
        $this->assertEquals((string) $session->_id, $sessionId);
    }

    #[Test]
    public function banyak_sesi_aktif_dari_berbagai_kiosk(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->makeSession([
                'status'   => 'ACTIVE',
                'kiosk_id' => "kiosk-multi-{$i}",
            ]);
        }

        $response = $this->getJson('/api/admin/sessions/live-status', $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.active_count', 5);

        $kiosks = $response->json('data.kiosks');
        $this->assertCount(5, $kiosks);
    }
}
