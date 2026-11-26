# ADR-001: Keputusan Pertanyaan Terbuka Backend, Rumus Metrik, & Kebijakan Operasional (AB-1)

> **Status:** Disetujui (Approved)  
> **Tanggal:** 20 November 2026  
> **Pengambil Keputusan (PM):** Dika Pradnyanta (Project Lead / PM)  
> **Terkait Task Board:** [AB-1 — Putuskan pertanyaan terbuka backend (rumus metrik, delta, target, refund, retention)](https://app.notion.com/p/Putuskan-pertanyaan-terbuka-backend-rumus-metrik-delta-target-refund-retention-3ea1d2eab4df8106b3cbcbaf4267a04f)  
> **Referensi Tambahan:** AB-53 (Metrik Selesai), AB-54 (Tombol Unduh), AB-14 (Invoice), AB-17 (Dashboard Summary)  

---

## 🎯 Latar Belakang

Pada tahap perancangan awal arsitektur backend AngkasaBooth (Laravel 11 + MongoDB Atlas) dan frontend Admin Dashboard (Vue.js 3), terdapat sejumlah pertanyaan terbuka mengenai rumus perhitungan metrik, perilaku komparasi statistik, penanganan hardware printer, serta kebijakan retensi dan pengembalian dana (refund). 

Dokumen *Architecture Decision Record (ADR)* ini merangkum ketetapan final dari Project Manager (PM) sebagai pedoman resmi implementasi bagi tim backend dan frontend.

---

## 📋 Ringkasan Keputusan Resmi

### 1. Rumus Metrik "Sesi Berhasil Selesai" (Tanpa Pelacakan Fisik Printer)
- **Konteks:** Pencetakan foto pada Booth Web App dilakukan via antarmuka browser (`window.print()`). Hardware printer DNP tidak menyediakan koneksi dua arah (telemetri polling status kertas/tinta) ke backend cloud.
- **Ketetapan:**
  - Status sesi dinyatakan **Berhasil Selesai (`COMPLETED`)** saat pembayaran telah diverifikasi `PAID` via webhook Midtrans dan foto komposit telah berhasil digenerate/diunggah ke storage cloud.
  - Sesi yang gagal bayar atau kedaluwarsa dicatat sebagai status `EXPIRED` / `CANCELLED`.
  - **Formula Rasio Keberhasilan:**
    $$\text{Rasio Sesi Berhasil} = \left(\frac{\text{Jumlah Sesi COMPLETED}}{\text{Total Sesi Diinisiasi}}\right) \times 100\%$$
  - Label di antarmuka admin dashboard diselaraskan menjadi: **"Selesai (Siap Cetak / Tercetak)"**.

### 2. Perhitungan Delta Statistik ("vs Kemarin")
- **Konteks:** Jika membandingkan performa hari ini pada jam 10:00 pagi dengan total akumulasi kemarin selama 24 jam penuh, metrik delta akan selalu bernilai negatif besar dan memberikan interpretasi yang bias bagi operator.
- **Ketetapan:**
  - **Mode Realtime Hari Ini:** Perhitungan komparasi delta persentase menggunakan **metode *time-of-day comparable*** (perbandingan hingga jam/menit yang sama kemarin):
    $$\text{Delta Hari Ini (\%)} = \left(\frac{\text{Metrik Jam 00:00 s.d. Sekarang}}{\text{Metrik Kemarin Jam 00:00 s.d. Jam yang Sama}} - 1\right) \times 100\%$$
  - **Mode Laporan Harian Tutup Buku (End-of-Day):** Menggunakan perbandingan 24 jam penuh (kemarin vs 2 hari lalu).

### 3. Target Harian per Booth
- **Ketetapan:**
  - Nilai target default adalah **50 sesi per hari** per bilik (*booth*).
  - Target disimpan pada koleksi MongoDB `settings` (kunci: `daily_session_target`) dan dapat dikonfigurasi secara dinamis oleh admin melalui menu Pengaturan Dashboard.
  - Persentase ketercapaian target dihitung:
    $$\% \text{ Tercapai} = \min\left(100\%, \left(\frac{\text{Sesi Hari Ini}}{\text{Target Harian}}\right) \times 100\%\right)$$

### 4. Manajemen Multi-Booth & Header Kiosk
- **Ketetapan:**
  - Setiap bilik foto memiliki identifier unik `booth_id` (contoh: `BOOTH-ATRIUM-01`).
  - Transaksi sesi dan aset roll-up terikat pada `booth_id`.
  - Header Dashboard menampilkan status kiosk aktif yang sedang dipilih dengan opsi filter agregat ("Semua Booth") atau bilik spesifik.

### 5. Penyedia Gerbang Pembayaran (Payment Gateway)
- **Ketetapan:**
  - Menggunakan **Midtrans QRIS (Mode Sandbox)** untuk simulasi transaksi yang realistis dan idempoten.
  - QRIS dinamis di-generate langsung per sesi dengan nominal pas (tanpa kode unik manual yang membingungkan pelanggan).
  - Status pembayaran disinkronkan asinkron melalui endpoint webhook aman (`POST /api/v1/webhooks/midtrans`) yang memverifikasi SHA-512 signature hash.

### 6. Kebijakan Refund (Pengembalian Dana)
- **Ketetapan:**
  - **Manual Refund:** Pengembalian dana akibat insiden fisik (kertas macet, lampu studio mati, pembatalan pelanggan) ditangani secara **manual** oleh operator/admin di lokasi.
  - Admin menandai sesi dengan aksi *Price Override / Void* di dashboard beserta catatan alasan (`price_note`) untuk keperluan audit log.
  - Tidak ada mekanisme auto-refund instan ke rekening pelanggan guna memitigasi risiko penyalahgunaan sistem (*abuse*).

### 7. Lokasi Storage Foto & Kebijakan Retensi (Retention Policy)
- **Ketetapan:**
  - **Penyimpanan Utama:** **Cloudinary Storage** (`angkasabooth/sessions/{session_id}/`).
  - **Koneksi Google Drive Admin:** Ditangguhkan ke fase lanjutan / Di Luar Cakupan (Beta) sesuai kesepakatan cakupan tugas kuliah.
  - **Masa Retensi Foto Pelanggan:** Foto digital pelanggan disimpan selama **30 hari kalender**.
  - Tautan berbagi publik pelanggan (`/share/:token`) valid selama 30 hari. Setelah masa retensi terlampaui, job scheduler Laravel (`sessions:cleanup-retention`) secara otomatis menghapus file foto dari Cloudinary untuk menjaga efisiensi kapasitas storage.

---

## 🚀 Dampak pada Pengembangan

1. **Backend Laravel:**
   - Menyediakan endpoint statistik dashboard sesuai formula time-of-day.
   - Menggunakan Midtrans webhook untuk transisi status otomatis `PAYMENT_PENDING` $\rightarrow$ `PAID` $\rightarrow$ `COMPLETED`.
   - Menjalankan scheduler retensi 30 hari.
2. **Frontend Dashboard:**
   - Menampilkan badge "Selesai", delta komparatif yang informatif, dan tombol ekspor CSV untuk laporan riwayat.
