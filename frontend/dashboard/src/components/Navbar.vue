<template>
  <header class="fixed top-0 left-0 right-0 w-full z-50 bg-surface-container-lowest/85 backdrop-blur-md border-b border-surface-container-high/70 shadow-soft-sm">
    <div class="max-w-7xl mx-auto h-20 px-6 lg:px-10 flex items-center justify-between">
      <!-- Logo -->
      <button @click="setTab('beranda')" class="flex items-center gap-2.5 group cursor-pointer text-left">
        <div class="w-10 h-10 rounded-full bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm transition-transform shrink-0"></div>
        <div>
          <span class="text-xl font-bold text-primary tracking-tight block whitespace-nowrap">Angkasa</span>
          <span class="text-[11px] font-semibold text-secondary block -mt-1 whitespace-nowrap">Photobooth</span>
        </div>
      </button>

      <!-- Center Desktop Navigation Tabs -->
      <nav class="hidden lg:flex items-center gap-1.5 p-1.5 bg-surface-container-low/90 rounded-full border border-surface-container-high/60 shadow-xs">
        <button
          v-for="item in navTabs"
          :key="item.id"
          @click="setTab(item.id)"
          class="px-4 py-2 rounded-full text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
          :class="isActive(item.id) ? 'bg-primary-container text-on-primary shadow-sm scale-102' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-lowest/60'"
        >
          {{ item.label }}
        </button>
      </nav>

      <!-- Right CTAs -->
      <div class="flex items-center gap-3">
        <!-- Live Terminal Kiosk Mode -->
        <button
          type="button"
          @click="openBooth()"
          aria-label="Buka Layar Kiosk Booth"
          class="inline-flex items-center gap-2 px-2.5 lg:px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-semibold shadow-soft-sm hover:bg-ink transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]">photo_camera</span>
          <span class="hidden lg:inline whitespace-nowrap">Layar Kiosk Booth</span>
        </button>

        <!-- Admin Portal Icon Button -->
        <router-link
          to="/admin/ringkasan"
          class="w-10 h-10 rounded-full bg-surface-container-low hover:bg-surface-container text-primary flex items-center justify-center border border-surface-container-high/60 shadow-soft-sm transition-colors"
          title="Portal Admin Photobooth"
        >
          <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
        </router-link>

        <!-- Mobile menu toggle -->
        <button
          type="button"
          @click="mobileMenuOpen = !mobileMenuOpen"
          :aria-expanded="mobileMenuOpen"
          aria-controls="landing-mobile-nav"
          aria-label="Buka menu navigasi"
          class="lg:hidden w-10 h-10 rounded-full bg-surface-container-low hover:bg-surface-container text-primary flex items-center justify-center border border-surface-container-high/60 shadow-soft-sm transition-colors"
        >
          <span class="material-symbols-outlined text-[20px]">menu</span>
        </button>
      </div>
    </div>

    <div v-if="mobileMenuOpen" class="fixed inset-0 top-20 z-40 lg:hidden" @click="mobileMenuOpen = false"></div>
    <nav
      v-if="mobileMenuOpen"
      id="landing-mobile-nav"
      class="lg:hidden absolute top-full right-6 w-56 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/80 shadow-soft-xl p-2 flex flex-col gap-1 z-50"
    >
      <button
        v-for="item in navTabs"
        :key="item.id"
        @click="setTab(item.id)"
        class="px-4 py-2.5 rounded-full text-xs font-semibold text-left transition-colors cursor-pointer whitespace-nowrap"
        :class="isActive(item.id) ? 'bg-primary-container text-on-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low'"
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
