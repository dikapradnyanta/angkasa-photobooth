<template>
  <div
    class="relative overflow-hidden rounded-xl border border-surface-container-high shadow-soft-md select-none bg-white"
    :style="stripContainerStyle"
  >
    <!-- Scaled 4R Viewport (clips the right strip, showing ONLY strip 0) -->
    <div
      class="absolute top-0 left-0"
      :style="inner4RStyle"
    >
      <!-- Frame Background (if layer === 'background') -->
      <img
        v-if="frameImageUrl && frameLayer === 'background'"
        :src="frameImageUrl"
        alt=""
        class="absolute inset-0 w-full h-full object-fill pointer-events-none"
        style="max-width: none !important;"
      />

      <!-- Slots Layer -->
      <div class="absolute inset-0 z-10 pointer-events-none">
        <div
          v-for="rect in slotRects"
          :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
          class="absolute overflow-hidden border border-white/20 shadow-2xs select-none"
          :style="[
            slotBoxStyle(rect),
            { filter: filterCss, backgroundColor: photoFitStyle(rect.slot, frameColor).backgroundColor }
          ]"
        >
          <img
            v-if="photos[rect.photoIndex]"
            :src="photos[rect.photoIndex]"
            class="w-full h-full pointer-events-none"
            :style="photoImageStyle(rect.slot)"
          />
          <div
            v-else
            class="flex h-full w-full flex-col items-center justify-center gap-1 border border-dashed border-white/40 text-center"
            :style="{ backgroundColor: photoFitStyle(rect.slot, frameColor).backgroundColor }"
          >
            <span class="material-symbols-outlined text-[18px]" :class="isDarkFrame ? 'text-white/70' : 'text-primary/50'">photo_camera</span>
            <span class="text-[8px] font-semibold" :class="isDarkFrame ? 'text-white/70' : 'text-primary/50'">Pose {{ rect.photoIndex + 1 }}</span>
          </div>
        </div>

        <!-- Strip footer label (on left strip) -->
        <div
          class="absolute bottom-1 z-30 text-center select-none pointer-events-none"
          :style="{ left: 0, width: `${displayWidth}px` }"
        >
          <p v-if="stripText" class="text-[9px] font-bold truncate tracking-wide px-1" :class="isDarkFrame ? 'text-white/90' : 'text-primary/90'">
            {{ stripText }}
          </p>
          <div class="mt-0.5 flex items-center justify-between text-[7px] font-mono tracking-wider font-bold px-1.5" :class="isDarkFrame ? 'text-white/40' : 'text-primary/40'">
            <span>ANGKASA PHOTOBOOTH</span>
            <span>2x6 STRIP</span>
          </div>
        </div>
      </div>

      <!-- Frame Foreground (if layer === 'foreground') -->
      <img
        v-if="frameImageUrl && frameLayer === 'foreground'"
        :src="frameImageUrl"
        alt=""
        class="absolute inset-0 w-full h-full object-fill pointer-events-none z-20"
        style="max-width: none !important;"
      />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import {
  legacyLayoutToCanvas,
  photoFitStyle,
  resolveGeometrySlots,
  shapeStyle
} from '@/composables/useFrameSlots'

const props = defineProps({
  photos: {
    type: Array,
    default: () => []
  },
  frameColor: {
    type: String,
    default: '#f9f9fb'
  },
  filterCss: {
    type: String,
    default: 'none'
  },
  stripText: {
    type: String,
    default: ''
  },
  layout: {
    type: String,
    default: 'single'
  },
  frameGeometry: {
    type: Object,
    default: null
  },
  displayWidth: {
    type: Number,
    default: 150
  },
  stripIndex: {
    type: Number,
    default: 0
  }
})

const geometry = computed(() => props.frameGeometry)
const hasGeometrySlots = computed(() => Array.isArray(geometry.value?.slots) && geometry.value.slots.length > 0)
const frameImageUrl = computed(() => geometry.value?.url || '')
const canvasLayout = computed(() => legacyLayoutToCanvas(geometry.value?.canvas?.layout ?? props.layout))
const canvasOrientation = computed(() => geometry.value?.canvas?.orientation ?? 'portrait')
const isDualStrip = computed(() => Boolean(geometry.value?.canvas?.duplicate ?? canvasLayout.value === 'strip_2x6'))
const frameLayer = computed(() => geometry.value?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background')

const effectiveGeometry = computed(() => ({
  ...(geometry.value || {}),
  canvas: {
    layout: canvasLayout.value,
    orientation: canvasOrientation.value,
    duplicate: isDualStrip.value,
    mirror: Boolean(geometry.value?.canvas?.mirror)
  }
}))

// Single strip container: ratio 1:3 (width : height = 1 : 3)
const stripHeight = computed(() => props.displayWidth * 3)

const stripContainerStyle = computed(() => ({
  width: `${props.displayWidth}px`,
  height: `${stripHeight.value}px`,
  backgroundColor: props.frameColor
}))

// Inner 4R sheet viewport: width = 2 * displayWidth, height = 3 * displayWidth (ratio 2:3)
const inner4RStyle = computed(() => {
  const fullWidth = isDualStrip.value ? props.displayWidth * 2 : props.displayWidth
  const offsetX = isDualStrip.value ? -(props.stripIndex * props.displayWidth) : 0

  return {
    width: `${fullWidth}px`,
    height: `${stripHeight.value}px`,
    left: `${offsetX}px`,
    backgroundColor: props.frameColor
  }
})

// Resolve slots on the 4R canvas
const slotRects = computed(() => {
  if (!hasGeometrySlots.value) return []
  const fullWidth = isDualStrip.value ? props.displayWidth * 2 : props.displayWidth
  return resolveGeometrySlots(effectiveGeometry.value, fullWidth, stripHeight.value)
})

const isDarkFrame = computed(() => {
  const hex = props.frameColor.replace('#', '')
  if (hex.length === 6) {
    const r = parseInt(hex.substring(0, 2), 16)
    const g = parseInt(hex.substring(2, 4), 16)
    const b = parseInt(hex.substring(4, 6), 16)
    const brightness = (r * 299 + g * 587 + b * 114) / 1000
    return brightness < 128
  }
  return true
})

function slotBoxStyle(rect) {
  return {
    left: `${rect.left}px`,
    top: `${rect.top}px`,
    width: `${rect.width}px`,
    height: `${rect.height}px`,
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

function photoImageStyle(slot) {
  const { objectFit, objectPosition } = photoFitStyle(slot, props.frameColor)
  return { objectFit, objectPosition }
}
</script>
