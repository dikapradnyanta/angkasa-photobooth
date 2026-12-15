<template>
  <section class="w-full max-w-[1200px] mx-auto px-xl py-lg grid grid-cols-1 lg:grid-cols-[1fr_430px] gap-xl items-stretch">
    <!-- Kanvas -->
    <div class="kiosk-editor-canvas">
      <div class="w-full flex items-center justify-between gap-md">
        <div class="flex items-center gap-xs">
          <span class="w-2.5 h-2.5 rounded-full bg-success shrink-0" aria-hidden="true"></span>
          <span class="text-sm font-semibold text-on-surface">4R Twin Strip</span>
          <span class="text-xs text-on-surface-variant tabular-nums">· {{ sessionCode }}</span>
        </div>
        <button
          type="button"
          :aria-pressed="showCutLine"
          @click="emit('update:show-cut-line', !showCutLine)"
          class="kiosk-cut-toggle"
          :class="showCutLine ? 'kiosk-cut-toggle--on' : 'kiosk-cut-toggle--off'"
        >
          <span class="material-symbols-outlined text-[15px]">content_cut</span>
          Potong
        </button>
      </div>

      <div class="flex-1 w-full flex items-center justify-center py-sm">
        <div
          ref="canvasHost"
          class="kiosk-strip-preview"
          :class="dragOverCanvas ? 'kiosk-strip-preview--over' : ''"
        >
          <Print4RCanvas
            :photos="photos"
            :frame-color="frameColor"
            :filter-css="filterCss"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :layout="layout"
            :frame-geometry="frameGeometry"
            :display-width="390"
            :show-crop-guide="showCutLine"
            :is-interactive="true"
            :is-place-mode="placeMode"
            :selected-element-id="selectedElementId"
            :embedded-trash="false"
            :trash-target="trashEl"
            @canvas-click="emit('canvas-click', $event)"
            @select-element="emit('select-element', $event)"
            @update-element="emit('update-element', $event)"
            @remove-sticker="emit('remove-sticker', $event)"
            @edit-text="emit('edit-text', $event)"
            @transform-state="dragState = $event"
          />
        </div>
      </div>

      <!-- Tong sampah: geser elemen ke pojok kartu untuk menghapus -->
      <div
        ref="trashEl"
        class="kiosk-trash-zone"
        :class="[dragState.active ? 'kiosk-trash-zone--on' : '', dragState.overTrash ? 'kiosk-trash-zone--hot' : '']"
        aria-hidden="true"
      >
        <span class="material-symbols-outlined text-[24px]">delete</span>
      </div>
    </div>

    <!-- Panel alat -->
    <aside class="kiosk-editor-panel">
      <div class="flex flex-col gap-lg">
        <div role="tablist" aria-label="Alat dekorasi kiosk" class="kiosk-tabs">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="tab.key === activeTab"
            @click="emit('update:tab', tab.key)"
            class="kiosk-tab"
            :class="tab.key === activeTab ? 'kiosk-tab--on' : 'kiosk-tab--off'"
          >
            <span class="material-symbols-outlined text-[16px]">{{ tab.icon }}</span>
            <span>{{ tab.label }}</span>
          </button>
        </div>

        <!-- Stiker -->
        <div v-if="activeTab === 'stiker'" class="flex flex-col gap-md">
          <div class="flex flex-wrap items-center gap-xs" role="group" aria-label="Kategori stiker booth">
            <button
              v-for="category in stickerCategories"
              :key="category.id"
              type="button"
              @click="emit('update:stickerCategory', category.id)"
              class="kiosk-sticker-cat"
              :class="category.id === activeStickerCatId
                ? 'kiosk-sticker-cat--on'
                : 'kiosk-sticker-cat--off'"
            >
              {{ category.name }}
            </button>
          </div>

          <div class="grid grid-cols-4 gap-sm">
            <button
              v-for="sticker in currentStickerCategory?.stickers || []"
              :key="sticker.id"
              type="button"
              @pointerdown="startStickerDrag(sticker, $event)"
              @pointermove="moveStickerDrag($event)"
              @pointerup="finishStickerDrag($event)"
              @pointercancel="cancelStickerDrag"
              class="kiosk-sticker-tile"
              :title="sticker.name"
            >
              <img :src="sticker.src" :alt="sticker.name" class="w-11 h-11 object-contain pointer-events-none" />
            </button>
          </div>
        </div>

        <!-- Teks -->
        <div v-else-if="activeTab === 'teks'" class="flex flex-col gap-md">
          <div class="flex flex-col gap-xs">
            <label class="kiosk-field-label" for="booth-custom-text">
              Ubah Teks (atau ketuk 2x di kanvas)
            </label>
            <div class="flex items-center gap-xs">
              <input
                id="booth-custom-text"
                :value="textInputValue"
                @input="emit('update:textInput', $event.target.value)"
                type="text"
                maxlength="28"
                placeholder="Ketik teks kamu..."
                class="kiosk-input flex-1 min-w-0 font-medium"
              />
              <button
                type="button"
                @click="emit('add-text')"
                :disabled="!textInputValue.trim()"
                class="kiosk-btn kiosk-btn--primary-flat shrink-0 rounded-md min-h-11 px-md text-xs gap-2xs"
              >
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>Tambah</span>
              </button>
            </div>
          </div>

          <div class="flex flex-col gap-xs">
            <span class="kiosk-field-label">Pilih Gaya Template Teks</span>
            <div class="grid grid-cols-2 gap-sm">
              <button
                v-for="preset in textPresets"
                :key="preset.id"
                type="button"
                @click="emit('update:textPreset', preset.id)"
                class="kiosk-text-template"
                :class="selectedTextPresetId === preset.id ? 'kiosk-text-template--on' : 'kiosk-text-template--off'"
              >
                <span class="inline-flex items-center justify-center" :style="presetBoxStyle(preset)">
                  <span :style="presetTextStyle(preset)">{{ preset.previewText }}</span>
                </span>
                <span class="text-[10px] text-on-surface-variant">{{ preset.name }}</span>
              </button>
            </div>
          </div>

          <div class="kiosk-divider">
            <span class="kiosk-field-label">Warna Teks</span>
            <div class="flex items-center gap-sm">
              <button
                v-for="color in textColors"
                :key="color.value"
                type="button"
                :aria-label="`Warna teks ${color.name}`"
                :aria-pressed="textColor === color.value"
                @click="emit('update:textColor', color.value)"
                class="kiosk-swatch"
                :class="[color.swatch, textColor === color.value ? 'kiosk-swatch--on' : '']"
              ></button>
            </div>
          </div>

          <div class="flex flex-col gap-xs pt-sm border-t border-rule/70">
            <span class="kiosk-field-label">Judul Bawah Strip (Opsional)</span>
            <div class="grid grid-cols-2 gap-xs">
              <button
                v-for="caption in captionPresets"
                :key="caption.label"
                type="button"
                @click="emit('update:stripText', caption.value)"
                class="kiosk-chip-toggle"
                :class="stripText === caption.value ? 'kiosk-chip--on' : 'kiosk-chip--off'"
              >
                {{ caption.label }}
              </button>
            </div>
          </div>
        </div>

        <!-- Filter -->
        <div v-else-if="activeTab === 'filter'" class="flex flex-col gap-md">
          <div class="flex flex-col gap-2xs">
            <span class="text-xs text-on-surface font-semibold">Pilih Efek Warna Foto</span>
            <span class="text-xs text-on-surface-variant">Hanya diterapkan ke foto, bukan frame atau stiker</span>
          </div>
          <div class="grid grid-cols-2 gap-sm">
            <button
              v-for="filter in filters"
              :key="filter.value"
              type="button"
              @click="emit('update:filter', filter.value)"
              class="kiosk-tile"
              :class="selectedFilter === filter.value ? 'kiosk-tile--on' : 'kiosk-tile--off'"
            >
              <span class="kiosk-preview-frame kiosk-preview-frame--photo">
                <img
                  v-if="photos[0]"
                  :src="photos[0]"
                  alt=""
                  class="w-full h-full object-cover"
                  :style="{ filter: filter.value === 'none' ? 'none' : filter.value }"
                />
              </span>
              <span class="block text-sm text-on-surface font-semibold">{{ filter.name }}</span>
              <span class="block text-xs text-on-surface-variant">{{ filter.desc }}</span>
            </button>
          </div>
        </div>

        <!-- Frame -->
        <div v-else class="flex flex-col gap-md">
          <span class="kiosk-field-label">Pilih Desain Frame 4R Twin Strip</span>
          <div v-if="frameOptions.length" class="grid grid-cols-2 gap-sm">
            <button
              v-for="option in frameOptions"
              :key="option.asset_id"
              type="button"
              @click="emit('update:frameId', option.asset_id)"
              class="kiosk-tile items-center"
              :class="selectedFrameId === option.asset_id ? 'kiosk-tile--on' : 'kiosk-tile--off'"
            >
              <span class="kiosk-preview-frame kiosk-preview-frame--frame">
                <img v-if="option.url" :src="option.url" alt="" class="w-full h-full object-cover" />
                <span v-else class="material-symbols-outlined text-[22px] text-on-surface-variant">filter_frames</span>
              </span>
              <span class="w-full text-center">
                <span class="block text-xs text-on-surface font-semibold truncate">{{ option.name }}</span>
                <span class="block text-[11px] text-on-surface-variant truncate">{{ option.description || 'Desain frame' }}</span>
              </span>
            </button>
          </div>
          <p v-else class="text-xs text-on-surface-variant">Preset ini belum memiliki pilihan frame.</p>
        </div>
      </div>

      <div class="kiosk-editor-actions">
        <button
          type="button"
          @click="emit('back')"
          class="kiosk-btn kiosk-btn--quiet min-h-12 px-lg"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
          <span>Kembali</span>
        </button>
        <button
          type="button"
          @click="emit('pay')"
          class="kiosk-btn kiosk-btn--primary-flat min-h-12 px-lg flex-1"
        >
          <span>Selesai</span>
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
        </button>
      </div>
    </aside>

    <!-- Ghost stiker yang sedang diseret dari panel -->
    <div
      v-if="stickerDrag?.moved"
      class="kiosk-drag-ghost"
      :style="{ left: stickerDrag.x + 'px', top: stickerDrag.y + 'px', transform: 'translate(-50%, -50%)' }"
    >
      <img :src="stickerDrag.sticker.src" alt="" class="h-full w-full object-contain" />
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import { splitTextStyle } from '@/composables/usePrint4RCanvas'

// Pratinjau template mengikuti desain: kotak (background/padding) di span luar,
// gaya teks (warna/ketebalan) di span dalam.
function presetBoxStyle(preset) {
  const { box } = splitTextStyle(preset.style)
  return preset.style.transform ? { ...box, transform: preset.style.transform } : box
}

function presetTextStyle(preset) {
  return splitTextStyle(preset.style).text
}

defineProps({
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  decorElements: { type: Array, default: () => [] },
  stripText: { type: String, default: '' },
  layout: { type: String, default: 'single' },
  frameGeometry: { type: Object, default: null },
  sessionCode: { type: String, default: '' },
  tabs: { type: Array, default: () => [] },
  activeTab: { type: String, default: 'stiker' },
  stickerCategories: { type: Array, default: () => [] },
  activeStickerCatId: { type: String, default: '' },
  currentStickerCategory: { type: Object, default: null },
  textPresets: { type: Array, default: () => [] },
  selectedTextPresetId: { type: String, default: '' },
  textInputValue: { type: String, default: '' },
  textColors: { type: Array, default: () => [] },
  textColor: { type: String, default: '' },
  captionPresets: { type: Array, default: () => [] },
  filters: { type: Array, default: () => [] },
  selectedFilter: { type: String, default: 'none' },
  frameOptions: { type: Array, default: () => [] },
  selectedFrameId: { type: String, default: '' },
  placeMode: { type: Boolean, default: false },
  showCutLine: { type: Boolean, default: true },
  selectedElementId: { type: String, default: '' }
})

const emit = defineEmits([
  'update:tab',
  'update:stickerCategory',
  'update:stripText',
  'update:textInput',
  'update:textPreset',
  'update:textColor',
  'update:filter',
  'update:frameId',
  'update:showCutLine',
  'select-sticker',
  'place-sticker',
  'add-text',
  'remove-element',
  'canvas-click',
  'select-element',
  'update-element',
  'remove-sticker',
  'edit-text',
  'back',
  'pay'
])

// Stiker: seret ke kanvas (dengan ghost) atau ketuk untuk menempel di tengah.
const canvasHost = ref(null)
const stickerDrag = ref(null)
const dragOverCanvas = ref(false)
const dragState = ref({ active: false, overTrash: false })
const trashEl = ref(null)

function stickerDragPoint(event) {
  const canvas = canvasHost.value?.querySelector('[data-print-canvas]')
  const rect = canvas?.getBoundingClientRect()
  if (!rect) return null
  return {
    rect,
    x: Math.max(8, Math.min(92, ((event.clientX - rect.left) / rect.width) * 100)),
    y: Math.max(6, Math.min(94, ((event.clientY - rect.top) / rect.height) * 100))
  }
}

function startStickerDrag(sticker, event) {
  if (event.button > 0) return
  stickerDrag.value = {
    sticker,
    x: event.clientX,
    y: event.clientY,
    startX: event.clientX,
    startY: event.clientY,
    moved: false
  }
  event.currentTarget?.setPointerCapture?.(event.pointerId)
  event.preventDefault()
}

function moveStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  drag.x = event.clientX
  drag.y = event.clientY
  if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 6) drag.moved = true
  const point = stickerDragPoint(event)
  dragOverCanvas.value = Boolean(point && drag.moved)
}

function cancelStickerDrag() {
  stickerDrag.value = null
  dragOverCanvas.value = false
}

function finishStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  stickerDrag.value = null
  dragOverCanvas.value = false
  if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId)
  }
  if (!drag.moved) {
    emit('select-sticker', drag.sticker)
    return
  }
  const point = event ? stickerDragPoint(event) : null
  if (!point) return
  emit('place-sticker', { sticker: drag.sticker, x: point.x, y: point.y })
}
</script>
