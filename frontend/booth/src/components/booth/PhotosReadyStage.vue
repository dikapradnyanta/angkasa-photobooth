<template>
  <section class="w-full max-w-[1160px] mx-auto px-xl pb-xl pt-sm grid grid-cols-1 lg:grid-cols-[340px_1fr] gap-2xl items-center">
    <div class="flex flex-col items-center gap-md">
      <p class="text-sm text-on-surface-variant">{{ previewLabel }}</p>
      <div class="relative w-full max-w-[310px] rounded-md overflow-hidden bg-surface-container-lowest shadow-soft-lg">
        <Print4RCanvas
          :photos="photos"
          :frame-color="frameColor"
          :filter-css="filterCss"
          :decor-elements="decorElements"
          :strip-text="stripText"
          :layout="layout"
          :frame-geometry="frameGeometry"
          :display-width="310"
          :show-crop-guide="false"
          :is-interactive="false"
        />
      </div>
    </div>

    <div class="flex flex-col gap-xl">
      <div class="flex flex-col items-center gap-xs text-center">
        <h1 class="text-3xl font-semibold text-on-surface">Pilih {{ poseCount }} foto untuk dicetak</h1>
        <p class="text-sm text-on-surface-variant tabular-nums">{{ pickStatus }}</p>
      </div>

      <div class="grid grid-cols-2 gap-xl">
        <div class="flex flex-col gap-sm">
          <h2 class="text-md font-medium text-on-surface text-center">Sesi Pertama</h2>
          <div class="grid grid-cols-2 gap-sm">
            <button
              v-for="index in poseCount"
              :key="'ready-' + index"
              type="button"
              :aria-pressed="true"
              :aria-label="'Pose ' + index"
              class="relative aspect-[4/3] rounded-md overflow-hidden border-[3px] border-secondary shadow-[0_6px_18px_rgba(21,16,47,0.1)] transition-all"
            >
              <img v-if="photos[index - 1]" :src="photos[index - 1]" :alt="'Pose ' + index" class="w-full h-full object-cover" />
              <span v-else class="absolute inset-0 flex items-center justify-center text-xs text-on-surface-variant">Pose {{ index }}</span>
              <span
                class="absolute top-2 right-2 w-6 h-6 rounded-full bg-secondary text-on-secondary text-xs font-semibold flex items-center justify-center shadow-soft-sm"
              >
                {{ index }}
              </span>
            </button>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-between gap-md pt-sm">
        <button
          type="button"
          @click="emit('retake')"
          :disabled="continuing || locked"
          class="inline-flex items-center justify-center gap-xs min-h-12 px-lg py-sm rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-sm disabled:opacity-50 disabled:pointer-events-none transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          Foto Ulang
        </button>
        <button
          type="button"
          @click="emit('continue')"
          :disabled="continuing || !canContinue"
          class="inline-flex items-center justify-center gap-xs min-h-12 px-xl py-sm rounded-full bg-primary-container text-on-primary-container shadow-[0_6px_20px_rgba(42,37,69,0.12)] hover:bg-primary text-sm font-medium transition-opacity disabled:opacity-50 disabled:pointer-events-none"
        >
          Lanjut
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import { resolveGeometrySlots, normalizePhotoCount } from '@shared/composables/useFrameSlots'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  decorElements: { type: Array, default: () => [] },
  stripText: { type: String, default: '' },
  layout: { type: String, default: 'single' },
  frameGeometry: { type: Object, default: null },
  poseCount: { type: Number, default: 4 },
  continuing: { type: Boolean, default: false },
  locked: { type: Boolean, default: false }
})

const emit = defineEmits(['continue', 'retake'])

// Jumlah pose & strip berasal dari geometry template (3 pose = 3x2, 4 pose = 4x2).
// Pose count diambil dari geometry bila tersedia, else dari jumlah pose preset.
const geometrySlots = computed(() => resolveGeometrySlots(props.frameGeometry, 1204, 1795))
const poseCount = computed(() => {
  const fromGeometry = new Set(geometrySlots.value.map((slot) => slot.photoIndex)).size
  if (fromGeometry > 0) return fromGeometry
  return normalizePhotoCount(props.poseCount || 4)
})
const stripCount = computed(() => {
  const fromGeometry = new Set(geometrySlots.value.map((slot) => slot.stripIndex)).size
  if (fromGeometry > 0) return fromGeometry
  return 2
})
// strip_2x6 mencetak 2 strip terpisah, full_4r mencetak 1 lembar 4R utuh.
const canvasLayout = computed(() => props.frameGeometry?.canvas?.layout || props.layout || 'strip_2x6')
const previewLabel = computed(() => {
  const canvas = canvasLayout.value === 'sheet' || canvasLayout.value === 'full_4r' ? 'full_4r' : 'strip_2x6'
  return canvas === 'full_4r' ? 'Pratinjau 1 lembar 4R' : `Pratinjau ${stripCount.value} strip cetak (4R)`
})
const requiredPhotos = computed(() => poseCount.value)
const canContinue = computed(() => props.photos.filter(Boolean).length >= requiredPhotos.value)
const pickStatus = computed(() => {
  const total = requiredPhotos.value
  const chosen = props.photos.filter(Boolean).length
  return chosen >= total
    ? `${total} / ${total} pose dipilih · Ketuk foto untuk ganti pilihan`
    : `${chosen} / ${total} pose dipilih · Pilih ${total - chosen} pose lagi`
})
</script>
