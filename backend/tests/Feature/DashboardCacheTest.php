<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('dashboard')]
#[Group('cache')]
class DashboardCacheTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->admin = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    #[Test]
    public function adds_etag_and_cache_headers_to_dashboard_response(): void
    {
        $response = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');

        $response->assertOk()
            ->assertHeader('X-Dashboard-Cache', 'MISS');

        $vary = (string) $response->headers->get('Vary');
        $this->assertStringContainsString('Authorization', $vary);

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertNotEmpty($response->headers->get('ETag'));
    }

    #[Test]
    #[TestWith(['/api/admin/dashboard/summary?date=2099-01-01'])]
    #[TestWith(['/api/admin/dashboard/trend?granularity=daily'])]
    #[TestWith(['/api/admin/dashboard/top-presets?period=month'])]
    public function adds_etag_to_every_dashboard_endpoint(string $uri): void
    {
        $response = $this->getJson($uri);

        $response->assertOk();
        $this->assertNotEmpty($response->headers->get('ETag'));
    }

    #[Test]
    public function returns_304_not_modified_when_etag_matches(): void
    {
        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $etag = $first->headers->get('ETag');

        $second = $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/admin/dashboard/summary?date=2099-01-01');

        $second->assertStatus(304)
            ->assertHeader('ETag', $etag)
            ->assertHeader('X-Dashboard-Cache', 'HIT');

        $this->assertSame('', $second->getContent());
    }

    #[Test]
    public function returns_full_response_when_etag_does_not_match(): void
    {
        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $etag = $first->headers->get('ETag');

        $second = $this->withHeader('If-None-Match', '"different-etag"')
            ->getJson('/api/admin/dashboard/summary?date=2099-01-01');

        $second->assertOk()
            ->assertHeader('X-Dashboard-Cache', 'HIT')
            ->assertHeader('ETag', $etag);
    }

    #[Test]
    public function reuses_cached_payload_until_the_60_second_window_expires(): void
    {
        $this->travelTo(Carbon::parse('2026-11-17 12:00:00', 'Asia/Jakarta'));
        $createdAt = Carbon::parse('2099-01-01 10:00:00', 'Asia/Jakarta')->utc();

        Session::factory()->create([
            'created_at' => $createdAt,
            'status' => 'ACTIVE',
        ]);

        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $first->assertOk()
            ->assertJsonPath('data.sesi.total', 1)
            ->assertHeader('X-Dashboard-Cache', 'MISS');

        Session::factory()->create([
            'created_at' => $createdAt,
            'status' => 'ACTIVE',
        ]);

        $cached = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $cached->assertOk()
            ->assertJsonPath('data.sesi.total', 1)
            ->assertHeader('X-Dashboard-Cache', 'HIT');

        $this->travel(61)->seconds();

        $fresh = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $fresh->assertOk()
            ->assertJsonPath('data.sesi.total', 2)
            ->assertHeader('X-Dashboard-Cache', 'MISS');
    }

    #[Test]
    public function separates_cache_entries_by_query_parameters(): void
    {
        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $second = $this->getJson('/api/admin/dashboard/summary?date=2099-01-02');

        $first->assertOk()->assertHeader('X-Dashboard-Cache', 'MISS');
        $second->assertOk()
            ->assertHeader('X-Dashboard-Cache', 'MISS')
            ->assertJsonPath('data.date', '2099-01-02');

        $this->assertNotSame(
            $first->headers->get('ETag'),
            $second->headers->get('ETag'),
        );
    }

    #[Test]
    public function does_not_share_cache_between_admin_accounts(): void
    {
        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $first->assertOk()->assertHeader('X-Dashboard-Cache', 'MISS');

        Sanctum::actingAs(AdminUser::factory()->create());

        $second = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $second->assertOk()->assertHeader('X-Dashboard-Cache', 'MISS');
    }

    #[Test]
    public function checks_authentication_before_serving_cached_response(): void
    {
        $first = $this->getJson('/api/admin/dashboard/summary?date=2099-01-01');
        $etag = $first->headers->get('ETag');

        auth()->forgetGuards();

        $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/admin/dashboard/summary?date=2099-01-01')
            ->assertStatus(401);
    }

    #[Test]
    public function does_not_cache_or_add_etag_to_validation_errors(): void
    {
        $this->getJson('/api/admin/dashboard/summary?date=17-11-2026')
            ->assertStatus(422)
            ->assertHeaderMissing('ETag')
            ->assertHeaderMissing('X-Dashboard-Cache');
    }
}
