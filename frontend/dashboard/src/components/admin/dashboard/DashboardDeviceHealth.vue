<template>
  <article class="lg:col-span-4 adm-card p-lg shadow-soft-sm flex flex-col justify-between gap-lg">
    <div class="flex flex-col gap-md">
      <div class="flex items-start justify-between gap-sm">
        <div class="flex flex-col gap-3xs">
          <h2 class="adm-title">Kesehatan Perangkat</h2>
          <p class="adm-meta">Status koneksi kamera dan printer foto.</p>
        </div>
        <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface border border-rule text-xs text-on-surface shrink-0">
          <span class="w-2 h-2 rounded-full" :class="boothState === 'normal' && kioskStatus?.isOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
          {{ boothState === 'normal' && kioskStatus?.isOnline ? 'Online' : 'Offline' }}
        </span>
      </div>

      <div v-if="boothState === 'loading'" class="flex flex-col gap-sm">
        <div v-for="i in 2" :key="i" class="h-16 rounded bg-surface-container-low"></div>
      </div>

      <div v-else-if="boothState === 'error'" class="p-md rounded bg-error-container/40 flex flex-col items-center gap-sm text-center">
        <p class="adm-meta">{{ boothError }}</p>
        <button
          type="button"
          @click="$emit('reload')"
          class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary-container text-sm"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          <span>Coba Muat Ulang</span>
        </button>
      </div>

      <div v-else-if="kioskStatus" class="flex flex-col gap-sm">
        <!-- Kamera -->
        <div class="p-md rounded bg-surface border border-rule flex items-center justify-between gap-sm">
          <div class="flex items-center gap-sm min-w-0">
            <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">videocam</span>
            </span>
            <span class="flex flex-col min-w-0">
              <span class="text-sm text-on-surface font-medium truncate">{{ kioskStatus.camera.name }}</span>
              <span class="adm-meta tabular-nums">{{ kioskStatus.camera.resolution }} · {{ kioskStatus.camera.fps }} FPS</span>
            </span>
          </div>
          <span class="adm-chip">
            <span class="w-1.5 h-1.5 rounded-full" :class="isCameraOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
            {{ isCameraOnline ? 'ON' : 'OFF' }}
          </span>
        </div>

        <!-- Printer -->
        <div class="p-md rounded bg-surface border border-rule flex items-center justify-between gap-sm">
          <div class="flex items-center gap-sm min-w-0">
            <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
            </span>
            <span class="flex flex-col min-w-0">
              <span class="text-sm text-on-surface font-medium truncate">{{ kioskStatus.printer.name }}</span>
              <span class="adm-meta tabular-nums">Sisa Kertas: {{ kioskStatus.printer.paperRemaining }} lembar</span>
            </span>
          </div>
          <span class="adm-chip">
            <span class="w-1.5 h-1.5 rounded-full" :class="isPrinterOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
            {{ isPrinterOnline ? 'ON' : 'OFF' }}
          </span>
        </div>
      </div>
    </div>

    <router-link
      to="/admin/pengaturan"
      class="w-full inline-flex items-center justify-center min-h-11 px-lg py-sm rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors duration-micro"
    >
      Konfigurasi Perangkat
    </router-link>
  </article>
</template>

<script setup>
import { useDeviceStatus } from '@/composables/useDeviceStatus'

defineProps({
  kioskStatus: { type: Object, default: null },
  boothState: { type: String, default: 'loading' },
  boothError: { type: String, default: '' },
})

defineEmits(['reload'])

const { isCameraOnline, isPrinterOnline } = useDeviceStatus()
</script>
