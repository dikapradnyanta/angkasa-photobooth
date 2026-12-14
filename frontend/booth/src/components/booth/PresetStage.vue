<template>
  <section class="w-full max-w-[960px] mx-auto px-lg py-lg flex flex-col gap-md">
    <div class="flex flex-col gap-2xs">
      <h1 class="text-section font-semibold text-on-surface">Pilih Paket &amp; Pengaturan Foto</h1>
      <p class="text-sm text-on-surface-variant">
        Pilih paket lalu atur timer, mode foto, dan frame dalam satu panel
      </p>
    </div>

    <section class="grid grid-cols-1 md:grid-cols-2 gap-md" aria-label="Pilihan Paket Foto">
      <button
        v-for="item in presets"
        :key="item.id"
        type="button"
        @click="emit('select', item)"
        class="text-left bg-surface-container-lowest rounded-md p-md flex items-center justify-between gap-md transition-all"
        :class="selectedId === item.id
          ? 'border-2 border-secondary shadow-[0_8px_24px_rgba(21,16,47,0.08)]'
          : 'border border-rule hover:border-secondary/50 shadow-[0_4px_16px_rgba(42,37,69,0.04)]'"
      >
        <div class="flex items-center gap-md min-w-0">
          <div
            class="w-14 h-14 rounded-md flex items-center justify-center shrink-0 overflow-hidden"
            :class="selectedId === item.id ? 'bg-secondary-fixed text-secondary' : 'bg-surface-container text-on-surface-variant'"
          >
            <img v-if="item.previewImage" :src="item.previewImage" :alt="item.name" class="w-full h-full object-cover" />
            <span v-else class="material-symbols-outlined text-[26px]">photo_camera</span>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-xs mb-2xs">
              <span
                class="px-sm py-2xs rounded-full text-xs"
                :class="selectedId === item.id ? 'bg-secondary-fixed text-on-secondary-fixed' : 'bg-surface-container text-on-surface-variant'"
              >
                {{ item.category }}
              </span>
              <span class="text-xs text-secondary">{{ item.poses }} Pose</span>
            </div>
            <h2 class="text-title font-semibold text-on-surface leading-tight">{{ item.name }}</h2>
            <p class="text-xs text-on-surface-variant line-clamp-2">{{ item.description || `${item.poses} pose per sesi` }}</p>
          </div>
        </div>

        <div class="flex items-center gap-sm shrink-0">
          <div class="text-right">
            <span class="text-xs text-on-surface-variant block">Biaya</span>
            <span class="text-title font-semibold text-on-surface tabular-nums">{{ formatRupiah(item.price) }}</span>
          </div>
          <span
            class="w-8 h-8 rounded-full flex items-center justify-center"
            :class="selectedId === item.id ? 'bg-secondary text-on-secondary' : 'bg-surface-container text-on-surface-variant'"
          >
            <span class="material-symbols-outlined text-[18px]">check</span>
          </span>
        </div>
      </button>

      <div
        v-if="!presets.length"
        class="col-span-full p-xl rounded-md bg-surface-container-lowest border border-rule text-center text-xs text-on-surface-variant"
      >
        <span class="material-symbols-outlined text-[30px] text-secondary block mb-xs">inventory_2</span>
        <p class="font-semibold text-on-surface mb-xs">Belum ada preset dari server</p>
        <p class="mb-md">Muat ulang setelah koneksi ke API tersedia.</p>
        <button
          type="button"
          @click="emit('reload')"
          class="kiosk-btn kiosk-btn--outline kiosk-btn--sm"
        >
          Muat Ulang
        </button>
      </div>
    </section>

    <!-- Panel konfigurasi gabungan (3 tab) -->
    <section class="bg-surface-container-lowest border border-rule rounded-md shadow-[0_4px_16px_rgba(42,37,69,0.04)] overflow-hidden flex flex-col">
      <div class="grid grid-cols-3 bg-surface-container-low border-b border-rule p-xs gap-xs" role="tablist" aria-label="Menu Pengaturan Booth">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="tab.active"
          @click="emit('update:tab', tab.key)"
          class="min-h-12 px-md py-sm rounded-sm flex items-center justify-between gap-sm text-left transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :class="tab.active
            ? 'bg-surface-container-lowest border border-secondary/40 shadow-soft-sm'
            : 'text-on-surface-variant hover:bg-surface-container-lowest/70'"
        >
          <div class="min-w-0 flex flex-col gap-2xs">
            <span class="inline-flex items-center gap-xs text-xs" :class="tab.active ? 'text-secondary font-medium' : 'text-on-surface-variant'">
              <span class="material-symbols-outlined text-[16px]">{{ tab.icon }}</span>
              <span>{{ tab.label }}</span>
            </span>
            <span class="text-sm font-semibold text-on-surface truncate">{{ tab.value }}</span>
          </div>
          <span class="material-symbols-outlined text-[18px] shrink-0" :class="tab.active ? 'text-secondary' : 'text-on-surface-variant/60'">
            {{ tab.active ? 'expand_less' : 'expand_more' }}
          </span>
        </button>
      </div>

      <div class="p-lg">
        <!-- Timer -->
        <div v-if="activeTab === 'timer'" class="flex flex-col gap-md">
          <div>
            <h3 class="text-sm font-semibold text-on-surface">Durasi Timer Shutter</h3>
            <p class="text-xs text-on-surface-variant">Pilih jeda hitung mundur sebelum kamera menjepret tiap pose</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-md">
            <button
              v-for="opt in shutterOptions"
              :key="opt.value"
              type="button"
              @click="emit('update:shutterDuration', opt.value)"
              class="kiosk-option min-h-12 p-md flex items-center justify-between gap-sm"
              :class="shutterDuration === opt.value ? 'kiosk-option--on' : 'kiosk-option--off'"
            >
              <div>
                <span class="block text-title font-semibold text-on-surface">{{ opt.label }}</span>
                <span class="block text-xs text-on-surface-variant">{{ opt.hint }}</span>
              </div>
              <span class="kiosk-check" :class="shutterDuration === opt.value ? 'kiosk-check--on' : 'kiosk-check--off'">
                <span class="material-symbols-outlined text-[16px]">check</span>
              </span>
            </button>
          </div>
        </div>

        <!-- Mode foto -->
        <div v-else-if="activeTab === 'mode'" class="flex flex-col gap-md">
          <div>
            <h3 class="text-sm font-semibold text-on-surface">Mode Pengambilan Foto</h3>
            <p class="text-xs text-on-surface-variant">Tentukan alur setelah tiap jepretan kamera</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-md">
            <button
              v-for="opt in captureModeOptions"
              :key="opt.value"
              type="button"
              @click="emit('update:captureMode', opt.value)"
              class="kiosk-option min-h-12 p-md flex items-center justify-between gap-md"
              :class="captureMode === opt.value ? 'kiosk-option--on' : 'kiosk-option--off'"
            >
              <div>
                <span class="block text-title font-semibold text-on-surface">{{ opt.label }}</span>
                <span class="block text-xs text-on-surface-variant">{{ opt.hint }}</span>
              </div>
              <span class="kiosk-check" :class="captureMode === opt.value ? 'kiosk-check--on' : 'kiosk-check--off'">
                <span class="material-symbols-outlined text-[16px]">check</span>
              </span>
            </button>
          </div>
          <p v-if="captureMode === 'auto'" class="text-xs font-semibold text-warning">
            Mode otomatis tidak bisa mengulang pose.
          </p>
        </div>

        <!-- Desain frame -->
        <div v-else class="flex flex-col gap-md">
          <div class="flex items-center justify-between gap-md">
            <div>
              <h3 class="text-sm font-semibold text-on-surface">Pilih Desain Frame 4R</h3>
              <p class="text-xs text-on-surface-variant">Pilih template frame cetak yang ingin digunakan</p>
            </div>
            <span class="px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs">
              {{ frameOptions.length }} Frame Tersedia
            </span>
          </div>

          <div v-if="frameOptions.length" class="grid grid-cols-2 sm:grid-cols-4 gap-md">
            <button
              v-for="option in frameOptions"
              :key="option.asset_id"
              type="button"
              @click="emit('update:selectedFrameId', option.asset_id)"
              class="group text-left bg-surface-container-lowest rounded-md p-sm flex flex-col gap-xs transition-all"
              :class="selectedFrameId === option.asset_id
                ? 'border-2 border-secondary shadow-[0_6px_20px_rgba(21,16,47,0.08)]'
                : 'border border-rule hover:border-secondary/50'"
            >
              <div class="relative w-full h-44 rounded-sm bg-surface-container-low overflow-hidden flex items-center justify-center p-xs">
                <img v-if="option.url" :src="option.url" :alt="option.name" class="w-full h-full object-contain" />
                <span v-else class="material-symbols-outlined text-[26px] text-on-surface-variant">filter_frames</span>
                <span
                  v-if="selectedFrameId === option.asset_id"
                  class="absolute top-2 right-2 w-6 h-6 rounded-full bg-secondary text-on-secondary flex items-center justify-center shadow-sm"
                >
                  <span class="material-symbols-outlined text-[15px]">check</span>
                </span>
              </div>
              <div class="px-2xs">
                <span class="block text-sm font-semibold text-on-surface leading-snug">{{ option.name }}</span>
                <span class="block text-xs text-on-surface-variant">Desain frame cetak 4R</span>
              </div>
            </button>
          </div>
          <p v-else class="text-xs text-on-surface-variant">Preset ini belum memiliki pilihan frame.</p>

          <div v-if="frameGeometry?.url" class="rounded-md border border-rule bg-surface-container-low p-sm flex justify-center">
            <FramePreview :image-url="frameGeometry.url" :geometry="frameGeometry" />
          </div>
        </div>
      </div>
    </section>

    <!-- Bottom action bar -->
    <section class="bg-surface-container-lowest border border-rule rounded-md px-lg py-md shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-wrap items-center justify-between gap-md">
      <div class="flex flex-col gap-2xs">
        <button
          type="button"
          @click="emit('back')"
          class="inline-flex items-center gap-2xs text-xs text-on-surface-variant hover:text-on-surface transition-colors self-start"
        >
          <span class="material-symbols-outlined text-[16px]">arrow_back</span>
          Kembali
        </button>
        <span class="text-xs text-on-surface-variant">Ringkasan Pilihan</span>
        <p class="text-sm font-semibold text-on-surface">{{ summary }}</p>
      </div>
      <div class="flex items-center gap-md">
        <div class="text-right">
          <span class="block text-xs text-on-surface-variant">Total Biaya</span>
          <span class="text-title font-semibold text-on-surface tabular-nums">{{ formatRupiah(price) }}</span>
        </div>
        <button
          type="button"
          @click="emit('start')"
          :disabled="!selectedId"
          class="kiosk-btn kiosk-btn--secondary kiosk-btn--lg"
        >
          <span>Mulai Foto</span>
          <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </button>
      </div>
    </section>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import FramePreview from '@shared/components/FramePreview.vue'
import { formatRupiah } from '@/composables/usePhotobooth'

const props = defineProps({
  presets: { type: Array, default: () => [] },
  selectedPreset: { type: Object, default: null },
  selectedFrameId: { type: String, default: '' },
  shutterDuration: { type: Number, default: 3 },
  shutterOptions: { type: Array, default: () => [] },
  captureMode: { type: String, default: 'review' },
  captureModeOptions: { type: Array, default: () => [] },
  frameOptions: { type: Array, default: () => [] },
  frameGeometry: { type: Object, default: null },
  tabs: { type: Array, default: () => [] },
  summary: { type: String, default: '' }
})

const emit = defineEmits([
  'select',
  'start',
  'back',
  'reload',
  'update:tab',
  'update:selectedFrameId',
  'update:shutterDuration',
  'update:captureMode'
])

const selectedId = computed(() => props.selectedPreset?.id ?? null)
const price = computed(() => props.selectedPreset?.price || 0)
const activeTab = computed(() => props.tabs.find((item) => item.active)?.key || 'frame')
</script>
