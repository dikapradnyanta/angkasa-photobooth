<template>
  <div class="shrink-0 bg-white border-t border-rule">
    <div class="flex justify-around px-2 pt-2 pb-1 border-b border-rule/60 bg-paper">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        @click="activeTab = tab.key"
        class="relative flex-1 flex flex-col items-center gap-0.5 py-2 rounded-xl transition-colors"
        :class="activeTab === tab.key ? 'text-accent bg-accent/5' : 'text-muted hover:text-ink'"
      >
        <span class="material-symbols-outlined text-[20px]">{{ tab.icon }}</span>
        <span class="text-[10px] font-bold tracking-wide">{{ tab.label }}</span>
        <span v-if="activeTab === tab.key" class="absolute bottom-0.5 w-6 h-[3px] rounded-full bg-accent"></span>
      </button>
    </div>

    <div class="h-[176px] overflow-y-auto px-3 py-2">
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
            @click="emit('pickSticker', sticker)"
            class="aspect-square rounded-xl bg-paper border border-rule/70 flex items-center justify-center hover:border-accent active:scale-95 transition-all overflow-hidden touch-none"
            :title="'Tambah ' + sticker.name"
          >
            <img :src="sticker.src" :alt="sticker.name" class="w-[74%] h-[74%] object-contain pointer-events-none" loading="lazy" />
          </button>
        </div>
      </div>

      <div v-else-if="activeTab === 'text'" class="flex flex-col gap-3">
        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
          <button
            v-for="p in captionPresets"
            :key="p.id"
            @click="emit('selectText', p)"
            class="shrink-0 px-3 py-2 rounded-xl border text-[11px] font-semibold transition-colors"
            :class="selectedTextPresetId === p.id ? 'border-accent text-accent bg-accent/5' : 'border-rule text-muted bg-paper'"
          >{{ p.label }}</button>
        </div>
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
      </div>

      <div v-else-if="activeTab === 'filter'" class="flex gap-3 overflow-x-auto no-scrollbar pb-1 pt-1">
        <button
          v-for="f in filters"
          :key="f.value"
          @click="emit('update:selectedFilter', f.value)"
          class="flex flex-col items-center gap-1.5 shrink-0"
        >
          <div class="w-14 h-14 rounded-xl border-2 overflow-hidden transition-all" :class="selectedFilter === f.value ? 'border-accent ring-2 ring-accent/20' : 'border-rule'">
            <div class="w-full h-full bg-gradient-to-br from-accent/30 to-paper-2" :style="{ filter: f.value }"></div>
          </div>
          <span class="text-[9px] font-semibold" :class="selectedFilter === f.value ? 'text-accent' : 'text-muted'">{{ f.name }}</span>
        </button>
      </div>

      <div v-else-if="activeTab === 'frame'" class="flex gap-3 overflow-x-auto no-scrollbar pb-1 pt-1">
        <button
          v-for="frame in (frameOptions.length ? frameOptions : fallbackFrames)"
          :key="frame.asset_id || frame.id"
          @click="emit('selectFrame', frame.asset_id || frame.id)"
          class="flex flex-col items-center gap-1.5 shrink-0"
        >
          <div class="w-14 h-[72px] rounded-xl border-2 overflow-hidden bg-paper transition-all" :class="selectedFrameId === (frame.asset_id || frame.id) ? 'border-accent ring-2 ring-accent/20' : 'border-rule'">
            <img v-if="frame.image_url" :src="frame.image_url" :alt="frame.name || 'Frame'" class="w-full h-full object-contain" loading="lazy" />
            <div v-else class="w-full h-full" :style="{ background: frame.color || '#fff', border: '6px solid ' + (frame.color || '#eee') }"></div>
          </div>
          <span class="text-[9px] font-semibold truncate w-14 text-center" :class="selectedFrameId === (frame.asset_id || frame.id) ? 'text-accent' : 'text-muted'">{{ frame.name || frame.label || 'Frame' }}</span>
        </button>
      </div>
    </div>

    <div class="px-4 pb-4 pt-1 flex gap-2">
      <button @click="emit('save')" :disabled="!canSave || saveState === 'saving'" class="flex-1 rounded-full border border-rule bg-white text-ink py-3 text-[12px] font-bold disabled:opacity-40">
        {{ saveState === 'saving' ? 'Menyimpan…' : saveState === 'saved' ? 'Tersimpan ✓' : 'Simpan' }}
      </button>
      <button @click="emit('finish')" class="flex-[2] rounded-full bg-accent text-white py-3 text-[12px] font-bold shadow-soft">Selesai & Lanjut</button>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  filters: { type: Array, default: () => [] },
  selectedFilter: { type: String, default: 'none' },
  selectedFrameId: { type: String, default: '' },
  frameOptions: { type: Array, default: () => [] },
  allStickerCategories: { type: Array, default: () => [] },
  activeStickerCatId: { type: String, default: '' },
  currentCategoryObj: { type: Object, default: null },
  selectedTextPresetId: { type: String, default: '' },
  captionPresets: { type: Array, default: () => [] },
  customTextInput: { type: String, default: '' },
  canSave: { type: Boolean, default: false },
  saveState: { type: String, default: 'idle' }
})

const emit = defineEmits([
  'update:selectedFilter', 'selectFrame', 'update:activeStickerCatId',
  'dragStartSticker', 'pickSticker', 'selectText', 'update:customTextInput',
  'addText', 'save', 'finish'
])

const activeTab = ref('sticker')
const tabs = [
  { key: 'sticker', icon: 'ar_stickers', label: 'Stiker' },
  { key: 'text', icon: 'title', label: 'Teks' },
  { key: 'filter', icon: 'auto_awesome', label: 'Filter' },
  { key: 'frame', icon: 'crop_portrait', label: 'Frame' }
]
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
