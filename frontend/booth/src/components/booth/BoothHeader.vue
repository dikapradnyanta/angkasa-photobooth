<template>
  <!-- Layar siaga: header penuh dengan label booth & status koneksi (desain Booth 02) -->
  <header
    v-if="idle"
    class="kiosk-header kiosk-header--idle"
  >
    <div class="kiosk-header-brand">
      <span class="kiosk-logo-badge kiosk-logo-badge--idle">
        <AngkasaLogo :size="24" />
      </span>
      <div class="flex flex-col leading-tight">
        <span class="text-sm font-semibold text-on-surface">Angkasa</span>
        <span class="text-xs text-secondary">Photostudio Kiosk</span>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-xs">
      <span
        v-if="idle"
        class="kiosk-chip-label"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">storefront</span>
        {{ boothLabel }}
      </span>

      <div class="relative group">
        <button
          type="button"
          :aria-label="isOnline ? 'Status Booth: Booth Siap' : 'Status Booth: Booth Bermasalah'"
          class="kiosk-status-toggle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          <span class="w-2.5 h-2.5 rounded-full" :class="isOnline ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
        </button>
        <div
          role="tooltip"
          class="kiosk-tooltip"
        >
          <span class="w-2 h-2 rounded-full shrink-0" :class="isOnline ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
          {{ isOnline ? 'Booth Siap' : 'Booth Bermasalah' }}
        </div>
      </div>

      <a
        :href="dashboardUrl"
        class="kiosk-btn--exit kiosk-btn--exit-soft"
      >
        Keluar Kiosk
      </a>
    </div>
  </header>

  <!-- Layar aktif (pilih paket, kamera, hasil, QRIS, editor): header ringkas (desain Booth 03/06/07/08/09) -->
  <header v-else class="kiosk-header">
    <div class="kiosk-header-brand">
      <span class="kiosk-logo-badge kiosk-logo-badge--slim">
        <AngkasaLogo :size="20" />
      </span>
      <span class="text-sm font-semibold text-on-surface">Angkasa</span>
    </div>

    <div class="flex items-center gap-sm">
      <span
        v-if="remainingSeconds > 0"
        class="text-xl text-on-surface-variant tabular-nums font-medium"
        :aria-label="remainingAriaLabel"
      >
        {{ remainingLabel }}
      </span>

      <a
        :href="dashboardUrl"
        class="kiosk-btn--exit kiosk-btn--exit-plain"
      >
        Keluar
      </a>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'

const props = defineProps({
  idle: { type: Boolean, default: false },
  boothLabel: { type: String, default: '' },
  isOnline: { type: Boolean, default: false },
  dashboardUrl: { type: String, default: '/' },
  // Sisa waktu sesi (detik). 0 = sembunyikan.
  remainingSeconds: { type: Number, default: 0 }
})

// Timer sesi ditampilkan sebagai menit:detik (contoh 4:50).
const remainingLabel = computed(() => {
  const total = Number(props.remainingSeconds) || 0
  const minutes = Math.floor(total / 60)
  const seconds = total % 60
  return `${minutes}:${String(seconds).padStart(2, '0')}`
})

const remainingAriaLabel = computed(() => {
  const total = Number(props.remainingSeconds) || 0
  const minutes = Math.floor(total / 60)
  const seconds = total % 60
  return `Sisa waktu ${minutes} menit ${seconds} detik`
})
</script>
