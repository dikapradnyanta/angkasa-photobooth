<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Payment — transaksi pembayaran untuk sesi booth.
 *
 * Koleksi: `payments`
 * Provider pembayaran: Midtrans (QRIS, GoPay, OVO, dll.)
 *
 * @property string $_id
 * @property string $session_id Referensi ke sessions._id
 * @property string $kiosk_id Referensi ke kiosks._id
 * @property string $midtrans_order_id Order ID unik untuk Midtrans
 * @property string|null $midtrans_txn_id Transaction ID dari Midtrans setelah bayar
 * @property int $amount_idr Nominal dalam rupiah (Int64)
 * @property string $method QRIS | GOPAY | OVO | DANA | SHOPEEPAY | CASH
 * @property string $status PENDING | PAID | FAILED | EXPIRED | REFUNDED
 * @property array $midtrans_payload Raw payload dari Midtrans notification
 * @property Carbon|null $paid_at Waktu pembayaran berhasil (UTC)
 * @property Carbon|null $expired_at Waktu kadaluarsa order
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
        'midtrans_order_id',
        'midtrans_txn_id',
        'amount_idr',
        'method',
        'status',
        'midtrans_payload',
        'paid_at',
        'expired_at',
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'midtrans_payload' => [],
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',   // Int64 rupiah
            'midtrans_payload' => 'array',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /** Status yang valid */
    const STATUSES = ['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'REFUNDED'];

    /** Metode pembayaran yang didukung */
    const METHODS = ['QRIS', 'GOPAY', 'OVO', 'DANA', 'SHOPEEPAY', 'CASH'];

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

    /** Apakah pembayaran sudah berhasil? */
    public function isPaid(): bool
    {
        return $this->status === 'PAID';
    }

    /** Format nominal ke string rupiah */
    public function formattedAmount(): string
    {
        return 'Rp '.number_format($this->amount_idr, 0, ',', '.');
    }
}
