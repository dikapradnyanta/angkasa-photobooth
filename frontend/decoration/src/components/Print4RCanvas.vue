<template>
  <div class="w-full flex justify-center py-2 select-none">
    <div
      class="relative bg-white shadow-soft-xl rounded-xl overflow-hidden border border-surface-container-high transition-all"
      :style="canvasStyle"
    >
      <img
        v-if="frameImageUrl"
        :src="frameImageUrl"
        alt=""
        class="absolute inset-0 h-full w-full object-fill pointer-events-none"
      />

      <div
        v-if="duplicate && showCropGuide"
        class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-0 border-r border-dashed z-30 pointer-events-none transition-opacity"
        :class="[
          showCropGuide ? 'opacity-80' : 'opacity-0',
          isDarkFrame ? 'border-white/40' : 'border-black/30'
        ]"
      >
        <span class="absolute top-1 -left-2 text-[10px] select-none text-outline">✂</span>
        <span class="absolute bottom-1 -left-2 text-[10px] select-none text-outline">✂</span>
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
          @click.stop="rect.stripIndex === 0 ? $emit('photo-click', { photoIdx: rect.slotIndex, event: $event }) : undefined"
          @mousemove="rect.stripIndex === 0 ? $emit('drag-move', { photoIdx: rect.slotIndex, event: $event }) : undefined"
          @touchmove.prevent="rect.stripIndex === 0 ? $emit('drag-move', { photoIdx: rect.slotIndex, event: $event }) : undefined"
          @mouseup="rect.stripIndex === 0 ? $emit('drag-end') : undefined"
          @touchend="rect.stripIndex === 0 ? $emit('drag-end') : undefined"
        >
          <img
            :src="photos[rect.slotIndex] || ''"
            class="w-full h-full pointer-events-none"
            :style="photoImageStyle(rect.slot)"
          />

          <div
            v-for="stk in getStickersForPhoto(rect.slotIndex)"
            :key="'g-stk-' + rect.stripIndex + '-' + stk.id"
            class="absolute"
            :class="rect.stripIndex === 0 && isInteractive ? 'cursor-grab active:cursor-grabbing select-none' : 'pointer-events-none'"
            :style="{
              top: stk.y + '%',
              left: stk.x + '%',
              width: (stk.scale * stickerSize) + 'px',
              height: (stk.scale * stickerSize) + 'px',
              transform: `translate(-50%, -50%) rotate(${stk.rotation || 0}deg)`,
              zIndex: stk.zIndex || 10
            }"
            @mousedown.stop="rect.stripIndex === 0 && isInteractive ? $emit('drag-start', { id: stk.id, event: $event }) : undefined"
            @touchstart.stop="rect.stripIndex === 0 && isInteractive ? $emit('drag-start', { id: stk.id, event: $event }) : undefined"
            @dblclick.stop="rect.stripIndex === 0 && isInteractive ? $emit('remove-sticker', stk.id) : undefined"
          >
            <img :src="stk.src" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
          </div>

          <div
            v-for="txt in getTextsForPhoto(rect.slotIndex)"
            :key="'g-txt-' + rect.stripIndex + '-' + txt.id"
            class="absolute select-none pointer-events-none"
            :style="{
              top: txt.y + '%',
              left: txt.x + '%',
              transform: `translate(-50%, -50%) rotate(${txt.rotation || 0}deg)`,
              fontSize: (txt.fontSize || 12) + 'px',
              zIndex: txt.zIndex || 15,
              ...txt.style
            }"
          >
            {{ txt.content }}
          </div>
        </div>

        <div v-if="stripText" class="absolute bottom-1 left-0 right-0 z-20 text-center select-none">
          <p class="text-[9px] font-bold truncate tracking-wide px-1" :class="isDarkFrame ? 'text-white/90' : 'text-primary/90'">
            {{ stripText }}
          </p>
          <div class="mt-0.5 flex items-center justify-between text-[7px] font-mono tracking-wider font-bold px-1" :class="isDarkFrame ? 'text-white/40' : 'text-primary/40'">
            <span>ANGKASA PHOTOBOOTH</span>
            <span>{{ printLayoutLabel }}</span>
          </div>
        </div>
      </div>

      <div v-else class="w-full h-full grid relative z-10" :class="layout === 'single' ? 'grid-cols-2' : 'grid-cols-1'">
        <div
          v-for="strip in stripIndexes"
          :key="'strip-' + strip"
          class="relative h-full flex flex-col p-2.5 justify-between overflow-hidden"
          :class="[
            strip > 0 ? 'border-l border-white/10' : '',
            isInteractive && strip === 0 ? 'cursor-default' : ''
          ]"
          @click="strip === 0 ? $emit('strip-click', { strip, event: $event }) : undefined"
        >
          <div class="space-y-1.5 flex-1 flex flex-col justify-start">
            <div
              v-for="(photo, idx) in photos"
              :key="'s' + strip + '-p-' + idx"
              class="w-full aspect-[4/3] rounded-md overflow-hidden relative shadow-2xs border border-white/20 select-none"
              :class="strip > 0 ? 'pointer-events-none' : (isPlaceMode ? 'cursor-crosshair ring-2 ring-secondary/60 touch-none' : '')"
              :style="{ filter: filterCss }"
              @click.stop="strip === 0 ? $emit('photo-click', { photoIdx: idx, event: $event }) : undefined"
              @mousemove="strip === 0 ? $emit('drag-move', { photoIdx: idx, event: $event }) : undefined"
              @touchmove.prevent="strip === 0 ? $emit('drag-move', { photoIdx: idx, event: $event }) : undefined"
              @mouseup="strip === 0 ? $emit('drag-end') : undefined"
              @touchend="strip === 0 ? $emit('drag-end') : undefined"
            >
              <img :src="photo" class="w-full h-full object-cover pointer-events-none" />

              <div
                v-for="stk in getStickersForPhoto(idx)"
                :key="'s' + strip + '-stk-' + stk.id"
                class="absolute"
                :class="strip === 0 && isInteractive ? 'cursor-grab active:cursor-grabbing select-none' : 'pointer-events-none'"
                :style="{
                  top: stk.y + '%',
                  left: stk.x + '%',
                  width: (stk.scale * stickerSize) + 'px',
                  height: (stk.scale * stickerSize) + 'px',
                  transform: `translate(-50%, -50%) rotate(${stk.rotation || 0}deg)`,
                  zIndex: stk.zIndex || 10
                }"
                @mousedown.stop="strip === 0 && isInteractive ? $emit('drag-start', { id: stk.id, event: $event }) : undefined"
                @touchstart.stop="strip === 0 && isInteractive ? $emit('drag-start', { id: stk.id, event: $event }) : undefined"
                @dblclick.stop="strip === 0 && isInteractive ? $emit('remove-sticker', stk.id) : undefined"
              >
                <img :src="stk.src" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
              </div>

              <div
                v-for="txt in getTextsForPhoto(idx)"
                :key="'s' + strip + '-txt-' + txt.id"
                class="absolute select-none pointer-events-none"
                :style="{
                  top: txt.y + '%',
                  left: txt.x + '%',
                  transform: `translate(-50%, -50%) rotate(${txt.rotation || 0}deg)`,
                  fontSize: (txt.fontSize || 12) + 'px',
                  zIndex: txt.zIndex || 15,
                  ...txt.style
                }"
              >
                {{ txt.content }}
              </div>
            </div>
          </div>

          <div class="mt-2 text-center select-none shrink-0">
            <p v-if="stripText" class="text-[9px] font-bold truncate tracking-wide px-1"
              :class="isDarkFrame ? 'text-white/90' : 'text-primary/90'"
            >
              {{ stripText }}
            </p>
            <div class="mt-1 flex items-center justify-between text-[7px] font-mono tracking-wider font-bold px-0.5"
              :class="isDarkFrame ? 'text-white/40' : 'text-primary/40'"
            >
              <span>ANGKASA PHOTOBOOTH</span>
              <span>{{ layout === 'single' ? '4R CUT' : '4R SHEET' }}</span>
            </div>
          </div>
        </div>
      </div>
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
    default: '#15102f'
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
  }
})

defineEmits(['photo-click', 'strip-click', 'drag-start', 'drag-move', 'drag-end', 'remove-sticker'])

const geometry = computed(() => props.frameGeometry)
const hasGeometrySlots = computed(() => Array.isArray(geometry.value?.slots) && geometry.value.slots.length > 0)
const frameImageUrl = computed(() => geometry.value?.url || '')
const canvasLayout = computed(() => legacyLayoutToCanvas(geometry.value?.canvas?.layout ?? props.layout))
const canvasOrientation = computed(() => geometry.value?.canvas?.orientation ?? 'portrait')
const duplicate = computed(() => Boolean(geometry.value?.canvas?.duplicate ?? canvasLayout.value === 'strip_2x6'))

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
const stripIndexes = computed(() => props.layout === 'single' ? [0, 1] : [0])
const stickerSize = computed(() => props.displayWidth * (duplicate.value ? 0.14 : 0.28))
const printLayoutLabel = computed(() => duplicate.value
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

function getStickersForPhoto(photoIdx) {
  return props.decorElements.filter(el => el.type === 'sticker' && el.photoIdx === photoIdx)
}

function getTextsForPhoto(photoIdx) {
  return props.decorElements.filter(el => el.type === 'text' && el.photoIdx === photoIdx)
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
