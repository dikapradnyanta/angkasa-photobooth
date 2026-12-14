<template>
  <div class="min-h-screen bg-surface flex flex-col items-center justify-center gap-xl p-xl text-center">
    <div class="flex items-center gap-sm">
      <span class="w-9 h-9 rounded-full bg-surface-container-lowest border border-rule flex items-center justify-center shrink-0">
        <AngkasaLogo :size="20" />
      </span>
      <span class="text-sm font-semibold text-on-surface">Angkasa Photostudio Kiosk</span>
    </div>

    <div class="kiosk-card w-full max-w-md p-2xl flex flex-col items-center gap-lg">
      <div class="w-16 h-16 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center">
        <span class="material-symbols-outlined text-[32px]">explore_off</span>
      </div>
      <div class="flex flex-col gap-2xs">
        <span class="text-xs font-semibold text-secondary">Error 404</span>
        <h1 class="text-section font-semibold text-on-surface">Halaman Kiosk Tidak Ditemukan</h1>
        <p class="text-sm text-on-surface-variant">
          Halaman yang kamu buka tidak tersedia. Kembali ke layar utama untuk memulai sesi baru.
        </p>
      </div>
      <router-link to="/" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        <span>Kembali ke Layar Utama</span>
      </router-link>
    </div>
  </div>
</template>

<script setup>
import AngkasaLogo from '@/components/AngkasaLogo.vue'
</script>
