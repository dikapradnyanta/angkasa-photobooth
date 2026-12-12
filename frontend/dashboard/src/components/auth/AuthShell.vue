<template>
  <div class="min-h-screen bg-paper-2 flex items-center justify-center p-6 lg:p-10">
    <article
      class="w-full max-w-[1040px] bg-surface-container-lowest border border-rule rounded-card p-4 shadow-card grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch overflow-hidden"
      :class="reverse ? 'lg:[&_.auth-panel]:order-2' : ''"
    >
      <!-- Form side -->
      <div class="lg:col-span-6 flex flex-col justify-between px-4 py-6 sm:px-10 sm:py-10 auth-panel">
        <div class="flex justify-center">
          <router-link
            to="/beranda"
            class="inline-flex items-center gap-2 rounded-full px-3 py-1 hover:bg-paper-2 transition-colors duration-micro"
          >
            <img :src="logo" alt="AngkasaBooth" class="w-6 h-6" />
            <span class="text-title font-semibold text-on-surface">Angkasa</span>
          </router-link>
        </div>

        <div class="w-full max-w-[360px] mx-auto flex flex-col gap-6 my-8">
          <slot name="form" />
        </div>

        <div class="flex justify-center">
          <router-link
            to="/beranda"
            class="inline-flex items-center gap-1 text-xs text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
          >
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_back</span>
            Kembali ke Beranda
          </router-link>
        </div>
      </div>

      <!-- Showcase side -->
      <div class="lg:col-span-6 hidden lg:block">
        <div class="h-full min-h-[580px] rounded-card overflow-hidden bg-paper-2 border border-rule">
          <img
            :src="illustration"
            alt="Ilustrasi bilik photobooth dan panel foto AngkasaBooth"
            class="w-full h-full object-cover"
          />
        </div>
      </div>
    </article>
  </div>
</template>

<script setup>
import logo from '@/assets/landing/logo.svg'
import illustration from '@/assets/auth/booth-illustration.webp'

defineProps({
  reverse: { type: Boolean, default: false }
})
</script>
