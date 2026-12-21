<template>
  <div class="shrink-0 bg-white border-t border-rule">
    <div v-if="activeTab" id="editor-dock-body" class="flex flex-col">
      <div class="max-h-[45vh] overflow-y-auto px-3 py-2">
        <!-- ================= STIKER ================= -->
        <div v-if="activeTab === 'sticker'" class="flex flex-col gap-2">
          <div class="flex gap-1.5 overflow-x-auto no-scrollbar pb-1">
            <button
              v-for="cat in allStickerCategories"
              :key="cat.id"
              @click="emit('update:activeStickerCatId', cat.id)"
              class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-bold tracking-wide border transition-colors"
              :class="activeStickerCatId === cat.id ? 'bg-accent text-white border-accent' : 'bg-paper border-rule text-muted'"
            >{{ cat.name }}</button>
          </div>
          <div class="grid grid-cols-5 gap-2 pb-1">
            <button
              v-for="sticker in (currentCategoryObj?.stickers || [])"
              :key="sticker.id"
              @pointerdown="emit('dragStartSticker', { sticker, event: $event })"
              @pointermove="emit('dragMoveSticker', $event)"
              @pointerup="emit('dragEndSticker', $event)"
              @pointercancel="emit('dragCancelSticker')"
              @click="onStickerClick(sticker, $event)"
              class="aspect-square rounded-xl bg-paper border border-rule/70 flex items-center justify-center hover:border-accent active:scale-95 transition-all overflow-hidden touch-none"
              :title="'Tambah ' + sticker.name"
            >
              <img :src="sticker.src" :alt="sticker.name" class="w-[74%] h-[74%] object-contain pointer-events-none" loading="lazy" />
            </button>
          </div>
        </div>

        <!-- ================= TEKS ================= -->
        <div v-else-if="activeTab === 'text'" class="flex flex-col gap-3">
          <div class="flex gap-2">
            <input
              :value="customTextInput"
              @input="emit('update:customTextInput', $event.target.value)"
              @keyup.enter="emit('addText')"
              type="text"
              maxlength="32"
              placeholder="Tulis teks sendiri…"
              class="flex-1 min-w-0 rounded-xl border border-rule bg-paper px-3 py-2.5 text-[12px] text-ink placeholder:text-muted/60 focus:outline-none focus:border-accent"
            />
            <button @click="emit('addText')" :disabled="!customTextInput.trim()" class="shrink-0 rounded-xl bg-accent px-4 py-2.5 text-[12px] font-bold text-white disabled:opacity-40">Tambah</button>
          </div>

          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted mb-1.5">Gaya Teks</p>
            <div class="grid grid-cols-2 gap-2">
              <button
                v-for="preset in textPresets"
                :key="preset.id"
                type="button"
                @pointerdown="emit('dragStartText', { preset, event: $event })"
                @pointermove="emit('dragMoveText', $event)"
                @pointerup="emit('dragEndText', $event)"
                @pointercancel="emit('dragCancelText')"
                @click="emit('selectTextPreset', preset.id)"
                class="rounded-xl border p-2 flex flex-col items-center justify-center gap-1.5 min-h-[62px] transition-colors touch-none"
                :class="selectedTextPresetId === preset.id ? 'border-accent bg-accent/5' : 'border-rule bg-paper'"
              >
                <span class="inline-flex items-center justify-center max-w-full overflow-hidden" :style="previewBoxStyle(preset.style)">
                  <span :style="previewTextStyle(preset.style)">{{ preset.previewText }}</span>
                </span>
                <span class="text-[9px] font-semibold text-muted truncate w-full text-center">{{ preset.name }}</span>
              </button>
            </div>
          </div>

          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted mb-1.5">Warna Teks</p>
            <div class="flex items-center gap-2">
              <button
                v-for="color in textColors"
                :key="color.value"
                type="button"
                :aria-label="`Warna teks ${color.name}`"
                :aria-pressed="textColor === color.value"
                @click="emit('update:textColor', color.value)"
                class="w-7 h-7 rounded-full border-2 transition-all"
                :class="textColor === color.value ? 'border-accent ring-2 ring-accent/20' : 'border-rule'"
                :style="{ background: color.value }"
              ></button>
            </div>
          </div>

          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-muted mb-1.5">Judul Bawah Strip</p>
            <div class="grid grid-cols-2 gap-2">
              <button
                v-for="caption in captionPresets"
                :key="caption.label"
                type="button"
                @click="emit('update:stripText', caption.value)"
                class="rounded-xl border px-3 py-2 text-[11px] font-semibold transition-colors"
                :class="stripText === caption.value ? 'border-accent text-accent bg-accent/5' : 'border-rule text-muted bg-paper'"
              >{{ caption.label }}</button>
            </div>
          </div>
        </div>

        <!-- ================= FILTER ================= -->
        <div v-else-if="activeTab === 'filter'" class="grid grid-cols-2 gap-2">
          <button
            v-for="f in filters"
            :key="f.value"
            type="button"
            @click="emit('update:selectedFilter', f.value)"
            class="rounded-xl border p-1.5 flex flex-col gap-1 text-left transition-colors"
            :class="selectedFilter === f.value ? 'border-accent bg-accent/5' : 'border-rule bg-paper'"
          >
            <span class="w-full h-14 rounded-lg overflow-hidden bg-paper-2 border border-rule/50">
              <img
                v-if="photos[0]"
                :src="photos[0]"
                alt=""
                class="w-full h-full object-cover"
                :style="{ filter: f.value === 'none' ? 'none' : f.value }"
                loading="lazy"
              />
              <span v-else class="w-full h-full block bg-gradient-to-br from-accent/30 to-paper-2" :style="{ filter: f.value }"></span>
            </span>
            <span class="text-[10px] font-bold" :class="selectedFilter === f.value ? 'text-accent' : 'text-ink'">{{ f.name }}</span>
            <span class="text-[9px] text-muted leading-tight">{{ f.desc }}</span>
          </button>
        </div>

        <!-- ================= FRAME ================= -->
        <div v-else-if="activeTab === 'frame'" class="grid grid-cols-3 gap-2">
          <button
            v-for="frame in (frameOptions.length ? frameOptions : fallbackFrames)"
            :key="frame.asset_id || frame.id"
            type="button"
            @click="emit('selectFrame', frame.asset_id || frame.id)"
            class="flex flex-col items-center gap-1"
          >
            <span class="w-full h-[72px] rounded-xl border-2 overflow-hidden bg-paper transition-all" :class="selectedFrameId === (frame.asset_id || frame.id) ? 'border-accent ring-2 ring-accent/20' : 'border-rule'">
              <img v-if="frame.url || frame.image_url" :src="frame.url || frame.image_url" :alt="frame.name || 'Frame'" class="w-full h-full object-contain" loading="lazy" />
              <span v-else class="w-full h-full block" :style="{ background: frame.color || '#fff', border: '6px solid ' + (frame.color || '#eee') }"></span>
            </span>
            <span class="text-[9px] font-semibold truncate w-full text-center" :class="selectedFrameId === (frame.asset_id || frame.id) ? 'text-accent' : 'text-muted'">{{ frame.name || frame.label || 'Frame' }}</span>
          </button>
        </div>
      </div>

      <div class="px-4 pb-3 pt-1 flex gap-2">
        <button @click="emit('save')" :disabled="!canSave || saveState === 'saving'" class="flex-1 rounded-full border border-rule bg-white text-ink py-3 text-[12px] font-bold disabled:opacity-40">
          {{ saveState === 'saving' ? 'Menyimpan…' : saveState === 'saved' ? 'Tersimpan ✓' : 'Simpan' }}
        </button>
        <button @click="emit('finish')" class="flex-[2] rounded-full bg-accent text-white py-3 text-[12px] font-bold shadow-soft">Selesai & Lanjut</button>
      </div>
    </div>

    <div class="flex justify-around px-2 py-1 border-t border-rule/60 bg-paper" role="tablist" aria-label="Alat edit">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.key"
        :aria-controls="activeTab === tab.key ? 'editor-dock-body' : undefined"
        @click="toggleTab(tab.key)"
        class="relative flex-1 flex flex-col items-center gap-0.5 py-2 rounded-xl transition-colors"
        :class="activeTab === tab.key ? 'text-accent bg-accent/5' : 'text-muted hover:text-ink'"
      >
        <span class="material-symbols-outlined text-[20px]">{{ tab.icon }}</span>
        <span class="text-[10px] font-bold tracking-wide">{{ tab.label }}</span>
        <span v-if="activeTab === tab.key" class="absolute bottom-0.5 w-6 h-[3px] rounded-full bg-accent"></span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { previewBoxStyle, previewTextStyle } from '@shared/composables/textStylePreview'

defineProps({
  filters: { type: Array, default: () => [] },
  selectedFilter: { type: String, default: 'none' },
  selectedFrameId: { type: String, default: '' },
  frameOptions: { type: Array, default: () => [] },
  allStickerCategories: { type: Array, default: () => [] },
  activeStickerCatId: { type: String, default: '' },
  currentCategoryObj: { type: Object, default: null },
  textPresets: { type: Array, default: () => [] },
  selectedTextPresetId: { type: String, default: '' },
  textColors: { type: Array, default: () => [] },
  textColor: { type: String, default: '' },
  captionPresets: { type: Array, default: () => [] },
  stripText: { type: String, default: '' },
  customTextInput: { type: String, default: '' },
  photos: { type: Array, default: () => [] },
  canSave: { type: Boolean, default: false },
  saveState: { type: String, default: 'idle' }
})

const emit = defineEmits([
  'update:selectedFilter', 'selectFrame', 'update:activeStickerCatId',
  'dragStartSticker', 'dragMoveSticker', 'dragEndSticker', 'dragCancelSticker', 'pickSticker',
  'dragStartText', 'dragMoveText', 'dragEndText', 'dragCancelText',
  'selectTextPreset', 'update:textColor', 'update:stripText', 'update:customTextInput',
  'addText', 'save', 'finish'
])

// Tab menu selalu terlihat; hanya isi tab aktif yang dibuka/tutup.
const activeTab = ref('')
const tabs = [
  { key: 'sticker', icon: 'ar_stickers', label: 'Stiker' },
  { key: 'text', icon: 'title', label: 'Teks' },
  { key: 'filter', icon: 'auto_awesome', label: 'Filter' },
  { key: 'frame', icon: 'crop_portrait', label: 'Frame' }
]

function toggleTab(key) {
  activeTab.value = activeTab.value === key ? '' : key
}

// Tap/ketuk ditangani pointerup (drag handler); click hanya untuk keyboard.
function onStickerClick(sticker, event) {
  if (event.detail === 0) emit('pickSticker', sticker)
}
const fallbackFrames = [
  { id: '', name: 'Putih', color: '#ffffff' },
  { id: 'cream', name: 'Krem', color: '#f5f0e8' },
  { id: 'dark', name: 'Gelap', color: '#1a1a2e' }
]
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
