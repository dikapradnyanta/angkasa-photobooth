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

      <!-- Garis potong di tengah kanvas (bisa dimatikan lewat tombol "Potong") -->
      <div
        v-if="canvasLayout === 'strip_2x6' && showCropGuide && !singleStrip"
        class="absolute inset-y-0 left-1/2 -translate-x-1/2 z-40 pointer-events-none flex flex-col items-center justify-center gap-xs py-sm transition-opacity"
      >
        <div class="w-px flex-1 border-l border-dashed border-surface-container-lowest/70"></div>
        <span class="w-5 h-5 rounded-full bg-surface-container-lowest/90 flex items-center justify-center shadow-sm">
          <span class="material-symbols-outlined text-[12px] text-secondary">content_cut</span>
        </span>
        <div class="w-px flex-1 border-l border-dashed border-surface-container-lowest/70"></div>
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
            v-if="photos[rect.photoIndex]"
            :src="photos[rect.photoIndex]"
            class="w-full h-full pointer-events-none"
            :class="dimmedIndexes.includes(rect.photoIndex) ? 'opacity-20' : ''"
            :style="photoImageStyle(rect.slot)"
          />
          <div
            v-else
            class="flex h-full w-full flex-col items-center justify-center gap-1 border border-dashed border-surface-container-lowest/40 text-center"
            :style="{ backgroundColor: photoFitStyle(rect.slot, frameColor).backgroundColor }"
          >
            <span class="material-symbols-outlined text-[18px]" :class="isDarkFrame ? 'text-on-primary/70' : 'text-primary/50'">photo_camera</span>
            <span class="text-[8px] font-semibold" :class="isDarkFrame ? 'text-on-primary/70' : 'text-primary/50'">Pose {{ rect.photoIndex + 1 }}</span>
          </div>
        </div>

        <div v-if="stripText" class="absolute bottom-1 left-0 right-0 z-30 text-center select-none pointer-events-none">
          <p class="text-[11px] font-bold truncate px-1" :class="isDarkFrame ? 'text-on-primary/90' : 'text-primary/90'">
            {{ stripText }}
          </p>
          <div class="mt-0.5 flex items-center justify-between text-[7px] font-bold px-1" :class="isDarkFrame ? 'text-on-primary/40' : 'text-primary/40'">
            <span>ANGKASA PHOTOBOOTH</span>
            <span>{{ printLayoutLabel }}</span>
          </div>
        </div>
      </div>

      <div v-else class="w-full h-full grid relative z-10" :class="singleStrip ? 'grid-cols-1' : 'grid-cols-2'">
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
              <img :src="photo" class="w-full h-full object-cover pointer-events-none" :class="dimmedIndexes.includes(idx) ? 'opacity-20' : ''" />
            </div>
          </div>

          <div class="mt-2 text-center select-none shrink-0 pointer-events-none">
            <p v-if="stripText" class="text-[11px] font-bold truncate px-1"
              :class="isDarkFrame ? 'text-on-primary/90' : 'text-primary/90'"
            >
              {{ stripText }}
            </p>
            <div class="mt-1 flex items-center justify-between text-[7px] font-bold px-0.5"
              :class="isDarkFrame ? 'text-on-primary/40' : 'text-primary/40'"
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
        @pointermove="isInteractive ? onTransformMove($event) : undefined"
        @pointerup="endTransform"
        @pointercancel="endTransform"
        @click.stop
        @dblclick.stop="isInteractive ? (el.type === 'text' ? $emit('edit-text', el.id) : undefined) : undefined"
      >
        <img v-if="el.type === 'sticker'" :src="el.src" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
        <span v-else class="block whitespace-nowrap" :style="el.style">{{ el.content }}</span>
      </div>

      <!-- Selection overlay: geser untuk pindah, tarik titik sudut untuk skala -->
      <div
        v-if="selectedOverlay"
        class="absolute z-[70] pointer-events-none"
        :style="decorStyle(selectedOverlay)"
      >
        <span
          v-if="selectedOverlay.type === 'text'"
          aria-hidden="true"
          class="invisible block whitespace-nowrap"
          :style="selectedOverlay.style"
        >{{ selectedOverlay.content }}</span>

        <div
          class="absolute inset-0 border-2 border-dashed border-secondary bg-surface-container-lowest/10 pointer-events-auto touch-none cursor-grab active:cursor-grabbing"
          @pointerdown.stop="beginTransform('move', selectedOverlay, $event)"
          @pointermove="onTransformMove"
          @pointerup="endTransform"
          @pointercancel="endTransform"
          @click.stop
        >
          <span
            v-for="corner in scaleCorners"
            :key="corner.key"
            :class="['absolute w-3 h-3 rounded-full bg-surface-container-lowest border-2 border-secondary pointer-events-auto touch-none', corner.className, corner.cursor]"
            @pointerdown.stop="beginTransform('resize', selectedOverlay, $event)"
            @pointermove="onTransformMove"
            @pointerup="endTransform"
            @pointercancel="endTransform"
          ></span>
        </div>

        <!-- Petunjuk gestur: geser stiker yang sedang dipilih -->
        <span
          v-if="showGestureHint && !transform"
          aria-hidden="true"
          class="pointer-events-none absolute -bottom-8 -right-8 flex items-center justify-center"
        >
          <span class="absolute w-14 h-14 rounded-full bg-secondary/20 animate-ping"></span>
          <span class="kiosk-touch-cue relative w-12 h-12 rounded-full bg-surface-container-lowest/45 backdrop-blur-sm border border-secondary/35 flex items-center justify-center">
            <span class="material-symbols-outlined text-[28px] text-secondary/90">touch_app</span>
          </span>
        </span>
      </div>

      <!-- Tong sampah: muncul saat elemen digeser, lepas di sini untuk menghapus -->
      <div
        v-if="transform && embeddedTrash"
        class="pointer-events-none absolute bottom-3 right-3 z-[80] w-14 h-14 rounded-full border shadow-lg flex items-center justify-center transition-all"
        :class="overTrash ? 'bg-error text-on-error border-error scale-110' : 'bg-surface-container-lowest text-on-surface-variant border-rule'"
        aria-hidden="true"
      >
        <span class="material-symbols-outlined text-[24px]">delete</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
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
  stripIndex: {
    type: Number,
    default: 0
  },
  singleStrip: {
    type: Boolean,
    default: false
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
  },
  // Kiosk menaruh tong sampah di pojok kartu (di luar kanvas), jadi matikan yang ini.
  embeddedTrash: {
    type: Boolean,
    default: true
  },
  // Elemen tong sampah milik induk; dipakai untuk mendeteksi elemen dijatuhkan ke sana.
  trashTarget: {
    type: Object,
    default: null
  },
  // Indeks foto yang belum dipilih: ditampilkan redup di pratinjau (layar pilih foto).
  dimmedIndexes: {
    type: Array,
    default: () => []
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
  'remove-sticker',
  'transform-state'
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
  if (naturalWidth && naturalHeight) {
    artworkAspect.value = naturalWidth / naturalHeight
  }
}

const declaredCanvasAspect = computed(() => {
  const cWidth = Number(geometry.value?.canvas?.width)
  const cHeight = Number(geometry.value?.canvas?.height)
  if (cWidth && cHeight) {
    return cWidth / cHeight
  }
  return canvasLayout.value === 'strip_2x6' ? 1 / 3 : 2 / 3
})

// Ukur file aslinya: metadata canvas pada asset sering tidak cocok dengan artwork yang diunggah
// (mis. ditandai strip_2x6 600x1800 tapi gambarnya lembar 4R 2 kolom 2408x3590).
const isStripArtwork = computed(() => (artworkAspect.value || declaredCanvasAspect.value) < 0.5)

const effectiveGeometry = computed(() => ({
  ...(geometry.value || {}),
  canvas: {
    layout: canvasLayout.value,
    orientation: canvasOrientation.value,
    duplicate: duplicate.value,
    mirror: Boolean(geometry.value?.canvas?.mirror)
  }
}))

const displayHeight = computed(() => {
  if (props.singleStrip) {
    return props.displayWidth * 3
  }
  return canvasOrientation.value === 'landscape'
    ? props.displayWidth / 1.5
    : props.displayWidth * 1.5
})
const canvasStyle = computed(() => ({
  width: props.displayWidth + 'px',
  height: displayHeight.value + 'px',
  backgroundColor: props.frameColor
}))
const slotRects = computed(() => {
  if (!hasGeometrySlots.value) return []
  if (props.singleStrip) {
    const rawSlots = resolveGeometrySlots(effectiveGeometry.value, props.displayWidth * 2, displayHeight.value)
    const targetStrip = props.stripIndex || 0
    return rawSlots
      .filter(r => r.stripIndex === targetStrip)
      .map(r => ({
        ...r,
        left: r.left - (targetStrip * props.displayWidth)
      }))
  }
  return resolveGeometrySlots(effectiveGeometry.value, props.displayWidth, displayHeight.value)
})
const stripIndexes = computed(() => props.singleStrip ? [0] : [0, 1])
const canvasRoot = ref(null)
const stickerSize = computed(() => props.displayWidth * 0.14)
const selectedOverlay = computed(() => props.decorElements.find(el => el.id === props.selectedElementId) || null)
// Coach-mark gestur hanya muncul sekali, pada stiker pertama yang dipilih,
// lalu hilang setelah elemen itu digeser (bukan tiap kali stiker diklik).
const gestureHintElementId = ref('')
const gestureHintDone = ref(false)
watch(selectedOverlay, (el) => {
  if (el?.type === 'sticker' && !gestureHintElementId.value) {
    gestureHintElementId.value = el.id
  }
}, { immediate: true })
const showGestureHint = computed(() =>
  !gestureHintDone.value
  && selectedOverlay.value?.type === 'sticker'
  && selectedOverlay.value.id === gestureHintElementId.value
)

const transform = ref(null)
const overTrash = ref(false)

// Induk (kiosk) menampilkan tong sampahnya sendiri di pojok kartu.
watch([transform, overTrash], () => {
  emit('transform-state', { active: Boolean(transform.value), overTrash: overTrash.value })
})
const scaleCorners = [
  { key: 'tl', className: '-top-1.5 -left-1.5', cursor: 'cursor-nwse-resize' },
  { key: 'tr', className: '-top-1.5 -right-1.5', cursor: 'cursor-nesw-resize' },
  { key: 'bl', className: '-bottom-1.5 -left-1.5', cursor: 'cursor-nesw-resize' },
  { key: 'br', className: '-bottom-1.5 -right-1.5', cursor: 'cursor-nwse-resize' }
]

// Tong sampah: elemen induk (kiosk) atau sudut kanan bawah kanvas saat elemen digeser.
function pointerOverTrashRect(clientX, clientY) {
  if (props.trashTarget) {
    const trash = props.trashTarget.getBoundingClientRect()
    const pad = 16
    return clientX >= trash.left - pad && clientX <= trash.right + pad
      && clientY >= trash.top - pad && clientY <= trash.bottom + pad
  }
  const rect = canvasRoot.value?.getBoundingClientRect()
  if (!rect) return false
  return clientX >= rect.right - 88 && clientX <= rect.right && clientY >= rect.bottom - 88 && clientY <= rect.bottom
}
const printLayoutLabel = computed(() => {
  if (props.singleStrip) return '2x6 STRIP'
  return canvasLayout.value === 'strip_2x6'
    ? '4R CUT'
    : (canvasOrientation.value === 'landscape' ? '4R LANDSCAPE' : '4R SHEET')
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

function frameImageLayers(zIndex) {
  if (props.singleStrip) {
    if (isStripArtwork.value) {
      // Frame 1 strip (rasio 1:3) mengisi container single strip langsung tanpa stretch
      return [{
        key: 'single',
        style: {
          zIndex,
          top: 0,
          left: 0,
          width: '100%',
          height: '100%',
          objectFit: 'cover',
          objectPosition: 'left center'
        }
      }]
    }

    // Frame sheet utuh (2 kolom, rasio 2:3) dipotong setengah untuk strip yang dipilih
    return [{
      key: 'split',
      style: {
        zIndex,
        top: 0,
        left: `${-(props.stripIndex || 0) * props.displayWidth}px`,
        width: `${props.displayWidth * 2}px`,
        height: `${displayHeight.value}px`,
        objectFit: 'cover',
        objectPosition: 'left center'
      }
    }]
  }

  // Tampilan lembar utuh (bukan singleStrip)
  if (isStripArtwork.value && duplicate.value) {
    // Frame 1 strip diduplikasi ke strip kiri dan strip kanan
    return [
      {
        key: 'strip-0',
        style: {
          zIndex,
          top: 0,
          left: 0,
          width: '50%',
          height: '100%',
          objectFit: 'cover'
        }
      },
      {
        key: 'strip-1',
        style: {
          zIndex,
          top: 0,
          left: '50%',
          width: '50%',
          height: '100%',
          objectFit: 'cover'
        }
      }
    ]
  }

  // Frame utuh 4R covering seluruh sheet
  return [{
    key: 'full',
    style: {
      zIndex,
      top: 0,
      left: 0,
      width: '100%',
      height: '100%',
      objectFit: 'cover'
    }
  }]
}

function frameImageStyle(zIndex) {
  return frameImageLayers(zIndex)[0]?.style || { zIndex }
}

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
  active.moved = true

  if (active.mode === 'move') {
    const x = Math.max(5, Math.min(95, ((event.clientX - active.rect.left) / active.rect.width) * 100))
    const y = Math.max(5, Math.min(95, ((event.clientY - active.rect.top) / active.rect.height) * 100))
    overTrash.value = pointerOverTrashRect(event.clientX, event.clientY)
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
  const active = transform.value
  if (active && active.mode === 'move' && overTrash.value) {
    emit('remove-sticker', active.id)
  }
  // Petunjuk gestur selesai setelah elemen pertama benar-benar digeser.
  if (active?.moved) gestureHintDone.value = true
  overTrash.value = false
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
    width: 'max-content'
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
