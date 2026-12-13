<template>
  <footer class="w-full bg-surface-container-lowest border-t border-rule mt-10">
    <div class="max-w-[1440px] mx-auto px-lg lg:px-2xl py-xl grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
      <!-- Brand Info -->
      <div class="flex flex-col gap-4">
        <div class="flex items-center gap-3">
          <span class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center">
            <img :src="logoWhite" alt="Angkasa Photobooth" class="w-5 h-5" />
          </span>
          <div class="flex flex-col leading-tight">
            <span class="text-sm font-semibold text-on-surface">Angkasa</span>
            <span class="text-xs text-secondary">Photobooth</span>
          </div>
        </div>
        <p class="text-xs text-on-surface-variant text-pretty">
          Pengalaman photobooth generasi baru. Foto di terminal kiosk, hias bebas di ponsel, bayar instan, dan simpan kenangan abadi berkualitas studio.
        </p>
      </div>

      <!-- Halaman -->
      <div class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold text-on-surface mb-1">Navigasi Halaman</h3>
        <button
          v-for="tab in navTabs"
          :key="tab.id"
          @click="setTab(tab.id)"
          class="text-left text-xs text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
        >
          {{ tab.label }}
        </button>
      </div>

      <!-- Aplikasi & Portal -->
      <div class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold text-on-surface mb-1">Aplikasi &amp; Portal</h3>
        <a :href="boothUrl" class="text-xs text-secondary hover:underline inline-flex items-center gap-1">
          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">touch_app</span>
          Layar Siaga Kiosk
        </a>
        <router-link to="/admin/ringkasan" class="text-xs text-on-surface-variant hover:text-on-surface inline-flex items-center gap-1">
          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">dashboard</span>
          Ringkasan Admin
        </router-link>
        <router-link to="/admin/preset" class="text-xs text-on-surface-variant hover:text-on-surface">Katalog Preset</router-link>
        <router-link to="/admin/riwayat" class="text-xs text-on-surface-variant hover:text-on-surface">Riwayat Sesi</router-link>
        <router-link to="/admin/pengaturan" class="text-xs text-on-surface-variant hover:text-on-surface">Pengaturan Kiosk</router-link>
      </div>

      <!-- Kebijakan & Kontak -->
      <div class="flex flex-col gap-2">
        <h3 class="text-xs font-semibold text-on-surface mb-1">Kebijakan &amp; Dukungan</h3>
        <router-link to="/kebijakan-privasi" class="text-xs text-on-surface-variant hover:text-on-surface">Kebijakan Privasi</router-link>
        <router-link to="/syarat-ketentuan" class="text-xs text-on-surface-variant hover:text-on-surface">Syarat &amp; Ketentuan</router-link>
        <h4 class="text-xs font-semibold text-on-surface mt-2">Hubungi Kami</h4>
        <span class="text-xs text-on-surface-variant">halo@angkasa.digital</span>
      </div>
    </div>

    <!-- Bottom Bar -->
    <div class="max-w-[1440px] mx-auto px-lg lg:px-2xl pb-xl pt-md border-t border-rule flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant">
      <p>© 2026 Angkasa Photobooth. Seluruh hak cipta dilindungi.</p>
      <p class="flex items-center gap-1">
        Dibuat dengan <span class="material-symbols-outlined text-secondary text-[14px]" aria-hidden="true">favorite</span> untuk momen terbaikmu.
      </p>
    </div>
  </footer>
</template>

<script setup>
import { useRouter, useRoute } from 'vue-router'
import { activeLandingTab } from '@/composables/usePhotobooth'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import logoWhite from '@/assets/landing/logo-white.svg'

const router = useRouter()
const route = useRoute()
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const navTabs = [
  { id: 'beranda', label: 'Beranda' },
  { id: 'cara-kerja', label: 'Cara Kerja Sesi' },
  { id: 'paket', label: 'Paket & Harga' },
  { id: 'galeri', label: 'Galeri Inspirasi' },
  { id: 'faq', label: 'Tanya Jawab (FAQ)' }
]

function setTab(tabId) {
  activeLandingTab.value = tabId
  if (route.path !== '/') {
    router.push({ path: '/', query: { tab: tabId } })
  } else {
    router.replace({ query: { tab: tabId } })
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}
</script>
