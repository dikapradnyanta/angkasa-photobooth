# AB-60 — Integrasi Payment Gateway Sandbox (Buat Tagihan QRIS/E-Wallet)

- **Task ID:** AB-60  
- **Akun Backend:** `02` – Dewa Gede Dhalem Keshananda  
- **Project Manager:** Dika Pradnyanta  
- **Repo:** `angkasa-photobooth/backend`  
- **Branch Target:** `staging`  
- **Status:** `Done`  
- **Terakhir Diperbarui:** 2026-11-04

## 1. Tujuan

Mengintegrasikan **Midtrans Core API v2** (sandbox) untuk membuat tagihan pembayaran QRIS dan e-wallet (GoPay, ShopeePay) pada sesi photobooth. Admin dapat membuat tagihan dari dashboard, dan sistem akan mengembalikan QR string / deep-link yang ditampilkan di kiosk.

## 2. File yang Dibuat/Diubah

| File | Keterangan |
|---|---|
| `app/Services/MidtransService.php` | **Baru** — Service class untuk Midtrans Core API: `createCharge()`, `getStatus()`, `cancel()`. |
| `app/Services/MidtransApiException.php` | **Baru** — Custom exception untuk error dari Midtrans API. |
| `app/Http/Controllers/Admin/PaymentController.php` | **Baru** — Controller: charge, list, show, cancel, checkStatus. |
| `routes/api.php` | **Diubah** — 5 route baru di group admin. |
| `tests/Feature/Admin/PaymentChargeTest.php` | **Baru** — 28 test, 82 assertions. |

## 3. Endpoint API

| Method | Endpoint | Deskripsi |
|---|---|---|
| `POST` | `/api/admin/payments/charge` | Buat tagihan QRIS/e-wallet via Midtrans |
| `GET` | `/api/admin/payments` | List pembayaran (pagination + filter) |
| `GET` | `/api/admin/payments/{id}` | Detail pembayaran |
| `POST` | `/api/admin/payments/{id}/cancel` | Batalkan pembayaran PENDING |
| `GET` | `/api/admin/payments/{id}/status` | Cek status real-time ke Midtrans |

## 4. Alur Charge

```
Admin Dashboard                        Backend                           Midtrans Sandbox
     │                                   │                                    │
     │ POST /api/admin/payments/charge    │                                    │
     │ {session_id, method: "QRIS"}       │                                    │
     ├──────────────────────────────────►│                                    │
     │                                   │  Validasi: sesi ada, belum terminal │
     │                                   │  Cek: tidak ada PENDING/PAID payment│
     │                                   │                                    │
     │                                   │  POST /v2/charge                    │
     │                                   │  {payment_type: "qris", ...}        │
     │                                   ├──────────────────────────────────►│
     │                                   │                                    │
     │                                   │◄────────────────────────────────── │
     │                                   │  {status_code: "201",              │
     │                                   │   qr_string: "00020101...",        │
     │                                   │   transaction_id: "TXN-xxx"}       │
     │                                   │                                    │
     │                                   │  Simpan Payment (PENDING) di MongoDB│
     │                                   │                                    │
     │◄──────────────────────────────────│                                    │
     │ 201: {payment, qr_string,         │                                    │
     │       qr_url, deep_link,          │                                    │
     │       expires_at}                  │                                    │
```

## 5. Validasi Charge

| Kondisi | HTTP | Error Code |
|---|---|---|
| `session_id` tidak ada di request | 422 | _(Laravel validation)_ |
| `method` bukan QRIS/GOPAY/dll | 422 | _(Laravel validation)_ |
| Session tidak ditemukan | 404 | `SESSION_NOT_FOUND` |
| Session sudah terminal (DONE/EXPIRED/CANCELLED) | 422 | `SESSION_ENDED` |
| Sudah ada Payment PENDING untuk sesi ini | 409 | `PAYMENT_ALREADY_EXISTS` |
| Sesi sudah dibayar (ada Payment PAID) | 409 | `ALREADY_PAID` |
| Nominal sesi ≤ 0 | 422 | `INVALID_AMOUNT` |
| Midtrans API error | 502 | `MIDTRANS_ERROR` |

## 6. MidtransService

Service class yang mengenkapsulasi komunikasi dengan Midtrans Core API v2:

- **`createCharge(orderId, amount, method, itemDetails)`** — POST `/v2/charge`
- **`getStatus(orderId)`** — GET `/v2/{orderId}/status`  
- **`cancel(orderId)`** — POST `/v2/{orderId}/cancel`

Otentikasi menggunakan HTTP Basic Auth dengan `server_key` sebagai username (sesuai docs Midtrans). Environment sandbox/production ditentukan oleh config `services.midtrans.is_production`.

## 7. Hasil Pengujian

```
php artisan test tests/Feature/Admin/PaymentChargeTest.php
```

### Ringkasan: ✅ 28 tests, 82 assertions — ALL PASSED

| Kategori | Jumlah | Skenario |
|---|:---:|---|
| **A. Charge** | 14 | Create QRIS, QR string extraction, default method, 404 session, terminal/expired session, duplicate pending, already paid, zero amount, validation, Midtrans error, order_id & txn_id saved, expiry 15 min |
| **B. List** | 5 | Empty list, pagination, filter status/method/session_id |
| **C. Detail** | 2 | Show 200, 404 not found |
| **D. Cancel** | 4 | Cancel PENDING, reject non-PENDING, 404, graceful on Midtrans fail |
| **E. Check Status** | 2 | Return Midtrans status, 404 not found |
| **F. Otorisasi** | 1 | Semua endpoint butuh admin auth (401) |

