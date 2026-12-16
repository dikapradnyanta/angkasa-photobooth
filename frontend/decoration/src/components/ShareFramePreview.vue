<script setup>
/**
 * ShareFramePreview — pratinjau photostrip sesuai bingkai (frame) yang dipilih.
 *
 * Frame adalah satu lembar 4R (geometry.canvas) berisi slot foto. Kolom kanan
 * adalah duplikat kolom kiri (mode 'twin4r'), mode 'single' hanya kolom kiri.
 * Tanpa frame (sesi tanpa geometry) tampilkan foto bertumpuk sebagai fallback.
 */
import { computed } from 'vue'
import { photoSlotAspect } from '@shared/composables/useFrameSlots'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  geometry: { type: Object, default: null },
  mode: { type: String, default: 'twin4r' }
})

const frameUrl = computed(() => props.geometry?.url || '')
const hasFrame = computed(() => Boolean(frameUrl.value) && Array.isArray(props.geometry?.slots))

const canvasWidth = computed(() => Number(props.geometry?.canvas?.width) || 1200)
const canvasHeight = computed(() => Number(props.geometry?.canvas?.height) || 1800)

// 'single' hanya kolom kiri: separuh lebar lembar.
const isSingle = computed(() => props.mode === 'single')

const sheetAspect = computed(() => {
  if (!hasFrame.value) return photoSlotAspect(props.photos.length || 4, props.geometry)
  const width = isSingle.value ? canvasWidth.value / 2 : canvasWidth.value
  return width / canvasHeight.value
})

const slotRects = computed(() => {
  const slots = Array.isArray(props.geometry?.slots) ? props.geometry.slots : []
  return slots.map((slot, index) => {
    const x = Number(slot.x) || 0
    const w = Number(slot.w) || 0
    return {
      x,
      left: (isSingle.value ? x * 2 : x) * 100,
      top: (Number(slot.y) || 0) * 100,
      width: (isSingle.value ? w * 2 : w) * 100,
      height: (Number(slot.h) || 0) * 100,
      // Frame berduplikasi: sepasang slot (kiri+kanan) memakai foto yang sama.
      photoIndex: Math.floor(index / 2)
    }
  }).filter(slot => !isSingle.value || slot.x < 0.5)
})
</script>

<template>
  <div class="w-full overflow-hidden">
    <div class="relative w-full" :style="{ aspectRatio: sheetAspect }">
      <template v-if="hasFrame">
        <img
          :src="frameUrl"
          alt=""
          class="absolute inset-0 h-full object-cover"
          :class="isSingle ? 'w-[200%] max-w-none left-0' : 'w-full'"
          loading="lazy"
        />
        <div
          v-for="(slot, index) in slotRects"
          :key="'slot-' + index"
          class="absolute overflow-hidden"
          :style="{
            left: slot.left + '%',
            top: slot.top + '%',
            width: slot.width + '%',
            height: slot.height + '%'
          }"
        >
          <img
            v-if="photos[slot.photoIndex]"
            :src="photos[slot.photoIndex]"
            :alt="'Foto Pose ' + (slot.photoIndex + 1)"
            class="w-full h-full object-cover"
            loading="lazy"
          />
        </div>
      </template>

      <!-- Tanpa frame: foto asli bertumpuk -->
      <div v-else class="space-y-2 p-2">
        <div
          v-for="(photo, index) in photos"
          :key="'plain-' + index"
          class="w-full overflow-hidden rounded-xs border border-rule"
          :style="{ aspectRatio: sheetAspect }"
        >
          <img :src="photo" :alt="'Foto Pose ' + (index + 1)" class="w-full h-full object-cover" loading="lazy" />
        </div>
      </div>
    </div>
  </div>
</template>
