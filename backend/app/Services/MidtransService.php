<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk integrasi Midtrans Core API v2.
 *
 * Mendukung pembuatan tagihan QRIS dan e-wallet (GoPay, ShopeePay, dll.)
 * melalui Midtrans Core API. Di environment sandbox, digunakan URL
 * https://api.sandbox.midtrans.com; di production digunakan
 * https://api.midtrans.com.
 *
 * Referensi API:
 * - QRIS:     https://docs.midtrans.com/reference/qris-create-transaction
 * - GoPay:    https://docs.midtrans.com/reference/gopay-create-transaction
 * - Charge:   https://docs.midtrans.com/reference/charge-transactions
 */
class MidtransService
{
    private string $serverKey;

    private string $baseUrl;

    public function __construct()
    {
        $this->serverKey = (string) config('services.midtrans.server_key', '');
        $this->baseUrl = (string) (config('services.midtrans.base_url') ?: 'https://api.sandbox.midtrans.com');
    }

    /**
     * Buat tagihan pembayaran via Midtrans Core API (/v2/charge).
     *
     * @param  string  $orderId  Order ID unik (e.g. "AB-SESSION123-1730000000")
     * @param  int  $amount  Nominal dalam Rupiah (Int)
     * @param  string  $method  Metode pembayaran: QRIS | GOPAY | SHOPEEPAY
     * @param  array  $itemDetails  (opsional) Detail item [{id, price, quantity, name}]
     * @return array Response dari Midtrans API
     *
     * @throws MidtransApiException
     */
    public function createCharge(
        string $orderId,
        int $amount,
        string $method = 'QRIS',
        array $itemDetails = [],
    ): array {
        $payload = $this->buildPayload($orderId, $amount, $method, $itemDetails);

        Log::info('Midtrans: creating charge', [
            'order_id' => $orderId,
            'amount' => $amount,
            'method' => $method,
        ]);

        // Sandbox Midtrans kadang membalas 500 sesaat; coba ulang sebelum menyerah.
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->post("{$this->baseUrl}/v2/charge", $payload);

            $body = $response->json() ?? [];

            // Midtrans mengembalikan status_code sebagai string "201" untuk charge berhasil dibuat,
            // "200" untuk settlement, atau "4xx" / "5xx" untuk error.
            $statusCode = $body['status_code'] ?? '500';

            // HTTP 500 juga retry meski body tidak membawa status_code.
            if (($response->status() !== 500 && $statusCode !== '500') || $attempt === 3) {
                break;
            }

            // Order bisa saja sudah dibuat meski charge membalas 500 — cek dulu sebelum POST ulang.
            try {
                return $this->getStatus($orderId);
            } catch (MidtransApiException $e) {
                $existing = $e->getResponseBody();

                // shortcut: hanya pakai body tanpa transaction_status bila ada id transaksi/order; upgrade jika format Midtrans berubah.
                if (
                    $e->getCode() === 200
                    && in_array((string) ($existing['status_code'] ?? ''), ['200', '201'], true)
                    && ($existing['transaction_id'] ?? $existing['order_id'] ?? null) !== null
                ) {
                    return $existing;
                }
            }

            usleep(250_000);
        }

        if (! in_array($statusCode, ['200', '201'])) {
            Log::warning('Midtrans: charge failed', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'message' => $body['status_message'] ?? 'Unknown error',
            ]);

            throw new MidtransApiException(
                $body['status_message'] ?? 'Midtrans charge failed',
                (int) $statusCode,
                $body
            );
        }

        Log::info('Midtrans: charge created', [
            'order_id' => $orderId,
            'transaction_id' => $body['transaction_id'] ?? null,
        ]);

        return $body;
    }

    /**
     * Susun payload charge berdasarkan metode pembayaran.
     */
    private function buildPayload(string $orderId, int $amount, string $method, array $itemDetails): array
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
        ];

        // Tambahkan item_details jika ada
        if (! empty($itemDetails)) {
            $payload['item_details'] = $itemDetails;
        }

        // Tentukan payment_type & opsi spesifik per metode
        switch (strtoupper($method)) {
            case 'QRIS':
                $payload['payment_type'] = 'qris';
                $payload['qris'] = ['acquirer' => 'gopay'];
                break;

            case 'GOPAY':
                $payload['payment_type'] = 'gopay';
                $payload['gopay'] = [
                    'enable_callback' => true,
                ];
                break;

            case 'SHOPEEPAY':
                $payload['payment_type'] = 'shopeepay';
                $payload['shopeepay'] = [
                    'callback_url' => config('app.url').'/payment/finish',
                ];
                break;

            default:
                throw new MidtransApiException('Metode pembayaran tidak didukung.', 422);
        }

        return $payload;
    }

    /**
     * Cek status transaksi di Midtrans.
     *
     * @param  string  $orderId  Order ID yang ingin dicek
     * @return array Response status dari Midtrans
     *
     * @throws MidtransApiException
     */
    public function getStatus(string $orderId): array
    {
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $response = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->get("{$this->baseUrl}/v2/{$orderId}/status");

            if ($response->status() === 500 && $attempt === 1) {
                usleep(250_000);

                continue;
            }

            break;
        }

        $body = $response->json();

        if (! $response->successful()) {
            Log::warning('Midtrans: status request failed', [
                'order_id' => $orderId,
                'http_status' => $response->status(),
                'body' => $body,
            ]);

            throw new MidtransApiException(
                'Midtrans status request gagal (HTTP '.$response->status().').',
                $response->status(),
                is_array($body) ? $body : []
            );
        }

        if (! is_array($body) || $body === [] || ! isset($body['transaction_status'])) {
            Log::warning('Midtrans: unexpected status response', [
                'order_id' => $orderId,
                'body' => $body,
            ]);

            throw new MidtransApiException(
                'Respons Midtrans tidak memuat status transaksi.',
                $response->status(),
                is_array($body) ? $body : []
            );
        }

        return $body;
    }

    /**
     * Batalkan transaksi di Midtrans.
     *
     * @param  string  $orderId  Order ID yang ingin dibatalkan
     * @return array Response dari Midtrans
     *
     * @throws MidtransApiException
     */
    public function cancel(string $orderId): array
    {
        $response = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->post("{$this->baseUrl}/v2/{$orderId}/cancel");

        $body = $response->json() ?? [];
        $statusCode = (string) ($body['status_code'] ?? '');

        if (! $response->successful() || ! in_array($statusCode, ['200', '201'], true)) {
            Log::warning('Midtrans: cancel failed', [
                'order_id' => $orderId,
                'http_status' => $response->status(),
                'body' => $body,
            ]);

            throw new MidtransApiException(
                $body['status_message'] ?? 'Midtrans cancel gagal (HTTP '.$response->status().').',
                (int) ($body['status_code'] ?? $response->status()),
                $body
            );
        }

        return $body;
    }
}
