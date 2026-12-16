<template>
  <div class="min-h-dvh bg-surface text-on-surface flex flex-col items-center justify-between p-md sm:p-lg font-sans">

    <header class="w-full max-w-lg flex items-center gap-xs py-2">
      <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0">
        <AngkasaLogo :size="20" />
      </span>
      <div class="flex flex-col">
        <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Angkasa</span>
        <span class="font-xs text-xs text-secondary leading-tight">Studio Bilik Terhubung</span>
      </div>
    </header>

    <main class="w-full max-w-lg my-auto py-lg">
      <div class="bg-surface-container-lowest border border-rule rounded-md p-lg text-center shadow-[0_8px_30px_rgba(21,16,47,0.08)]">
        <div class="w-14 h-14 rounded-full bg-surface-container text-secondary flex items-center justify-center mx-auto mb-md">
          <span class="material-symbols-outlined text-[32px]" aria-hidden="true">link_off</span>
        </div>
        <p class="font-xs text-xs text-on-surface-variant mb-2xs">Error 404</p>
        <h1 class="font-xl text-xl text-on-surface font-semibold mb-xs">Halaman tidak ditemukan</h1>
        <p class="font-xs text-xs text-on-surface-variant leading-relaxed mb-lg text-pretty">
          Tautan sesi tidak valid atau sudah tidak tersedia. Pindai ulang QR di booth untuk mendapatkan tautan yang benar.
        </p>
        <a
          :href="boothUrl"
          class="inline-flex items-center justify-center gap-xs min-h-11 px-lg rounded-full bg-primary-container text-on-primary-container font-xs text-xs font-semibold hover:bg-primary transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
          <span>Kembali ke booth</span>
        </a>
      </div>
    </main>

    <footer class="w-full max-w-lg text-center py-md font-xs text-xs text-on-surface-variant border-t border-rule">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
import { appUrl, stripTrailingSlash } from '@/config/urls'
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'

const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))
</script>
