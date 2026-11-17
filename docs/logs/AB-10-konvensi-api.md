# Log Pengerjaan — AB-10 Konvensi API

- **Task:** AB-10 — Konvensi API: Format Error Seragam, Data Kosong 200, Idempotency-Key
- **Branch:** `feature/api-conventions`
- **PR:** https://github.com/dikapradnyanta/angkasa-photobooth/pull/new/feature/api-conventions
- **Status:** Siap review
- **Tanggal:** 12 Nov 2026

## Ringkasan
Menyeragamkan format respons error API, memastikan data kosong tetap `200`, dan menambahkan mekanisme `Idempotency-Key` untuk mutasi kritis.

## Yang Dikerjakan
- **Exception handler** (`backend/bootstrap/app.php`)
  - `ValidationException` → `422` dengan `error.code = VALIDATION_ERROR` dan `error.fields`
  - `AuthenticationException` → `401 UNAUTHENTICATED`
  - `NotFoundHttpException` → `404 NOT_FOUND`
  - `HttpException` → format error seragam
- **Middleware `EnsureIdempotency`**
  - Header `Idempotency-Key` opsional, cache 24 jam
  - Replay mengembalikan respons tersimpan + header `X-Idempotent-Replayed: true`
  - Key di-scope per endpoint
  - Didaftarkan pada 7 route mutasi kritis (antara lain `POST /api/admin/sessions`, `POST /api/admin/payments/charge`, dll.)
- **Webhook Midtrans**
  - Format error diseragamkan dari `{"status":"error", ...}` menjadi `{"error":{"code":"...","message":"..."}}`
- **Dokumentasi**
  - `backend/docs/AB-10-Konvensi-API-Format-Error-Idempotency.md`

## Hasil Pengujian
- `ApiConventionsTest`: 16 tests PASS
- Webhook tests: 25 tests PASS
- **Total:** 41 tests PASS, 92 assertions

## Catatan
- Validasi API kini menggunakan struktur `error.fields` (bukan `errors` bawaan Laravel) untuk endpoint API/JSON.
- Respons webhook berubah ke format error seragam; konsumen eksternal yang membaca body (selain status code) perlu disesuaikan.
