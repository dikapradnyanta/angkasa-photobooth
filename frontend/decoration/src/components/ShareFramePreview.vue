<script setup>
/**
 * ShareFramePreview — pratinjau photostrip sesuai lembar + bingkai terpilih.
 *
 * Lembar dan posisi slot datang dari `resolveFrameSheet` (shared) lewat prop
 * `sheet`, sumber kebenarannya berkas bingkai itu sendiri — bukan
 * `geometry.canvas` yang sering tidak sama dengan ukuran gambar aslinya.
 *
 * Tanpa lembar (sesi tanpa geometry) tampilkan foto bertumpuk sebagai fallback.
 */
import { computed } from 'vue'
import { photoSlotAspect } from '@shared/composables/useFrameSlots'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  geometry: { type: Object, default: null },
  mode: { type: String, default: 'twin4r' },
  sheet: { type: Object, default: null }
})

const sheetAspect = computed(() => {
  if (props.sheet) return props.sheet.width / props.sheet.height
  return photoSlotAspect(props.photos.length || 4, props.geometry)
})

// Potongan gambar bingkai per salinan lembar (dalam px sheet).
const copies = computed(() => {
  if (!props.sheet) return []
  const sheet = props.sheet
  return sheet.copies.map(copy => ({
    ...copy,
    left: (copy.x / sheet.width) * 100,
    width: (copy.width / sheet.width) * 100,
    // Gambar bingkai ditampilkan 1:1 terhadap berkas aslinya (px sheet = px frame).
    imageWidth: (sheet.frameWidth / copy.width) * 100,
    imageHeight: (sheet.frameHeight / copy.height) * 100,
    imageLeft: (-copy.srcX / copy.width) * 100
  }))
})

const slotRects = computed(() => {
  if (!props.sheet) return []
  const sheet = props.sheet
  return sheet.slots.map(slot => ({
    ...slot,
    left: (slot.x / sheet.width) * 100,
    top: (slot.y / sheet.height) * 100,
    width: (slot.width / sheet.width) * 100,
    height: (slot.height / sheet.height) * 100
  }))
})
</script>

<template>
  <div class="w-full overflow-hidden">
    <div class="relative w-full" :style="{ aspectRatio: sheetAspect }">
      <template v-if="sheet">
        <div
          v-for="(copy, index) in copies"
          :key="'copy-' + index"
          class="absolute overflow-hidden"
          :style="{ left: copy.left + '%', top: '0', width: copy.width + '%', height: '100%' }"
        >
          <img
            :src="geometry.url"
            alt=""
            class="absolute max-w-none"
            :style="{
              left: copy.imageLeft + '%',
              top: '0',
              width: copy.imageWidth + '%',
              height: copy.imageHeight + '%',
              objectFit: 'fill'
            }"
            loading="lazy"
          />
        </div>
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
