<template>
  <div class="min-h-dvh bg-surface text-ink flex flex-col items-center justify-between p-4 sm:p-8">

    <header class="w-full max-w-lg flex items-center gap-2.5 py-2">
      <div class="w-9 h-9 rounded-2xl bg-primary-container flex items-center justify-center">
        <span class="material-symbols-outlined text-on-primary text-[20px]">auto_awesome</span>
      </div>
      <div>
        <span class="font-semibold text-sm tracking-tight text-ink block">Angkasa</span>
        <span class="text-[11px] text-muted block -mt-1 font-medium">Photobooth Cloud</span>
      </div>
    </header>

    <main class="w-full max-w-lg my-auto">
      <div class="bg-surface-container-lowest border border-rule rounded-3xl p-8 text-center shadow-card">
        <div class="w-16 h-16 rounded-2xl bg-surface-container text-secondary flex items-center justify-center mx-auto mb-5">
          <span class="material-symbols-outlined text-[32px]">link_off</span>
        </div>
        <p class="text-[11px] font-semibold text-muted mb-2">Error 404</p>
        <h1 class="text-xl font-semibold text-ink mb-2">Halaman tidak ditemukan</h1>
        <p class="text-sm text-muted leading-relaxed mb-6">
          Tautan sesi tidak valid atau sudah tidak tersedia. Pindai ulang QR di booth untuk mendapatkan tautan yang benar.
        </p>
        <a
          :href="boothUrl"
          class="inline-flex items-center justify-center gap-2 py-3 px-6 rounded-full text-sm font-semibold text-on-primary bg-primary-container hover:bg-ink transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
          <span>Kembali ke booth</span>
        </a>
      </div>
    </main>

    <footer class="w-full max-w-lg text-center py-4 text-[11px] text-muted border-t border-rule">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
import { appUrl, stripTrailingSlash } from '@/config/urls'

const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))
</script>
