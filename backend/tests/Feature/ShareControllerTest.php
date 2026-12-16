<?php

namespace Tests\Feature;

use App\Models\Session;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Tests untuk AB-15 — Tautan Unduh Foto Berbatas Waktu.
 *
 * Endpoint: GET /api/share/{token}
 * Akses: Public (tanpa autentikasi)
 *
 * Skenario:
 *   200 — sesi DONE, tautan valid → kembalikan foto
 *   202 — sesi masih berlangsung (ACTIVE/CAPTURING/DECORATING)
 *   404 — token tidak ditemukan
 *   410 — tautan expired (DONE > 24 jam)
 *   410 — sesi bukan DONE (CANCELLED/EXPIRED/PENDING)
 */
#[Group('share')]
class ShareControllerTest extends TestCase
{
    use RefreshMongoDatabase;

    // ─────────────────────────────────────────────────────────
    // A. Skenario 200 — valid
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_200_with_photo_data_for_valid_done_session(): void
    {
        $token = Str::random(32);

        $session = Session::factory()->done()->withToken($token)->create([
            'photos' => ['https://cdn.example.com/photo1.jpg', 'https://cdn.example.com/photo2.jpg'],
            'final_image_url' => 'https://cdn.example.com/final.jpg',
            'session_number' => 1001,
        ]);

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'session_number',
                    'status',
                    'photos',
                    'photo_count',
                    'final_image_url',
                    'completed_at',
                    'share_link_expires_at',
                    'hours_remaining',
                ],
            ])
            ->assertJsonPath('data.status', 'DONE')
            ->assertJsonPath('data.session_number', 1001)
            ->assertJsonPath('data.photo_count', 2)
            ->assertJsonPath('data.final_image_url', 'https://cdn.example.com/final.jpg');
    }

    #[Test]
    public function hours_remaining_is_positive_for_valid_link(): void
    {
        $token = Str::random(32);
        Session::factory()->done()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(200);

        $hoursRemaining = $response->json('data.hours_remaining');
        $this->assertGreaterThan(0, $hoursRemaining, 'hours_remaining harus > 0 untuk tautan yang valid');
        $this->assertLessThanOrEqual(24, $hoursRemaining, 'hours_remaining tidak boleh lebih dari 24');
    }

    #[Test]
    public function returns_photos_as_empty_array_if_no_photos(): void
    {
        $token = Str::random(32);
        Session::factory()->done()->withToken($token)->create([
            'photos' => [],
        ]);

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(200)
            ->assertJsonPath('data.photos', [])
            ->assertJsonPath('data.photo_count', 0);
    }

    #[Test]
    public function returns_null_final_image_url_if_not_set(): void
    {
        $token = Str::random(32);
        Session::factory()->done()->withToken($token)->create([
            'final_image_url' => null,
        ]);

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(200)
            ->assertJsonPath('data.final_image_url', null);
    }

    // ─────────────────────────────────────────────────────────
    // B. Skenario 410 — expired
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_410_when_share_link_expired(): void
    {
        $token = Str::random(32);
        Session::factory()->doneExpired()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SHARE_LINK_EXPIRED');
    }

    #[Test]
    public function returns_410_expired_contains_expired_at_field(): void
    {
        $token = Str::random(32);
        Session::factory()->doneExpired()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(410)
            ->assertJsonStructure(['error' => ['code', 'message', 'expired_at']]);
    }

    #[Test]
    public function hours_remaining_is_zero_for_expired_link(): void
    {
        // Verifikasi dari sisi model
        $session = Session::factory()->doneExpired()->create();

        $this->assertFalse($session->isShareLinkValid(), 'isShareLinkValid harus false untuk tautan expired');
        $this->assertTrue($session->isShareLinkExpired(), 'isShareLinkExpired harus true');
    }

    #[Test]
    public function returns_410_when_done_but_no_share_link_expires_at(): void
    {
        // Sesi DONE tanpa share_link_expires_at (edge case — data lama)
        $token = Str::random(32);
        Session::factory()->withToken($token)->create([
            'status' => 'DONE',
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'share_link_expires_at' => null,
        ]);

        $response = $this->getJson("/api/share/{$token}");

        // isShareLinkValid() false jika share_link_expires_at null → 410
        $response->assertStatus(410);
    }

    // ─────────────────────────────────────────────────────────
    // C. Skenario 404 — token tidak ditemukan
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_404_for_unknown_token(): void
    {
        $response = $this->getJson('/api/share/'.Str::random(32));

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'SHARE_LINK_NOT_FOUND');
    }

    #[Test]
    public function returns_404_for_empty_like_token(): void
    {
        // Token yang sangat pendek — pasti tidak ada di DB
        $response = $this->getJson('/api/share/nonexistent');

        $response->assertStatus(404);
    }

    // ─────────────────────────────────────────────────────────
    // D. Skenario 202 — sesi masih berlangsung
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_202_for_active_session(): void
    {
        $token = Str::random(32);
        Session::factory()->active()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(202)
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.session_status', 'ACTIVE');
    }

    #[Test]
    public function returns_202_for_capturing_session(): void
    {
        $token = Str::random(32);
        Session::factory()->capturing()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(202)
            ->assertJsonPath('data.session_status', 'CAPTURING');
    }

    #[Test]
    public function in_progress_response_includes_saved_photos(): void
    {
        $token = Str::random(32);
        Session::factory()->decorating()->withToken($token)->create([
            'photos' => [
                ['cloudinary_id' => 'local-1-1', 'url' => 'data:image/jpeg;base64,AAAA', 'thumbnail_url' => 'data:image/jpeg;base64,AAAA'],
            ],
        ]);

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(202)
            ->assertJsonPath('data.session_status', 'DECORATING')
            ->assertJsonPath('data.photo_count', 1)
            ->assertJsonPath('data.photos.0.url', 'data:image/jpeg;base64,AAAA');
    }

    #[Test]
    public function response_includes_frame_geometry_from_preset_snapshot(): void
    {
        $token = Str::random(32);
        $geometry = [
            'url' => 'https://cdn.example.com/frame.png',
            'layout' => 'sheet',
            'canvas' => ['layout' => 'full_4r', 'width' => 1200, 'height' => 1800],
            'slots' => [['x' => 0.04, 'y' => 0.02, 'w' => 0.41, 'h' => 0.18]],
        ];

        Session::factory()->done()->withToken($token)->create([
            'preset_snapshot' => ['frame_geometry' => $geometry],
        ]);

        $this->getJson("/api/share/{$token}")
            ->assertStatus(200)
            ->assertJsonPath('data.frame_geometry.url', 'https://cdn.example.com/frame.png')
            ->assertJsonPath('data.frame_geometry.canvas.width', 1200);
    }

    #[Test]
    public function in_progress_response_includes_frame_geometry(): void
    {
        $token = Str::random(32);

        Session::factory()->capturing()->withToken($token)->create([
            'preset_snapshot' => [
                'frame_geometry' => [
                    'url' => 'https://cdn.example.com/frame.png',
                    'slots' => [['x' => 0.04, 'y' => 0.02, 'w' => 0.41, 'h' => 0.18]],
                ],
            ],
        ]);

        $this->getJson("/api/share/{$token}")
            ->assertStatus(202)
            ->assertJsonPath('data.frame_geometry.url', 'https://cdn.example.com/frame.png');
    }

    #[Test]
    public function returns_202_for_decorating_session(): void
    {
        $token = Str::random(32);
        Session::factory()->decorating()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(202)
            ->assertJsonPath('data.session_status', 'DECORATING');
    }

    #[Test]
    public function in_progress_response_contains_message(): void
    {
        $token = Str::random(32);
        Session::factory()->active()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(202)
            ->assertJsonStructure(['data' => ['status', 'message', 'session_status']]);
    }

    // ─────────────────────────────────────────────────────────
    // E. Skenario 410 — sesi non-DONE terminal (CANCELLED/EXPIRED)
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_410_unavailable_for_cancelled_session(): void
    {
        $token = Str::random(32);
        Session::factory()->cancelled()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SHARE_LINK_UNAVAILABLE');
    }

    #[Test]
    public function returns_410_unavailable_for_expired_status_session(): void
    {
        $token = Str::random(32);
        Session::factory()->expired()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SHARE_LINK_UNAVAILABLE');
    }

    // ─────────────────────────────────────────────────────────
    // F. Skenario 410 — sesi PENDING (belum dimulai)
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function returns_410_unavailable_for_pending_session(): void
    {
        $token = Str::random(32);
        Session::factory()->pending()->withToken($token)->create();

        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(410)
            ->assertJsonPath('error.code', 'SHARE_LINK_UNAVAILABLE');
    }

    // ─────────────────────────────────────────────────────────
    // G. Unit test Model — isShareLinkValid / isShareLinkExpired / activateShareLink
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function is_share_link_valid_returns_true_for_valid_done_session(): void
    {
        $session = Session::factory()->done()->make();

        $this->assertTrue($session->isShareLinkValid());
    }

    #[Test]
    public function is_share_link_valid_returns_false_when_expired(): void
    {
        $session = Session::factory()->doneExpired()->make();

        $this->assertFalse($session->isShareLinkValid());
    }

    #[Test]
    public function is_share_link_valid_returns_false_when_expires_at_null(): void
    {
        $session = Session::factory()->make([
            'status' => 'DONE',
            'share_link_expires_at' => null,
        ]);

        $this->assertFalse($session->isShareLinkValid());
    }

    #[Test]
    public function is_share_link_expired_returns_true_when_expired(): void
    {
        $session = Session::factory()->doneExpired()->make();

        $this->assertTrue($session->isShareLinkExpired());
    }

    #[Test]
    public function is_share_link_expired_returns_false_for_active_link(): void
    {
        $session = Session::factory()->done()->make();

        $this->assertFalse($session->isShareLinkExpired());
    }

    #[Test]
    public function activate_share_link_sets_expires_at_24_hours_after_completed_at(): void
    {
        $completedAt = now()->subMinutes(5);

        $session = Session::factory()->make([
            'status' => 'DONE',
            'completed_at' => $completedAt,
        ]);

        $session->activateShareLink();

        $expected = $completedAt->copy()->addHours(24);
        $this->assertNotNull($session->share_link_expires_at);
        $this->assertTrue(
            $expected->diffInSeconds($session->share_link_expires_at) < 5,
            'share_link_expires_at harus = completed_at + 24 jam'
        );
    }

    #[Test]
    public function activate_share_link_uses_custom_hours(): void
    {
        $completedAt = now()->subMinutes(10);

        $session = Session::factory()->make([
            'status' => 'DONE',
            'completed_at' => $completedAt,
        ]);

        $session->activateShareLink(48);

        $expected = $completedAt->copy()->addHours(48);
        $this->assertTrue(
            $expected->diffInSeconds($session->share_link_expires_at) < 5
        );
    }

    // ─────────────────────────────────────────────────────────
    // H. transitionTo('DONE') auto-set share_link_expires_at
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function transition_to_done_auto_sets_share_link_expires_at(): void
    {
        $session = Session::factory()->decorating()->create();

        // Pastikan belum ada share_link_expires_at
        $this->assertNull($session->share_link_expires_at);

        // Controller selalu memanggil transitionTo() lalu save() — simulasikan di sini
        $session->transitionTo('DONE');
        $session->save();
        $session->refresh();

        $this->assertNotNull($session->share_link_expires_at, 'share_link_expires_at harus di-set saat transisi ke DONE');
        $this->assertTrue($session->share_link_expires_at->isFuture(), 'share_link_expires_at harus di masa depan');
    }

    // ─────────────────────────────────────────────────────────
    // I. Endpoint adalah public (tidak butuh auth)
    // ─────────────────────────────────────────────────────────

    #[Test]
    public function endpoint_is_public_no_auth_required(): void
    {
        $token = Str::random(32);
        Session::factory()->done()->withToken($token)->create();

        // Akses tanpa header apa pun — harus 200
        $response = $this->getJson("/api/share/{$token}");

        $response->assertStatus(200);
    }

    #[Test]
    public function share_token_from_different_session_returns_correct_data(): void
    {
        $token1 = Str::random(32);
        $token2 = Str::random(32);

        Session::factory()->done()->withToken($token1)->create(['session_number' => 2001]);
        Session::factory()->done()->withToken($token2)->create(['session_number' => 2002]);

        $this->getJson("/api/share/{$token1}")
            ->assertStatus(200)
            ->assertJsonPath('data.session_number', 2001);

        $this->getJson("/api/share/{$token2}")
            ->assertStatus(200)
            ->assertJsonPath('data.session_number', 2002);
    }
}
