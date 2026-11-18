<?php

namespace Tests\Feature\Observability;

use App\Services\AlertService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Test Suite: AlertService & alert webhook pembayaran — AB-31. Tanpa database.
 */
#[Group('observability')]
class AlertServiceTest extends TestCase
{
    private const URL = 'https://hooks.example.test/alert';

    #[Test]
    public function alert_is_posted_to_webhook_when_configured(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => self::URL]);

        $sent = AlertService::notify('error', 'booth.offline', 'Booth A offline', ['booth_id' => 'b1']);

        $this->assertTrue($sent);
        Http::assertSent(fn (Request $r) => $r->url() === self::URL
            && $r['event'] === 'booth.offline'
            && $r['level'] === 'error'
            && $r['context']['booth_id'] === 'b1');
    }

    #[Test]
    public function alert_is_only_logged_when_no_webhook_is_configured(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => null]);

        $this->assertTrue(AlertService::notify('warning', 'x.event', 'pesan'));

        Http::assertNothingSent();
    }

    #[Test]
    public function same_event_and_key_is_deduplicated(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => self::URL]);

        $this->assertTrue(AlertService::notify('error', 'booth.offline', 'm', [], dedupeKey: 'b1'));
        $this->assertFalse(AlertService::notify('error', 'booth.offline', 'm', [], dedupeKey: 'b1'));
        $this->assertTrue(AlertService::notify('error', 'booth.offline', 'm', [], dedupeKey: 'b2'));

        Http::assertSentCount(2);
    }

    #[Test]
    public function sensitive_context_keys_are_never_sent(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => self::URL]);

        AlertService::notify('error', 'x.event', 'm', [
            'order_id' => 'ORD-1',
            'signature_key' => 'rahasia-signature',
            'midtrans_payload' => 'rahasia-payload',
            'server_key' => 'rahasia-key',
        ]);

        Http::assertSent(function (Request $r) {
            $body = json_encode($r->data());

            return $r['context']['order_id'] === 'ORD-1'
                && ! str_contains($body, 'rahasia');
        });
    }

    #[Test]
    public function webhook_failure_never_throws(): void
    {
        Http::fake(fn () => throw new \RuntimeException('network down'));
        config(['alerts.webhook_url' => self::URL]);

        $this->assertFalse(AlertService::notify('critical', 'x.event', 'm'));
    }

    #[Test]
    public function invalid_midtrans_signature_triggers_an_alert(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => self::URL]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'ORD-ALERT-1',
            'status_code' => '200',
            'gross_amount' => '10000',
            'signature_key' => 'signature-palsu',
        ])->assertStatus(403);

        Http::assertSent(fn (Request $r) => $r->url() === self::URL
            && $r['event'] === 'webhook.invalid_signature'
            && $r['context']['order_id'] === 'ORD-ALERT-1'
            && ! str_contains(json_encode($r->data()), 'signature-palsu'));
    }

    #[Test]
    public function repeated_invalid_signature_for_same_order_alerts_only_once(): void
    {
        Http::fake();
        config(['alerts.webhook_url' => self::URL]);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/webhooks/midtrans', [
                'order_id' => 'ORD-ALERT-2',
                'status_code' => '200',
                'gross_amount' => '10000',
                'signature_key' => 'palsu',
            ])->assertStatus(403);
        }

        Http::assertSentCount(1);
    }
}
