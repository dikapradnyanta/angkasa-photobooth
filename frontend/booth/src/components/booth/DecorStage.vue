<template>
  <section class="w-full max-w-[1200px] mx-auto px-xl py-lg grid grid-cols-1 lg:grid-cols-[1fr_430px] gap-xl items-stretch">
    <!-- Kanvas -->
    <div class="bg-paper-2 border border-rule rounded-lg p-lg flex flex-col items-center justify-between gap-md relative">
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
          class="shrink-0 inline-flex items-center gap-xs min-h-9 px-md rounded-full bg-secondary-fixed text-on-secondary-fixed border border-secondary/30 font-xs text-xs font-medium transition-colors"
          :class="showCutLine ? '' : 'bg-surface-container text-on-surface-variant border-surface-container-high'"
        >
          <span class="material-symbols-outlined text-[15px]">content_cut</span>
          Potong
        </button>
      </div>

      <div class="flex-1 w-full flex items-center justify-center py-sm">
        <div class="w-full max-w-[390px] rounded-md bg-surface-container-lowest shadow-soft-lg border border-rule overflow-hidden">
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

      <p class="text-xs text-on-surface-variant text-center">
        Ketuk kanvas untuk menempel, geser untuk memindahkan, tekan dua kali untuk menghapus.
      </p>
    </div>

    <!-- Panel alat -->
    <aside class="kiosk-card h-full p-lg shadow-card flex flex-col justify-between gap-lg">
      <div class="flex flex-col gap-lg">
        <div role="tablist" aria-label="Alat dekorasi kiosk" class="grid grid-cols-4 gap-2xs p-2xs rounded-full bg-paper-2 border border-rule">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="tab.key === activeTab"
            @click="emit('update:tab', tab.key)"
            class="min-h-11 px-xs rounded-full text-xs flex items-center justify-center gap-2xs transition-colors"
            :class="tab.key === activeTab
              ? 'bg-secondary-fixed text-on-secondary-fixed font-semibold'
              : 'text-on-surface-variant font-medium hover:bg-surface'"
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
              class="kiosk-chip min-h-10 px-md inline-flex items-center transition-colors"
              :class="category.id === activeStickerCatId
                ? 'bg-primary-container text-on-primary-container font-semibold'
                : 'bg-surface border border-rule text-on-surface-variant font-medium hover:bg-paper-2'"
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
              class="aspect-square rounded-md bg-surface-container-low p-2 transition-transform hover:scale-105"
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
            <label class="text-xs text-on-surface-variant font-medium" for="booth-strip-text">Teks footer strip</label>
            <input
              id="booth-strip-text"
              :value="stripText"
              @input="emit('update:stripText', $event.target.value)"
              type="text"
              maxlength="26"
              placeholder="Teks di bawah foto"
              class="kiosk-input"
            />
          </div>

          <div class="flex flex-col gap-xs">
            <label class="text-xs text-on-surface-variant font-medium" for="booth-custom-text">Teks di atas foto</label>
            <div class="flex gap-xs">
              <input
                id="booth-custom-text"
                :value="customTextInput"
                @input="emit('update:customTextInput', $event.target.value)"
                type="text"
                maxlength="20"
                placeholder="Tulis caption"
                class="kiosk-input flex-1 min-w-0"
              />
              <button type="button" @click="emit('add-text')" :disabled="!customTextInput.trim()" class="kiosk-btn kiosk-btn--primary kiosk-btn--sm rounded-md shrink-0">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>Tambah</span>
              </button>
            </div>
          </div>

          <div class="flex flex-col gap-xs">
            <span class="text-xs text-on-surface-variant font-medium">Pilih Gaya Template Teks</span>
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
                class="flex touch-none flex-col items-center gap-xs rounded-md border p-sm bg-paper-2 transition-colors"
                :class="selectedTextPresetId === preset.id ? 'border-2 border-secondary' : 'border border-rule hover:border-secondary/50'"
              >
                <span :style="preset.style">{{ preset.previewText }}</span>
                <span class="text-xs text-on-surface-variant">{{ preset.name }}</span>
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
              class="kiosk-input bg-surface-container-lowest"
            />
            <div class="grid grid-cols-2 gap-xs">
              <button
                v-for="preset in textPresets"
                :key="'edit-' + preset.id"
                type="button"
                @click="emit('patch-text', { style: { ...preset.style } })"
                class="flex flex-col items-center gap-2xs rounded-md border bg-[#15102f] p-sm transition-colors"
                :class="selectedTextDecor.style?.color === preset.style.color ? 'border-2 border-secondary' : 'border border-rule'"
              >
                <span :style="preset.style">{{ preset.previewText }}</span>
                <span class="text-xs text-on-surface-variant">{{ preset.name }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Filter -->
        <div v-else-if="activeTab === 'filter'" class="grid grid-cols-3 gap-xs">
          <button
            v-for="filter in filters"
            :key="filter.name"
            type="button"
            @click="emit('update:filter', filter.value)"
            class="min-h-12 rounded-md border text-xs transition-colors"
            :class="selectedFilter === filter.value
              ? 'border-2 border-secondary bg-secondary-fixed/40 text-on-surface font-semibold'
              : 'border border-rule text-on-surface-variant hover:border-secondary/50'"
          >
            {{ filter.name }}
          </button>
        </div>

        <!-- Frame -->
        <div v-else class="flex flex-col gap-md">
          <p class="text-xs text-on-surface-variant flex items-center gap-xs">
            <span class="material-symbols-outlined text-[16px] text-secondary">filter_frames</span>
            Pilih desain frame cetak untuk sesi ini
          </p>
          <div v-if="frameOptions.length" class="grid grid-cols-2 gap-sm">
            <button
              v-for="option in frameOptions"
              :key="option.asset_id"
              type="button"
              @click="emit('update:frameId', option.asset_id)"
              class="flex flex-col items-center gap-xs rounded-md border p-sm bg-surface-container-lowest transition-colors"
              :class="selectedFrameId === option.asset_id ? 'border-2 border-secondary' : 'border border-rule hover:border-secondary/50'"
            >
              <span class="w-full h-24 rounded-sm bg-surface-container-low overflow-hidden flex items-center justify-center">
                <img v-if="option.url" :src="option.url" :alt="option.name" class="w-full h-full object-contain" />
                <span v-else class="material-symbols-outlined text-[22px] text-on-surface-variant">filter_frames</span>
              </span>
              <span class="text-xs font-semibold text-on-surface text-center">{{ option.name }}</span>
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

      <div class="flex flex-wrap gap-sm">
        <button type="button" @click="emit('persist')" class="kiosk-btn kiosk-btn--outline kiosk-btn--lg flex-1">
          Simpan Dekorasi
        </button>
        <button type="button" @click="emit('pay')" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg flex-1">
          Lanjut ke Pembayaran QRIS
        </button>
      </div>
    </aside>

    <!-- Ghost saat teks ditarik dari panel -->
    <div
      v-if="dragging?.moved"
      class="pointer-events-none fixed z-[9999] flex min-w-12 items-center justify-center rounded-md border border-secondary bg-surface-container-lowest/80 px-2 py-1 shadow-soft-md"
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
  'persist',
  'pay'
])
</script>
