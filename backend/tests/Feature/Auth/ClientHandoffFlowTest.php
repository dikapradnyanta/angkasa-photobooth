<?php

namespace Tests\Feature\Auth;

use App\Contracts\StorageInterface;
use App\Models\AdminUser;
use App\Models\Asset;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('handoff')]
#[Group('payment')]
class ClientHandoffFlowTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function handoff_code_can_only_be_exchanged_once_and_returns_scoped_token(): void
    {
        $admin = AdminUser::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk();

        $create = $this->withToken($login->json('data.token'))
            ->postJson('/api/admin/auth/handoff', [
                'audience' => 'booth',
                'state' => 'state-abc',
            ])->assertCreated();

        $payload = [
            'code' => $create->json('data.code'),
            'state' => 'state-abc',
            'audience' => 'booth',
        ];

        $exchange = $this->withHeaders(['Origin' => config('app.booth_url')])
            ->postJson('/api/auth/handoff/exchange', $payload)
            ->assertOk()
            ->assertJsonPath('data.abilities.0', 'booth');

        $token = $exchange->json('data.token');

        // Jangan dihapus: tanpa reset guard, token booth tidak dipakai dan request jadi 403.
        auth()->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/booth/presets')
            ->assertOk();

        auth()->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/admin/sessions')
            ->assertStatus(403);

        auth()->forgetGuards();

        $this->withHeaders(['Origin' => config('app.booth_url')])
            ->postJson('/api/auth/handoff/exchange', $payload)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'HANDOFF_INVALID');
    }

    #[Test]
    public function wrong_state_does_not_burn_handoff_code(): void
    {
        $code = $this->createHandoffCode('state-right');

        $this->withHeaders(['Origin' => config('app.booth_url')])
            ->postJson('/api/auth/handoff/exchange', [
                'code' => $code,
                'state' => 'state-wrong',
                'audience' => 'booth',
            ])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'HANDOFF_STATE_MISMATCH');

        $this->withHeaders(['Origin' => config('app.booth_url')])
            ->postJson('/api/auth/handoff/exchange', [
                'code' => $code,
                'state' => 'state-right',
                'audience' => 'booth',
            ])
            ->assertOk()
            ->assertJsonPath('data.abilities.0', 'booth');
    }

    #[Test]
    public function handoff_exchange_requires_exact_allowed_origin(): void
    {
        $code = $this->createHandoffCode('state-origin');
        $payload = [
            'code' => $code,
            'state' => 'state-origin',
            'audience' => 'booth',
        ];

        $this->postJson('/api/auth/handoff/exchange', $payload)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'HANDOFF_ORIGIN_INVALID');

        $this->withHeaders(['Origin' => 'https://evil.example'])
            ->postJson('/api/auth/handoff/exchange', $payload)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'HANDOFF_ORIGIN_INVALID');

        // Kode tidak hangus karena Origin ditolak.
        $this->withHeaders(['Origin' => config('app.booth_url').'/'])
            ->postJson('/api/auth/handoff/exchange', $payload)
            ->assertOk()
            ->assertJsonPath('data.abilities.0', 'booth');
    }

    private function createHandoffCode(string $state): string
    {
        $admin = AdminUser::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk();

        return $this->withToken($login->json('data.token'))
            ->postJson('/api/admin/auth/handoff', [
                'audience' => 'booth',
                'state' => $state,
            ])
            ->assertCreated()
            ->json('data.code');
    }

    #[Test]
    public function booth_presets_resolve_frame_layout_from_active_frame(): void
    {
        $admin = AdminUser::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk();

        $handoff = $this->withToken($login->json('data.token'))
            ->postJson('/api/admin/auth/handoff', [
                'audience' => 'booth',
                'state' => 'state-frame-layout',
            ])->assertCreated();

        $exchange = $this->withHeaders(['Origin' => config('app.booth_url')])
            ->postJson('/api/auth/handoff/exchange', [
                'code' => $handoff->json('data.code'),
                'state' => 'state-frame-layout',
                'audience' => 'booth',
            ])->assertOk();

        $frame = Asset::factory()->ofType('FRAME')->create([
            'admin_user_id' => (string) $admin->_id,
            'layout' => 'sheet',
        ]);

        Preset::factory()->create([
            'is_active' => true,
            'layout' => ['active_frame_ids' => [(string) $frame->_id]],
        ]);

        Preset::factory()->create([
            'is_active' => true,
            'layout' => [],
        ]);

        // Jangan dihapus: tanpa reset guard, token booth tidak dipakai dan request jadi 403.
        auth()->forgetGuards();

        $response = $this->withToken($exchange->json('data.token'))
            ->getJson('/api/booth/presets')
            ->assertOk();

        $layouts = array_column($response->json('data'), 'frame_layout');

        $this->assertContains('sheet', $layouts);
        $this->assertContains('single', $layouts);
    }

    #[Test]
    public function repeated_charge_keeps_both_qr_urls_from_stored_midtrans_payload(): void
    {
        config(['services.midtrans.simulate' => true]);

        $session = Session::factory()->decorating()->create([
            'amount_idr' => 50000,
            'share_token' => 'client-token-qr-url-123456',
        ]);

        Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => $session->kiosk_id,
            'status' => 'PENDING',
            'midtrans_payload' => [
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/TXN-QR/qr-code'],
                    ['name' => 'generate-qr-code-v2', 'url' => 'https://api.sandbox.midtrans.com/v4/qris/TXN-QR/qr-code'],
                ],
            ],
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->postJson('/api/client/payments/charge', ['method' => 'QRIS'])
            ->assertOk()
            ->assertJsonPath('data.qr_url', 'https://api.sandbox.midtrans.com/v2/qris/TXN-QR/qr-code')
            ->assertJsonPath('data.qr_url_v2', 'https://api.sandbox.midtrans.com/v4/qris/TXN-QR/qr-code');
    }

    #[Test]
    public function client_can_charge_and_settle_payment_via_webhook_with_share_token(): void
    {
        config([
            'services.midtrans.simulate' => true,
            'services.midtrans.signature_key' => 'Mid-server-test-signature',
        ]);

        $session = Session::factory()->decorating()->create([
            'amount_idr' => 50000,
            'share_token' => 'client-token-1234567890abcdef',
        ]);

        $headers = ['X-Client-Token' => $session->share_token];

        $charge = $this->withHeaders($headers)
            ->postJson('/api/client/payments/charge', ['method' => 'QRIS'])
            ->assertCreated()
            ->assertJsonPath('data.amount_idr', 50000)
            ->assertJsonPath('data.is_paid', false);

        $this->assertNotNull($charge->json('data.invoice_ref'));

        $orderId = $charge->json('data.order_id');
        $grossAmount = '50000';
        $signature = hash('sha512', $orderId.'200'.$grossAmount.config('services.midtrans.signature_key'));

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => $grossAmount,
                'transaction_id' => 'TXN-CLIENT-WEBHOOK',
            ], 200),
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ])->assertOk();

        $this->withHeaders($headers)
            ->getJson('/api/client/payments/status')
            ->assertOk()
            ->assertJsonPath('data.is_paid', true)
            ->assertJsonPath('data.session_status', 'DONE');

        $this->withHeaders($headers)
            ->getJson('/api/client/session/invoice')
            ->assertOk()
            ->assertJsonPath('data.is_paid', true);

        $this->assertDatabaseHas('payments', [
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
        ]);

        $session->refresh();
        $this->assertSame('DONE', $session->status);
        $this->assertNotNull($session->share_link_expires_at);
    }

    #[Test]
    public function polling_status_settles_payment_when_webhook_is_missing(): void
    {
        config(['services.midtrans.simulate' => false]);

        Http::fake([
            '*/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'TXN-POLL-001',
            ], 200),
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $session = Session::factory()->decorating()->create([
            'amount_idr' => 50000,
            'share_token' => 'client-token-poll-1234567890',
        ]);
        $headers = ['X-Client-Token' => $session->share_token];

        $this->withHeaders($headers)
            ->postJson('/api/client/payments/charge', ['method' => 'QRIS'])
            ->assertCreated()
            ->assertJsonPath('data.is_paid', false);

        $this->withHeaders($headers)
            ->getJson('/api/client/payments/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'PAID')
            ->assertJsonPath('data.is_paid', true)
            ->assertJsonPath('data.session_status', 'DONE');

        $this->assertDatabaseHas('payments', [
            'session_id' => (string) $session->_id,
            'status' => 'PAID',
        ]);
        $this->assertSame('DONE', $session->fresh()->status);
    }

    #[Test]
    public function paid_session_keeps_status_readable_but_blocks_decoration_writes(): void
    {
        config([
            'services.midtrans.simulate' => true,
            'services.midtrans.signature_key' => 'Mid-server-test-signature',
        ]);

        $session = Session::factory()->decorating()->create(['amount_idr' => 50000]);
        $headers = ['X-Client-Token' => $session->share_token];

        $charge = $this->withHeaders($headers)
            ->postJson('/api/client/payments/charge')
            ->assertCreated();

        $orderId = $charge->json('data.order_id');
        $grossAmount = '50000';
        $signature = hash('sha512', $orderId.'200'.$grossAmount.config('services.midtrans.signature_key'));

        Http::fake([
            '*/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => $grossAmount,
                'transaction_id' => 'TXN-CLIENT-WEBHOOK',
            ], 200),
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ])->assertOk();

        $this->assertSame('DONE', $session->fresh()->status);

        $this->withHeaders($headers)
            ->getJson('/api/client/payments/status')
            ->assertOk()
            ->assertJsonPath('data.is_paid', true);

        $this->withHeaders($headers)
            ->patchJson('/api/client/session/decoration', [
                'decoration_data' => ['sticker' => 'new'],
            ])
            ->assertStatus(410)
            ->assertJsonPath('error.code', 'SESSION_ENDED');

        $this->assertSame([], $session->fresh()->decoration_data);
    }

    #[Test]
    public function client_session_can_store_photos_and_decoration(): void
    {
        $session = Session::factory()->active()->create([
            'share_token' => 'client-token-decor-1234567890',
        ]);

        $headers = ['X-Client-Token' => $session->share_token];

        $this->withHeaders($headers)
            ->patchJson('/api/client/session/photos', [
                'photos' => [[
                    'cloudinary_id' => 'session-photo-1',
                    'url' => 'https://res.cloudinary.com/demo/image/upload/session-photo-1.jpg',
                ]],
                'themeId' => 'T01',
                'frameColor' => '#ffffff',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Foto berhasil disimpan ke sesi.');

        $this->withHeaders($headers)
            ->patchJson('/api/client/session/decoration', [
                'decoration_data' => ['stickers' => ['✨']],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Dekorasi berhasil disimpan.');

        $session->refresh();
        $this->assertSame('DECORATING', $session->status);
        $this->assertCount(1, $session->photos);
        $this->assertSame(['stickers' => ['✨']], $session->decoration_data);
    }

    #[Test]
    public function client_cannot_update_decoration_when_session_is_locked(): void
    {
        $session = Session::factory()->decorating()->create([
            'decoration_data' => ['sticker' => 'old'],
            'decoration_locked' => true,
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/decoration', [
                'decoration_data' => ['sticker' => 'new'],
            ])
            ->assertStatus(423)
            ->assertJson([
                'error' => [
                    'code' => 'DECORATION_LOCKED',
                    'message' => 'Dekorasi sudah dikunci. Minta admin untuk membuka kembali.',
                ],
            ]);

        $session->refresh();
        $this->assertSame(['sticker' => 'old'], $session->decoration_data);
    }

    #[Test]
    public function client_decoration_update_strips_embedded_photo_payload(): void
    {
        $session = Session::factory()->decorating()->create([
            'share_token' => 'client-token-decoration-photo-strip',
            'decoration_data' => [
                'sticker' => 'lama',
                'photos' => ['data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ=='],
            ],
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->getJson('/api/client/session/decoration')
            ->assertOk()
            ->assertJsonPath('data.decoration_data.sticker', 'lama')
            ->assertJsonMissingPath('data.decoration_data.photos');

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/decoration', [
                'decoration_data' => [
                    'decor_elements' => [],
                    'photos' => ['data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ=='],
                ],
            ])
            ->assertOk();

        $session->refresh();
        $this->assertArrayNotHasKey('photos', $session->decoration_data);
        $this->assertStringNotContainsString('data:image', json_encode($session->decoration_data));
    }

    #[Test]
    public function client_can_lock_decoration(): void
    {
        $session = Session::factory()->decorating()->create();

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->postJson('/api/client/session/decoration/lock')
            ->assertOk()
            ->assertJsonPath('data.decoration_locked', true);

        $this->assertTrue($session->fresh()->decoration_locked);
    }

    #[Test]
    public function client_session_uploads_data_url_photos_to_cloudinary_from_kiosk(): void
    {
        $session = Session::factory()->active()->create([
            'share_token' => 'client-token-data-url-123456',
        ]);

        $dataUrl = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ==';
        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('upload')
            ->once()
            ->with(
                Mockery::type(UploadedFile::class),
                Mockery::on(fn (array $options): bool => ($options['folder'] ?? null) === 'angkasabooth/sessions/'.$session->_id),
            )
            ->andReturn([
                'public_id' => 'angkasabooth/sessions/'.$session->_id.'/pose-1',
                'url' => 'https://res.cloudinary.com/demo/image/upload/pose-1.jpg',
                'secure_url' => 'https://res.cloudinary.com/demo/image/upload/pose-1.jpg',
                'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/pose-1-thumb.jpg',
            ]);
        $this->app->instance(StorageInterface::class, $storage);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => [$dataUrl],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Foto berhasil disimpan ke sesi.');

        $session->refresh();
        $this->assertCount(1, $session->photos);
        $this->assertSame('angkasabooth/sessions/'.$session->_id.'/pose-1', $session->photos[0]['cloudinary_id']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/pose-1.jpg', $session->photos[0]['url']);
        $this->assertStringNotContainsString('data:image', json_encode($session->photos));
    }

    #[Test]
    public function client_session_uploads_multiple_data_url_photos_in_parallel(): void
    {
        $session = Session::factory()->active()->create([
            'share_token' => 'client-token-parallel-123456',
            'preset_snapshot' => ['photo_count' => 4, 'layout' => []],
        ]);

        $dataUrl = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ==';
        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('uploadMany')
            ->once()
            ->with(
                Mockery::on(fn (array $files): bool => count($files) === 2
                    && array_keys($files) === [0, 1]
                    && collect($files)->every(fn ($file): bool => $file instanceof UploadedFile)),
                Mockery::on(fn (array $options): bool => ($options['folder'] ?? null) === 'angkasabooth/sessions/'.$session->_id),
            )
            ->andReturn([
                0 => [
                    'public_id' => 'angkasabooth/sessions/'.$session->_id.'/pose-1',
                    'url' => 'https://res.cloudinary.com/demo/image/upload/pose-1.jpg',
                    'secure_url' => 'https://res.cloudinary.com/demo/image/upload/pose-1.jpg',
                ],
                1 => [
                    'public_id' => 'angkasabooth/sessions/'.$session->_id.'/pose-2',
                    'url' => 'https://res.cloudinary.com/demo/image/upload/pose-2.jpg',
                    'secure_url' => 'https://res.cloudinary.com/demo/image/upload/pose-2.jpg',
                ],
            ]);
        $this->app->instance(StorageInterface::class, $storage);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => [$dataUrl, $dataUrl],
            ])
            ->assertOk();

        $session->refresh();
        $this->assertCount(2, $session->photos);
        $this->assertSame('angkasabooth/sessions/'.$session->_id.'/pose-1', $session->photos[0]['cloudinary_id']);
        $this->assertSame('angkasabooth/sessions/'.$session->_id.'/pose-2', $session->photos[1]['cloudinary_id']);
        $this->assertStringNotContainsString('data:image', json_encode($session->photos));
    }

    #[Test]
    public function client_session_does_not_store_photos_when_cloudinary_upload_fails(): void
    {
        $session = Session::factory()->active()->create([
            'share_token' => 'client-token-upload-fail-1234',
        ]);

        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('upload')->once()->andThrow(new \RuntimeException('Cloudinary down'));
        $this->app->instance(StorageInterface::class, $storage);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => ['data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ=='],
            ])
            ->assertStatus(502)
            ->assertJsonPath('error.code', 'PHOTO_UPLOAD_FAILED');

        $this->assertSame([], $session->fresh()->photos);
    }

    #[Test]
    public function client_session_rejects_photos_exceeding_preset_snapshot(): void
    {
        $session = Session::factory()->active()->create([
            'preset_snapshot' => ['photo_count' => 1, 'layout' => []],
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => [
                    ['cloudinary_id' => 'photo-1', 'url' => 'https://example.com/1.jpg'],
                    ['cloudinary_id' => 'photo-2', 'url' => 'https://example.com/2.jpg'],
                ],
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function client_session_rejects_duplicate_cloudinary_ids(): void
    {
        $session = Session::factory()->active()->create([
            'preset_snapshot' => ['photo_count' => 4, 'layout' => []],
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => [
                    ['cloudinary_id' => 'photo-same', 'url' => 'https://example.com/1.jpg'],
                    ['cloudinary_id' => 'photo-same', 'url' => 'https://example.com/2.jpg'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'DUPLICATE_PHOTO');
    }

    #[Test]
    public function qr_handoff_token_can_be_exchanged_once_for_client_token(): void
    {
        $session = Session::factory()->active()->create([
            'handoff_token' => 'handoff-token-1234567890abcdef',
            'handoff_expires_at' => now()->addMinutes(5),
        ]);

        $this->postJson('/api/client/handoff/exchange', [
            'handoff_token' => 'handoff-token-1234567890abcdef',
        ])
            ->assertOk()
            ->assertJsonPath('data.client_token', $session->share_token);

        $this->assertNotNull($session->fresh()->booth_released_at);

        $this->postJson('/api/client/handoff/exchange', [
            'handoff_token' => 'handoff-token-1234567890abcdef',
        ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'HANDOFF_INVALID');
    }

    #[Test]
    public function expired_handoff_token_is_rejected(): void
    {
        Session::factory()->active()->create([
            'handoff_token' => 'handoff-expired-1234567890',
            'handoff_expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/client/handoff/exchange', [
            'handoff_token' => 'handoff-expired-1234567890',
        ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'HANDOFF_INVALID');
    }
}
