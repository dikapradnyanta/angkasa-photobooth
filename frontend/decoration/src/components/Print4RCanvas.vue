<template>
  <div class="w-full flex justify-center py-2 select-none">
    <!-- Outer 4R Canvas: Rasio 4x6 (2:3) vertikal -->
    <div
      class="relative bg-white shadow-soft-xl rounded-xl overflow-hidden border border-surface-container-high transition-all"
      :style="{
        width: displayWidth + 'px',
        height: (displayWidth * 1.5) + 'px',
        backgroundColor: frameColor
      }"
    >
      <!-- Center Cutting Guide (Garis Potong Simetris di Tengah Lembar 4R) -->
      <div class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-0 border-r border-dashed z-30 pointer-events-none transition-opacity"
        :class="[
          showCropGuide ? 'opacity-80' : 'opacity-0',
          isDarkFrame ? 'border-white/40' : 'border-black/30'
        ]"
      >
        <!-- Icon Gunting Minimalis di Atas & Bawah -->
        <span class="absolute top-1 -left-2 text-[10px] select-none text-outline">✂</span>
        <span class="absolute bottom-1 -left-2 text-[10px] select-none text-outline">✂</span>
      </div>

      <!-- 2 Identical Strips Side-by-Side (Berdampingan Simetris) -->
      <div class="w-full h-full grid grid-cols-2">
        <!-- Strip 1 (Kiri) -->
        <div
          class="relative h-full flex flex-col p-2.5 justify-between overflow-hidden"
          :class="isInteractive ? 'cursor-default' : ''"
          @click="$emit('strip-click', { strip: 0, event: $event })"
        >
          <!-- Photo Stack -->
          <div class="space-y-1.5 flex-1 flex flex-col justify-start">
            <div
              v-for="(photo, idx) in photos"
              :key="'s1-p-' + idx"
              class="w-full aspect-[4/3] rounded-md overflow-hidden relative shadow-2xs border border-white/20 select-none touch-none"
              :class="isPlaceMode ? 'cursor-crosshair ring-2 ring-secondary/60' : ''"
              :style="{ filter: filterCss }"
              @click.stop="$emit('photo-click', { photoIdx: idx, event: $event })"
              @mousemove="$emit('drag-move', { photoIdx: idx, event: $event })"
              @touchmove.prevent="$emit('drag-move', { photoIdx: idx, event: $event })"
              @mouseup="$emit('drag-end')"
              @touchend="$emit('drag-end')"
            >
              <img :src="photo" class="w-full h-full object-cover pointer-events-none" />

              <!-- Layer Stiker / Ornamen Terpusat (Proporsional %) -->
              <div
                v-for="stk in getStickersForPhoto(idx)"
                :key="'s1-stk-' + stk.id"
                class="absolute cursor-grab active:cursor-grabbing select-none"
                :style="{
                  top: stk.y + '%',
                  left: stk.x + '%',
                  width: (stk.scale * (displayWidth * 0.14)) + 'px',
                  height: (stk.scale * (displayWidth * 0.14)) + 'px',
                  transform: `translate(-50%, -50%) rotate(${stk.rotation || 0}deg)`,
                  zIndex: stk.zIndex || 10
                }"
                @mousedown.stop="$emit('drag-start', { id: stk.id, event: $event })"
                @touchstart.stop="$emit('drag-start', { id: stk.id, event: $event })"
                @dblclick.stop="$emit('remove-sticker', stk.id)"
              >
                <img :src="stk.src" class="w-full h-full object-contain pointer-events-none drop-shadow-sm" />
              </div>

              <!-- Layer Teks Custom Terpusat -->
              <div
                v-for="txt in getTextsForPhoto(idx)"
                :key="'s1-txt-' + txt.id"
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

          <!-- Strip Footer (Brand & Custom Text) -->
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
              <span>4R CUT</span>
            </div>
          </div>
        </div>

        <!-- Strip 2 (Kanan - Mirror Identik) -->
        <div
          class="relative h-full flex flex-col p-2.5 justify-between overflow-hidden border-l border-white/10"
        >
          <!-- Photo Stack Identik -->
          <div class="space-y-1.5 flex-1 flex flex-col justify-start">
            <div
              v-for="(photo, idx) in photos"
              :key="'s2-p-' + idx"
              class="w-full aspect-[4/3] rounded-md overflow-hidden relative shadow-2xs border border-white/20 select-none pointer-events-none"
              :style="{ filter: filterCss }"
            >
              <img :src="photo" class="w-full h-full object-cover" />

              <!-- Layer Stiker Identik Sisi Kanan -->
              <div
                v-for="stk in getStickersForPhoto(idx)"
                :key="'s2-stk-' + stk.id"
                class="absolute pointer-events-none"
                :style="{
                  top: stk.y + '%',
                  left: stk.x + '%',
                  width: (stk.scale * (displayWidth * 0.14)) + 'px',
                  height: (stk.scale * (displayWidth * 0.14)) + 'px',
                  transform: `translate(-50%, -50%) rotate(${stk.rotation || 0}deg)`,
                  zIndex: stk.zIndex || 10
                }"
              >
                <img :src="stk.src" class="w-full h-full object-contain drop-shadow-sm" />
              </div>

              <!-- Layer Teks Custom Identik Sisi Kanan -->
              <div
                v-for="txt in getTextsForPhoto(idx)"
                :key="'s2-txt-' + txt.id"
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

          <!-- Strip Footer Identik -->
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
              <span>4R CUT</span>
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
  displayWidth: {
    type: Number,
    default: 320 // lebar container tampilan di layar (akan diskalakan 2:3 untuk rasio 4R)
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

const isDarkFrame = computed(() => {
  // Simple brightness check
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
