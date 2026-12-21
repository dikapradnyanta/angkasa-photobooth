<template>
  <div class="min-h-dvh flex flex-col justify-between">
    <header class="w-full px-md py-md flex items-center justify-between gap-sm">
      <div class="flex items-center gap-xs">
        <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0">
          <AngkasaLogo :size="20" />
        </span>
        <div class="flex flex-col">
          <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Angkasa</span>
          <span class="font-xs text-xs text-secondary leading-tight">Studio Bilik Terhubung</span>
        </div>
      </div>
      <SessionExpiryTimer
        class="shrink-0"
        :session-id="sessionId"
        :expires-at="expiresAt"
        @session-expired="emit('session-expired')"
      />
    </header>

    <main class="flex-1 px-md py-sm flex flex-col justify-between gap-md">
      <div class="flex flex-col gap-3xs text-center">
        <h1 class="font-2xl text-2xl text-on-surface">
          Siap Hias <span class="text-secondary">Photostrip-mu</span>
        </h1>
        <p class="font-xs text-xs text-on-surface-variant max-w-[32ch] mx-auto text-pretty">
          Tambahkan stiker dan bingkai favorit sebelum dicetak otomatis di booth.
        </p>
      </div>

      <!-- Photostrip Preview -->
      <article class="w-full bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_8px_30px_rgba(21,16,47,0.08)] flex flex-col items-center gap-md">
        <div class="w-full flex items-center justify-between pb-xs border-b border-rule">
          <span class="font-xs text-xs text-on-surface font-medium tabular-nums">{{ sessionId }}</span>
          <span v-if="isLoading" class="h-3 w-20 rounded-full bg-surface-container animate-pulse" aria-hidden="true"></span>
          <span v-else class="font-xs text-xs text-secondary font-medium">{{ photos.length }} Pose Siap</span>
        </div>

        <div class="w-full bg-paper-2 rounded p-sm flex items-center justify-center relative">
          <div v-if="isLoading" role="status" aria-label="Memuat sesi" class="py-2">
            <div
              class="relative flex flex-col gap-2 p-2 rounded-sm border border-rule bg-white animate-pulse"
              style="width: 150px; height: 450px"
              aria-hidden="true"
            >
              <div v-for="n in 3" :key="n" class="flex-1 rounded-md bg-surface-container"></div>
              <div class="h-4 w-2/3 mx-auto rounded-full bg-surface-container"></div>
            </div>
          </div>
          <Print4RCanvas
            v-else
            :photos="photos"
            :frame-color="frameColor"
            :filter-css="filterCss"
            :layout="layout"
            :frame-geometry="frameGeometry"
            :display-width="150"
            :single-strip="true"
            :strip-index="0"
            :show-crop-guide="false"
            :is-interactive="false"
          />
          <span
            v-if="!isLoading && !photos.length"
            class="absolute inset-0 flex flex-col items-center justify-center gap-1 text-muted pointer-events-none"
          >
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">photo_camera</span>
            <span class="text-[9px] font-semibold">Menunggu foto sesi</span>
          </span>
        </div>

        <div class="w-full grid grid-cols-2 gap-xs pt-2xs">
          <div class="p-sm rounded bg-surface border border-rule flex flex-col gap-3xs">
            <span class="font-xs text-xs text-on-surface-variant">Paket</span>
            <span class="font-xs text-xs text-on-surface font-semibold truncate">{{ sessionPackage }}</span>
          </div>
          <div class="p-sm rounded bg-surface border border-rule flex flex-col gap-3xs">
            <span class="font-xs text-xs text-on-surface-variant">Hasil</span>
            <span class="font-xs text-xs text-secondary font-semibold truncate">Cetak 4R + Digital</span>
          </div>
        </div>
      </article>

      <div class="w-full flex flex-col gap-xs pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
        <button
          type="button"
          class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-[0_4px_16px_rgba(42,37,69,0.08)] hover:bg-primary disabled:opacity-50 disabled:cursor-not-allowed"
          :disabled="isLocked || isLoading"
          @click="emit('start')"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">brush</span>
          <span class="font-sm text-sm">{{ isLoading ? 'Memuat Sesi…' : isLocked ? 'Dekorasi Terkunci' : 'Mulai Menghias 4R' }}</span>
        </button>
        <p v-if="isLocked" class="text-[11px] font-semibold text-on-warning-container text-center">
          Dekorasi dikunci. Minta admin booth untuk membuka kembali.
        </p>
      </div>
    </main>
  </div>
</template>

<script setup>
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import SessionExpiryTimer from '@/components/SessionExpiryTimer.vue'

defineProps({
  photos: { type: Array, default: () => [] },
  sessionId: { type: String, default: '' },
  sessionPackage: { type: String, default: '' },
  expiresAt: { type: [String, Number, Date], default: null },
  isLocked: { type: Boolean, default: false },
  frameGeometry: { type: Object, default: null },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  layout: { type: String, default: 'single' },
  isLoading: { type: Boolean, default: false }
})

const emit = defineEmits(['start', 'session-expired'])
</script>
