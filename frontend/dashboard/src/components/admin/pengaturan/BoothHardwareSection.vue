<template>
  <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-md">
    <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Perangkat Keras</h2>
        <p class="text-sm text-on-surface-variant">Status koneksi kamera dan sisa kertas printer termal 4R.</p>
      </div>
      <button
        type="button"
        @click="$emit('reload')"
        class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
        title="Perbarui telemetri"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
        <span>Uji Koneksi</span>
      </button>
    </div>

    <div class="divide-y divide-rule">
      <!-- Kamera -->
      <div class="py-md flex flex-col sm:flex-row sm:items-center justify-between gap-md">
        <div class="flex items-center gap-md">
          <span class="w-10 h-10 rounded-full bg-paper-2 text-secondary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">photo_camera</span>
          </span>
          <div class="flex flex-col">
            <span class="text-sm text-on-surface font-semibold">{{ kioskStatus.camera.name }}</span>
            <span class="adm-meta tabular-nums">
              {{ kioskStatus.camera.resolution || '1080p' }} · {{ kioskStatus.camera.fps || 30 }} FPS
            </span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-sm">
          <span
            class="inline-flex w-fit items-center gap-2xs px-sm py-2xs rounded-full text-xs font-medium"
            :class="isCameraOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
          >
            <span class="w-2 h-2 rounded-full" :class="isCameraOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
            {{ isCameraOnline ? 'Terhubung' : 'Terputus' }}
          </span>
        </div>
      </div>

      <!-- Printer -->
      <div class="pt-md flex flex-col sm:flex-row sm:items-center justify-between gap-md">
        <div class="flex items-center gap-md">
          <span class="w-10 h-10 rounded-full bg-paper-2 text-secondary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
          </span>
          <div class="flex flex-col">
            <span class="text-sm text-on-surface font-semibold">{{ kioskStatus.printer.name }}</span>
            <span class="adm-meta">
              {{ kioskStatus.printer.status }} · Ribbon: {{ kioskStatus.printer.ribbonStatus || 'Normal' }}
            </span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-md">
          <div class="w-36 flex flex-col gap-2xs">
            <div class="flex items-center justify-between text-xs">
              <span class="text-on-surface-variant">Kertas</span>
              <span class="text-on-surface font-semibold tabular-nums">
                {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity || 700 }}
              </span>
            </div>
            <div class="w-full h-2 rounded-full bg-paper-2 overflow-hidden">
              <div
                class="h-full rounded-full transition-colors duration-500"
                :class="kioskStatus.printer.paperRemaining > 50 ? 'bg-secondary' : 'bg-error'"
                :style="{ width: Math.min(100, Math.max(5, (kioskStatus.printer.paperRemaining / (kioskStatus.printer.totalCapacity || 700)) * 100)) + '%' }"
              ></div>
            </div>
          </div>
          <span
            class="inline-flex w-fit items-center gap-2xs px-sm py-2xs rounded-full text-xs font-medium"
            :class="isPrinterOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
          >
            <span class="w-2 h-2 rounded-full" :class="isPrinterOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
            {{ isPrinterOnline ? 'Siap Cetak' : 'Terputus' }}
          </span>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { useDeviceStatus } from '@/composables/useDeviceStatus'

defineProps({
  kioskStatus: { type: Object, required: true },
})

defineEmits(['reload'])

const { isCameraOnline, isPrinterOnline } = useDeviceStatus()
</script>
