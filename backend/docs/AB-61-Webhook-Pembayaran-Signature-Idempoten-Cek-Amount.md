# AB-61 — Webhook Pembayaran (Signature, Idempoten, Cek Amount)

- **Task ID:** AB-61  
- **Akun Backend:** `02` – Dewa Gede Dhalem Keshananda  
- **Project Manager:** Dika Pradnyanta  
- **Repo:** `angkasa-photobooth/backend`  
- **Branch Target:** `staging`  
- **Status:** `Done`  
- **Terakhir Diperbarui:** 2026-11-04

## 1. Tujuan

Menerima dan memproses notifikasi pembayaran dari **Midtrans** (QRIS sandbox) secara aman melalui endpoint webhook. Endpoint ini harus:

1. **Memverifikasi signature SHA-512** untuk memastikan notifikasi benar berasal dari Midtrans
2. **Mengecek kesesuaian nominal** (amount tampering check) agar tidak ada manipulasi jumlah bayar
3. **Bersifat idempoten** — notifikasi duplikat dari Midtrans tidak boleh menyebabkan perubahan ganda

## 2. Ruang Lingkup

- Endpoint `POST /api/webhooks/midtrans` (public, tanpa auth middleware)
- Verifikasi HMAC-SHA512 signature sesuai formula resmi Midtrans
- Validasi nominal (`gross_amount` vs `amount_idr` di database)
- Idempotensi: notifikasi untuk Payment yang sudah `PAID` diabaikan
- Update status Payment (`PAID` / `FAILED` / `EXPIRED`)
- Update status Session terkait setelah pembayaran berhasil
- Feature test lengkap (25 skenario)

## 3. File yang Digunakan

| File | Keterangan |
|---|---|
| `app/Http/Controllers/Webhook/MidtransWebhookController.php` | Controller utama webhook: validasi payload, verifikasi SHA-512, amount check, idempotensi, update status. |
| `app/Models/Payment.php` | Model Payment MongoDB: scope `paid()`, `pending()`, helper `isPaid()`. |
| `app/Models/Session.php` | Model Session: method `isTerminal()` untuk mencegah update sesi yang sudah selesai. |
| `config/services.php` | Konfigurasi `services.midtrans` — `server_key`, `client_key`, `is_production`. |
| `routes/api.php` | Registrasi route `POST /api/webhooks/midtrans`. |
| `database/factories/PaymentFactory.php` | Factory Payment: state `paid()`, `expired()`, `failed()`. |
| `database/factories/SessionFactory.php` | Factory Session: state `active()`, `decorating()`, `done()`, dll. |
| `tests/Feature/Webhook/MidtransWebhookTest.php` | Test suite: 25 skenario (A–H). |
| `.env.testing` | `MIDTRANS_SERVER_KEY=SB-Mid-server-test` untuk environment test. |

## 4. Arsitektur & Alur Webhook

```
Midtrans Server                          AngkasaBooth Backend
     │                                        │
     │  POST /api/webhooks/midtrans            │
     │  {order_id, status_code,                │
     │   gross_amount, signature_key,          │
     │   transaction_status, fraud_status}     │
     ├────────────────────────────────────────►│
     │                                        │
     │                              ┌─────────┴─────────┐
     │                              │ 1. Validasi Field  │
     │                              │    (400 jika kurang)│
     │                              └─────────┬─────────┘
     │                              ┌─────────┴─────────┐
     │                              │ 2. Verifikasi      │
     │                              │    SHA-512 Signature│
     │                              │    (403 jika salah) │
     │                              └─────────┬─────────┘
     │                              ┌─────────┴─────────┐
     │                              │ 3. Cari Payment    │
     │                              │    by order_id     │
     │                              │    (404 jika kosong)│
     │                              └─────────┬─────────┘
     │                              ┌─────────┴─────────┐
     │                              │ 4. Cek Amount      │
     │                              │    (422 jika beda)  │
     │                              └─────────┬─────────┘
     │                              ┌─────────┴─────────┐
     │                              │ 5. Idempotensi     │
     │                              │    (200 jika sudah  │
     │                              │     PAID)           │
     │                              └─────────┬─────────┘
     │                              ┌─────────┴─────────┐
     │                              │ 6. Update Status   │
     │                              │    Payment & Session│
     │                              └─────────┬─────────┘
     │                                        │
     │◄───────────────────────────────────────┤
     │  {"status": "ok"}                      │
```

## 5. Detail Implementasi

### 5.1 Verifikasi Signature (SHA-512)

Formula resmi Midtrans:
```
SHA512(order_id + status_code + gross_amount + server_key)
```

Implementasi menggunakan `hash_equals()` (timing-safe comparison) untuk mencegah timing attack:

```php
$expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
if (! hash_equals($expected, $signatureKey)) {
    return response()->json([...], 403);
}
```

### 5.2 Amount Tampering Check

Membandingkan `gross_amount` dari Midtrans dengan `amount_idr` yang tersimpan di database. Kedua nilai di-cast ke `int` untuk menghindari masalah tipe data:

```php
if ((int) $payment->amount_idr !== (int) $grossAmount) {
    return response()->json([...], 422);
}
```

### 5.3 Idempotensi

Jika Payment sudah berstatus `PAID`, webhook mengembalikan `200 OK` dengan pesan `"Already processed"` tanpa melakukan perubahan apapun ke database:

```php
if ($payment->status === 'PAID') {
    return response()->json(['status' => 'ok', 'message' => 'Already processed.']);
}
```

### 5.4 Status Mapping

| Midtrans `transaction_status` | `fraud_status` | Payment Status | Session Status |
|---|---|---|---|
| `settlement` | `accept` | `PAID` | `ACTIVE` |
| `capture` | `accept` | `PAID` | `ACTIVE` |
| `capture` | `challenge` | _(tidak berubah)_ | _(tidak berubah)_ |
| `deny` | — | `FAILED` | _(tidak berubah)_ |
| `cancel` | — | `FAILED` | _(tidak berubah)_ |
| `expire` | — | `EXPIRED` | _(tidak berubah)_ |

### 5.5 Proteksi Session Terminal

Session yang sudah berada di terminal state (`DONE`, `EXPIRED`, `CANCELLED`) **tidak** akan di-update meskipun webhook settlement masuk:

```php
if ($session && ! $session->isTerminal()) {
    $session->status     = 'ACTIVE';
    $session->payment_id = $payment->_id;
    $session->save();
}
```

## 6. Konfigurasi

### `config/services.php`
```php
'midtrans' => [
    'server_key'    => env('MIDTRANS_SERVER_KEY'),
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
],
```

### `.env` (contoh development)
```
MIDTRANS_SERVER_KEY=SB-Mid-server-XXXXX
MIDTRANS_CLIENT_KEY=SB-Mid-client-XXXXX
MIDTRANS_IS_PRODUCTION=false
```

### Route
```php
// routes/api.php
Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle']);
```

## 7. Hasil Pengujian

```
php artisan test tests/Feature/Webhook/MidtransWebhookTest.php
```

### Ringkasan: ✅ 25 tests, 40 assertions — ALL PASSED

| Kategori | Skenario | Status |
|---|---|:---:|
| **A. Validasi Payload** | Missing `order_id`, `status_code`, `gross_amount`, `signature_key` (4 test) | ✅ |
| **B. Verifikasi Signature** | Invalid signature, wrong server key, valid signature (3 test) | ✅ |
| **C. Payment Lookup** | Order ID tidak ditemukan di DB (1 test) | ✅ |
| **D. Amount Check** | `gross_amount` tidak cocok dengan `amount_idr` (1 test) | ✅ |
| **E. Idempotensi** | Already paid → 200, data tidak berubah, duplikat notifikasi (3 test) | ✅ |
| **F. Settlement → PAID** | Settlement & capture, fraud challenge, save txn_id & payload, update session, terminal session guard, payment_id link (7 test) | ✅ |
| **G. Gagal Bayar** | Deny → FAILED, cancel → FAILED, expire → EXPIRED, raw payload saved (4 test) | ✅ |
| **H. Akses Publik** | Tanpa auth token, response OK (2 test) | ✅ |

## 8. Catatan Keamanan

1. **Endpoint publik** — tidak menggunakan `auth:sanctum` karena Midtrans mengirim notifikasi tanpa Bearer token. Keamanan sepenuhnya dijamin oleh verifikasi SHA-512 signature.
2. **`hash_equals()`** — digunakan sebagai pengganti `===` untuk perbandingan signature agar aman dari timing attack.
3. **Server key** disimpan di `.env` dan dibaca via `config('services.midtrans.server_key')`, bukan di-hardcode.
4. **Amount check** mencegah skenario di mana penyerang memanipulasi nominal pembayaran.
5. **Idempotensi** melindungi dari pemrosesan ganda jika Midtrans mengirim notifikasi retry.

