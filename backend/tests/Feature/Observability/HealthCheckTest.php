<?php

namespace Tests\Feature\Observability;

use App\Services\HealthChecker;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: Health check — AB-31. Tidak membutuhkan MongoDB (checker di-fake).
 */
#[Group('observability')]
class HealthCheckTest extends TestCase
{
    private function fakeChecker(bool $database, bool $cache): void
    {
        $this->app->instance(HealthChecker::class, new class($database, $cache) extends HealthChecker
        {
            public function __construct(private bool $db, private bool $cacheOk) {}

            public function database(): bool
            {
                return $this->db;
            }

            public function cache(): bool
            {
                return $this->cacheOk;
            }
        });
    }

    #[Test]
    public function liveness_returns_ok_without_touching_dependencies(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['status', 'service', 'env', 'time']);
    }

    #[Test]
    public function readiness_returns_200_when_all_dependencies_are_healthy(): void
    {
        $this->fakeChecker(true, true);

        $this->getJson('/api/health/ready')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'ok');
    }

    #[Test]
    public function readiness_returns_503_when_database_is_down(): void
    {
        $this->fakeChecker(false, true);

        $this->getJson('/api/health/ready')
            ->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('checks.database', 'fail')
            ->assertJsonPath('checks.cache', 'ok');
    }

    #[Test]
    public function readiness_returns_503_when_cache_is_down(): void
    {
        $this->fakeChecker(true, false);

        $this->getJson('/api/health/ready')
            ->assertStatus(503)
            ->assertJsonPath('checks.cache', 'fail');
    }

    #[Test]
    public function readiness_never_leaks_internal_details(): void
    {
        $this->fakeChecker(false, false);

        $body = $this->getJson('/api/health/ready')->getContent();

        $this->assertStringNotContainsString('Mongo', $body);
        $this->assertStringNotContainsString('Exception', $body);
        $this->assertStringNotContainsString('.php', $body);
        $this->assertStringNotContainsString((string) config('app.key'), $body);
    }

    #[Test]
    public function real_checker_reports_cache_ok_with_array_store(): void
    {
        $this->assertTrue((new HealthChecker)->cache());
    }
}
