<template>
  <div
    id="printable-photostrip"
    class="w-48 overflow-hidden rounded-md shadow-soft-lg border relative transition-colors print:fixed print:left-0 print:top-0 print:w-[4in] print:m-0 print:p-0 print:border-none print:shadow-none print:rounded-none"
    :class="aspectClass"
    :style="{ backgroundColor: frameColor }"
  >
    <template v-if="geometry?.url && frameLayer === 'background'">
      <img
        v-for="layer in frameLayers(0)"
        :key="'print-bg-' + layer.key"
        :src="geometry.url"
        alt=""
        class="absolute pointer-events-none object-cover"
        :style="layer.style"
        @load="onFrameImageLoad"
      />
    </template>

    <div
      v-if="!hasGeometry"
      class="grid h-full gap-1 p-3 pb-5 print:gap-[0.06in] print:p-[0.08in] relative z-10"
      :class="layout === 'single' ? 'grid-cols-2' : 'grid-cols-1'"
    >
      <div
        v-for="strip in strips"
        :key="'print-strip-' + strip"
        class="flex h-full min-h-0 flex-col justify-between overflow-hidden"
        :class="strip > 0 ? 'border-l border-dashed border-surface-container-lowest/30' : ''"
      >
        <div class="space-y-1.5">
          <div
            v-for="(photo, index) in photos"
            :key="index"
            class="w-full rounded-lg overflow-hidden bg-surface-container relative shadow-xs border border-surface-container-lowest/20"
            :style="{ aspectRatio: photoSlotAspect(photos.length, geometry) }"
          >
            <img :src="photo" class="w-full h-full object-cover" :style="{ filter: filterCss }" />
          </div>
        </div>
      </div>
    </div>

    <div v-else class="absolute inset-0 z-10">
      <div
        v-for="rect in geometrySlots"
        :key="'print-slot-' + rect.stripIndex + '-' + rect.slotIndex"
        class="absolute overflow-hidden border border-surface-container-lowest/20 shadow-xs"
        :style="[slotStyle(rect), { backgroundColor: photoFitStyle(rect.slot, frameColor).backgroundColor }]"
      >
        <img :src="photos[rect.photoIndex] || ''" class="w-full h-full" :style="[photoStyle(rect.slot), { filter: filterCss }]" />
      </div>
    </div>

    <template v-if="geometry?.url && frameLayer === 'foreground'">
      <img
        v-for="layer in frameLayers(20)"
        :key="'print-fg-' + layer.key"
        :src="geometry.url"
        alt=""
        class="absolute pointer-events-none object-cover"
        :style="layer.style"
        @load="onFrameImageLoad"
      />
    </template>

    <div v-if="stripText" class="absolute inset-x-0 bottom-2 z-30 text-center select-none pointer-events-none print:bottom-[0.08in]">
      <p class="text-[11px] font-bold truncate px-1 text-primary/90 print:text-[7px]">{{ stripText }}</p>
      <div class="mt-0.5 flex items-center justify-between text-[7px] font-bold px-1 text-primary/40 print:text-[5px]">
        <span>ANGKASA PHOTOBOOTH</span>
        <span>4R CUT</span>
      </div>
    </div>

    <div v-for="el in decorElements" :key="'print-decor-' + el.id" class="absolute select-none" :style="decorStyle(el)">
      <img v-if="el.type === 'sticker'" :src="el.src" class="w-full h-auto object-contain drop-shadow-sm" />
      <span v-else class="block whitespace-nowrap" :style="decorTextStyle(el)">{{ el.content }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { photoFitStyle, photoSlotAspect, resolveGeometrySlots, shapeStyle } from '@/composables/useFrameSlots'
import { splitTextStyle } from '@/composables/usePrint4RCanvas'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  layout: { type: String, default: 'single' },
  geometry: { type: Object, default: null },
  decorElements: { type: Array, default: () => [] },
  stripText: { type: String, default: '' }
})

const strips = computed(() => (props.layout === 'single' ? [0, 1] : [0]))
const hasGeometry = computed(() => Array.isArray(props.geometry?.slots) && props.geometry.slots.length > 0)
const orientation = computed(() => props.geometry?.canvas?.orientation || 'portrait')
const frameLayer = computed(() => (props.geometry?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background'))
const baseHeight = computed(() => (orientation.value === 'landscape' ? 66.6667 : 150))
const aspectClass = computed(() => (orientation.value === 'landscape' ? 'aspect-[3/2] print:h-[2.667in]' : 'aspect-[2/3] print:h-[6in]'))
const geometrySlots = computed(() => (hasGeometry.value ? resolveGeometrySlots(props.geometry, 100, baseHeight.value) : []))

const artworkAspect = ref(0)
const declaredAspect = computed(() => {
  const width = Number(props.geometry?.canvas?.width)
  const height = Number(props.geometry?.canvas?.height)
  if (width && height) return width / height
  return props.layout === 'single' ? 1 / 3 : 2 / 3
})
const isSingleStripFrame = computed(() => (artworkAspect.value || declaredAspect.value) < 0.5)

function onFrameImageLoad(event) {
  const img = event?.target
  const width = Number(img?.naturalWidth)
  const height = Number(img?.naturalHeight)
  if (width && height) artworkAspect.value = width / height
}

function frameLayers(zIndex) {
  if (isSingleStripFrame.value && strips.value.length > 1) {
    return [
      { key: 'strip-0', style: { zIndex, top: 0, left: 0, width: '50%', height: '100%' } },
      { key: 'strip-1', style: { zIndex, top: 0, left: '50%', width: '50%', height: '100%' } }
    ]
  }
  return [{ key: 'full', style: { zIndex, top: 0, left: 0, width: '100%', height: '100%' } }]
}

function slotStyle(rect) {
  return {
    left: `${rect.left}%`,
    top: `${(rect.top / baseHeight.value) * 100}%`,
    width: `${rect.width}%`,
    height: `${(rect.height / baseHeight.value) * 100}%`,
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

function photoStyle(slot) {
  const { objectFit, objectPosition } = photoFitStyle(slot, props.frameColor)
  return { objectFit, objectPosition }
}

function decorStyle(el) {
  const rawZ = Number(el.zIndex) || 0
  // Stiker dan teks harus di atas frame foreground (zIndex 20)
  const zIndex = rawZ >= 50 ? rawZ : 50 + rawZ
  // Rotasi preset digabung ke transform posisi supaya teks tetap di tengah.
  const presetTransform = el.style?.transform ? ' ' + el.style.transform : ''
  const base = {
    left: `${el.x}%`,
    top: `${el.y}%`,
    transform: `translate(-50%, -50%) rotate(${el.rotation || 0}deg)${presetTransform}`,
    zIndex
  }

  if (el.type === 'sticker') {
    return { ...base, width: `${(el.scale || 1) * 8}%` }
  }

  const fontSize = Math.round((Number(el.fontSize) || 12) * (Number(el.scale) || 1))
  // Gaya kotak template (background/padding) di container, gaya teks di span.
  return { ...base, fontSize: fontSize + 'px', ...splitTextStyle(el.style).box }
}

function decorTextStyle(el) {
  return splitTextStyle(el.style).text
}
</script>
