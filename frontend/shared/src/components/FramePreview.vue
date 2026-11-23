<template>
  <div class="relative mx-auto overflow-hidden rounded-xl border border-white/20" :style="canvasStyle">
    <img
      v-if="imageUrl && frameLayer === 'background'"
      :src="imageUrl"
      alt=""
      class="pointer-events-none absolute inset-0 h-full w-full object-fill"
      :style="frameImageStyle"
    />

    <div class="pointer-events-none absolute inset-y-0 left-1/2 w-px border-l border-dashed border-white/60"></div>

    <div
      v-for="rect in slotRects"
      :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
      class="pointer-events-none absolute border border-dashed border-white/80"
      :style="[rectStyle(rect), { backgroundColor: slotBackground(rect.slot) }]"
    >
      <span class="absolute left-0.5 top-0.5 text-[7px] font-bold text-white">P{{ rect.photoIndex + 1 }}</span>
      <span
        class="absolute h-1.5 w-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-amber-300 ring-1 ring-black/40"
        :style="focalStyle(rect.slot)"
      ></span>
    </div>

    <img
      v-if="imageUrl && frameLayer === 'foreground'"
      :src="imageUrl"
      alt=""
      class="pointer-events-none absolute inset-0 z-20 h-full w-full object-fill"
      :style="frameImageStyle"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { photoFitStyle, resolveGeometrySlots, shapeStyle } from '@/composables/useFrameSlots'

const props = defineProps({
  imageUrl: { type: String, default: '' },
  geometry: { type: Object, default: () => null },
  width: { type: Number, default: 160 },
  frameColor: { type: String, default: '#8E8AE0' },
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
