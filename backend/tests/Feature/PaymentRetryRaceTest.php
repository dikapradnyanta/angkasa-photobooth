<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureIdempotency;
use App\Models\Payment;
use App\Models\Session;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('payment')]
#[Group('race')]
class PaymentRetryRaceTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function retry_after_expired_creates_second_payment_with_partial_index(): void
    {
        config(['services.midtrans.simulate' => true]);

        $migration = require database_path('migrations/2026_10_06_130005_create_payments_indexes.php');
        $migration->up();

        $indexNames = [];
        foreach (DB::connection('mongodb')->getCollection('payments')->listIndexes() as $index) {
            $indexNames[] = $index->getName();
        }

        $this->assertContains('session_id_active_unique', $indexNames);
        $this->assertNotContains('session_id_1', $indexNames);

        $session = Session::factory()->decorating()->create([
            'amount_idr' => 50000,
            'share_token' => 'client-token-retry-race-1234567890',
        ]);

        Payment::factory()->expired()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => $session->kiosk_id,
            'amount_idr' => 50000,
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->postJson('/api/client/payments/charge', ['method' => 'QRIS'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'PENDING');

        $this->assertSame(2, Payment::forSession((string) $session->_id)->count());
    }

    #[Test]
    public function retry_replaces_pending_payment_when_local_qr_expired(): void
    {
        config(['services.midtrans.simulate' => true]);

        $session = Session::factory()->decorating()->create([
            'amount_idr' => 50000,
            'share_token' => 'client-token-stale-qr-1234567890',
        ]);
        $stalePayment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => $session->kiosk_id,
            'status' => 'PENDING',
            'expired_at' => now()->subMinute(),
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->postJson('/api/client/payments/charge', ['method' => 'QRIS'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'PENDING');

        $this->assertSame('EXPIRED', $stalePayment->fresh()->status);
        $this->assertSame(2, Payment::forSession((string) $session->_id)->count());
    }

    #[Test]
    public function locked_session_rejects_photo_save_with_423(): void
    {
        $session = Session::factory()->decorating()->create([
            'share_token' => 'client-token-locked-photos-1234567890',
            'decoration_locked' => true,
            'preset_snapshot' => ['photo_count' => 2],
        ]);

        $this->withHeaders(['X-Client-Token' => $session->share_token])
            ->patchJson('/api/client/session/photos', [
                'photos' => [
                    ['cloudinary_id' => 'photo-1', 'url' => 'https://example.test/photo-1.jpg'],
                ],
            ])
            ->assertStatus(423)
            ->assertJsonPath('error.code', 'DECORATION_LOCKED');

        $this->assertSame([], $session->fresh()->photos);
    }

    #[Test]
    public function lock_timeout_returns_conflict_json(): void
    {
        Cache::shouldReceive('lock')
            ->once()
            ->with(Mockery::type('string'), 60)
            ->andThrow(new LockTimeoutException);

        $request = Request::create('/api/client/payments/charge', 'POST', [], [], [], [
            'HTTP_IDEMPOTENCY_KEY' => 'lock-timeout-'.uniqid(),
        ]);

        $response = TestResponse::fromBaseResponse(
            (new EnsureIdempotency)->handle($request, fn () => response()->json(['ok' => true])),
        );

        $response->assertStatus(409)
            ->assertJsonPath('error.code', 'IDEMPOTENCY_IN_PROGRESS');
    }

    #[Test]
    public function request_body_key_order_does_not_change_idempotency_key(): void
    {
        config(['cache.default' => 'array']);
        Cache::store('array')->flush();

        $key = 'canonical-body-'.uniqid();
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_IDEMPOTENCY_KEY' => $key,
        ];
        $middleware = new EnsureIdempotency;

        $first = Request::create(
            '/api/client/payments/charge',
            'POST',
            [],
            [],
            [],
            $server,
            (string) json_encode(['method' => 'QRIS', 'meta' => ['a' => 1, 'b' => 2]]),
        );
        $second = Request::create(
            '/api/client/payments/charge',
            'POST',
            [],
            [],
            [],
            $server,
            (string) json_encode(['meta' => ['b' => 2, 'a' => 1], 'method' => 'QRIS']),
        );

        $firstResponse = TestResponse::fromBaseResponse(
            $middleware->handle($first, fn () => response()->json(['data' => ['created' => true]], 201)),
        );
        $secondResponse = TestResponse::fromBaseResponse(
            $middleware->handle($second, fn () => response()->json(['data' => ['created' => false]], 201)),
        );

        $firstResponse->assertCreated();
        $secondResponse->assertCreated()
            ->assertHeader('X-Idempotent-Replayed', 'true')
            ->assertJsonPath('data.created', true);
    }
}
