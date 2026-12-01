<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('contract')]
class ContractApiTest extends TestCase
{
    use RefreshMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    #[Test]
    public function unauthenticated_request_returns_json_401(): void
    {
        $this->getJson('/api/v1/dashboard')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function dashboard_follows_openapi_contract(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        $this->getJson('/api/v1/dashboard?range=Harian')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'summary' => [
                        'today' => ['revenue', 'revenue_formatted', 'sessions', 'prints', 'downloads', 'comparison_yesterday_pct'],
                        'this_week' => ['comparison_last_week_pct'],
                        'this_month' => ['comparison_last_month_pct'],
                    ],
                    'chart' => [
                        'range',
                        'metric',
                        'labels',
                        'series' => ['*' => ['label', 'sessions', 'revenue']],
                        'trend_summary' => ['peak_hour', 'peak_sessions', 'total_range_sessions', 'total_range_revenue'],
                    ],
                    'top_presets' => ['*' => ['id', 'name', 'count', 'percentage', 'revenue', 'color']],
                    'kiosk_telemetry' => [
                        'booth_id',
                        'booth_name',
                        'is_online',
                        'hardware' => [
                            'camera' => ['status'],
                            'printer' => ['status'],
                            'payment' => ['status'],
                        ],
                    ],
                    'recent_sessions' => ['*' => ['id', 'customer_name', 'status', 'status_label', 'amount']],
                ],
            ]);
    }

    #[Test]
    public function dashboard_top_presets_accepts_hydrated_session_rows(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());
        $this->clearMongoCollections(['photo_sessions', 'presets']);

        Session::factory()->create([
            'preset_id' => 'preset-top-presets',
            'created_at' => Carbon::now('Asia/Jakarta')->utc(),
        ]);

        $this->getJson('/api/v1/dashboard?range=Harian')
            ->assertOk()
            ->assertJsonPath('data.top_presets.0.id', 'preset-top-presets')
            ->assertJsonPath('data.top_presets.0.count', 1);
    }

    #[Test]
    public function supporting_endpoints_follow_openapi_contract(): void
    {
        Sanctum::actingAs(AdminUser::factory()->create());

        $this->getJson('/api/v1/sessions')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'total_pages', 'has_next_page', 'has_prev_page']]);

        $this->getJson('/api/v1/presets')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'pricing_config']]]);

        $this->getJson('/api/v1/assets')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['frames', 'stickers']]);

        $this->getJson('/api/v1/booths/me')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['booth_id', 'hardware']]);

        $this->getJson('/api/v1/sessions/SES-20990101-999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    #[Test]
    public function session_photos_sync_requires_admin_token(): void
    {
        $this->postJson('/api/v1/session/ANGKASA-TEST', ['photos' => []])
            ->assertUnauthorized();

        Sanctum::actingAs(AdminUser::factory()->create());

        $session = Session::factory()->create();

        $this->postJson('/api/v1/session/'.(string) $session->_id, [
            'photos' => [[
                'cloudinary_id' => 'sync-photo-1',
                'url' => 'https://example.com/a.jpg',
            ]],
            'frameColor' => '#8E8AE0',
        ])
            ->assertOk()
            ->assertJsonPath('data.photos', 1);

        $this->getJson('/api/v1/session/'.(string) $session->_id)
            ->assertOk()
            ->assertJsonPath('data.frameColor', '#8E8AE0')
            ->assertJsonPath('data.photos.0.url', 'https://example.com/a.jpg');
    }
}
