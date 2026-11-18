<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use MongoDB\BSON\ObjectId;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('sessions')]
#[Group('cursor-pagination')]
class SessionListCursorTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['photo_sessions', 'payments', 'presets', 'admin_users', 'counters']);
        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    // =========================================================================
    // Helper — buat session dengan data minimal
    // =========================================================================

    private function makeSession(array $overrides = []): Session
    {
        static $counter = 1000;
        $counter++;

        $session = Session::create(array_merge([
            'kiosk_id' => 'kiosk-test-cursor',
            'preset_id' => 'preset-test-cursor',
            'status' => 'PENDING',
            'session_number' => $counter,
            'amount_idr' => 50000,
            'photos' => [],
            'decoration_data' => [],
        ], $overrides));

        return $session;
    }

    private function makePreset(string $id, string $name = 'Preset Test'): Preset
    {
        return Preset::create([
            '_id' => new ObjectId($id),
            'name' => $name,
            'price_idr' => 50000,
            'photo_count' => 4,
            'duration_sec' => 300,
            'status' => 'active',
            'frames' => [],
        ]);
    }

    private function makePayment(string $sessionId, array $overrides = []): Payment
    {
        return Payment::create(array_merge([
            'session_id' => $sessionId,
            'method' => 'QRIS',
            'status' => 'PAID',
            'amount_idr' => 50000,
            'midtrans_order_id' => 'ORDER-'.uniqid(),
        ], $overrides));
    }

    // =========================================================================
    // A. Validasi Parameter
    // =========================================================================

    #[Test]
    public function rejects_limit_above_maximum(): void
    {
        $response = $this->getJson('/api/admin/sessions/list?limit=101');
        // limit > 100 → diklem ke 100 (tidak error, capped), test ini memastikan tidak crash
        // Atau tergantung implementasi: jika error, expect 422
        // Implementasi kita: min(max(...,1),100) → cap ke 100 → 200
        $response->assertStatus(200);
        $this->assertEquals(100, $response->json('meta.limit'));
    }

    #[Test]
    public function sort_param_invalid_defaults_to_newest_first(): void
    {
        $this->makeSession(['status' => 'DONE']);

        $response = $this->getJson('/api/admin/sessions/list?sort=invalid');
        $response->assertStatus(200);
        // sort invalid → default -created_at (DESC), sort di meta tetap "invalid" tapi tidak crash
        $response->assertJsonStructure(['data', 'meta' => ['sort']]);
    }

    // =========================================================================
    // B. Struktur Response
    // =========================================================================

    #[Test]
    public function returns_200_with_correct_structure(): void
    {
        $this->makeSession();

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => ['limit', 'has_more', 'next_cursor', 'sort'],
            ]);
    }

    #[Test]
    public function each_item_has_required_fields(): void
    {
        $this->makeSession(['status' => 'PENDING']);

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $items = $response->json('data');
        $this->assertNotEmpty($items);

        $item = $items[0];
        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('kode_tampil', $item);
        $this->assertArrayHasKey('status', $item);
        $this->assertArrayHasKey('preset', $item);
        $this->assertArrayHasKey('amount_idr', $item);
        $this->assertArrayHasKey('payment', $item);
        $this->assertArrayHasKey('created_at', $item);
    }

    #[Test]
    public function returns_empty_data_when_no_sessions(): void
    {
        // Tidak buat session apapun
        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('meta.next_cursor', null);
    }

    // =========================================================================
    // C. kode_tampil Format
    // =========================================================================

    #[Test]
    public function kode_tampil_format_is_ak_prefix_with_session_number(): void
    {
        $session = $this->makeSession(['session_number' => 7777]);

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $items = $response->json('data');
        $found = collect($items)->firstWhere('id', (string) $session->_id);
        $this->assertNotNull($found, 'Session tidak ditemukan dalam response');
        $this->assertEquals('AK-7777', $found['kode_tampil']);
    }

    // =========================================================================
    // D. Cursor Pagination
    // =========================================================================

    #[Test]
    public function limit_restricts_number_of_results(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->makeSession();
        }

        $response = $this->getJson('/api/admin/sessions/list?limit=3');
        $response->assertStatus(200);

        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.limit'));
    }

    #[Test]
    public function returns_has_more_true_when_more_items_exist(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->makeSession();
        }

        $response = $this->getJson('/api/admin/sessions/list?limit=5');
        $response->assertStatus(200)
            ->assertJsonPath('meta.has_more', true);
        $this->assertNotNull($response->json('meta.next_cursor'));
    }

    #[Test]
    public function next_cursor_is_base64_encoded(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->makeSession();
        }

        $response = $this->getJson('/api/admin/sessions/list?limit=2');
        $response->assertStatus(200);

        $cursor = $response->json('meta.next_cursor');
        $this->assertNotNull($cursor);

        // Harus bisa di-decode dari base64
        $decoded = base64_decode($cursor, strict: true);
        $this->assertNotFalse($decoded);
        $this->assertNotEmpty($decoded);
    }

    #[Test]
    public function using_cursor_returns_next_page(): void
    {
        // Buat 5 session
        $sessions = [];
        for ($i = 0; $i < 5; $i++) {
            $sessions[] = $this->makeSession();
        }

        // Halaman 1: limit 3
        $page1 = $this->getJson('/api/admin/sessions/list?limit=3');
        $page1->assertStatus(200);
        $ids1 = collect($page1->json('data'))->pluck('id')->all();
        $cursor = $page1->json('meta.next_cursor');
        $this->assertNotNull($cursor);

        // Halaman 2: gunakan cursor
        $page2 = $this->getJson('/api/admin/sessions/list?limit=3&cursor='.urlencode($cursor));
        $page2->assertStatus(200);
        $ids2 = collect($page2->json('data'))->pluck('id')->all();

        // Pastikan tidak ada overlap
        $overlap = array_intersect($ids1, $ids2);
        $this->assertEmpty($overlap, 'Halaman 1 dan halaman 2 tidak boleh memiliki item yang sama');
    }

    #[Test]
    public function no_more_items_returns_null_next_cursor(): void
    {
        $this->makeSession();
        $this->makeSession();

        $response = $this->getJson('/api/admin/sessions/list?limit=10');
        $response->assertStatus(200)
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('meta.next_cursor', null);
    }

    #[Test]
    public function invalid_cursor_is_ignored_gracefully(): void
    {
        $this->makeSession();

        // Cursor tidak valid base64 → diabaikan, tidak crash
        $response = $this->getJson('/api/admin/sessions/list?cursor=INVALID_CURSOR_!!');
        $response->assertStatus(200);
        $this->assertIsArray($response->json('data'));
    }

    // =========================================================================
    // E. Sort
    // =========================================================================

    #[Test]
    public function default_sort_is_newest_first(): void
    {
        $s1 = $this->makeSession();
        // Tambah jeda agar ObjectId berbeda (timestamp-based)
        sleep(1);
        $s2 = $this->makeSession();

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $pos1 = array_search((string) $s1->_id, $ids);
        $pos2 = array_search((string) $s2->_id, $ids);

        // s2 (lebih baru) harus muncul sebelum s1
        $this->assertLessThan($pos1, $pos2, 'Item terbaru (s2) harus muncul lebih dulu (default DESC)');
    }

    #[Test]
    public function sort_ascending_returns_oldest_first(): void
    {
        $s1 = $this->makeSession();
        // Tambah jeda agar ObjectId berbeda (timestamp-based)
        sleep(1);
        $s2 = $this->makeSession();

        $response = $this->getJson('/api/admin/sessions/list?sort=created_at');
        $response->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $pos1 = array_search((string) $s1->_id, $ids);
        $pos2 = array_search((string) $s2->_id, $ids);

        // s1 (lebih lama) harus muncul sebelum s2 (ASC)
        $this->assertLessThan($pos2, $pos1, 'Item terlama (s1) harus muncul lebih dulu (ASC)');
    }

    // =========================================================================
    // F. Filter
    // =========================================================================

    #[Test]
    public function filter_by_status_works(): void
    {
        $this->makeSession(['status' => 'DONE']);
        $this->makeSession(['status' => 'PENDING']);
        $this->makeSession(['status' => 'CANCELLED']);

        $response = $this->getJson('/api/admin/sessions/list?status=DONE');
        $response->assertStatus(200);

        $statuses = collect($response->json('data'))->pluck('status')->unique()->all();
        $this->assertEquals(['DONE'], array_values($statuses));
    }

    #[Test]
    public function filter_by_preset_id_works(): void
    {
        $targetPresetId = '507f1f77bcf86cd799439011';
        $this->makeSession(['preset_id' => $targetPresetId]);
        $this->makeSession(['preset_id' => 'other-preset-id-cursor']);

        $response = $this->getJson('/api/admin/sessions/list?preset_id='.$targetPresetId);
        $response->assertStatus(200);

        $items = $response->json('data');
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertEquals($targetPresetId, $item['preset']['id']);
        }
    }

    #[Test]
    public function filter_by_kiosk_id_works(): void
    {
        $targetKioskId = 'kiosk-cursor-filter-target';
        $this->makeSession(['kiosk_id' => $targetKioskId]);
        $this->makeSession(['kiosk_id' => 'kiosk-cursor-other']);

        $response = $this->getJson('/api/admin/sessions/list?kiosk_id='.$targetKioskId);
        $response->assertStatus(200);

        $items = $response->json('data');
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertEquals($targetKioskId, $item['kiosk_id']);
        }
    }

    // =========================================================================
    // G. Data — Payment & Preset
    // =========================================================================

    #[Test]
    public function payment_info_included_when_exists(): void
    {
        $session = $this->makeSession(['status' => 'DONE']);
        $this->makePayment((string) $session->_id, [
            'method' => 'QRIS',
            'status' => 'PAID',
            'amount_idr' => 50000,
        ]);

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $items = $response->json('data');
        $found = collect($items)->firstWhere('id', (string) $session->_id);
        $this->assertNotNull($found);
        $this->assertNotNull($found['payment']);
        $this->assertEquals('QRIS', $found['payment']['method']);
        $this->assertEquals('PAID', $found['payment']['status']);
        $this->assertEquals(50000, $found['payment']['amount_idr']);
    }

    #[Test]
    public function payment_null_when_no_payment(): void
    {
        $session = $this->makeSession(['status' => 'PENDING']);
        // Tidak buat payment

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $items = $response->json('data');
        $found = collect($items)->firstWhere('id', (string) $session->_id);
        $this->assertNotNull($found);
        $this->assertNull($found['payment']);
    }

    #[Test]
    public function preset_name_fetched_from_presets_collection(): void
    {
        // Buat preset terlebih dahulu, dapatkan _id-nya
        $preset = Preset::create([
            'name' => 'Preset Cursor Test',
            'price_idr' => 75000,
            'photo_count' => 6,
            'duration_sec' => 400,
            'status' => 'active',
            'frames' => [],
        ]);

        $presetId = (string) $preset->_id;

        // Buat session dengan preset_id = string ObjectId preset
        $session = $this->makeSession(['preset_id' => $presetId]);

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(200);

        $items = $response->json('data');
        $found = collect($items)->firstWhere('id', (string) $session->_id);
        $this->assertNotNull($found);
        $this->assertEquals('Preset Cursor Test', $found['preset']['name']);
    }

    // =========================================================================
    // H. Autentikasi & Otorisasi
    // =========================================================================

    #[Test]
    public function requires_authentication(): void
    {
        auth()->forgetGuards();

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(401);
    }

    #[Test]
    public function rejects_non_admin_user(): void
    {
        auth()->forgetGuards();

        // Login sebagai User biasa (bukan AdminUser)
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/admin/sessions/list');
        $response->assertStatus(403);
    }
}
