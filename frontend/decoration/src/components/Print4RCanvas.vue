<template>
  <div class="w-full flex justify-center py-2 select-none">
    <div
      ref="canvasRoot"
      data-print-canvas
      class="relative bg-white shadow-[0_16px_40px_-24px_rgba(21,16,47,0.35)] rounded-sm overflow-hidden border border-rule transition-colors"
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
        v-if="canvasLayout === 'strip_2x6' && showCropGuide && !singleStrip"
        class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-0 border-r border-dashed z-40 pointer-events-none transition-opacity"
        :class="isDarkFrame ? 'border-white/40' : 'border-ink/25'"
      >
        <span class="material-symbols-outlined absolute top-1 -left-3 text-[14px] select-none text-outline">content_cut</span>
        <span class="material-symbols-outlined absolute bottom-1 -left-3 text-[14px] select-none text-outline">content_cut</span>
      </div>

      <div v-if="hasGeometrySlots" class="absolute inset-0 z-10">
        <div
          v-for="rect in slotRects"
          :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
          class="absolute overflow-hidden border border-white/20 shadow-2xs select-none"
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
          <p class="text-[11px] font-bold truncate px-1" :class="isDarkFrame ? 'text-white/90' : 'text-ink/85'">
            {{ stripText }}
          </p>
          <div class="mt-0.5 flex items-center justify-between text-[7px] font-bold px-1" :class="isDarkFrame ? 'text-white/80' : 'text-ink/70'">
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
              class="w-full rounded-md overflow-hidden relative shadow-2xs border border-white/20 select-none"
              :style="{ aspectRatio: photoSlotAspect(photos.length, geometry), filter: filterCss }"
              @click.stop="strip === 0 ? $emit('photo-click', { photoIdx: idx, event: $event }) : undefined"
            >
              <img :src="photo" width="120" height="180" loading="lazy" decoding="async" alt="Foto hasil photobooth" class="w-full h-full object-cover pointer-events-none" />
            </div>
          </div>

          <div class="mt-2 text-center select-none shrink-0 pointer-events-none">
            <p v-if="stripText" class="text-[11px] font-bold truncate px-1"
              :class="isDarkFrame ? 'text-white/90' : 'text-ink/85'"
            >
              {{ stripText }}
            </p>
            <div class="mt-1 flex items-center justify-between text-[7px] font-bold px-0.5"
              :class="isDarkFrame ? 'text-white/80' : 'text-ink/70'"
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
        @dblclick.stop="isInteractive ? $emit('remove-sticker', el.id) : undefined"
      >
        <img v-if="el.type === 'sticker'" :src="el.src" width="100" height="100" loading="lazy" decoding="async" :alt="el.name || 'Stiker dekorasi'" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
        <span v-else class="block whitespace-nowrap" :style="decorTextStyle(el)">{{ el.content }}</span>
      </div>

      <!-- Selection overlay: geser untuk pindah, tarik titik sudut untuk skala -->
      <div
        v-if="selectedOverlay"
        class="absolute z-[70] pointer-events-none"
        :style="decorStyle(selectedOverlay, { plain: true })"
      >
        <span
          v-if="selectedOverlay.type === 'text'"
          aria-hidden="true"
          class="invisible block whitespace-nowrap"
          :style="decorTextStyle(selectedOverlay)"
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
    </div>
  </div>
</template>

<script setup>
import { usePrint4RCanvas } from '@/composables/usePrint4RCanvas'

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

const {
  geometry,
  hasGeometrySlots,
  frameImageUrl,
  canvasLayout,
  canvasOrientation,
  duplicate,
  frameLayer,
  artworkAspect,
  onFrameImageLoad,
  declaredCanvasAspect,
  isStripArtwork,
  effectiveGeometry,
  displayHeight,
  canvasStyle,
  slotRects,
  stripIndexes,
  canvasRoot,
  stickerSize,
  selectedOverlay,
  showGestureHint,
  transform,
  overTrash,
  scaleCorners,
  printLayoutLabel,
  isDarkFrame,
  frameImageLayers,
  onCanvasClick,
  onDecorPointerDown,
  beginTransform,
  onTransformMove,
  endTransform,
  decorStyle,
  decorTextStyle,
  slotBoxStyle,
  photoImageStyle,
  slotInteractionClass,
  photoFitStyle,
  photoSlotAspect
} = usePrint4RCanvas(props, emit)
</script>

