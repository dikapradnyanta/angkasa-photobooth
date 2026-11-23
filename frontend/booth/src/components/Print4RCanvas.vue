<template>
  <div class="w-full flex justify-center py-2 select-none">
    <div
      class="relative bg-white shadow-soft-xl rounded-xl overflow-hidden border border-surface-container-high transition-all"
      :style="{
        width: displayWidth + 'px',
        height: (displayWidth * 1.5) + 'px',
        backgroundColor: frameColor
      }"
    >
      <div
        v-if="layout === 'single' && showCropGuide"
        class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-0 border-r border-dashed z-30 pointer-events-none transition-opacity"
        :class="[
          showCropGuide ? 'opacity-80' : 'opacity-0',
          isDarkFrame ? 'border-white/40' : 'border-black/30'
        ]"
      >
        <span class="absolute top-1 -left-2 text-[10px] select-none text-outline">✂</span>
        <span class="absolute bottom-1 -left-2 text-[10px] select-none text-outline">✂</span>
      </div>

      <div class="w-full h-full grid" :class="layout === 'single' ? 'grid-cols-2' : 'grid-cols-1'">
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

const stripIndexes = computed(() => props.layout === 'single' ? [0, 1] : [0])
const stickerSize = computed(() => props.displayWidth * (props.layout === 'single' ? 0.14 : 0.28))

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
</script>
