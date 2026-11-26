<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-6 relative overflow-hidden">
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-secondary-fixed/30 rounded-full blur-[110px] pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-primary-fixed/25 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="w-full max-w-md rounded-[20px] bg-surface-container-lowest/90 backdrop-blur-xl border border-surface-container-high/70 shadow-soft-xl p-8 text-center relative z-10">
      <div class="w-16 h-16 rounded-2xl bg-surface-container text-on-surface-variant flex items-center justify-center mx-auto mb-5">
        <span class="material-symbols-outlined text-[32px]">explore_off</span>
      </div>
      <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-2">Error 404</p>
      <h1 class="text-2xl font-light text-primary tracking-tight mb-2">Halaman Tidak Ditemukan</h1>
      <p class="text-xs text-on-surface-variant leading-relaxed mb-7">
        Halaman yang kamu buka tidak tersedia di dashboard. Mungkin URL salah atau halaman sudah dipindahkan.
      </p>
      <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
        <router-link
          v-if="isAuthenticated"
          to="/admin/ringkasan"
          class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-[1.01] transition-all"
        >
          <span class="material-symbols-outlined text-[18px]">dashboard</span>
          <span>Ke Dashboard</span>
        </router-link>
        <router-link
          v-else
          to="/admin/login"
          class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-[1.01] transition-all"
        >
          <span class="material-symbols-outlined text-[18px]">login</span>
          <span>Login Admin</span>
        </router-link>
        <router-link
          to="/beranda"
          class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary transition-colors"
        >
          <span class="material-symbols-outlined text-[16px]">home</span>
          <span>Halaman Utama</span>
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { adminAuth } from '@/composables/usePhotobooth'

const isAuthenticated = computed(() => adminAuth.value.isAuthenticated)
</script>
