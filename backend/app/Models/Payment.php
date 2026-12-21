<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Payment — transaksi pembayaran (invoice) untuk sesi booth.
 *
 * Koleksi: `payments`
 * Provider pembayaran: Midtrans (QRIS, GoPay, OVO, dll.)
 *
 * Dokumen ini berfungsi ganda sebagai invoice: setiap Payment yang dibuat
 * otomatis mendapat `invoice_number` unik via Counter atomik.
 *
 * @property string $_id
 * @property string $session_id Referensi ke sessions._id
 * @property string $kiosk_id Referensi ke kiosks._id
 * @property int|null $invoice_number Nomor invoice auto-increment (dari Counter)
 * @property string|null $invoice_ref Referensi invoice human-readable (INV-YYYYMMDD-XXXXX)
 * @property string $midtrans_order_id Order ID unik untuk Midtrans
 * @property string|null $midtrans_txn_id Transaction ID dari Midtrans setelah bayar
 * @property int $amount_idr Nominal dalam rupiah (Int64)
 * @property string $method QRIS | GOPAY | OVO | DANA | SHOPEEPAY | CASH
 * @property string $status PENDING | PAID | FAILED | EXPIRED | REFUNDED
 * @property array $midtrans_payload Raw payload dari Midtrans notification
 * @property Carbon|null $paid_at Waktu pembayaran berhasil (UTC)
 * @property Carbon|null $expired_at Waktu kadaluarsa order
 * @property Carbon|null $cancelled_at Waktu pembayaran dibatalkan
 * @property string|null $cancel_reason Alasan pembatalan
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Payment extends MongoModel
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'payments';

    protected $fillable = [
        'session_id',
        'kiosk_id',
        'invoice_number',
        'invoice_ref',
        'midtrans_order_id',
        'midtrans_txn_id',
        'amount_idr',
        'method',
        'status',
        'midtrans_payload',
        'paid_at',
        'expired_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'midtrans_payload' => [],
    ];

    protected function casts(): array
    {
        return [
            'invoice_number' => 'integer',
            'amount_idr' => 'integer',   // Int64 rupiah
            'midtrans_payload' => 'array',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Status yang valid */
    const STATUSES = ['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'REFUNDED'];

    /** Status yang dianggap final (tidak bisa berubah lagi) */
    const FINAL_STATUSES = ['PAID', 'REFUNDED'];

    /** Metode pembayaran yang didukung */
    const METHODS = ['QRIS', 'GOPAY', 'SHOPEEPAY', 'CASH'];

    /** Scope: pembayaran berhasil */
    public function scopePaid($query)
    {
        return $query->where('status', 'PAID');
    }

    /** Scope: pembayaran pending */
    public function scopePending($query)
    {
        return $query->where('status', 'PENDING');
    }

    /** Scope: berdasarkan session_id */
    public function scopeForSession($query, string $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    /** Apakah pembayaran sudah berhasil? */
    public function isPaid(): bool
    {
        return $this->status === 'PAID';
    }

    /** Apakah status sudah final? */
    public function isFinal(): bool
    {
        return in_array($this->status, self::FINAL_STATUSES);
    }

    /** Apakah masih bisa dibatalkan? */
    public function isCancellable(): bool
    {
        return $this->status === 'PENDING';
    }

    /** Format nominal ke string rupiah */
    public function formattedAmount(): string
    {
        return 'Rp '.number_format($this->amount_idr, 0, ',', '.');
    }

    /**
     * Data QR pembayaran dari payload Midtrans.
     *
     * @param  array<int, array<string, mixed>>|null  $actions  Override payload gateway terbaru
     * @return array{qr_url: string|null, qr_url_v2: string|null, qr_string: string|null}
     */
    public function qrInfo(?array $actions = null): array
    {
        $qrUrl = null;
        $qrUrlV2 = null;

        foreach ($actions ?? $this->midtrans_payload['actions'] ?? [] as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code') {
                $qrUrl = $action['url'] ?? null;
            }

            if (($action['name'] ?? '') === 'generate-qr-code-v2') {
                $qrUrlV2 = $action['url'] ?? null;
            }
        }

        return [
            'qr_url' => $qrUrl,
            'qr_url_v2' => $qrUrlV2,
            'qr_string' => $this->midtrans_payload['qr_string'] ?? null,
        ];
    }

    /**
     * Generate invoice reference: INV-YYYYMMDD-XXXXX
     */
    public static function generateInvoiceRef(int $invoiceNumber): string
    {
        $date = Carbon::now(new \DateTimeZone('Asia/Jakarta'))->format('Ymd');

        return sprintf('INV-%s-%05d', $date, $invoiceNumber);
    }
}
