<template>
  <section class="w-full max-w-[1160px] mx-auto px-xl pb-xl pt-sm grid grid-cols-1 lg:grid-cols-[340px_1fr] gap-2xl items-center">
    <div class="flex flex-col items-center gap-md">
      <p class="text-sm text-on-surface-variant">{{ previewLabel }}</p>
      <div class="relative w-full max-w-[310px] rounded-md overflow-hidden bg-surface-container-lowest shadow-soft-lg">
        <Print4RCanvas
          :photos="previewPhotos"
          :frame-color="frameColor"
          :filter-css="filterCss"
          :decor-elements="decorElements"
          :strip-text="stripText"
          :layout="layout"
          :frame-geometry="frameGeometry"
          :display-width="310"
          :show-crop-guide="false"
          :is-interactive="false"
          :dimmed-indexes="dimmedIndexes"
        />
      </div>
    </div>

    <div class="flex flex-col gap-xl">
      <div class="flex flex-col items-center gap-xs text-center">
        <h1 class="text-3xl font-semibold text-on-surface">Pilih {{ required }} foto untuk dicetak</h1>
        <p class="text-sm text-on-surface-variant tabular-nums">{{ pickStatus }}</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-xl">
        <div v-for="group in groups" :key="group.title" class="flex flex-col gap-sm">
          <h2 class="text-md font-medium text-on-surface text-center">{{ group.title }}</h2>
          <div class="grid grid-cols-2 gap-sm">
            <button
              v-for="item in group.items"
              :key="item.id"
              type="button"
              :aria-pressed="isPicked(item.id)"
              :aria-label="item.label"
              class="kiosk-photo-tile"
              :class="isPicked(item.id) ? 'kiosk-photo-tile--on' : 'kiosk-photo-tile--off'"
              @click="togglePick(item.id)"
            >
              <img :src="item.src" :alt="item.label" class="w-full h-full object-cover" />
              <span v-if="isPicked(item.id)" class="kiosk-photo-badge">{{ orderOf(item.id) }}</span>
            </button>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-between gap-md pt-sm">
        <button
          type="button"
          @click="emit('retake')"
          :disabled="continuing || locked"
          class="kiosk-btn kiosk-btn--outline kiosk-btn--lg"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          Foto Ulang
        </button>
        <button
          type="button"
          @click="emit('continue')"
          :disabled="continuing || !canContinue"
          class="kiosk-btn kiosk-btn--primary kiosk-btn--lg"
        >
          Lanjut
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import { resolveGeometrySlots, normalizePhotoCount } from '@shared/composables/useFrameSlots'
import { autoPickedIds } from '@/utils/photoSelection'

const props = defineProps({
  firstPhotos: { type: Array, default: () => [] },
  retakePhotos: { type: Array, default: () => [] },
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

const emit = defineEmits(['continue', 'retake', 'update:selection'])

// Jumlah pose & strip berasal dari geometry template (3 pose = 3x2, 4 pose = 4x2).
const geometrySlots = computed(() => resolveGeometrySlots(props.frameGeometry, 1204, 1795))
const required = computed(() => {
  const fromGeometry = new Set(geometrySlots.value.map((slot) => slot.photoIndex)).size
  return fromGeometry > 0 ? fromGeometry : normalizePhotoCount(props.poseCount || 4)
})
const stripCount = computed(() => {
  const fromGeometry = new Set(geometrySlots.value.map((slot) => slot.stripIndex)).size
  return fromGeometry > 0 ? fromGeometry : 2
})
const canvasLayout = computed(() => props.frameGeometry?.canvas?.layout || props.layout || 'strip_2x6')
const previewLabel = computed(() => {
  const canvas = canvasLayout.value === 'sheet' || canvasLayout.value === 'full_4r' ? 'full_4r' : 'strip_2x6'
  return canvas === 'full_4r' ? 'Pratinjau 1 lembar 4R' : `Pratinjau ${stripCount.value} strip cetak (4R)`
})

// Kolase foto: sesi pertama + sesi foto ulang. Identitas per sesi+urutan, bukan src,
// karena dua jepretan bisa menghasilkan data URL yang sama (kamera statis).
const pool = computed(() => [
  ...props.firstPhotos.map((src, index) => ({ id: `first-${index}`, src, label: `Pose ${index + 1}` })),
  ...props.retakePhotos.map((src, index) => ({ id: `retake-${index}`, src, label: `Pose ulang ${index + 1}` }))
])
const groups = computed(() => {
  const list = []
  if (props.firstPhotos.length) {
    list.push({ title: 'Sesi Pertama', items: pool.value.slice(0, props.firstPhotos.length) })
  }
  if (props.retakePhotos.length) {
    list.push({ title: 'Sesi Foto Ulang', items: pool.value.slice(props.firstPhotos.length) })
  }
  return list
})

const picked = ref([])
const initialized = ref(false)
let lastRetakeCount = 0

watch(pool, (items) => {
  const retakeCount = props.retakePhotos.length
  // Sesi foto ulang baru selesai: foto terbaru yang terpilih otomatis, supaya
  // pratinjau tidak lagi menampilkan foto sesi lama.
  const newSession = retakeCount !== lastRetakeCount
  lastRetakeCount = retakeCount
  if (!initialized.value || newSession) {
    // Foto terbaru (sesi foto ulang) terpilih otomatis; sesi pertama jadi cadangan.
    picked.value = autoPickedIds(items, required.value)
    initialized.value = true
    return
  }
  picked.value = picked.value.filter(id => items.some(item => item.id === id))
}, { immediate: true })

watch(picked, (ids) => {
  const srcById = new Map(pool.value.map(item => [item.id, item.src]))
  emit('update:selection', ids.map(id => srcById.get(id)).filter(Boolean))
}, { immediate: true })

// Pratinjau selalu mengisi semua slot: yang belum dipilih tampil redup (opacity-20), seperti desain.
const previewPhotos = computed(() => {
  const pickedItems = picked.value.map(id => pool.value.find(item => item.id === id)).filter(Boolean)
  const rest = pool.value.filter(item => !picked.value.includes(item.id))
  const ordered = [...pickedItems, ...rest]
  return Array.from({ length: required.value }, (_, i) => {
    const item = ordered[i] || ordered[i % (ordered.length || 1)]
    return item?.src || null
  })
})
const dimmedIndexes = computed(() =>
  previewPhotos.value.map((_, i) => i).filter(i => i >= picked.value.length)
)
const canContinue = computed(() => picked.value.length === required.value)
const pickStatus = computed(() => {
  const count = picked.value.length
  return count >= required.value
    ? `${count} / ${required.value} pose dipilih · Ketuk foto untuk ganti pilihan`
    : `${count} / ${required.value} pose dipilih · Pilih ${required.value - count} pose lagi`
})

function isPicked(id) {
  return picked.value.includes(id)
}

function orderOf(id) {
  return picked.value.indexOf(id) + 1
}

function togglePick(id) {
  if (isPicked(id)) {
    picked.value = picked.value.filter(item => item !== id)
    return
  }
  const next = [...picked.value]
  if (next.length >= required.value) next.shift()
  next.push(id)
  picked.value = next
}
</script>
