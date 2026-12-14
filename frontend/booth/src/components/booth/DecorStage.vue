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
        <div class="kiosk-strip-preview">
          <Print4RCanvas
            :photos="photos"
            :frame-color="frameColor"
            :filter-css="filterCss"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :layout="layout"
            :frame-geometry="frameGeometry"
            :display-width="340"
            :show-crop-guide="showCutLine"
            :is-interactive="true"
            :is-place-mode="placeMode"
            :selected-element-id="selectedElementId"
            @canvas-click="emit('canvas-click', $event)"
            @select-element="emit('select-element', $event)"
            @update-element="emit('update-element', $event)"
            @drag-start="emit('drag-start', $event)"
            @decor-move="emit('decor-move', $event)"
            @drag-end="emit('drag-end')"
            @remove-sticker="emit('remove-sticker', $event)"
          />
        </div>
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

          <p class="text-xs text-on-surface-variant flex items-center gap-xs">
            <span class="material-symbols-outlined text-[16px] text-secondary">touch_app</span>
            Seret ke kanvas · cubit untuk skala · geser ke pojok untuk hapus
          </p>

          <div class="grid grid-cols-4 gap-sm max-h-64 overflow-y-auto pr-xs">
            <button
              v-for="sticker in currentStickerCategory?.stickers || []"
              :key="sticker.id"
              type="button"
              @click="emit('select-sticker', sticker)"
              class="kiosk-sticker-tile"
              :class="selectedStickerToPlace?.id === sticker.id ? 'ring-2 ring-secondary' : ''"
              :title="sticker.name"
            >
              <img :src="sticker.src" :alt="sticker.name" class="h-full w-full object-contain" />
            </button>
          </div>

          <div v-if="placedCount" class="flex flex-wrap items-center gap-xs">
            <span class="text-xs text-on-surface-variant">Terpasang: {{ placedCount }}</span>
            <button type="button" @click="emit('clear-all')" class="text-xs font-semibold text-error underline">Hapus semua</button>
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
                :value="customTextInput"
                @input="emit('update:customTextInput', $event.target.value)"
                type="text"
                maxlength="28"
                placeholder="Ketik teks kamu..."
                class="kiosk-input flex-1 min-w-0 font-medium"
              />
              <button
                type="button"
                @click="emit('add-text')"
                :disabled="!customTextInput.trim()"
                class="kiosk-btn kiosk-btn--primary-flat kiosk-btn--sm shrink-0 rounded-md min-h-11 px-md"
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
                @pointerdown="emit('text-pointerdown', preset, $event)"
                @pointermove.prevent="emit('text-pointermove', $event)"
                @pointerup="emit('text-pointerup', $event)"
                @pointercancel="emit('text-pointercancel')"
                class="kiosk-text-template"
                :class="selectedTextPresetId === preset.id ? 'kiosk-text-template--on' : 'kiosk-text-template--off'"
              >
                <span :style="preset.style">{{ preset.previewText }}</span>
                <span class="text-xs text-on-surface-variant">{{ preset.name }}</span>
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

          <div v-if="selectedTextDecor" class="flex flex-col gap-xs rounded-md bg-surface-container p-md">
            <span class="text-xs text-on-surface-variant">Edit Teks Terpilih</span>
            <input
              :value="selectedTextDecor.content"
              @input="emit('patch-text', { content: $event.target.value })"
              type="text"
              maxlength="20"
              class="kiosk-input kiosk-input--on-surface"
            />
            <div class="grid grid-cols-2 gap-2xs">
              <button
                v-for="preset in textPresets"
                :key="'edit-' + preset.id"
                type="button"
                @click="emit('patch-text', { style: { ...preset.style } })"
                class="flex flex-col items-center gap-2xs rounded-md border bg-on-surface p-sm transition-colors"
                :class="selectedTextDecor.style?.color === preset.style.color ? 'border-2 border-secondary' : 'border border-rule'"
              >
                <span :style="preset.style">{{ preset.previewText }}</span>
                <span class="text-xs text-on-surface-variant">{{ preset.name }}</span>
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

        <div v-if="selectedDecor" class="flex flex-wrap items-center gap-xs rounded-md bg-surface-container-low p-sm">
          <span class="mr-auto truncate text-xs font-semibold text-on-surface">
            {{ selectedDecor.type === 'sticker' ? selectedDecor.name : selectedDecor.content }}
          </span>
          <button
            v-if="selectedDecor.type === 'text'"
            type="button"
            @click="emit('update:tab', 'teks')"
            class="rounded-full bg-secondary px-md py-2xs text-xs font-semibold text-on-secondary"
          >
            Edit Teks
          </button>
          <button
            type="button"
            @click="emit('remove-element', selectedDecor.id)"
            class="rounded-full bg-error-container px-md py-2xs text-xs font-semibold text-error"
          >
            Hapus
          </button>
        </div>
      </div>

      <div class="kiosk-editor-actions">
        <button
          type="button"
          @click="emit('back')"
          class="kiosk-btn kiosk-btn--quiet kiosk-btn--md"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
          <span>Kembali</span>
        </button>
        <button
          type="button"
          @click="emit('pay')"
          class="kiosk-btn kiosk-btn--primary-flat kiosk-btn--md flex-1"
        >
          <span>Selesai</span>
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
        </button>
      </div>
    </aside>

    <!-- Ghost saat teks ditarik dari panel -->
    <div
      v-if="dragging?.moved"
      class="kiosk-drag-ghost"
      :style="{ left: dragging.x + 'px', top: dragging.y + 'px', transform: 'translate(-50%, -50%)' }"
    >
      <span :style="dragging.item.style">{{ dragging.item.content }}</span>
    </div>
  </section>
</template>

<script setup>
import Print4RCanvas from '@/components/Print4RCanvas.vue'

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
  selectedStickerToPlace: { type: Object, default: null },
  placedCount: { type: Number, default: 0 },
  selectedDecor: { type: Object, default: null },
  selectedTextDecor: { type: Object, default: null },
  textPresets: { type: Array, default: () => [] },
  selectedTextPresetId: { type: String, default: '' },
  customTextInput: { type: String, default: '' },
  textColors: { type: Array, default: () => [] },
  textColor: { type: String, default: '' },
  captionPresets: { type: Array, default: () => [] },
  filters: { type: Array, default: () => [] },
  selectedFilter: { type: String, default: 'none' },
  frameOptions: { type: Array, default: () => [] },
  selectedFrameId: { type: String, default: '' },
  placeMode: { type: Boolean, default: false },
  showCutLine: { type: Boolean, default: true },
  selectedElementId: { type: String, default: '' },
  dragging: { type: Object, default: null }
})

const emit = defineEmits([
  'update:tab',
  'update:stickerCategory',
  'update:stripText',
  'update:customTextInput',
  'update:textPreset',
  'update:textColor',
  'update:filter',
  'update:frameId',
  'update:showCutLine',
  'select-sticker',
  'clear-all',
  'add-text',
  'patch-text',
  'remove-element',
  'canvas-click',
  'select-element',
  'update-element',
  'drag-start',
  'decor-move',
  'drag-end',
  'remove-sticker',
  'text-pointerdown',
  'text-pointermove',
  'text-pointerup',
  'text-pointercancel',
  'back',
  'pay'
])
</script>
