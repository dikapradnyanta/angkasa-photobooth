<template>
  <div class="relative mx-auto overflow-hidden rounded-none border border-surface-container-high" :style="canvasStyle">
    <template v-if="imageUrl && frameLayer === 'background'">
      <img
        v-for="layer in frameLayers"
        :key="'bg-' + layer.key"
        :src="imageUrl"
        alt=""
        class="pointer-events-none absolute object-fill"
        :style="[layer.style, frameImageStyle]"
      />
    </template>

    <div class="pointer-events-none absolute inset-y-0 left-1/2 w-px border-l border-dashed border-white/60"></div>

    <div
      v-for="rect in slotRects"
      :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
      class="pointer-events-none absolute border border-dashed border-white/80"
      :style="[rectStyle(rect), { backgroundColor: slotBackground(rect.slot) }]"
    >
      <span class="absolute left-0.5 top-0.5 text-[7px] font-bold text-on-primary">P{{ rect.photoIndex + 1 }}</span>
      <span
        class="absolute h-1.5 w-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-warning ring-1 ring-surface-container-lowest"
        :style="focalStyle(rect.slot)"
      ></span>
    </div>

    <template v-if="imageUrl && frameLayer === 'foreground'">
      <img
        v-for="layer in frameLayers"
        :key="'fg-' + layer.key"
        :src="imageUrl"
        alt=""
        class="pointer-events-none absolute z-20 object-fill"
        :style="[layer.style, frameImageStyle]"
      />
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { photoFitStyle, resolveGeometrySlots, shapeStyle } from '@shared/composables/useFrameSlots'

const props = defineProps({
  imageUrl: { type: String, default: '' },
  geometry: { type: Object, default: () => null },
  width: { type: Number, default: 160 },
  frameColor: { type: String, default: '#aba7ff' },
  backgroundColor: { type: String, default: '#15102f' },
  opacity: { type: Number, default: 0.6 }
})

const frameLayer = computed(() => props.geometry?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background')
const displayHeight = computed(() => props.geometry?.canvas?.orientation === 'landscape' ? props.width / 1.5 : props.width * 1.5)
const canvasStyle = computed(() => ({
  width: `${props.width}px`,
  height: `${displayHeight.value}px`,
  backgroundColor: props.backgroundColor
}))
const frameImageStyle = computed(() => ({ opacity: props.opacity }))

const isSingleStripFrame = computed(() => {
  const cWidth = Number(props.geometry?.canvas?.width)
  const cHeight = Number(props.geometry?.canvas?.height)
  if (cWidth && cHeight) {
    return (cWidth / cHeight) < 0.5
  }
  return props.geometry?.canvas?.layout === 'strip_2x6'
})

const frameLayers = computed(() => {
  if (isSingleStripFrame.value) {
    return [
      { key: 'strip-0', style: { top: 0, left: 0, width: '50%', height: '100%' } },
      { key: 'strip-1', style: { top: 0, left: '50%', width: '50%', height: '100%' } }
    ]
  }
  return [
    { key: 'full', style: { top: 0, left: 0, width: '100%', height: '100%' } }
  ]
})

const slotRects = computed(() => props.geometry
  ? resolveGeometrySlots(props.geometry, props.width, displayHeight.value)
  : [])

function rectStyle(rect) {
  return {
    left: `${rect.left}px`,
    top: `${rect.top}px`,
    width: `${rect.width}px`,
    height: `${rect.height}px`,
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

function slotBackground(slot) {
  return photoFitStyle(slot, props.frameColor).backgroundColor
}

function focalStyle(slot) {
  return {
    left: `${Math.min(1, Math.max(0, Number(slot.focal_point?.x ?? 0.5))) * 100}%`,
    top: `${Math.min(1, Math.max(0, Number(slot.focal_point?.y ?? 0.5))) * 100}%`
  }
}
</script>
