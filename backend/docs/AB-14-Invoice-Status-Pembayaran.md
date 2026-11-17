# AB-14 — Invoice & Status Pembayaran (pending/paid/cancelled)

## Ringkasan

Fitur manajemen invoice pembayaran untuk sesi booth. Di AngkasaBooth, `Payment` berfungsi ganda sebagai invoice — setiap record pembayaran otomatis mendapat `invoice_number` (auto-increment via Counter atomik) dan `invoice_ref` (format `INV-YYYYMMDD-XXXXX`) saat charge dibuat.

---

## Perubahan File

### 1. `app/Models/Payment.php` — Model Invoice

Penambahan field dan method untuk mendukung lifecycle invoice:

| Field Baru       | Tipe     | Keterangan                                 |
|------------------|----------|--------------------------------------------|
| `invoice_number` | `int`    | Nomor auto-increment via Counter atomik    |
| `invoice_ref`    | `string` | Referensi human-readable (INV-YYYYMMDD-XXXXX) |
| `cancelled_at`   | `datetime` | Timestamp saat invoice dibatalkan        |
| `cancel_reason`  | `string` | Alasan pembatalan                          |

Method baru:
- `isFinal()` — true jika status PAID atau REFUNDED
- `isCancellable()` — true hanya jika status PENDING
- `scopeForSession($query, $sessionId)` — filter berdasarkan session_id
- `generateInvoiceRef(int $invoiceNumber): string` — generate format INV-YYYYMMDD-XXXXX

Konstanta baru:
- `FINAL_STATUSES = ['PAID', 'REFUNDED']`

---

### 2. `app/Http/Controllers/Admin/InvoiceController.php` — Dibuat Baru

Controller admin untuk manajemen invoice.

**Endpoint:**

| Method | URL                                          | Aksi                                    |
|--------|----------------------------------------------|-----------------------------------------|
| `GET`  | `/api/admin/invoices`                        | List invoice (paginated, filter, search)|
| `GET`  | `/api/admin/invoices/{id}`                   | Detail invoice + data sesi              |
| `GET`  | `/api/admin/invoices/by-session/{sessionId}` | Semua invoice untuk satu sesi           |
| `POST` | `/api/admin/invoices/{id}/mark-paid`         | Tandai PAID manual (untuk CASH)         |
| `POST` | `/api/admin/invoices/{id}/cancel`            | Batalkan invoice PENDING                |

**Filter pada `GET /invoices`:**
- `status` — filter by status (PENDING/PAID/FAILED/EXPIRED/REFUNDED)
- `method` — filter by metode pembayaran (QRIS/GOPAY/OVO/CASH/dll)
- `date_from` / `date_to` — filter by range tanggal
- `search` — cari berdasarkan `invoice_ref` atau `midtrans_order_id`
- `per_page` — jumlah item per halaman (default: 15, max: 100)

**Response format invoice:**
```json
{
  "_id": "...",
  "invoice_number": 42,
  "invoice_ref": "INV-20261104-00042",
  "status": "PENDING",
  "amount_idr": 35000,
  "formatted_amount": "Rp 35.000",
  "method": "QRIS",
  "is_paid": false,
  "is_cancellable": true,
  "is_final": false,
  "paid_at": null,
  "expired_at": "2026-11-04T00:45:00+00:00",
  "cancelled_at": null,
  "cancel_reason": null
}
```

**Logika `mark-paid`:**
- Hanya bisa dilakukan jika status PENDING
- Status berubah menjadi PAID, `paid_at` diisi timestamp sekarang
- Jika method masih PENDING, otomatis diubah menjadi CASH
- Sesi terkait diupdate menjadi ACTIVE (jika belum terminal)
- Return 409 jika sudah PAID, 422 jika status bukan PENDING

**Logika `cancel`:**
- Hanya bisa dilakukan jika status PENDING (`isCancellable()`)
- Status berubah menjadi FAILED, `cancelled_at` diisi timestamp sekarang
- `cancel_reason` diambil dari request body (default: "Dibatalkan oleh admin")
- Return 422 jika status bukan PENDING

---

### 3. `app/Http/Controllers/Client/ClientInvoiceController.php` — Dibuat Baru

Controller untuk client (pengunjung) mengecek status tagihan sesi mereka via QR code.

**Endpoint:**

| Method | URL                           | Aksi                                |
|--------|-------------------------------|-------------------------------------|
| `GET`  | `/api/client/session/invoice` | Status invoice terbaru untuk sesi   |

- Diakses via header `X-Client-Token: <share_token>`
- Jika ada payment PAID → tampilkan yang PAID terlebih dahulu
- Jika tidak ada payment → kembalikan `has_invoice: false, status: "no_invoice"`

---

### 4. `app/Http/Controllers/Admin/PaymentController.php` — Diperbarui

Method `charge()` kini otomatis generate invoice fields:
```php
$invoiceNumber = Counter::nextVal('invoice_number');
$payment->invoice_number = $invoiceNumber;
$payment->invoice_ref    = Payment::generateInvoiceRef($invoiceNumber);
```

---

### 5. `routes/api.php` — Diperbarui

Penambahan routes admin invoice dan client invoice:

```php
// Admin: Invoice routes (by-session HARUS sebelum {id})
Route::get('invoices/by-session/{sessionId}', [InvoiceController::class, 'bySession']);
Route::get('invoices', [InvoiceController::class, 'index']);
Route::get('invoices/{id}', [InvoiceController::class, 'show']);
Route::post('invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid']);
Route::post('invoices/{id}/cancel', [InvoiceController::class, 'cancel']);

// Client: Invoice status
Route::get('/session/invoice', [ClientInvoiceController::class, 'show']);
```

> **Penting:** Route `by-session/{sessionId}` harus dideklarasikan sebelum `{id}` untuk mencegah konflik routing (Laravel matching order).

---

### 6. `database/factories/PaymentFactory.php` — Diperbarui

Tambah state dan field baru di factory:
- `cancelled()` — state untuk payment yang dibatalkan
- `withoutInvoice()` — state tanpa invoice_number/ref (backward compat)

---

## Status Lifecycle Invoice

```
PENDING ──► PAID      (via Midtrans webhook atau mark-paid manual)
PENDING ──► FAILED    (via cancel endpoint)
PENDING ──► EXPIRED   (via Midtrans webhook, tagihan kadaluarsa)
PAID    ──► REFUNDED  (via refund — future feature)
```

Status FINAL (tidak bisa berubah): `PAID`, `REFUNDED`

---

## Test Coverage

**File:** `tests/Feature/Admin/InvoiceManagementTest.php`

**37 tests, 124 assertions — semua PASS**

| Group | Skenario | Jumlah Test |
|-------|----------|-------------|
| A. List Invoice | Empty, pagination, filter status/method, search | 6 |
| B. Detail Invoice | 200 dengan session, null session, 404 | 3 |
| C. Invoice by Session | All invoices, flags has_paid/pending, total_paid, 404 | 4 |
| D. Mark Paid | PENDING→PAID, 409 PAID, 422 non-PENDING, 404, update session | 6 |
| E. Cancel | PENDING→FAILED, reason default, timestamp, 422 PAID/FAILED, 404 | 6 |
| F. Model & Helper | generateInvoiceRef format, zero-pad, isCancellable, isFinal, formattedAmount | 5 |
| G. Otorisasi | 401 semua endpoint tanpa auth | 1 |
| H. Client Invoice | Cek status, no_invoice, prioritas PAID, token invalid | 4 |

---

## Cara Uji Manual

### 1. Buat tagihan (dari AB-60)
```bash
POST /api/admin/payments/charge
Authorization: Bearer <token>
{
  "session_id": "<id>",
  "method": "QRIS",
  "amount_idr": 35000
}
```
→ Response akan include `invoice_number` dan `invoice_ref` (INV-YYYYMMDD-XXXXX)

### 2. List invoice
```bash
GET /api/admin/invoices?status=PENDING&per_page=10
Authorization: Bearer <token>
```

### 3. Detail invoice dengan data sesi
```bash
GET /api/admin/invoices/{id}
Authorization: Bearer <token>
```

### 4. Mark paid manual (untuk CASH)
```bash
POST /api/admin/invoices/{id}/mark-paid
Authorization: Bearer <token>
```

### 5. Batalkan invoice
```bash
POST /api/admin/invoices/{id}/cancel
Authorization: Bearer <token>
Content-Type: application/json
{
  "reason": "Customer membatalkan pembayaran"
}
```

### 6. Client cek status (via share_token)
```bash
GET /api/client/session/invoice
X-Client-Token: <share_token>
```

