<template>
  <header class="fixed top-0 left-0 right-0 w-full z-50 bg-surface-container-lowest/85 backdrop-blur-md border-b border-rule/70 shadow-soft-sm">
    <div class="max-w-[1440px] mx-auto px-6 lg:px-16 py-4 flex items-center justify-between gap-4">
      <!-- Logo -->
      <button @click="setTab('beranda')" class="flex items-center gap-3 group cursor-pointer text-left">
        <span class="w-10 h-10 rounded-full bg-surface-container-lowest border border-rule flex items-center justify-center shadow-soft-sm shrink-0">
          <img :src="logo" alt="Angkasa Photobooth" class="w-6 h-6" />
        </span>
        <span class="flex flex-col leading-tight">
          <span class="text-sm font-semibold text-on-surface whitespace-nowrap">Angkasa</span>
          <span class="text-xs text-secondary whitespace-nowrap">Photobooth</span>
        </span>
      </button>

      <!-- Desktop Navigation Tabs -->
      <nav class="hidden lg:flex items-center gap-1 p-1 rounded-full bg-surface-container-lowest border border-rule shadow-soft-sm">
        <button
          v-for="item in navTabs"
          :key="item.id"
          @click="setTab(item.id)"
          class="px-4 py-2 rounded-full text-sm transition-colors duration-micro cursor-pointer whitespace-nowrap"
          :class="isActive(item.id) ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:text-on-surface hover:bg-paper-2'"
        >
          {{ item.label }}
        </button>
      </nav>

      <!-- Right CTAs -->
      <div class="flex items-center gap-2">
        <button
          type="button"
          @click="openBooth()"
          aria-label="Buka Layar Kiosk Booth"
          class="shrink-0 inline-flex items-center justify-center gap-2 min-h-11 px-4 lg:px-6 py-2 rounded-full bg-primary-container text-on-primary shadow-soft-sm hover:bg-primary active:scale-[0.98] transition-all duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
          <span class="hidden lg:inline whitespace-nowrap text-sm">Layar Kiosk Booth</span>
        </button>

        <router-link
          to="/admin/ringkasan"
          class="w-11 h-11 rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 flex items-center justify-center transition-colors duration-micro"
          title="Portal Admin Photobooth"
          aria-label="Masuk Panel Admin"
        >
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">admin_panel_settings</span>
        </router-link>

        <!-- Mobile menu toggle -->
        <button
          type="button"
          @click="mobileMenuOpen = !mobileMenuOpen"
          :aria-expanded="mobileMenuOpen"
          aria-controls="landing-mobile-nav"
          aria-label="Buka menu navigasi"
          class="lg:hidden w-11 h-11 rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 flex items-center justify-center transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
        </button>
      </div>
    </div>

    <div v-if="mobileMenuOpen" class="fixed inset-0 top-20 z-40 lg:hidden" @click="mobileMenuOpen = false"></div>
    <nav
      v-if="mobileMenuOpen"
      id="landing-mobile-nav"
      class="lg:hidden absolute top-full right-6 w-56 rounded-card bg-surface-container-lowest border border-rule shadow-soft-xl p-2 flex flex-col gap-1 z-50"
    >
      <button
        v-for="item in navTabs"
        :key="item.id"
        @click="setTab(item.id)"
        class="px-4 py-2.5 rounded-full text-sm text-left transition-colors duration-micro cursor-pointer whitespace-nowrap"
        :class="isActive(item.id) ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:text-on-surface hover:bg-paper-2'"
      >
        {{ item.label }}
      </button>
    </nav>
  </header>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { activeLandingTab } from '@/composables/usePhotobooth'
import { openBooth } from '@/api/authHandoff'
import logo from '@/assets/landing/logo.svg'

const router = useRouter()
const route = useRoute()
const mobileMenuOpen = ref(false)

const navTabs = [
  { id: 'beranda', label: 'Beranda' },
  { id: 'cara-kerja', label: 'Cara Kerja' },
  { id: 'paket', label: 'Paket & Harga' },
  { id: 'galeri', label: 'Galeri' },
  { id: 'faq', label: 'FAQ' }
]

function isActive(id) {
  return route.path === '/' && activeLandingTab.value === id
}

function setTab(id) {
  mobileMenuOpen.value = false
  activeLandingTab.value = id
  if (route.path !== '/') {
    router.push({ path: '/', query: { tab: id } })
  } else {
    router.replace({ query: { tab: id } })
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}
</script>

<style>
html {
  scroll-padding-top: 5rem;
}

[id] {
  scroll-margin-top: 5rem;
}
</style>
