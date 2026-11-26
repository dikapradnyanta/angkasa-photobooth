<?php

namespace Tests\Unit\Services;

use App\Services\MidtransService;
use Illuminate\Http\Client\Request;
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

    #[Test]
    public function charge_mengirim_qris_sebagai_objek_dan_item_details_tetap_ada(): void
    {
        Http::fake([
            '*' => Http::response([
                'status_code' => '201',
                'status_message' => 'Qris transaction is created',
                'transaction_id' => 'TXN-QRIS-001',
            ], 200),
        ]);

        $itemDetails = [['id' => 'QRIS-ITEM', 'price' => 1000, 'quantity' => 1, 'name' => 'Sesi Foto']];

        app(MidtransService::class)->createCharge('AB-QRIS-001', 1000, 'QRIS', $itemDetails);

        Http::assertSent(function (Request $request) use ($itemDetails): bool {
            $body = $request->body();
            $payload = json_decode($body, true);
            $objectPayload = json_decode($body);

            return $payload['payment_type'] === 'qris'
                && $payload['transaction_details']['order_id'] === 'AB-QRIS-001'
                && $payload['item_details'] === $itemDetails
                && is_object($objectPayload->qris);
        });
    }
}
