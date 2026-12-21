<template>
  <div class="min-h-screen bg-surface flex flex-col">
    <Navbar />

    <main class="flex-1 w-full max-w-[760px] mx-auto px-lg py-xl">
      <article class="bg-surface-container-lowest border border-rule rounded-md p-xl shadow-card flex flex-col gap-lg">
        <div class="flex flex-col gap-xs pb-md border-b border-rule">
          <router-link
            to="/beranda"
            class="inline-flex items-center gap-2xs text-xs text-secondary hover:underline w-fit"
          >
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
            Kembali ke Beranda
          </router-link>
          <h1 class="text-section text-on-surface mt-xs">Kebijakan Privasi</h1>
          <p class="text-xs text-on-surface-variant">Terakhir diperbarui: 25 Oktober 2026</p>
        </div>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">1. Penyimpanan Foto Sesi</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Foto yang diambil di bilik booth dan hasil dekorasi disimpan secara privat di penyimpanan awan terenkripsi selama 24 jam agar pengunjung dapat mengunduh resolusi tinggi dari tautan berbagi.
          </p>
        </section>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">2. Penghapusan Otomatis</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Setelah masa aktif 24 jam berakhir, seluruh berkas foto asli dan photostrip dihapus otomatis dari server kami. Kami tidak menggunakan foto pengguna untuk pelatihan AI atau promosi tanpa izin tertulis.
          </p>
        </section>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">3. Data Pembayaran</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Transaksi QRIS diproses langsung melalui mitra pembayaran resmi Midtrans. AngkasaBooth hanya menyimpan status lunas dan ID transaksi untuk keperluan pencatatan riwayat sesi operator.
          </p>
        </section>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">4. Hak Pengguna</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Anda berhak meminta penghapusan instan atas foto Anda dengan menghubungi operator booth atau mengirimkan email ke privasi@angkasabooth.com beserta nomor ID sesi Anda.
          </p>
        </section>
      </article>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import Navbar from '@/components/Navbar.vue'
import Footer from '@/components/Footer.vue'
</script>
