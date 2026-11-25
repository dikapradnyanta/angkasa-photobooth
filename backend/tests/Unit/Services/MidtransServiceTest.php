<?php

namespace Tests\Unit\Services;

use App\Services\MidtransService;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit test retry MidtransService — tidak membutuhkan database.
 */
class MidtransServiceTest extends TestCase
{
    #[Test]
    public function charge_retries_midtrans_server_error(): void
    {
        Http::fakeSequence()
            ->push(['status_code' => '500', 'status_message' => 'Sandbox sedang bermasalah'], 500)
            ->push([
                'status_code' => '201',
                'status_message' => 'OK',
                'transaction_id' => 'TXN-RETRY-001',
                'order_id' => 'AB-RETRY-001',
            ], 200);

        $result = app(MidtransService::class)->createCharge('AB-RETRY-001', 10000, 'QRIS');

        $this->assertSame('201', $result['status_code']);
        Http::assertSentCount(2);
    }
}
