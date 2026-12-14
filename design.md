# Design Reference — AngkasaBooth

The locked design system. Every page, mockup and new screen reads this first.
Source of truth for values: `frontend/shared/src/styles/tokens.css` (CSS vars) and each app's `tailwind.config.js` (Tailwind names). This file explains **what to use and when**; it does not replace those files.

---

## 1. Project Info

**AngkasaBooth** — aplikasi photobooth multiplatform untuk acara (wisuda, ulang tahun, wedding, event kampus).

Alur pengguna:

1. Operator membuka **Booth Kiosk** di layar sentuh, mengambil foto dengan kamera live.
2. Sesi dibuat, muncul **QR code**.
3. Pengunjung scan QR di ponsel → **Decoration Client (PWA)**.
4. Pengunjung menghias foto (stiker, teks, frame) dari ponsel sendiri.
5. Pembayaran **Midtrans QRIS**, lalu unduh / bagikan hasil.
6. Admin memantau statistik, pendapatan, preset, aset, dan riwayat lewat **Admin Dashboard**.

### Tiga produk

| Produk | Folder | Stack | Fungsi |
|---|---|---|---|
| Booth Web App (kiosk) | `frontend/booth` | Vue 3 + Vite + Pinia | Kamera live, ambil foto, upload, tampilkan QR |
| Decoration Client (PWA) | `frontend/decoration` | Vue 3 + Vite | Editor foto di HP pengunjung, bayar, unduh/bagikan |
| Admin Dashboard | `frontend/dashboard` | Vue 3 + Vite | Landing, auth, statistik, preset, aset, riwayat, pengaturan |

Backend: Laravel 11 + Sanctum + MongoDB Atlas + Cloudinary + Midtrans + Laravel Reverb.
Bahasa UI: **Indonesia**. Nada: ramah, ringkas, tidak teknis.

### Environment / URL

| Env | Dashboard | Booth | Decoration | API |
|---|---|---|---|---|
| Staging | `staging-dashboard.angkasa.digital` | `staging-photobooth.angkasa.digital` | `staging-deco.angkasa.digital` | `staging-api.angkasa.digital/api/v1` |
| Production | `dashboard.angkasa.digital` | `photobooth.angkasa.digital` | `deco.angkasa.digital` | `api.angkasa.digital/api/v1` |
| Local | `localhost:5175` | `localhost:5173` | `localhost:5174` | `localhost:8000` |

---

## 2. Design Identity

| Aspek | Nilai |
|---|---|
| Genre | modern-minimal |
| Mood | tenang, bersih, premium, lembut — bukan neon/ramai |
| Theme | light only (tidak ada dark mode aktif; `darkMode: "class"` hanya konfigurasi) |
| Warna | plum ink (`#15102f`) + lilac accent (`#5854a6`) di atas paper lilac (`#f7f5fb`) |
| Tipografi | Plus Jakarta Sans (display & body sama), weight 300–700 |
| Ikon | Google Material Symbols Outlined |
| Bentuk | kartu radius 20px / Tailwind `rounded-lg` (2rem), tombol pill |
| Elevation | shadow lembut lilac, tidak pernah hitam pekat |
| Motion | halus, satu reveal maksimal, hormati `prefers-reduced-motion` |
| Posture | app screen "kept" (dashboard, kiosk); landing boleh lebih ekspresif ("Stage") |

Karakter khas: **photostrip**. Elemen foto strip sedikit miring, bertumpuk, dengan bayangan lembut dan caption kecil — dipakai di landing dan state kosong.

---

## 3. Design Tokens

### 3.1 Color

| Token | Value | Peran |
|---|---|---|
| `--color-paper` | `#f7f5fb` | Background halaman (utama) |
| `--color-paper-2` | `#efecf7` | Surface sekunder, hover lembut |
| `--color-paper-3` | `#e4dff2` | Surface ketiga, border tebal |
| `--color-ink` | `#15102f` | Teks utama, primary |
| `--color-ink-2` | `#2a2545` | Teks judul sekunder, tombol primary |
| `--color-muted` | `#5c5773` | Teks sekunder / caption |
| `--color-rule` | `#d8d3e6` | Garis, border, divider |
| `--color-accent` | `#5854a6` | Aksen lilac, link, focus |
| `--color-accent-ink` | `#fbf9ff` | Teks di atas accent |
| `--color-focus` | `#5854a6` | Ring focus (`outline-offset: 2px`) |
| `--color-success` | `#2f6b4f` | Status sukses |
| `--color-success-container` | `#dcefe3` | Background badge sukses |
| `--color-on-success-container` | `#1d4a35` | Teks badge sukses |
| `--color-warning` | `#8a5a12` | Status menunggu / peringatan |
| `--color-warning-container` | `#f7ecd8` | Background badge warning |
| `--color-on-warning-container` | `#5f3d09` | Teks badge warning |
| `--color-error` | `#a12a2a` | Status gagal / bahaya |
| `--color-error-container` | `#f9e0e0` | Background badge error |
| `--color-on-error-container` | `#6f1c1c` | Teks badge error |

Aturan warna:
- Jangan tambah warna baru. Status memakai pasangan `*-container` + `on-*-container`.
- Aksen lilac (`#5854a6`) hanya untuk penekanan, link, ikon kecil, focus; bukan untuk blok besar.
- Teks selalu `ink` / `ink-2` / `muted`; jangan abu-abu netral di luar token.

### 3.2 Typography

Font stack: `"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif`.
Display weight `600`, tracking display `-0.02em`. Body line-height `1.55`.

| Token | Size | Contoh pemakaian |
|---|---|---|
| `--text-xs` | 0.75rem | label, caption, badge |
| `--text-sm` | 0.875rem | body kecil, tombol |
| `--text-md` | 1rem | body default |
| `--text-lg` | 1.125rem | lead / paragraf pembuka |
| `--text-xl` | 1.375rem | judul kartu |
| `--text-2xl` | 1.75rem | judul section |
| `--text-3xl` | 2.25rem | heading halaman |
| `--text-display-s` | 2.5rem | display mobile |
| `--text-display` | 3.25rem | hero desktop |
| `--text-section` | 2rem | section title |
| `--text-title` | 1.25rem | card title |
| `--text-lead` | 1.125rem | subjudul |

Aturan: maksimal 2–3 ukuran per layar; angka statistik memakai `tabular-nums` (`.num` / `.figure`).

### 3.3 Spacing

| Token | Value |
|---|---|
| `--space-3xs` | 2px |
| `--space-2xs` | 4px |
| `--space-xs` | 8px |
| `--space-sm` | 12px |
| `--space-md` | 16px |
| `--space-lg` | 24px |
| `--space-xl` | 40px |
| `--space-2xl` | 64px |
| `--space-3xl` | 96px |
| `--space-4xl` | 144px |

### 3.4 Radius & Shadow

| Token | Value | Peran |
|---|---|---|
| `--radius-card` | 20px | kartu, panel, modal |
| `--radius-pill` | 999px | tombol, badge, chip |
| `--rule-hair` | 1px | garis |
| `--shadow-card` | `0 8px 30px rgba(21,16,47,.08)` | elevasi kartu |

Tailwind shadow: `shadow-soft-sm` `0 4px 16px rgba(42,37,69,.04)`, `shadow-soft-md`, `shadow-soft-lg`, `shadow-soft-xl`.

### 3.5 Motion

| Token | Value |
|---|---|
| `--ease-out` | `cubic-bezier(0.16, 1, 0.3, 1)` |
| `--ease-in` | `cubic-bezier(0.7, 0, 0.84, 0)` |
| `--ease-in-out` | `cubic-bezier(0.65, 0, 0.35, 1)` |
| `--dur-micro` | 120ms |
| `--dur-short` | 220ms |
| `--dur-long` | 420ms |

Aturan: transisi state saja (hover, fade, accordion). Satu reveal saat halaman masuk. `prefers-reduced-motion: reduce` → semua animasi berhenti.

### 3.6 Layout & Z-index

| Token | Value |
|---|---|
| `--container` | 1440px |
| `--gutter` | 64px (≤60rem: 24px, ≤40rem: 16px) |
| `--gap-columns` | 32px |
| z-index | base 1, raised 10, dropdown 100, sticky 200, sticky-nav 300, modal 400, toast 500, tooltip 600 |

---

## 4. Tailwind Naming

Setiap app punya `tailwind.config.js` identik (Material-3 style names):

| Tailwind | Token asal | Hex |
|---|---|---|
| `bg-surface` / `bg-background` | `--color-paper` | `#f7f5fb` |
| `bg-surface-container-lowest` | — | `#fbfaff` |
| `bg-surface-container-low` | — | `#f3f3f5` |
| `bg-surface-container` | — | `#eeeef0` |
| `bg-surface-container-high` | — | `#e8e8ea` |
| `text-on-surface` | `--color-ink` | `#15102f` |
| `text-ink` / `bg-primary` | `--color-ink` | `#15102f` |
| `bg-primary-container` | `--color-ink-2` | `#2a2545` |
| `text-muted` / `text-on-surface-variant` | `--color-muted` | `#5c5773` |
| `border-rule` | `--color-rule` | `#d8d3e6` |
| `bg-secondary` / `text-secondary` | `--color-accent` | `#5854a6` |
| `bg-secondary-fixed` | — | `#e3dfff` |
| `bg-secondary-fixed-dim` | — | `#c4c0ff` |
| `bg-success-container` / `text-success` | success | `#dcefe3` / `#2f6b4f` |
| `bg-warning-container` | warning | `#f7ecd8` |
| `bg-error-container` / `bg-error` | error | `#f9e0e0` / `#a12a2a` |
| `font-sans` | `--font-body` | Plus Jakarta Sans |
| `rounded` | — | 1rem |
| `rounded-lg` | — | 2rem (32px) |
| `rounded-xl` | — | 3rem (48px) |
| `rounded-full` | — | 9999px |
| `shadow-soft-*` | — | shadow lilac |

Catatan: `rounded-lg` Tailwind proyek ini **2rem**, bukan default 0.5rem. Kartu biasanya `rounded-lg`; tombol `rounded-full`.

---

## 5. Components

Shared UI ada di `frontend/*/src/components/ui/` (duplikat per app, gaya sama).

### Button (`ui/Button.vue`)
- Primary: `bg-primary-container` (`#2a2545`) + `text-on-primary` + pill + `shadow-soft-sm`.
- Secondary: `bg-secondary-fixed` (`#e3dfff`) + `text-primary`.
- Outline: `border` + `bg-surface-container-lowest`.
- Ghost: teks `on-surface-variant`, hover surface.
- Danger: `bg-error` + `text-on-error`.
- Size: `sm` (px-3 py-1.5), `md` (px-4 py-2.5), `lg` (px-6 py-3.5). Radius `full` default.
- Selalu ada `:focus-visible` outline accent, `active:scale-[0.98]`, disabled opacity 50%.

### Badge (`ui/Badge.vue`)
Varian `primary`, `secondary`, `success`, `warning`, `error`, `neutral`; size `xs`/`sm`/`md`; opsional `dot` dan ikon Material. Dipakai untuk status sesi/pembayaran.

### Card, Input, Skeleton
`ui/Card.vue` — surface putih/paper dengan `rounded-lg` + `shadow-soft-md`.
`ui/Input.vue` — border rule, focus ring accent, label kecil muted.
`ui/Skeleton.vue` — loading placeholder `bg-surface-container` berdenyut.

### Komponen domain
- `ToastNotification.vue` — toast pojok, sukses/warning/error.
- `SessionExpiryTimer.vue` — hitung mundur sesi.
- `Print4RCanvas.vue` — render hasil cetak 4R.
- `FramePreview.vue` — preview frame/slot foto.
- `CopyField.vue` — teks + tombol salin.
- `AngkasaLogo.vue` — logo wordmark.

### Kontrol ukuran
- Web app (dashboard/landing): tombol 44px tinggi, input 44px.
- Kiosk & editor sentuh: minimal 44px hit target, kontrol visual boleh 36–40px.

---

## 6. Halaman / Route

### Booth (`frontend/booth`)
| Route | Halaman |
|---|---|
| `/` | Kiosk: kamera live, countdown, ambil foto, QR sesi |
| `/editor` | Editor mobile (share token) |
| `/auth/handoff` | Handoff autentikasi |
| `*` | NotFound |

### Decoration (`frontend/decoration`)
| Route | Halaman |
|---|---|
| `/` | Mobile editor (butuh `share_token`) |
| `/editor` | Editor langsung |
| `/share/:token` | Unduh / bagikan hasil |
| `*` | NotFound |

### Dashboard (`frontend/dashboard`)
| Route | Halaman |
|---|---|
| `/`, `/beranda` | Landing marketing (hero photostrip, cara kerja, fitur, harga) |
| `/kebijakan-privasi` | Privacy |
| `/syarat-ketentuan` | Terms |
| `/admin/login`, `/admin/daftar` | Auth admin |
| `/admin/ringkasan` | Statistik & pendapatan |
| `/admin/preset` | Manajemen preset/frame |
| `/admin/aset` | Manajemen aset (stiker, font) |
| `/admin/riwayat` | Riwayat transaksi/sesi |
| `/admin/pengaturan` | Pengaturan akun/booth |
| `/auth/callback`, `/auth/error` | OAuth callback & error |
| `*` | 404 |

### State wajib tiap layar
`loading` (skeleton), `empty` (ilustrasi/teks ramah + CTA), `error` (pesan jelas + aksi ulang), `success`.

---

## 7. Mockup Reference (`angkasa-web/`)

123 file HTML statis — **referensi visual saja**, bukan kode produksi. Token di mockup memakai paper `#fcf8ff`; produksi memakai `#f7f5fb`. Ikuti `tokens.css`.

| Prefix | Isi |
|---|---|
| `l1_`, `l2_` | Landing desktop & mobile, menu mobile |
| `l3_`, `l4_` | Privacy, Terms |
| `p0a_`–`p0c_` | Menyambungkan sesi, sesi terhubung, QR tidak valid |
| `p1_`, `p1e_` | Editor: tab teks/stiker/gambar, error & dialog |
| `p2_` | Layer panel |
| `p3_`, `p3_error` | Invoice, gagal dimuat |
| `p4_`–`p4_*` | Menunggu bayar, metode bayar, verifikasi |
| `p5_`, `p6a_`–`p6c_` | Lunas, gagal, pending, kedaluwarsa |
| `p7_` | Unduh, memuat, tersimpan, bagikan |
| `p8_`, `p9_` | Tautan kedaluwarsa, sesi berakhir |
| `g2_`–`g6_` | Toast, skeleton, 500, 404, offline |
| `px_offline` | Offline global |

`angkasa-web/index.html` = landing lengkap; `screens.html` = indeks semua layar.

---

## 8. Rules

**Do**
- Pakai token/var yang ada; jangan hardcode hex baru.
- Background paper, kartu putih/`surface-container-lowest`, garis rule tipis.
- Satu aksen lilac per layar untuk aksi utama.
- Ikon Material Symbols Outlined, ukuran 16–24px, `FILL 0` (kecuali status aktif).
- Bahasa Indonesia, kalimat pendek, angka pakai `tabular-nums`.
- Uji kontras WCAG AA; focus ring selalu terlihat.

**Don't**
- Jangan pakai gradient ramai, neon, atau warna di luar palet.
- Jangan bikin dark theme.
- Jangan pakai font selain Plus Jakarta Sans.
- Jangan pakai sudut tajam pada tombol/kartu.
- Jangan animasi berlebihan atau parallax berat.
- Jangan tampilkan error teknis mentah ke pengguna.

---

## 9. Prompt Singkat untuk AI Lain

> Build screens for **AngkasaBooth**, an Indonesian photobooth app. Modern-minimal, light only, calm and premium. Background `#f7f5fb`; text `#15102f` / `#5c5773`; accent lilac `#5854a6`; borders `#d8d3e6`; success `#2f6b4f`, warning `#8a5a12`, error `#a12a2a`. Font Plus Jakarta Sans (display 600, tracking -0.02em). Cards: 20–32px radius, soft lilac shadow `0 8px 30px rgba(21,16,47,.08)`. Buttons: pill, primary plum `#2a2545` with white text, 44px tall. Icons: Material Symbols Outlined. Motion: 220ms ease-out, state changes only, respect reduced motion. Use Indonesian copy. Signature visual: slightly rotated overlapping photostrips with soft shadows. Match existing routes and states (loading, empty, error, success) in `design.md` §6.
