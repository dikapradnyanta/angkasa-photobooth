<template>
  <div class="min-h-screen bg-[#070512] text-white flex flex-col items-center justify-between p-4 sm:p-8 relative overflow-hidden font-sans">
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-purple-600/20 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-pink-600/15 rounded-full blur-[120px] pointer-events-none"></div>

    <header class="w-full max-w-lg flex items-center gap-2.5 py-2 relative z-10">
      <div class="w-9 h-9 rounded-2xl bg-gradient-to-tr from-purple-600 to-pink-500 flex items-center justify-center shadow-lg shadow-purple-500/30">
        <span class="material-symbols-outlined text-white text-[20px]">auto_awesome</span>
      </div>
      <div>
        <span class="font-bold text-sm tracking-tight text-white block">Angkasa</span>
        <span class="text-[9px] uppercase tracking-widest text-purple-300 block -mt-1 font-semibold">Photobooth Cloud</span>
      </div>
    </header>

    <main class="w-full max-w-lg my-auto relative z-10">
      <div class="bg-white/5 border border-white/10 rounded-3xl p-8 text-center backdrop-blur-xl">
        <div class="w-16 h-16 rounded-2xl bg-purple-500/15 border border-purple-400/30 text-purple-300 flex items-center justify-center mx-auto mb-5">
          <span class="material-symbols-outlined text-[32px]">link_off</span>
        </div>
        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-purple-300 mb-2">Error 404</p>
        <h1 class="text-xl font-bold text-white mb-2">Halaman Tidak Ditemukan</h1>
        <p class="text-xs text-white/60 leading-relaxed mb-6">
          Tautan sesi tidak valid atau sudah tidak tersedia. Pindai ulang QR di booth untuk mendapatkan tautan yang benar.
        </p>
        <a
          :href="boothUrl"
          class="inline-flex items-center justify-center gap-2 py-3 px-6 rounded-2xl text-xs font-bold text-white transition-all hover:opacity-95"
          style="background: linear-gradient(135deg, #7c3aed, #ec4899)"
        >
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
          <span>Kembali ke Booth</span>
        </a>
      </div>
    </main>

    <footer class="w-full max-w-lg text-center py-4 text-[11px] text-white/30 relative z-10 border-t border-white/5">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
import { appUrl, stripTrailingSlash } from '@/config/urls'

const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))
</script>
