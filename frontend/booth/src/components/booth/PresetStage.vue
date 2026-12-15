<template>
  <section class="w-full max-w-[960px] mx-auto px-lg py-lg flex flex-col gap-md">
    <div class="flex items-center justify-between gap-sm">
      <h1 class="text-section text-on-surface">Pilih Paket</h1>
    </div>

    <section class="flex flex-col md:flex-row gap-md" aria-label="Pilihan Paket Foto">
      <button
        v-for="item in presets"
        :key="item.id"
        type="button"
        @click="emit('select', item)"
        class="kiosk-package-card"
        :class="selectedId === item.id ? 'kiosk-package-card--on' : 'kiosk-package-card--off'"
      >
        <div class="flex items-center justify-between gap-sm">
          <div
            class="kiosk-package-icon"
            :class="selectedId === item.id ? 'kiosk-package-icon--on' : 'kiosk-package-icon--off'"
          >
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ presetIcon(item) }}</span>
          </div>
          <span
            class="kiosk-package-check"
            :class="selectedId === item.id ? 'kiosk-package-check--on' : 'kiosk-package-check--off'"
          >
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
          </span>
        </div>

        <div class="flex items-end justify-between gap-sm">
          <div class="min-w-0">
            <h2 class="text-title text-on-surface leading-tight">{{ item.name }}</h2>
            <p class="text-xs text-on-surface/80">{{ presetMeta(item) }}</p>
          </div>
          <span class="text-title text-on-surface tabular-nums shrink-0">{{ formatRupiah(item.price) }}</span>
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
    <section class="kiosk-config-card">
      <div class="kiosk-config-tabs" role="tablist" aria-label="Menu Pengaturan Booth">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="tab.active"
          @click="emit('update:tab', tab.key)"
          class="kiosk-config-tab"
          :class="tab.active ? 'kiosk-config-tab--on' : 'kiosk-config-tab--off'"
        >
          <div class="min-w-0 flex flex-col gap-2xs">
            <span class="inline-flex items-center gap-xs text-xs" :class="tab.active ? 'text-secondary font-semibold' : 'text-on-surface/80 font-medium'">
              <span class="material-symbols-outlined text-[16px]">{{ tab.icon }}</span>
              <span>{{ tab.label }}</span>
            </span>
            <span class="text-sm font-semibold text-on-surface break-words leading-tight">{{ tab.value }}</span>
          </div>
          <span class="material-symbols-outlined text-[18px] shrink-0" :class="tab.active ? 'text-secondary' : 'text-on-surface/70'">
            {{ tab.active ? 'expand_less' : 'expand_more' }}
          </span>
        </button>
      </div>

      <div class="p-lg">
        <!-- Timer -->
        <div v-if="activeTab === 'timer'" class="grid grid-cols-1 sm:grid-cols-3 gap-md sm:min-h-[224px]">
          <button
            v-for="opt in shutterOptions"
            :key="opt.value"
            type="button"
            @click="emit('update:shutterDuration', opt.value)"
            class="kiosk-choice-card"
            :class="shutterDuration === opt.value ? 'kiosk-choice-card--on' : 'kiosk-choice-card--off'"
          >
            <span v-if="shutterDuration === opt.value" class="kiosk-choice-check">
              <span class="material-symbols-outlined text-[15px]">check</span>
            </span>
            <div class="kiosk-choice-body">
              <span
                class="kiosk-timer-bubble"
                :class="shutterDuration === opt.value ? 'kiosk-timer-bubble--on' : 'kiosk-timer-bubble--off'"
              >
                {{ opt.value }}s
              </span>
            </div>
            <span class="kiosk-choice-label">{{ opt.label }}</span>
          </button>
        </div>

        <!-- Mode foto -->
        <div v-else-if="activeTab === 'mode'" class="grid grid-cols-1 sm:grid-cols-2 gap-md sm:min-h-[224px]">
          <button
            v-for="opt in captureModeOptions"
            :key="opt.value"
            type="button"
            @click="emit('update:captureMode', opt.value)"
            class="kiosk-choice-card"
            :class="captureMode === opt.value ? 'kiosk-choice-card--on' : 'kiosk-choice-card--off'"
          >
            <span v-if="captureMode === opt.value" class="kiosk-choice-check">
              <span class="material-symbols-outlined text-[15px]">check</span>
            </span>
            <div class="kiosk-choice-body">
              <div class="kiosk-mode-wire">
                <div class="kiosk-mode-screen">
                  <span v-if="opt.value === 'review'" class="material-symbols-outlined text-[24px] text-on-surface-variant/60">photo_camera</span>
                  <span v-else class="w-10 h-10 rounded-full bg-secondary-fixed border-2 border-secondary/40 text-secondary text-sm font-bold tabular-nums flex items-center justify-center">3s</span>
                  <span class="kiosk-mode-counter">1/{{ poseCount }}</span>
                </div>
                <div v-if="opt.value === 'review'" class="grid grid-cols-2 gap-xs">
                  <span class="h-5 rounded-full bg-surface-container-lowest border border-rule text-on-surface/80 text-[10px] font-medium flex items-center justify-center leading-none">Ulang</span>
                  <span class="h-5 rounded-full bg-surface-container border border-rule text-on-surface text-[10px] font-semibold flex items-center justify-center leading-none">Lanjut</span>
                </div>
                <div v-else class="h-5 rounded-full bg-surface-container-lowest border border-rule px-sm flex items-center justify-center gap-1.5">
                  <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                  <span v-for="n in 3" :key="n" class="w-1.5 h-1.5 rounded-full bg-rule"></span>
                </div>
              </div>
            </div>
            <span class="kiosk-choice-label">{{ opt.label }}</span>
          </button>
        </div>

        <!-- Desain frame -->
        <div v-else class="grid grid-cols-2 sm:grid-cols-4 gap-md">
          <button
            v-for="option in frameOptions"
            :key="option.asset_id"
            type="button"
            @click="emit('update:selectedFrameId', option.asset_id)"
            class="kiosk-tile"
            :class="selectedFrameId === option.asset_id ? 'kiosk-tile--on' : 'kiosk-tile--off'"
          >
            <span class="kiosk-frame-thumb">
              <img v-if="option.url" :src="option.url" :alt="option.name" class="w-full h-full object-contain rounded-2xs" />
              <span v-else class="material-symbols-outlined text-[26px] text-on-surface-variant">filter_frames</span>
              <span
                v-if="selectedFrameId === option.asset_id"
                class="absolute top-2 right-2 w-6 h-6 rounded-full bg-secondary text-on-secondary flex items-center justify-center shadow-soft-sm"
              >
                <span class="material-symbols-outlined text-[15px]">check</span>
              </span>
            </span>
            <span class="px-2xs block text-sm text-on-surface font-semibold leading-snug">{{ option.name }}</span>
          </button>
          <p v-if="!frameOptions.length" class="col-span-full text-xs text-on-surface-variant">Preset ini belum memiliki pilihan frame.</p>
        </div>
      </div>
    </section>

    <!-- Bottom action bar -->
    <section class="kiosk-summary-bar">
      <div class="flex-1 min-w-0 flex flex-col gap-2xs">
        <span class="text-base text-on-surface font-semibold leading-snug">{{ selectedPreset?.name }}</span>
        <div class="flex flex-wrap items-center text-xs text-on-surface/80">
          <span class="pr-sm">{{ tabValue('timer') }}</span>
          <span class="px-sm border-l border-rule">{{ tabValue('mode') }}</span>
          <span class="pl-sm border-l border-rule">{{ tabValue('frame') }}</span>
        </div>
      </div>
      <div class="flex items-center gap-md shrink-0">
        <span class="text-title text-on-surface tabular-nums">{{ formatRupiah(price) }}</span>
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
  tabs: { type: Array, default: () => [] }
})

const emit = defineEmits([
  'select',
  'start',
  'reload',
  'update:tab',
  'update:selectedFrameId',
  'update:shutterDuration',
  'update:captureMode'
])

const selectedId = computed(() => props.selectedPreset?.id ?? null)
const price = computed(() => props.selectedPreset?.price || 0)
const activeTab = computed(() => props.tabs.find((item) => item.active)?.key || 'frame')
const poseCount = computed(() => props.selectedPreset?.poses || 4)

function tabValue(key) {
  return props.tabs.find((item) => item.key === key)?.value || '-'
}

// Ringkasan format cetak mengikuti desain: "4 Pose · 2 Strip" / "4 Pose · 1 Lembar 4R".
function presetIcon(item) {
  return String(item.frameLayout || '').includes('strip') ? 'photo_camera' : 'grid_view'
}

function presetMeta(item) {
  const output = String(item.frameLayout || '').includes('strip') ? '2 Strip' : '1 Lembar 4R'
  return `${item.poses} Pose · ${output}`
}
</script>
