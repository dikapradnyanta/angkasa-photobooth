# AB-23 — Realtime Dashboard: Live Status Sesi (Polling + ETag)

## Deskripsi

Endpoint `GET /api/admin/sessions/live-status` menyediakan snapshot status sesi yang sedang aktif per kiosk, dirancang untuk di-poll setiap 60 detik oleh dashboard admin.

**Keputusan Arsitektur:**
- **Default beta:** Polling HTTP + ETag (`If-None-Match`) — tidak butuh server WebSocket, cocok untuk hosting shared maupun VPS.
- **WebSocket (Laravel Reverb):** Ditangguhkan — dikerjakan hanya jika tim setuju dan hosting mendukung proses yang berjalan terus.

---

## Endpoint

```
GET /api/admin/sessions/live-status
Authorization: Bearer <sanctum-token>
```

### Query Parameters

| Parameter | Tipe | Keterangan |
|---|---|---|
| `kiosk_id` | string | Opsional — filter untuk satu kiosk saja |

### Response 200 OK

```json
{
  "data": {
    "as_of": "2026-11-17T10:00:00+07:00",
    "active_count": 2,
    "kiosks": [
      {
        "kiosk_id": "kiosk-lobby-1",
        "session_id": "674a1b2c3d4e5f6a7b8c9d0e",
        "session_number": 42,
        "status": "CAPTURING",
        "preset_id": "preset-classic",
        "started_at": "2026-11-17T09:55:00+07:00",
        "duration_seconds": 300,
        "updated_at": "2026-11-17T09:55:30+07:00"
      }
    ]
  }
}
```

### Response Headers

| Header | Nilai | Keterangan |
|---|---|---|
| `ETag` | `"sha256hash"` | Hash konten — gunakan di `If-None-Match` |
| `X-Poll-Interval` | `60` | Saran interval polling (detik) |
| `Cache-Control` | `private, no-store` | Tidak di-cache proxy |
| `Vary` | `Authorization` | Cache berbeda per user |

### Response 304 Not Modified

Jika frontend mengirim `If-None-Match: "hash-sebelumnya"` dan data tidak berubah, server mengembalikan **304 tanpa body** — hemat bandwidth ~90%.

### Response 401 Unauthorized

Token Sanctum tidak valid atau tidak ada.

---

## Mekanisme ETag (Polling Efisien)

```
Client                          Server
  |                               |
  |── GET /live-status ──────────>|
  |<── 200 OK + ETag: "abc123" ──|
  |                               |
  | (60 detik kemudian...)        |
  |── GET + If-None-Match: "abc123" ──>|
  |   (data tidak berubah)         |
  |<── 304 Not Modified ──────────|   ← body kosong, hemat bandwidth
  |                               |
  | (60 detik kemudian...)        |
  |── GET + If-None-Match: "abc123" ──>|
  |   (ada sesi baru)              |
  |<── 200 OK + ETag: "xyz789" ──|   ← data baru + ETag baru
```

### Implementasi di Frontend

```javascript
let lastEtag = null;

async function pollLiveStatus() {
  const headers = { Authorization: `Bearer ${token}` };
  if (lastEtag) headers['If-None-Match'] = lastEtag;

  const res = await fetch('/api/admin/sessions/live-status', { headers });

  if (res.status === 304) {
    // Data tidak berubah, tidak perlu update UI
    return;
  }

  if (res.ok) {
    lastEtag = res.headers.get('ETag');
    const { data } = await res.json();
    updateDashboard(data);
  }
}

// Poll setiap 60 detik sesuai X-Poll-Interval
setInterval(pollLiveStatus, 60_000);
pollLiveStatus(); // panggil segera saat halaman dimuat
```

---

## Status Sesi yang Ditampilkan

| Status | Muncul di live-status? | Keterangan |
|---|---|---|
| `PENDING` | ✅ Ya | Sesi baru dibuat, menunggu pembayaran/aktivasi |
| `ACTIVE` | ✅ Ya | Sesi aktif berjalan |
| `CAPTURING` | ✅ Ya | Sedang mengambil foto |
| `DECORATING` | ✅ Ya | Sedang memilih dekorasi |
| `DONE` | ❌ Tidak | Terminal — sesi selesai |
| `CANCELLED` | ❌ Tidak | Terminal — dibatalkan |
| `EXPIRED` | ❌ Tidak | Terminal — kedaluwarsa |

---

## Field Keterangan

| Field | Tipe | Keterangan |
|---|---|---|
| `kiosk_id` | string | ID kiosk |
| `session_id` | string | ID sesi (MongoDB ObjectId sebagai string) |
| `session_number` | int | Nomor urut sesi |
| `status` | string | Status saat ini |
| `preset_id` | string | ID preset yang dipakai |
| `started_at` | ISO8601\|null | Waktu sesi mulai aktif (null jika masih PENDING) |
| `duration_seconds` | int\|null | Durasi sejak `started_at` (atau `created_at` jika null) |
| `updated_at` | ISO8601\|null | Terakhir kali dokumen diupdate |

---

## File

- **Controller:** [`app/Http/Controllers/Admin/LiveStatusController.php`](../app/Http/Controllers/Admin/LiveStatusController.php)
- **Route:** [`routes/api.php`](../routes/api.php) — `GET /api/admin/sessions/live-status`
- **Tests:** [`tests/Feature/Admin/LiveStatusTest.php`](../tests/Feature/Admin/LiveStatusTest.php)

---

## Tests

| Test | Keterangan |
|---|---|
| `unauthenticated_request_returns_401` | 401 tanpa token |
| `authenticated_admin_dapat_akses_live_status` | 200 dengan token valid |
| `response_memiliki_struktur_data_yang_benar` | Struktur JSON benar |
| `response_ketika_tidak_ada_sesi_aktif` | active_count=0, kiosks=[] |
| `response_berisi_sesi_pending_aktif` | Sesi PENDING muncul |
| `response_berisi_sesi_active_capturing_decorating` | Semua status aktif muncul |
| `sesi_terminal_tidak_muncul_di_live_status` | DONE/CANCELLED/EXPIRED tidak muncul |
| `setiap_kiosk_memiliki_field_yang_lengkap` | Semua field hadir |
| `duration_seconds_terhitung_untuk_sesi_active` | Durasi ~600 detik untuk sesi 10 menit |
| `duration_seconds_fallback_ke_created_at_jika_started_at_null` | Fallback ke created_at |
| `filter_kiosk_id_hanya_mengembalikan_sesi_kiosk_itu` | Filter per kiosk |
| `filter_kiosk_id_yang_tidak_ada_mengembalikan_kosong` | Kiosk tidak ada → kosong |
| `response_menyertakan_etag_header` | ETag header ada |
| `response_menyertakan_x_poll_interval_header` | X-Poll-Interval: 60 |
| `permintaan_dengan_etag_yang_sama_mengembalikan_304` | 304 jika tidak ada perubahan |
| `etag_berbeda_setelah_ada_perubahan_sesi` | ETag berubah setelah sesi baru |
| `permintaan_dengan_etag_lama_mengembalikan_200_bukan_304` | 200 + data baru jika berubah |
| `as_of_adalah_timestamp_iso8601_yang_valid` | as_of valid ISO8601, dekat now |
| `session_id_adalah_string_valid` | session_id match _id sesi |
| `banyak_sesi_aktif_dari_berbagai_kiosk` | 5 kiosk aktif sekaligus |

**Total: 20 tests**

---

## Catatan Teknis

### Mengapa Polling, Bukan WebSocket?

1. **Hosting:** Polling kompatibel dengan semua jenis hosting (shared, VPS, cloud), tidak butuh proses yang berjalan terus seperti Reverb.
2. **Sederhana:** Tidak perlu instalasi package tambahan, konfigurasi channel, atau proses daemon.
3. **Cukup untuk beta:** Interval 60 detik sudah cukup untuk dashboard monitoring — sesi foto rata-rata berlangsung 5–15 menit.
4. **ETag efisien:** Jika tidak ada perubahan, response hanya 304 tanpa body — hemat bandwidth ~90%.

### Upgrade Path ke WebSocket (Masa Depan)

Jika tim memutuskan untuk upgrade ke WebSocket:
1. `composer require laravel/reverb`
2. `php artisan reverb:install`
3. Tambah `ShouldBroadcast` ke `SessionStatusChanged` event
4. Buat channel `App.Admin.Sessions`
5. Frontend subscribe ke channel, hentikan polling

> Perubahan ini backward-compatible — polling tetap bisa dipakai sebagai fallback.
