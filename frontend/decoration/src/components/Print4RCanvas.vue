<template>
  <div class="w-full flex justify-center py-2 select-none">
    <div
      ref="canvasRoot"
      data-print-canvas
      class="relative bg-surface-container-lowest shadow-soft-xl rounded-xl overflow-hidden border border-surface-container-high transition-colors"
      :style="canvasStyle"
      @click="onCanvasClick"
      @pointerdown.self="emit('select-element', '')"
    >
      <!-- Background Frame -->
      <template v-if="frameImageUrl && frameLayer === 'background'">
        <img
          v-for="layer in frameImageLayers(0)"
          :key="'bg-' + layer.key"
          :src="frameImageUrl"
          alt=""
          class="absolute pointer-events-none"
          :style="layer.style"
          @load="onFrameImageLoad"
        />
      </template>

      <div
        v-if="canvasLayout === 'strip_2x6' && showCropGuide"
        class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-0 border-r border-dashed z-40 pointer-events-none transition-opacity"
        :class="isDarkFrame ? 'border-surface-container-lowest/40' : 'border-black/30'"
      >
        <span class="material-symbols-outlined absolute top-1 -left-3 text-[14px] select-none text-outline">content_cut</span>
        <span class="material-symbols-outlined absolute bottom-1 -left-3 text-[14px] select-none text-outline">content_cut</span>
      </div>

      <div v-if="hasGeometrySlots" class="absolute inset-0 z-10">
        <div
          v-for="rect in slotRects"
          :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
          class="absolute overflow-hidden border border-surface-container-lowest/20 shadow-2xs select-none"
          :class="slotInteractionClass(rect)"
          :style="[
            slotBoxStyle(rect),
            { filter: filterCss, backgroundColor: photoFitStyle(rect.slot, frameColor).backgroundColor }
          ]"
          @click.stop="rect.stripIndex === 0 ? $emit('photo-click', { photoIdx: rect.photoIndex, event: $event }) : undefined"
          @mousemove="rect.stripIndex === 0 ? $emit('drag-move', { photoIdx: rect.photoIndex, event: $event }) : undefined"
          @touchmove.prevent="rect.stripIndex === 0 ? $emit('drag-move', { photoIdx: rect.photoIndex, event: $event }) : undefined"
          @mouseup="rect.stripIndex === 0 ? $emit('drag-end') : undefined"
          @touchend="rect.stripIndex === 0 ? $emit('drag-end') : undefined"
        >
          <img
            :src="photos[rect.photoIndex] || ''"
            width="120"
            height="180"
            loading="lazy"
            decoding="async"
            alt="Foto hasil photobooth"
            class="w-full h-full pointer-events-none"
            :style="photoImageStyle(rect.slot)"
          />
        </div>

        <div v-if="stripText" class="absolute bottom-1 left-0 right-0 z-30 text-center select-none pointer-events-none">
          <p class="text-[11px] font-bold truncate px-1" :class="isDarkFrame ? 'text-on-primary/90' : 'text-primary/90'">
            {{ stripText }}
          </p>
          <div class="mt-0.5 flex items-center justify-between text-[7px] font-bold px-1" :class="isDarkFrame ? 'text-on-primary' : 'text-primary'">
            <span>ANGKASA PHOTOBOOTH</span>
            <span>{{ printLayoutLabel }}</span>
          </div>
        </div>
      </div>

      <div v-else class="w-full h-full grid relative z-10 grid-cols-2">
        <div
          v-for="strip in stripIndexes"
          :key="'strip-' + strip"
          class="relative h-full flex flex-col p-2.5 justify-between overflow-hidden"
          @click.stop="$emit('strip-click', { strip, event: $event })"
        >
          <div class="space-y-1.5 flex-1 flex flex-col justify-start">
            <div
              v-for="(photo, idx) in photos"
              :key="'s' + strip + '-p-' + idx"
              class="w-full rounded-md overflow-hidden relative shadow-2xs border border-surface-container-lowest/20 select-none"
              :style="{ aspectRatio: photoSlotAspect(photos.length, geometry), filter: filterCss }"
              @click.stop="strip === 0 ? $emit('photo-click', { photoIdx: idx, event: $event }) : undefined"
            >
              <img :src="photo" width="120" height="180" loading="lazy" decoding="async" alt="Foto hasil photobooth" class="w-full h-full object-cover pointer-events-none" />
            </div>
          </div>

          <div class="mt-2 text-center select-none shrink-0 pointer-events-none">
            <p v-if="stripText" class="text-[11px] font-bold truncate px-1"
              :class="isDarkFrame ? 'text-on-primary/90' : 'text-primary/90'"
            >
              {{ stripText }}
            </p>
            <div class="mt-1 flex items-center justify-between text-[7px] font-bold px-0.5"
              :class="isDarkFrame ? 'text-on-primary' : 'text-primary'"
            >
              <span>ANGKASA PHOTOBOOTH</span>
              <span>{{ printLayoutLabel }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Foreground Frame -->
      <template v-if="frameImageUrl && frameLayer === 'foreground'">
        <img
          v-for="layer in frameImageLayers(20)"
          :key="'fg-' + layer.key"
          :src="frameImageUrl"
          alt=""
          class="absolute pointer-events-none"
          :style="layer.style"
          @load="onFrameImageLoad"
        />
      </template>

      <div
        v-for="el in decorElements"
        :key="'decor-' + el.id"
        class="absolute select-none"
        :class="isInteractive ? 'cursor-grab active:cursor-grabbing touch-none' : 'pointer-events-none'"
        :style="decorStyle(el)"
        @pointerdown.stop="onDecorPointerDown(el, $event)"
        @click.stop
        @dblclick.stop="isInteractive ? $emit('remove-sticker', el.id) : undefined"
      >
        <img v-if="el.type === 'sticker'" :src="el.src" width="100" height="100" loading="lazy" decoding="async" :alt="el.name || 'Stiker dekorasi'" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
        <span v-else class="block whitespace-nowrap" :style="el.style">{{ el.content }}</span>
      </div>

      <!-- Selection box: Figma-style move / resize / rotate for stickers -->
      <div
        v-if="selectedOverlay"
        class="absolute z-[70] pointer-events-none"
        :style="decorStyle(selectedOverlay)"
      >
        <div
          class="absolute inset-0 rounded-lg border-2 border-secondary pointer-events-auto touch-none"
          @pointerdown.stop="beginTransform('move', selectedOverlay, $event)"
          @pointermove="onTransformMove"
          @pointerup="endTransform"
          @pointercancel="endTransform"
          @click.stop
        >
          <button
            type="button"
            aria-label="Putar stiker"
            class="absolute top-1 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-secondary text-on-primary text-[15px] flex items-center justify-center shadow-soft-sm pointer-events-auto touch-none"
            @pointerdown.stop="beginTransform('rotate', selectedOverlay, $event)"
          ><span class="material-symbols-outlined" aria-hidden="true">sync</span></button>
          <button
            type="button"
            aria-label="Ubah ukuran stiker"
            class="absolute bottom-1 right-1 w-7 h-7 rounded-lg bg-secondary border-2 border-surface-container-lowest shadow-soft-sm pointer-events-auto touch-none cursor-nwse-resize"
            @pointerdown.stop="beginTransform('resize', selectedOverlay, $event)"
          ></button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import {
  legacyLayoutToCanvas,
  photoFitStyle,
  photoSlotAspect,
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
  decorElements: {
    type: Array,
    default: () => []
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
    default: 320
  },
  showCropGuide: {
    type: Boolean,
    default: true
  },
  isInteractive: {
    type: Boolean,
    default: false
  },
  isPlaceMode: {
    type: Boolean,
    default: false
  },
  selectedElementId: {
    type: String,
    default: ''
  }
})

const emit = defineEmits([
  'canvas-click',
  'photo-click',
  'strip-click',
  'drag-move',
  'drag-end',
  'select-element',
  'update-element',
  'remove-sticker'
])

const geometry = computed(() => props.frameGeometry)
const hasGeometrySlots = computed(() => Array.isArray(geometry.value?.slots) && geometry.value.slots.length > 0)
const frameImageUrl = computed(() => geometry.value?.url || '')
const canvasLayout = computed(() => legacyLayoutToCanvas(geometry.value?.canvas?.layout ?? props.layout))
const canvasOrientation = computed(() => geometry.value?.canvas?.orientation ?? 'portrait')
const duplicate = computed(() => Boolean(geometry.value?.canvas?.duplicate ?? canvasLayout.value === 'strip_2x6'))
const frameLayer = computed(() => geometry.value?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background')

const artworkAspect = ref(0)

function onFrameImageLoad(event) {
  const img = event?.target
  const naturalWidth = Number(img?.naturalWidth)
  const naturalHeight = Number(img?.naturalHeight)
  if (naturalWidth && naturalHeight) artworkAspect.value = naturalWidth / naturalHeight
}

const declaredCanvasAspect = computed(() => {
  const cWidth = Number(geometry.value?.canvas?.width)
  const cHeight = Number(geometry.value?.canvas?.height)
  if (cWidth && cHeight) return cWidth / cHeight
  return canvasLayout.value === 'strip_2x6' ? 1 / 3 : 2 / 3
})

// Metadata slot sering tidak cocok dengan artwork asli; pakai rasio file gambar bila tersedia.
const isStripArtwork = computed(() => (artworkAspect.value || declaredCanvasAspect.value) < 0.5)

function frameImageLayers(zIndex) {
  if (isStripArtwork.value && duplicate.value) {
    return [
      { key: 'strip-0', style: { zIndex, top: 0, left: 0, width: '50%', height: '100%', objectFit: 'cover' } },
      { key: 'strip-1', style: { zIndex, top: 0, left: '50%', width: '50%', height: '100%', objectFit: 'cover' } }
    ]
  }

  return [{ key: 'full', style: { zIndex, top: 0, left: 0, width: '100%', height: '100%', objectFit: 'cover' } }]
}

const effectiveGeometry = computed(() => ({
  ...(geometry.value || {}),
  canvas: {
    layout: canvasLayout.value,
    orientation: canvasOrientation.value,
    duplicate: duplicate.value,
    mirror: Boolean(geometry.value?.canvas?.mirror)
  }
}))

const displayHeight = computed(() => canvasOrientation.value === 'landscape'
  ? props.displayWidth / 1.5
  : props.displayWidth * 1.5)
const canvasStyle = computed(() => ({
  width: props.displayWidth + 'px',
  height: displayHeight.value + 'px',
  backgroundColor: props.frameColor
}))
const slotRects = computed(() => hasGeometrySlots.value
  ? resolveGeometrySlots(effectiveGeometry.value, props.displayWidth, displayHeight.value)
  : [])
const stripIndexes = [0, 1]
const canvasRoot = ref(null)
const stickerSize = computed(() => props.displayWidth * 0.14)
const selectedOverlay = computed(() => props.decorElements.find(el => el.id === props.selectedElementId) || null)
const transform = ref(null)
const printLayoutLabel = computed(() => canvasLayout.value === 'strip_2x6'
  ? '4R CUT'
  : (canvasOrientation.value === 'landscape' ? '4R LANDSCAPE' : '4R SHEET'))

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

function onCanvasClick(event) {
  if (props.isPlaceMode) {
    emit('canvas-click', { event })
  }
}

function onDecorPointerDown(el, event) {
  if (!props.isInteractive || event.button > 0) return
  emit('select-element', el.id)
  beginTransform('move', el, event)
}

function beginTransform(mode, el, event) {
  const rect = canvasRoot.value?.getBoundingClientRect()
  if (!rect || !props.isInteractive) return

  event.currentTarget?.setPointerCapture?.(event.pointerId)
  const cx = rect.left + (Number(el.x) / 100) * rect.width
  const cy = rect.top + (Number(el.y) / 100) * rect.height
  const dx = event.clientX - cx
  const dy = event.clientY - cy

  transform.value = {
    id: el.id,
    mode,
    rect,
    cx,
    cy,
    startScale: Number(el.scale) || 1,
    startRotation: Number(el.rotation) || 0,
    startRadius: Math.hypot(dx, dy) || 1,
    startAngle: Math.atan2(dy, dx) * 180 / Math.PI
  }
  event.preventDefault()
}

function onTransformMove(event) {
  const active = transform.value
  if (!active) return
  event.preventDefault()

  if (active.mode === 'move') {
    const x = Math.max(5, Math.min(95, ((event.clientX - active.rect.left) / active.rect.width) * 100))
    const y = Math.max(5, Math.min(95, ((event.clientY - active.rect.top) / active.rect.height) * 100))
    emit('update-element', { id: active.id, patch: { x, y } })
    return
  }

  if (active.mode === 'resize') {
    const radius = Math.max(1, Math.hypot(event.clientX - active.cx, event.clientY - active.cy))
    const scale = Math.max(0.35, Math.min(3, active.startScale * radius / active.startRadius))
    emit('update-element', { id: active.id, patch: { scale: Math.round(scale * 100) / 100 } })
    return
  }

  const angle = Math.atan2(event.clientY - active.cy, event.clientX - active.cx) * 180 / Math.PI
  const rotation = active.startRotation + angle - active.startAngle
  emit('update-element', { id: active.id, patch: { rotation: Math.round(rotation) % 360 } })
}

function endTransform(event) {
  if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId)
  }
  transform.value = null
}

function decorStyle(el) {
  const rawZ = Number(el.zIndex) || 0
  // Stiker dan teks wajib berada di layer paling atas mutlak (di atas foreground frame zIndex 20 & text zIndex 30)
  const zIndex = rawZ >= 50 ? rawZ : (50 + rawZ)
  const scale = Number(el.scale) || 1

  const base = {
    left: `${el.x}%`,
    top: `${el.y}%`,
    transform: `translate(-50%, -50%) rotate(${Number(el.rotation) || 0}deg)`,
    zIndex
  }

  if (el.type === 'sticker') {
    const size = scale * stickerSize.value + 'px'
    return { ...base, width: size, height: size }
  }

  const fontSize = Math.round((Number(el.fontSize) || 12) * scale)
  return {
    ...base,
    fontSize: fontSize + 'px',
    // max-content menyertakan padding dari preset sehingga overlay resize mengikuti teks sebenarnya.
    width: 'max-content',
    ...el.style
  }
}

function slotBoxStyle(rect) {
  return {
    left: rect.left + 'px',
    top: rect.top + 'px',
    width: rect.width + 'px',
    height: rect.height + 'px',
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

function photoImageStyle(slot) {
  const { objectFit, objectPosition } = photoFitStyle(slot, props.frameColor)
  return { objectFit, objectPosition }
}

function slotInteractionClass(rect) {
  if (rect.stripIndex > 0) return 'pointer-events-none'
  if (props.isPlaceMode) return 'cursor-crosshair ring-2 ring-secondary/60 touch-none'
  return ''
}
</script>
