<template>
  <header class="w-full px-xl py-md bg-surface-container-lowest border-b border-rule flex items-center justify-between gap-md">
    <div class="flex items-center gap-sm">
      <span class="w-10 h-10 rounded-full bg-surface border border-rule flex items-center justify-center shrink-0">
        <AngkasaLogo :size="24" />
      </span>
      <div class="flex flex-col leading-tight">
        <span class="text-sm font-semibold text-on-surface">Angkasa</span>
        <span class="text-xs text-secondary">Photostudio Kiosk</span>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-xs">
      <span
        v-if="remainingSeconds > 0"
        class="text-xl text-on-surface-variant tabular-nums font-medium"
        :aria-label="`Sisa waktu ${remainingSeconds} detik`"
      >
        {{ remainingSeconds }}
      </span>

      <span
        v-if="idle"
        class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-surface border border-rule text-xs text-on-surface-variant"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">storefront</span>
        {{ boothLabel }}
      </span>

      <div v-if="idle" class="relative group">
        <button
          type="button"
          :aria-label="isOnline ? 'Status Booth: Booth Siap' : 'Status Booth: Booth Bermasalah'"
          class="w-9 h-9 rounded-full bg-surface border border-rule flex items-center justify-center hover:bg-paper-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors"
        >
          <span class="w-2.5 h-2.5 rounded-full" :class="isOnline ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
        </button>
        <div
          role="tooltip"
          class="pointer-events-none opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 group-focus-within:opacity-100 group-focus-within:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-xs z-30 whitespace-nowrap px-md py-xs rounded-md bg-primary-container text-on-primary-container shadow-[0_8px_24px_rgba(21,16,47,0.18)] text-xs font-medium flex items-center gap-xs"
        >
          <span class="w-2 h-2 rounded-full shrink-0" :class="isOnline ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
          {{ isOnline ? 'Booth Siap' : 'Booth Bermasalah' }}
        </div>
      </div>

      <a
        :href="dashboardUrl"
        class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 text-xs"
      >
        {{ idle ? 'Keluar Kiosk' : 'Keluar' }}
      </a>
    </div>
  </header>
</template>

<script setup>
import AngkasaLogo from '@/components/AngkasaLogo.vue'

defineProps({
  idle: { type: Boolean, default: false },
  boothLabel: { type: String, default: '' },
  isOnline: { type: Boolean, default: false },
  dashboardUrl: { type: String, default: '/' },
  // Sisa waktu sesi (detik). 0 = sembunyikan.
  remainingSeconds: { type: Number, default: 0 }
})
</script>
