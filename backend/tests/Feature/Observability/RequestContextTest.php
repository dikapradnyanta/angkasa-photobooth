<?php

namespace Tests\Feature\Observability;

use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: request_id & context log terstruktur — AB-31. Tanpa database.
 */
#[Group('observability')]
class RequestContextTest extends TestCase
{
    #[Test]
    public function response_always_carries_a_generated_request_id(): void
    {
        $id = $this->getJson('/api/health')->headers->get('X-Request-ID');

        $this->assertNotEmpty($id);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
    }

    #[Test]
    public function valid_incoming_request_id_is_reused(): void
    {
        $this->getJson('/api/health', ['X-Request-ID' => 'trace-abc-12345'])
            ->assertHeader('X-Request-ID', 'trace-abc-12345');
    }

    #[Test]
    public function unsafe_incoming_request_id_is_replaced(): void
    {
        $id = $this->getJson('/api/health', ['X-Request-ID' => 'x<script>alert(1)</script>'])
            ->headers->get('X-Request-ID');

        $this->assertStringNotContainsString('<', $id);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
    }

    #[Test]
    public function too_short_incoming_request_id_is_replaced(): void
    {
        $id = $this->getJson('/api/health', ['X-Request-ID' => 'abc'])->headers->get('X-Request-ID');

        $this->assertNotSame('abc', $id);
    }

    #[Test]
    public function request_id_is_shared_as_log_context(): void
    {
        $id = $this->getJson('/api/health', ['X-Request-ID' => 'trace-ctx-98765'])->headers->get('X-Request-ID');

        $this->assertSame($id, Log::sharedContext()['request_id'] ?? null);
    }

    #[Test]
    public function error_responses_also_carry_request_id(): void
    {
        $this->getJson('/api/endpoint-tidak-ada')
            ->assertStatus(404)
            ->assertHeader('X-Request-ID');

        $this->getJson('/api/admin/me')
            ->assertStatus(401)
            ->assertHeader('X-Request-ID');
    }
}
