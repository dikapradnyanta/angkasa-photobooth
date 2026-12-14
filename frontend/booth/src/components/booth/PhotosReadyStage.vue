<template>
  <section class="w-full max-w-[1160px] mx-auto px-xl py-lg grid grid-cols-1 lg:grid-cols-[340px_1fr] gap-2xl items-center">
    <div class="flex flex-col items-center gap-md">
      <p class="text-sm text-on-surface-variant">Pratinjau strip cetak (4R)</p>
      <div class="rounded-md bg-surface-container-lowest p-sm shadow-soft-lg border border-rule">
        <Print4RCanvas
          :photos="photos"
          :frame-color="frameColor"
          :filter-css="filterCss"
          :decor-elements="decorElements"
          :strip-text="stripText"
          :layout="layout"
          :frame-geometry="frameGeometry"
          :display-width="320"
          :show-crop-guide="false"
          :is-interactive="false"
        />
      </div>
    </div>

    <div class="flex flex-col gap-xl">
      <div class="flex flex-col items-center gap-xs text-center">
        <span class="text-xs font-semibold text-secondary">Semua pose tersimpan</span>
        <h1 class="text-3xl font-semibold text-on-surface">Foto siap diproses</h1>
        <p class="text-sm text-on-surface-variant">
          Periksa hasil foto. Lanjutkan untuk membuat sesi, QR dekorasi, dan tagihan pembayaran.
        </p>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-sm">
        <div
          v-for="(photo, index) in photos"
          :key="'ready-' + index"
          class="relative aspect-[4/3] rounded-md overflow-hidden border border-rule bg-surface-container"
        >
          <img v-if="photo" :src="photo" :alt="'Pose ' + (index + 1)" class="w-full h-full object-cover" />
          <span v-else class="absolute inset-0 flex items-center justify-center text-xs text-on-surface-variant">Pose {{ index + 1 }}</span>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-center gap-md">
        <button type="button" @click="emit('retake')" :disabled="continuing || locked" class="kiosk-btn kiosk-btn--outline kiosk-btn--lg">
          <span class="material-symbols-outlined text-[18px]">refresh</span>
          <span>Foto Ulang Semua</span>
        </button>
        <button type="button" @click="emit('continue')" :disabled="continuing" class="kiosk-btn kiosk-btn--secondary kiosk-btn--lg">
          <span>Lanjutkan</span>
          <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import Print4RCanvas from '@/components/Print4RCanvas.vue'

defineProps({
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  decorElements: { type: Array, default: () => [] },
  stripText: { type: String, default: '' },
  layout: { type: String, default: 'single' },
  frameGeometry: { type: Object, default: null },
  continuing: { type: Boolean, default: false },
  locked: { type: Boolean, default: false }
})

const emit = defineEmits(['continue', 'retake'])
</script>
