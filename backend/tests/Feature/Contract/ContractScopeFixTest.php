<?php

namespace Tests\Feature\Contract;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Session;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('contract')]
class ContractScopeFixTest extends TestCase
{
    use RefreshMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    #[Test]
    public function booth_token_cannot_call_v1_endpoints(): void
    {
        $admin = AdminUser::factory()->create();
        $token = $admin->createToken('booth-handoff', ['booth'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'INSUFFICIENT_ABILITY');
    }

    #[Test]
    public function foreign_kiosk_cannot_sync_or_read_session_photos(): void
    {
        $ownKiosk = Kiosk::factory()->create();
        $foreignKiosk = Kiosk::factory()->create();
        $admin = AdminUser::factory()->create(['kiosk_id' => (string) $ownKiosk->_id]);
        $session = Session::factory()->create(['kiosk_id' => (string) $foreignKiosk->_id]);
        $cacheKey = 'session:'.$session->_id;

        Cache::put($cacheKey, ['photos' => [['url' => 'https://example.com/secret.jpg']]], now()->addHour());

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/session/'.$session->_id, [
            'photos' => [[
                'cloudinary_id' => 'foreign-photo',
                'url' => 'https://example.com/foreign.jpg',
            ]],
        ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->assertSame('https://example.com/secret.jpg', Cache::get($cacheKey)['photos'][0]['url']);

        $this->getJson('/api/v1/session/'.$session->_id)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }
}
