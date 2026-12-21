# 📱 Decoration Client — PWA & Canvas Editor

Dokumen ini menjelaskan bagian **Decoration Client** (`frontend/decoration`) yang
menjadi PWA installable: service worker, offline shell, ikon, dan alur editor
dekorasi yang dipakai pengunjung di HP.

> Task terkait: **AB-32** (Fase F2 — Alur Sesi).

---

## 1. Ringkasan

| Aspek | Nilai |
|-------|-------|
| Lokasi kode | `frontend/decoration` |
| Host | `https://deco.angkasa.digital` (production) · `https://staging-deco.angkasa.digital` (staging) |
| Build | Vercel (static), auto-deploy dari push ke branch `staging` / `main` |
| Service worker | `frontend/decoration/public/sw.js` |
| Manifest | `frontend/decoration/public/manifest.webmanifest` |
| Ikon | `frontend/decoration/public/icons/` (`icon-192`, `icon-512`, `icon-maskable-512`, `apple-touch-icon`) |
| Registrasi SW | `src/main.js` → `registerServiceWorker()` |
| Install prompt | `src/composables/usePwaInstall.js` → `watchInstallPrompt()` / `promptInstall()` |

> Service worker **tidak** didaftarkan di mode dev (`import.meta.env.DEV` check),
> supaya tidak mengganggu hot-reload Vite. Untuk menguji SW, pakai
> `npm run build && npm run preview`.

---

## 2. Alur Layar

`src/views/MobileEditorView.vue` menjadi satu view dengan beberapa `screen`:

```
?share_token=xxx
        │
        ▼
   ┌─────────┐   tombol "Mulai Menghias"
   │ welcome │ ──────────────────────┐
   └─────────┘                       ▼
                              ┌─────────────┐  tombol "Selesai"
                              │   editor    │ ──────────────┐
                              │ (EditorDock)│               ▼
                              └─────────────┘        ┌──────────┐
                                   ▲                  │ preview  │
                                   └──── "Kembali" ────│          │
                                                      └──────────┘
                                                        │ "Lanjut ke Pembayaran"
                                                        ▼
                                                  ┌──────────┐
                                                  │ payment  │ (QRIS)
                                                  └──────────┘
                                                        │ sudah paid
                                                        ▼
                                                  ┌──────────┐
                                                  │ success  │
                                                  └──────────┘
```

| Screen | Komponen | Isi |
|--------|----------|-----|
| `welcome` | `WelcomeScreen.vue` | Header Angkasa, timer sesi, preview photostrip, paket, tombol mulai |
| `editor` | `EditorDock.vue` + `Print4RCanvas.vue` | Canvas 4R + dock bawah 4 tab (Stiker / Teks / Filter / Frame) |
| `preview` | `Print4RCanvas.vue` | Pratinjau hasil cetak + tombol lanjut pembayaran |
| `payment` | `PaymentScreen.vue` | QRIS, tautan QR (satu baris), polling status |
| `success` | `PaymentSuccessScreen.vue` | Konfirmasi pembayaran + tombol unduh/bagikan |

---

## 3. Service Worker (`public/sw.js`)

### 3.1 Strategi cache

| Jenis request | Strategi |
|---------------|----------|
| Navigasi (`mode === 'navigate'`) | **network-first**, fallback ke cache, lalu `/index.html` |
| Aset statik (JS/CSS/gambar/font) | **stale-while-revalidate** — sajikan cache dulu, perbarui di background |
| `/api/`, `/v1/`, `/client/` | **tidak pernah di-cache** (data sesi & pembayaran tidak boleh bocor) |
| Request cross-origin | dilewati |

### 3.2 Dua cache

```
angkasabooth-shell-v1     → app shell (index.html, manifest, ikon)
angkasabooth-runtime-v1  → hasil request runtime
```

### 3.3 ⚠️ Wajib naikkan `VERSION` setiap deploy

`const VERSION = 'v1'` di `sw.js` adalah nama cache. Handler `activate` menghapus
seluruh cache yang namanya tidak cocok, jadi **cache lama hanya dibuang kalau
`VERSION` dinaikkan**.

```js
// frontend/decoration/public/sw.js
const VERSION = 'v2'   // naikkan tiap kali bundle berubah besar
```

Tanpa menaikkan `VERSION`, perangkat pengguna bisa tetap melihat UI lama
(terutama yang sudah pernah membuka app dalam mode standalone).

### 3.4 Memaksa update di perangkat QA

1. DevTools → Application → Service Workers → **Unregister**.
2. DevTools → Application → Cache Storage → hapus `angkasabooth-shell-*` dan
   `angkasabooth-runtime-*`.
3. Hard reload (`Ctrl+Shift+R`).

---

## 4. Manifest & Ikon

`public/manifest.webmanifest`:

```json
{
  "name": "AngkasaBooth Decoration",
  "short_name": "AngkasaBooth",
  "start_url": "/?share_token=",
  "scope": "/",
  "display": "standalone",
  "orientation": "portrait",
  "background_color": "#f7f5fb",
  "theme_color": "#15102f"
}
```

`start_url` memuat `?share_token=` — token asli ditambahkan saat booth membuat
tautan, jadi app yang ter-install tetap bisa dibuka dari sesi yang sedang berjalan.

### 4.1 Regenerasi ikon

Ikon dibuat dari geometri logo Angkasa yang sama dengan
`frontend/shared/src/components/AngkasaLogo.vue`:

```bash
cd frontend/decoration
pip install pillow
python scripts/make_pwa_icons.py
```

Script menulis ulang `public/icons/*.png`. Kalau geometri logo berubah di
`AngkasaLogo.vue`, perbarui konstanta `RECTS` / `ORBIT` / `DOTS` di script lalu
jalankan ulang.

---

## 5. Verifikasi

```bash
cd frontend/decoration
npm run lint:vue      # bersih
npm run test:unit     # 31 test
npm run build
npm run preview       # buka http://localhost:4173
```

Cek manual di browser (DevTools → Application):

- [ ] Service worker terdaftar (`Status: activated`)
- [ ] Manifest terbaca, tidak ada error ikon
- [ ] DevTools → Offline → reload → shell tetap terbuka
- [ ] Install prompt muncul di Chrome/Edge (ikon install di address bar)
- [ ] `/api/health` tidak masuk ke Cache Storage

---

## 6. Troubleshooting

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| UI lama masih tampil padahal sudah deploy | `VERSION` di `sw.js` tidak dinaikkan | naikkan `VERSION`, lalu unregister SW di perangkat QA |
| Install prompt tidak muncul | SW belum aktif / `beforeinstallprompt` sudah dipakai | tunggu SW aktif, reload sekali; pastikan bukan mode incognito |
| Ikon app bawaan Android, bukan logo Angkasa | `icon-192/512` belum ter-deploy | jalankan `make_pwa_icons.py`, deploy ulang, hapus cache |
| App offlineBlank putih | `/index.html` tidak ada di cache | cek `SHELL_ASSETS` di `sw.js` |
| Sesi/pembayaran error setelah offline | request `/client/` sengaja tidak di-cache | memang/by design — butuh koneksi |

---

## 7. Deploy

Frontend decoration di-deploy otomatis oleh **Vercel** saat ada push ke branch
`staging` atau `main`. Tidak ada build di VPS untuk frontend.

Panduan lengkap deploy (backend + frontend + troubleshooting):
[`docs/deploy/DEPLOY-ULANG-STAGING-PROD.md`](../deploy/DEPLOY-ULANG-STAGING-PROD.md).
