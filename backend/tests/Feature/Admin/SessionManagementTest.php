<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Test Suite: API Sesi & State Machine Validasi — AB-13
 *
 * Skenario:
 * A. Buat Sesi (POST /api/admin/sessions)
 *    - Berhasil dengan kiosk & preset valid
 *    - Tolak kiosk tidak ditemukan (404)
 *    - Tolak preset tidak aktif (404)
 *    - Tolak kiosk yang sedang sibuk (409)
 *    - Auto-generate session_number & share_token
 *    - Snapshot harga dari preset
 * B. List Sesi (GET /api/admin/sessions)
 *    - Paginated, filter status/kiosk_id/preset_id/tanggal
 * C. Detail Sesi (GET /api/admin/sessions/{id})
 *    - 200 dengan data preset & kiosk, 404
 * D. Ubah Status — State Machine (PATCH /api/admin/sessions/{id}/status)
 *    - Transisi valid: PENDING→ACTIVE, ACTIVE→CAPTURING, dll.
 *    - Tolak transisi ilegal (422 INVALID_TRANSITION)
 *    - Tolak transisi ke status yang sama (422 SAME_STATUS)
 *    - Timestamp otomatis: started_at saat ACTIVE, completed_at saat DONE
 *    - Response berisi allowed_next
 * D2. Override Harga (PATCH /api/admin/sessions/{id}/price)
 *    - Ubah amount_idr, tolak sesi terminal/sesi sudah dibayar, validasi nominal
 * E. Cancel Sesi (DELETE /api/admin/sessions/{id})
 *    - Cancel sesi PENDING/ACTIVE → CANCELLED
 *    - Tolak cancel sesi terminal (422)
 *    - 404 sesi tidak ada
 * F. State Machine Unit Test (model canTransitionTo)
 * G. Otorisasi — semua endpoint butuh admin auth (401)
 */
#[Group('session')]
#[Group('state-machine')]
class SessionManagementTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    private Kiosk $kiosk;

    private Preset $preset;

    // =========================================================================
    // A. BUAT SESI
    // =========================================================================

    #[Test]
    public function store_creates_session_with_valid_kiosk_and_preset(): void
    {
        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'session_number', 'share_token', 'status',
                    'amount_idr', 'kiosk_id', 'preset_id',
                    'photo_count', 'is_terminal', 'is_accessible', 'allowed_next',
                    'preset', 'kiosk',
                ],
                'message',
            ]);

        $this->assertEquals('PENDING', $response->json('data.status'));
        $this->assertEquals($this->preset->price_idr, $response->json('data.amount_idr'));
        $this->assertNotEmpty($response->json('data.share_token'));
        $this->assertNotEmpty($response->json('data.session_number'));
    }

    #[Test]
    public function store_generates_unique_share_token(): void
    {
        $r1 = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);
        $r1->assertCreated();

        // Ubah sesi pertama ke terminal via DB langsung agar kiosk bisa buat sesi baru
        $token1 = $r1->json('data.share_token');
        $session1 = Session::where('share_token', $token1)->first();
        $session1->status = 'CANCELLED';
        $session1->save();

        $r2 = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);
        $r2->assertCreated();

        $this->assertNotEquals(
            $r1->json('data.share_token'),
            $r2->json('data.share_token')
        );
    }

    #[Test]
    public function store_snapshots_price_from_preset(): void
    {
        $preset = Preset::factory()->create(['price_idr' => 75000]);

        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $preset->_id,
        ]);

        $response->assertCreated();
        $this->assertEquals(75000, $response->json('data.amount_idr'));

        // Ubah harga preset — sesi tidak boleh terpengaruh
        $token = $response->json('data.share_token');
        $session = Session::where('share_token', $token)->first();

        $preset->price_idr = 99999;
        $preset->save();

        $this->assertEquals(75000, $session->fresh()->amount_idr);
    }

    #[Test]
    public function store_snapshots_preset_configuration(): void
    {
        $frame = Asset::factory()->create([
            'admin_user_id' => (string) $this->admin->_id,
            'type' => 'FRAME',
            'meta' => [
                'canvas' => [
                    'layout' => 'strip_2x6',
                    'orientation' => 'portrait',
                    'width' => 600,
                    'height' => 1800,
                    'duplicate' => true,
                    'mirror' => false,
                    'frame_layer' => 'foreground',
                ],
                'slots' => [[
                    'x' => 0.1,
                    'y' => 0.1,
                    'w' => 0.8,
                    'h' => 0.7,
                    'anchor' => 'top-left',
                    'rotation' => 0,
                    'shape' => 'rect',
                    'fit' => 'cover',
                    'focal_point' => ['x' => 0.5, 'y' => 0.35],
                    'background' => 'transparent',
                ]],
            ],
        ]);
        $presetSticker = Asset::factory()->create([
            'admin_user_id' => (string) $this->admin->_id,
            'type' => 'STICKER',
            'name' => 'Stiker Preset',
        ]);
        $preset = Preset::factory()->create([
            'photo_count' => 3,
            'duration_sec' => 45,
            'layout' => [
                'columns' => 2,
                'active_frame_ids' => [(string) $frame->_id],
                'active_sticker_ids' => [(string) $presetSticker->_id],
            ],
        ]);

        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $preset->_id,
        ])->assertCreated();

        $response->assertJsonPath('data.preset_snapshot.photo_count', 3)
            ->assertJsonPath('data.preset_snapshot.duration_sec', 45)
            ->assertJsonPath('data.preset_snapshot.layout.active_frame_ids.0', (string) $frame->_id)
            ->assertJsonPath('data.preset_snapshot.frame_geometry.canvas.layout', 'strip_2x6')
            ->assertJsonPath('data.preset_snapshot.frame_geometry.canvas.frame_layer', 'foreground')
            ->assertJsonPath('data.preset_snapshot.frame_geometry.slots.0.anchor', 'top-left')
            ->assertJsonPath('data.preset_snapshot.frame_geometry.slots.0.x', 0.1)
            ->assertJsonPath('data.preset_snapshot.stickers.0.id', (string) $presetSticker->_id)
            ->assertJsonPath('data.preset_snapshot.stickers.0.name', 'Stiker Preset');

        $this->assertCount(1, $response->json('data.preset_snapshot.frame_geometry.slots'));
        $this->assertCount(1, $response->json('data.preset_snapshot.stickers'));

        $token = $response->json('data.share_token');
        $session = Session::where('share_token', $token)->first();

        $preset->photo_count = 9;
        $preset->layout = ['columns' => 1];
        $preset->save();

        $snapshot = $session->fresh()->preset_snapshot;
        $this->assertSame(3, $snapshot['photo_count']);
        $this->assertSame('strip_2x6', $snapshot['frame_geometry']['canvas']['layout']);
        $this->assertSame('foreground', $snapshot['frame_geometry']['canvas']['frame_layer']);
        $this->assertSame('top-left', $snapshot['frame_geometry']['slots'][0]['anchor']);
        $this->assertCount(1, $snapshot['frame_geometry']['slots']);
    }

    #[Test]
    public function preset_snapshot_exposes_all_frames_and_honors_selected_frame(): void
    {
        $first = Asset::factory()->ofType('FRAME')->create([
            'admin_user_id' => (string) $this->admin->_id,
            'name' => 'Frame Satu',
        ]);
        $second = Asset::factory()->ofType('FRAME')->create([
            'admin_user_id' => (string) $this->admin->_id,
            'name' => 'Frame Dua',
        ]);

        $preset = Preset::factory()->create([
            'photo_count' => 4,
            'layout' => ['active_frame_ids' => [(string) $first->_id, (string) $second->_id]],
        ]);

        $snapshot = Session::presetSnapshot($preset, (string) $this->admin->_id, (string) $second->_id);

        $this->assertCount(2, $snapshot['frame_options']);
        $this->assertSame((string) $first->_id, $snapshot['frame_options'][0]['asset_id']);
        $this->assertSame((string) $second->_id, $snapshot['selected_frame_id']);
        $this->assertSame((string) $second->_id, $snapshot['frame_geometry']['asset_id']);
    }

    #[Test]
    public function booth_store_rejects_frame_with_different_photo_count(): void
    {
        $this->bindAdminToKiosk();

        $threePose = Asset::factory()->ofType('FRAME')->create([
            'admin_user_id' => (string) $this->admin->_id,
            'meta' => ['slots' => Asset::defaultFrameSlots(3, 'strip_2x6')],
        ]);
        $fourPose = Asset::factory()->ofType('FRAME')->create([
            'admin_user_id' => (string) $this->admin->_id,
            'meta' => ['slots' => Asset::defaultFrameSlots(4, 'strip_2x6')],
        ]);
        $preset = Preset::factory()->create([
            'is_active' => true,
            'photo_count' => 3,
            'layout' => ['active_frame_ids' => [(string) $threePose->_id, (string) $fourPose->_id]],
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $preset->_id,
            'frame_id' => (string) $fourPose->_id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'FRAME_NOT_IN_PRESET');
    }

    #[Test]
    public function store_returns_404_when_kiosk_not_found(): void
    {
        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => 'non-existent-kiosk',
            'preset_id' => (string) $this->preset->_id,
        ]);

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'KIOSK_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function store_returns_404_when_preset_not_found(): void
    {
        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => 'non-existent-preset',
        ]);

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'PRESET_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function store_returns_404_when_preset_is_inactive(): void
    {
        $inactivePreset = Preset::factory()->inactive()->create();

        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $inactivePreset->_id,
        ]);

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'PRESET_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function store_returns_409_when_kiosk_has_active_session(): void
    {
        // Buat sesi aktif di kiosk ini
        Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);

        $response->assertStatus(409)
            ->assertJson([
                'error' => ['code' => 'KIOSK_BUSY'],
            ]);
    }

    #[Test]
    public function store_allows_new_session_when_previous_is_terminal(): void
    {
        // Sesi DONE = terminal, kiosk boleh buat sesi baru
        Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $response = $this->postJson('/api/admin/sessions', [
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);

        $response->assertCreated();
    }

    #[Test]
    public function booth_release_rejects_session_without_handoff(): void
    {
        $this->bindAdminToKiosk();

        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', [
            'invoice_ref' => 'INV-20261124-00001',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'HANDOFF_REQUIRED');
    }

    #[Test]
    public function booth_release_rejects_unpaid_or_mismatched_invoice(): void
    {
        $this->bindAdminToKiosk();

        $session = Session::factory()->active()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'handoff_used_at' => now(),
        ]);

        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'invoice_ref' => 'INV-20261124-00001',
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', [
            'invoice_ref' => 'INV-20261124-00001',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'INVOICE_NOT_VALID');

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', [
            'invoice_ref' => 'INV-20261124-99999',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'INVOICE_NOT_VALID');
    }

    #[Test]
    public function booth_release_frees_kiosk_while_old_decoration_continues(): void
    {
        $this->bindAdminToKiosk();

        $session = Session::factory()->decorating()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'handoff_used_at' => now(),
        ]);

        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'invoice_ref' => 'INV-20261124-00001',
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', [
            'invoice_ref' => 'INV-20261124-00001',
        ])
            ->assertOk()
            ->assertJsonPath('data.session_id', (string) $session->_id);

        $session->refresh();
        $this->assertNotNull($session->booth_released_at);
        $this->assertSame('DECORATING', $session->status);

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $this->preset->_id,
        ])->assertCreated();
    }

    #[Test]
    public function paid_done_session_still_waits_for_invoice_release(): void
    {
        $this->bindAdminToKiosk();

        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'handoff_used_at' => now(),
            'booth_release_pending_at' => now(),
        ]);

        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
            'invoice_ref' => 'INV-20261124-00002',
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $this->preset->_id,
        ])->assertStatus(409)->assertJsonPath('error.code', 'KIOSK_BUSY');

        $this->postJson('/api/booth/sessions/'.$session->_id.'/release', [
            'invoice_ref' => 'INV-20261124-00002',
        ])->assertOk();

        $this->postJson('/api/booth/sessions', [
            'preset_id' => (string) $this->preset->_id,
        ])->assertCreated();
    }

    #[Test]
    public function store_requires_kiosk_id_and_preset_id(): void
    {
        $response = $this->postJson('/api/admin/sessions', []);

        $response->assertUnprocessable();
    }

    // =========================================================================
    // B. LIST SESI
    // =========================================================================

    #[Test]
    public function index_returns_paginated_sessions(): void
    {
        Session::factory()->count(5)->create();

        $response = $this->getJson('/api/admin/sessions?per_page=2');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);

        $this->assertCount(2, $response->json('data'));
        $this->assertEquals(5, $response->json('meta.total'));
    }

    #[Test]
    public function index_filters_by_status(): void
    {
        Session::factory()->active()->create();
        Session::factory()->create(['status' => 'DONE']);
        Session::factory()->create(['status' => 'PENDING']);

        $response = $this->getJson('/api/admin/sessions?status=ACTIVE');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 1]]);

        $this->assertEquals('ACTIVE', $response->json('data.0.status'));
    }

    #[Test]
    public function index_filters_by_kiosk_id(): void
    {
        $kiosk2 = Kiosk::factory()->create();

        Session::factory()->create(['kiosk_id' => (string) $this->kiosk->_id]);
        Session::factory()->create(['kiosk_id' => (string) $this->kiosk->_id]);
        Session::factory()->create(['kiosk_id' => (string) $kiosk2->_id]);

        $response = $this->getJson('/api/admin/sessions?kiosk_id='.$this->kiosk->_id);

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 2]]);
    }

    #[Test]
    public function index_returns_empty_when_no_sessions(): void
    {
        $response = $this->getJson('/api/admin/sessions');

        $response->assertOk()
            ->assertJson(['meta' => ['total' => 0]]);
    }

    // =========================================================================
    // C. DETAIL SESI
    // =========================================================================

    #[Test]
    public function show_returns_session_with_preset_and_kiosk(): void
    {
        $session = Session::factory()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'preset_id' => (string) $this->preset->_id,
        ]);

        $response = $this->getJson("/api/admin/sessions/{$session->_id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'status', 'amount_idr',
                    'photo_count', 'is_terminal', 'is_accessible', 'allowed_next',
                    'preset' => ['id', 'name', 'price_idr'],
                    'kiosk' => ['id', 'name', 'location', 'status'],
                ],
            ]);

        $this->assertEquals((string) $this->preset->_id, $response->json('data.preset.id'));
        $this->assertEquals((string) $this->kiosk->_id, $response->json('data.kiosk.id'));
    }

    #[Test]
    public function show_returns_404_when_not_found(): void
    {
        $response = $this->getJson('/api/admin/sessions/non-existent-id');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_FOUND'],
            ]);
    }

    // =========================================================================
    // D. UBAH STATUS — STATE MACHINE
    // =========================================================================

    #[Test]
    public function update_status_pending_to_active(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'ACTIVE',
        ]);

        $response->assertOk()
            ->assertJson([
                'data' => ['status' => 'ACTIVE'],
                'message' => "Status sesi berhasil diubah ke 'ACTIVE'.",
            ]);

        $this->assertEquals('ACTIVE', Session::find($session->_id)->status);
    }

    #[Test]
    public function update_status_active_sets_started_at(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $this->patchJson("/api/admin/sessions/{$session->_id}/status", ['status' => 'ACTIVE']);

        $updated = Session::find($session->_id);
        $this->assertNotNull($updated->started_at);
    }

    #[Test]
    public function update_status_active_to_capturing(): void
    {
        $session = Session::factory()->active()->create();

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'CAPTURING',
        ]);

        $response->assertOk()
            ->assertJson(['data' => ['status' => 'CAPTURING']]);
    }

    #[Test]
    public function update_status_capturing_to_decorating(): void
    {
        $session = Session::factory()->create(['status' => 'CAPTURING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'DECORATING',
        ]);

        $response->assertOk()
            ->assertJson(['data' => ['status' => 'DECORATING']]);
    }

    #[Test]
    public function update_status_decorating_to_done(): void
    {
        $session = Session::factory()->create(['status' => 'DECORATING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'DONE',
        ]);

        $response->assertOk()
            ->assertJson(['data' => ['status' => 'DONE']]);
    }

    #[Test]
    public function update_status_done_sets_completed_at(): void
    {
        $session = Session::factory()->create(['status' => 'DECORATING']);

        $this->patchJson("/api/admin/sessions/{$session->_id}/status", ['status' => 'DONE']);

        $updated = Session::find($session->_id);
        $this->assertNotNull($updated->completed_at);
    }

    #[Test]
    public function update_status_returns_allowed_next_transitions(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'ACTIVE',
        ]);

        $response->assertOk();
        $allowedNext = $response->json('data.allowed_next');
        $this->assertContains('CAPTURING', $allowedNext);
        $this->assertContains('CANCELLED', $allowedNext);
    }

    #[Test]
    public function update_status_rejects_illegal_transition_pending_to_done(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'DONE',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'error' => [
                    'code' => 'INVALID_TRANSITION',
                    'current_status' => 'PENDING',
                ],
            ]);

        // Status tidak berubah
        $this->assertEquals('PENDING', Session::find($session->_id)->status);
    }

    #[Test]
    public function update_status_rejects_illegal_transition_active_to_decorating(): void
    {
        $session = Session::factory()->active()->create();

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'DECORATING',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'INVALID_TRANSITION'],
            ]);
    }

    #[Test]
    public function update_status_rejects_transition_from_terminal_done(): void
    {
        $session = Session::factory()->done()->create();

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'ACTIVE',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'INVALID_TRANSITION'],
            ]);
    }

    #[Test]
    public function update_status_rejects_same_status(): void
    {
        $session = Session::factory()->active()->create();

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'ACTIVE',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'SAME_STATUS'],
            ]);
    }

    #[Test]
    public function update_status_returns_404_when_not_found(): void
    {
        $response = $this->patchJson('/api/admin/sessions/non-existent-id/status', [
            'status' => 'ACTIVE',
        ]);

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function update_status_rejects_invalid_status_value(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/status", [
            'status' => 'INVALID_STATUS',
        ]);

        $response->assertUnprocessable();
    }

    // =========================================================================
    // D1. CETAK ULANG
    // =========================================================================

    #[Test]
    public function print_retry_returns_404_when_session_not_found(): void
    {
        $response = $this->postJson('/api/admin/sessions/non-existent-id/print-retry');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_FOUND'],
            ]);
    }

    #[Test]
    public function print_retry_returns_422_when_status_not_done(): void
    {
        $session = Session::factory()->create(['status' => 'ACTIVE']);

        $response = $this->postJson("/api/admin/sessions/{$session->_id}/print-retry");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_PRINTABLE'],
            ]);
    }

    #[Test]
    public function print_retry_increments_count_for_done_session_and_writes_audit_log(): void
    {
        $session = Session::factory()->done()->create();

        $response = $this->postJson("/api/admin/sessions/{$session->_id}/print-retry");

        $response->assertOk()
            ->assertJson([
                'data' => ['print_retry_count' => 1],
                'message' => 'Cetak ulang tercatat.',
            ]);

        $this->assertEquals(1, $session->fresh()->print_retry_count);

        $auditLog = AuditLog::forAction('session.print_retry')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('Session', $auditLog->resource_type);
        $this->assertSame((string) $session->_id, $auditLog->resource_id);
        $this->assertSame(['print_retry_count' => 0], $auditLog->changes['before']);
        $this->assertSame(['print_retry_count' => 1], $auditLog->changes['after']);
    }

    // =========================================================================
    // D2. OVERRIDE HARGA
    // =========================================================================

    #[Test]
    public function update_price_overrides_session_amount(): void
    {
        $session = Session::factory()->create(['amount_idr' => 35000]);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/price", [
            'amount_idr' => 50000,
        ]);

        $response->assertOk()
            ->assertJson([
                'data' => ['amount_idr' => 50000],
                'message' => 'Harga sesi berhasil diubah.',
            ]);

        $this->assertEquals(50000, Session::find($session->_id)->amount_idr);
    }

    #[Test]
    public function update_price_rejects_terminal_session(): void
    {
        $session = Session::factory()->done()->create();

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/price", [
            'amount_idr' => 50000,
        ]);

        $response->assertUnprocessable()
            ->assertJson(['error' => ['code' => 'ALREADY_TERMINAL']]);
    }

    #[Test]
    public function update_price_rejects_session_with_payment(): void
    {
        $session = Session::factory()->create();
        Payment::factory()->create(['session_id' => (string) $session->_id]);

        $response = $this->patchJson("/api/admin/sessions/{$session->_id}/price", [
            'amount_idr' => 50000,
        ]);

        $response->assertStatus(409)
            ->assertJson(['error' => ['code' => 'PAYMENT_EXISTS']]);
    }

    #[Test]
    public function update_price_returns_404_when_not_found(): void
    {
        $response = $this->patchJson('/api/admin/sessions/non-existent-id/price', [
            'amount_idr' => 50000,
        ]);

        $response->assertNotFound()
            ->assertJson(['error' => ['code' => 'SESSION_NOT_FOUND']]);
    }

    #[Test]
    public function update_price_validates_amount(): void
    {
        $session = Session::factory()->create();

        $this->patchJson("/api/admin/sessions/{$session->_id}/price", [
            'amount_idr' => -1,
        ])->assertUnprocessable();
    }

    // =========================================================================
    // D3. KUNCI DEKORASI
    // =========================================================================

    #[Test]
    public function admin_can_set_and_clear_decoration_lock(): void
    {
        $session = Session::factory()->decorating()->create();

        $this->patchJson("/api/admin/sessions/{$session->_id}/decoration-lock", ['locked' => true])
            ->assertOk()
            ->assertJsonPath('data.decoration_locked', true);

        $this->assertTrue($session->fresh()->decoration_locked);

        $this->patchJson("/api/admin/sessions/{$session->_id}/decoration-lock", ['locked' => false])
            ->assertOk()
            ->assertJsonPath('data.decoration_locked', false);

        $this->assertFalse($session->fresh()->decoration_locked);

        $auditLog = AuditLog::forAction('session.decoration_lock')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('Session', $auditLog->resource_type);
        $this->assertSame((string) $session->_id, $auditLog->resource_id);
    }

    // =========================================================================
    // E. CANCEL SESI (DELETE)
    // =========================================================================

    #[Test]
    public function destroy_cancels_pending_session(): void
    {
        $session = Session::factory()->create(['status' => 'PENDING']);

        $response = $this->deleteJson("/api/admin/sessions/{$session->_id}");

        $response->assertOk()
            ->assertJson([
                'data' => ['status' => 'CANCELLED'],
                'message' => 'Sesi berhasil dibatalkan.',
            ]);

        $this->assertEquals('CANCELLED', Session::find($session->_id)->status);
    }

    #[Test]
    public function destroy_cancels_active_session(): void
    {
        $session = Session::factory()->active()->create();

        $response = $this->deleteJson("/api/admin/sessions/{$session->_id}");

        $response->assertOk()
            ->assertJson(['data' => ['status' => 'CANCELLED']]);

        $this->assertNotNull(Session::find($session->_id)->booth_released_at);
    }

    #[Test]
    public function destroy_returns_422_when_session_already_done(): void
    {
        $session = Session::factory()->done()->create();

        $response = $this->deleteJson("/api/admin/sessions/{$session->_id}");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'ALREADY_TERMINAL'],
            ]);
    }

    #[Test]
    public function destroy_returns_422_when_session_already_cancelled(): void
    {
        $session = Session::factory()->cancelled()->create();

        $response = $this->deleteJson("/api/admin/sessions/{$session->_id}");

        $response->assertUnprocessable()
            ->assertJson([
                'error' => ['code' => 'ALREADY_TERMINAL'],
            ]);
    }

    #[Test]
    public function destroy_returns_404_when_not_found(): void
    {
        $response = $this->deleteJson('/api/admin/sessions/non-existent-id');

        $response->assertNotFound()
            ->assertJson([
                'error' => ['code' => 'SESSION_NOT_FOUND'],
            ]);
    }

    // =========================================================================
    // E2. FORCE RELEASE — PEMULIHAN DEADLOCK KIOSK
    // =========================================================================

    #[Test]
    public function force_release_releases_booth_and_records_audit(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
        ]);
        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $reason = 'Handoff tidak jadi di-scan pengunjung';

        $this->postJson("/api/admin/sessions/{$session->_id}/force-release", [
            'reason' => $reason,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Bilik berhasil dilepas secara paksa.');

        $this->assertNotNull($session->fresh()->booth_released_at);

        $auditLog = AuditLog::forAction('session.force_release')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('Session', $auditLog->resource_type);
        $this->assertSame((string) $session->_id, $auditLog->resource_id);
        $this->assertNull($auditLog->changes['before']['booth_released_at']);
        $this->assertNotNull($auditLog->changes['after']['booth_released_at']);
        $this->assertSame($reason, $auditLog->changes['after']['force_release_reason']);
    }

    #[Test]
    public function force_release_returns_422_without_paid_payment(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
        ]);
        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $this->postJson("/api/admin/sessions/{$session->_id}/force-release", [
            'reason' => 'Perlu dibersihkan',
        ])
            ->assertUnprocessable()
            ->assertJson([
                'error' => [
                    'code' => 'PAYMENT_NOT_PAID',
                    'message' => 'Pembayaran untuk sesi ini belum lunas.',
                ],
            ]);

        $this->assertNull($session->fresh()->booth_released_at);
    }

    #[Test]
    public function force_release_returns_422_when_release_is_not_pending(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => null,
        ]);
        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $this->postJson("/api/admin/sessions/{$session->_id}/force-release", [
            'reason' => 'Tidak ada penanda rilis',
        ])
            ->assertUnprocessable()
            ->assertJson([
                'error' => [
                    'code' => 'RELEASE_NOT_PENDING',
                    'message' => 'Sesi tidak menunggu pelepasan bilik.',
                ],
            ]);

        $this->assertNull($session->fresh()->booth_released_at);
    }

    #[Test]
    public function force_release_returns_403_for_another_kiosk(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
        ]);
        Payment::factory()->paid()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $this->kiosk->_id,
        ]);

        $otherKiosk = Kiosk::factory()->create();
        Sanctum::actingAs(AdminUser::factory()->create([
            'kiosk_id' => (string) $otherKiosk->_id,
        ]));

        $this->postJson("/api/admin/sessions/{$session->_id}/force-release", [
            'reason' => 'Coba kiosk lain',
        ])
            ->assertForbidden()
            ->assertJson([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Akses ke kiosk lain tidak diizinkan.',
                ],
            ]);

        $this->assertNull($session->fresh()->booth_released_at);
    }

    #[Test]
    public function force_release_is_idempotent_when_booth_already_released(): void
    {
        $session = Session::factory()->done()->create([
            'kiosk_id' => (string) $this->kiosk->_id,
            'booth_release_pending_at' => now(),
            'booth_released_at' => now()->subMinute(),
        ]);

        $this->postJson("/api/admin/sessions/{$session->_id}/force-release", [
            'reason' => 'Retry setelah rilis sebelumnya',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Bilik sudah dilepas untuk sesi ini.');

        $this->assertNotNull($session->fresh()->booth_released_at);
        $this->assertNull(AuditLog::forAction('session.force_release')->first());
    }

    // =========================================================================
    // F. STATE MACHINE — MODEL UNIT TEST
    // =========================================================================

    #[Test]
    public function can_transition_to_validates_all_allowed_paths(): void
    {
        // PENDING boleh ke ACTIVE, CANCELLED, EXPIRED
        $s = Session::factory()->make(['status' => 'PENDING']);
        $this->assertTrue($s->canTransitionTo('ACTIVE'));
        $this->assertTrue($s->canTransitionTo('CANCELLED'));
        $this->assertTrue($s->canTransitionTo('EXPIRED'));
        $this->assertFalse($s->canTransitionTo('DONE'));
        $this->assertFalse($s->canTransitionTo('DECORATING'));

        // ACTIVE boleh ke CAPTURING, CANCELLED, EXPIRED
        $s->status = 'ACTIVE';
        $this->assertTrue($s->canTransitionTo('CAPTURING'));
        $this->assertTrue($s->canTransitionTo('CANCELLED'));
        $this->assertFalse($s->canTransitionTo('DONE'));
        $this->assertFalse($s->canTransitionTo('DECORATING'));

        // CAPTURING boleh ke DECORATING, CANCELLED
        $s->status = 'CAPTURING';
        $this->assertTrue($s->canTransitionTo('DECORATING'));
        $this->assertTrue($s->canTransitionTo('CANCELLED'));
        $this->assertFalse($s->canTransitionTo('DONE'));
        $this->assertFalse($s->canTransitionTo('ACTIVE'));

        // DECORATING boleh ke DONE, CANCELLED
        $s->status = 'DECORATING';
        $this->assertTrue($s->canTransitionTo('DONE'));
        $this->assertTrue($s->canTransitionTo('CANCELLED'));
        $this->assertFalse($s->canTransitionTo('CAPTURING'));

        // Terminal — tidak boleh ke mana-mana
        foreach (['DONE', 'EXPIRED', 'CANCELLED'] as $terminal) {
            $s->status = $terminal;
            $this->assertFalse($s->canTransitionTo('ACTIVE'));
            $this->assertFalse($s->canTransitionTo('PENDING'));
        }
    }

    #[Test]
    public function is_terminal_returns_true_for_terminal_states(): void
    {
        $done = Session::factory()->make(['status' => 'DONE']);
        $expired = Session::factory()->make(['status' => 'EXPIRED']);
        $cancelled = Session::factory()->make(['status' => 'CANCELLED']);
        $active = Session::factory()->make(['status' => 'ACTIVE']);
        $pending = Session::factory()->make(['status' => 'PENDING']);

        $this->assertTrue($done->isTerminal());
        $this->assertTrue($expired->isTerminal());
        $this->assertTrue($cancelled->isTerminal());
        $this->assertFalse($active->isTerminal());
        $this->assertFalse($pending->isTerminal());
    }

    #[Test]
    public function is_accessible_returns_true_only_for_active_capturing_decorating(): void
    {
        $accessible = ['ACTIVE', 'CAPTURING', 'DECORATING'];
        $not = ['PENDING', 'DONE', 'EXPIRED', 'CANCELLED'];

        foreach ($accessible as $status) {
            $s = Session::factory()->make(['status' => $status]);
            $this->assertTrue($s->isAccessible(), "Expected {$status} to be accessible");
        }

        foreach ($not as $status) {
            $s = Session::factory()->make(['status' => $status]);
            $this->assertFalse($s->isAccessible(), "Expected {$status} to NOT be accessible");
        }
    }

    // =========================================================================
    // G. OTORISASI — SEMUA BUTUH ADMIN AUTH
    // =========================================================================

    #[Test]
    public function all_session_endpoints_require_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $endpoints = [
            ['POST', '/api/admin/sessions'],
            ['GET', '/api/admin/sessions'],
            ['GET', '/api/admin/sessions/some-id'],
            ['PATCH', '/api/admin/sessions/some-id/status'],
            ['PATCH', '/api/admin/sessions/some-id/price'],
            ['POST', '/api/admin/sessions/some-id/print-retry'],
            ['DELETE', '/api/admin/sessions/some-id'],
        ];

        foreach ($endpoints as [$method, $url]) {
            $response = $this->json($method, $url, [], ['Accept' => 'application/json']);
            $this->assertEquals(401, $response->status(), "Expected 401 for {$method} {$url}");
        }
    }

    // =========================================================================
    // SETUP & HELPERS
    // =========================================================================

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();

        $this->admin = AdminUser::factory()->create();
        $this->kiosk = Kiosk::factory()->create();
        $this->preset = Preset::factory()->create(['price_idr' => 35000]);

        Sanctum::actingAs($this->admin);
    }

    private function bindAdminToKiosk(): void
    {
        $this->admin->update(['kiosk_id' => (string) $this->kiosk->_id]);
    }
}
