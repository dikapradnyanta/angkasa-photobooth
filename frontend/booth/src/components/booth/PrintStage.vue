<template>
  <section class="w-full max-w-xl mx-auto px-lg py-lg flex flex-col items-center text-center gap-lg">
    <div class="w-14 h-14 rounded-full bg-success-container text-success flex items-center justify-center">
      <span class="material-symbols-outlined text-[32px]">check_circle</span>
    </div>
    <div class="flex flex-col gap-2xs">
      <h1 class="text-3xl font-semibold text-on-surface">Pembayaran Lunas!</h1>
      <p class="text-sm text-on-surface-variant">
        Printer DNP DS-RX1 sedang mencetak lembar fotomu. Silakan ambil hasil cetakan pada baki keluar di bawah monitor.
      </p>
    </div>

    <PrintStrip
      :photos="photos"
      :frame-color="frameColor"
      :filter-css="filterCss"
      :layout="layout"
      :geometry="frameGeometry"
      :decor-elements="decorElements"
      :strip-text="stripText"
    />

    <div class="w-full kiosk-card p-lg flex flex-col gap-md text-left">
      <div class="flex items-center justify-between text-xs">
        <span class="font-semibold text-on-surface flex items-center gap-xs">
          <span class="material-symbols-outlined text-secondary text-[18px] animate-spin">sync</span>
          <span>Sedang Mencetak ({{ progress }}%)</span>
        </span>
        <span class="text-on-surface-variant">Kertas DNP Glossy Premium (2x6")</span>
      </div>

      <div class="w-full h-3 rounded-full bg-surface-container overflow-hidden">
        <div class="h-full bg-gradient-to-r from-secondary to-primary-container transition-colors duration-300" :style="{ width: `${progress}%` }"></div>
      </div>

      <p v-if="progress >= 100" class="text-xs font-semibold text-success">
        Foto selesai dicetak! Lembar fisik sudah keluar di baki printer.
      </p>
      <p v-if="requestedAt" class="text-xs text-outline">
        Waktu Permintaan Cetak (print_requested_at): {{ requestedAt }}
      </p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-sm">
      <button type="button" @click="emit('print')" class="kiosk-btn kiosk-btn--soft kiosk-btn--sm">
        <span class="material-symbols-outlined text-[16px]">print</span>
        <span>Cetak Ulang Fisik (Ctrl+P)</span>
      </button>

      <a :href="shareUrl" target="_blank" rel="noopener" class="kiosk-btn kiosk-btn--ghost kiosk-btn--sm">
        <span class="material-symbols-outlined text-[16px]">cloud_download</span>
        <span>Buka Cloud Download</span>
      </a>
    </div>

    <button type="button" @click="emit('finish')" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg">
      Selesai & Kembali ke Layar Siaga
    </button>
  </section>
</template>

<script setup>
import PrintStrip from '@/components/booth/PrintStrip.vue'

defineProps({
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  layout: { type: String, default: 'single' },
  frameGeometry: { type: Object, default: null },
  decorElements: { type: Array, default: () => [] },
  stripText: { type: String, default: '' },
  progress: { type: Number, default: 0 },
  requestedAt: { type: String, default: '' },
  shareUrl: { type: String, default: '#' }
})

const emit = defineEmits(['print', 'finish'])
</script>
