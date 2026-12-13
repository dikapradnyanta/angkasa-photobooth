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
          <h1 class="text-section text-on-surface mt-xs">Syarat &amp; Ketentuan</h1>
          <p class="text-xs text-on-surface-variant">Terakhir diperbarui: 25 Oktober 2026</p>
        </div>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">1. Ketentuan Sesi Photobooth</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Pengguna diwajibkan mematuhi panduan sesi di booth, termasuk batas durasi dekorasi dan jumlah jepretan yang ditentukan oleh masing-masing paket preset yang dipilih.
          </p>
        </section>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">2. Pembayaran dan Pengembalian Dana</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Semua pembayaran yang telah diverifikasi bersifat final. Jika terjadi kendala teknis pada mesin pencetak fisik (paper jam, tinta habis), staf operasional berhak melakukan cetak ulang tanpa biaya tambahan atau memberikan voucher sesi pengganti.
          </p>
        </section>

        <section class="flex flex-col gap-xs">
          <h2 class="text-title text-on-surface">3. Batasan Konten Foto</h2>
          <p class="text-md text-on-surface-variant max-w-prose text-pretty">
            Pengguna dilarang mengambil atau mengunggah konten bermuatan pornografi, kebencian SARA, atau konten terlarang menurut hukum yang berlaku di Republik Indonesia saat menggunakan fitur photobooth Angkasa.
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
