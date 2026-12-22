<template>
  <section class="w-full max-w-[1120px] mx-auto px-xl py-lg flex flex-col justify-center gap-lg">
    <div class="flex flex-wrap items-center justify-between gap-md">
      <div class="flex items-center gap-sm">
        <span class="inline-flex items-center gap-xs text-xs font-semibold uppercase tracking-wide text-on-surface">
          <span class="w-2.5 h-2.5 rounded-full" :class="active ? 'bg-error animate-pulse' : 'bg-warning'"></span>
          {{ active ? 'Live Webcam Real-Time' : 'Kamera Belum Aktif' }}
        </span>
        <span
          v-if="active"
          class="inline-flex items-center px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule text-xs text-on-surface-variant"
        >
          Mirror HD
        </span>
        <span
          v-if="demoMode"
          class="inline-flex items-center px-sm py-2xs rounded-full bg-warning-container border border-warning-container text-xs text-on-warning-container"
        >
          Mode Demo
        </span>
      </div>
      <div class="flex items-center gap-sm">
        <span class="text-sm font-semibold text-secondary tabular-nums">Pose {{ currentPose }} dari {{ poses }}</span>
        <div class="flex items-center gap-1.5" aria-hidden="true">
          <span
            v-for="pose in poses"
            :key="pose"
            class="w-2.5 h-2.5 rounded-full transition-colors"
            :class="pose <= currentPose ? 'bg-primary-container' : 'bg-paper-2 border border-rule'"
          ></span>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_200px] gap-xl items-start">
      <div
        class="relative min-w-0 w-full rounded-md overflow-hidden border border-rule bg-primary shadow-card flex items-center justify-center"
        :style="{ aspectRatio: slotAspect }"
      >
        <video
          :ref="setVideoRef"
          v-show="active && !reviewing"
          autoplay
          playsinline
          muted
          class="w-full h-full object-cover"
          :style="{
            objectPosition,
            transform: `scaleX(-1) scale(${focusZoom})`,
            filter: focusLocking ? 'blur(3.5px)' : 'none',
            transition: 'transform 320ms ease-out, filter 240ms ease-out'
          }"
        ></video>

        <div
          v-if="!reviewing && active"
          class="z-20 absolute top-md left-md inline-flex items-center gap-xs px-md py-xs rounded-full bg-primary-container/90 backdrop-blur-sm text-on-primary-container shadow-soft-sm text-xs font-medium"
        >
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">photo_camera</span>
          <span>{{ focusLocking ? `Pose ${currentPose} · Mengunci fokus` : (countdown > 0 ? `Bersiap Pose ${currentPose}` : `Siap Pose ${currentPose}`) }}</span>
        </div>

        <div
          v-if="reviewing && capturedPhoto"
          class="relative w-full h-full flex items-center justify-center bg-black"
        >
          <img :src="capturedPhoto" alt="Hasil Foto Pose" class="w-full h-full object-contain" />
          <div class="absolute top-md left-md px-md py-xs rounded-full bg-primary-container/90 backdrop-blur-sm text-on-primary-container shadow-soft-sm text-xs font-medium flex items-center gap-xs">
            <span class="material-symbols-outlined text-[16px]">check_circle</span>
            <span>Pose {{ currentPose }} Berhasil Diambil</span>
          </div>
        </div>

        <div
          v-if="!active && !reviewing && !demoMode"
          class="absolute inset-0 flex flex-col items-center justify-center gap-xs text-center px-lg"
        >
          <span class="material-symbols-outlined text-on-surface-variant/50 text-[44px]">videocam_off</span>
          <p class="text-xs text-on-surface-variant">
            Kamera belum tersedia. Tekan <strong class="text-on-surface">Buka Webcam</strong> untuk mulai mengambil pose.
          </p>
          <div class="flex items-center gap-xs">
            <button
              type="button"
              @click="emit('toggleCamera')"
              class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold hover:bg-secondary-fixed-dim transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">videocam</span>
              Buka Webcam
            </button>
            <button
              type="button"
              @click="emit('toggleDemo')"
              class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface-container-lowest text-on-surface border border-rule text-xs font-semibold hover:bg-paper-2 transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">image</span>
              Mode Demo
            </button>
          </div>
        </div>

        <div
          v-if="!active && !reviewing && demoMode"
          class="absolute inset-0 flex flex-col items-center justify-center gap-xs text-center px-lg bg-primary"
        >
          <span class="material-symbols-outlined text-on-surface-variant/50 text-[44px]">photo_camera_back</span>
          <p class="text-xs text-on-surface-variant">
            Mode demo aktif — jepret memakai foto contoh, tanpa kamera.
          </p>
          <button
            type="button"
            @click="emit('toggleCamera')"
            class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs font-semibold hover:bg-secondary-fixed-dim transition-colors"
          >
            <span class="material-symbols-outlined text-[16px]">videocam</span>
            Coba Webcam
          </button>
        </div>

        <!-- Kontrol cepat kanan-atas: Jepret selalu ada saat belum review agar auto/manual tidak deadlock -->
        <div v-if="!reviewing" class="z-20 absolute top-md right-md flex items-center gap-xs">
          <button
            type="button"
            @click="emit('snap')"
            class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-secondary-fixed text-on-secondary-fixed shadow-soft-sm hover:bg-secondary-fixed-dim text-xs font-semibold transition-colors"
          >
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">camera</span>
            Jepret
          </button>
          <button
            v-if="countdown > 0"
            type="button"
            @click="emit('cancelCountdown')"
            class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-surface-container-lowest/95 text-on-surface border border-rule shadow-soft-sm hover:bg-paper-2 text-xs font-semibold transition-colors"
          >
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
            Batal
          </button>
        </div>

        <!-- Indikator fokus kamera: muncul saat mengunci fokus sebelum jepret (desain Booth 06) -->
        <div
          v-if="focusLocking"
          class="pointer-events-none absolute w-24 h-24 left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-20 flex items-center justify-center animate-focus-lock" aria-hidden="true"
        >
          <span class="absolute top-0 left-0 w-5 h-5 border-t-2 border-l-2 border-secondary-fixed rounded-tl-xs"></span>
          <span class="absolute top-0 right-0 w-5 h-5 border-t-2 border-r-2 border-secondary-fixed rounded-tr-xs"></span>
          <span class="absolute bottom-0 left-0 w-5 h-5 border-b-2 border-l-2 border-secondary-fixed rounded-bl-xs"></span>
          <span class="absolute bottom-0 right-0 w-5 h-5 border-b-2 border-r-2 border-secondary-fixed rounded-br-xs"></span>
          <span class="w-2 h-2 rounded-full bg-secondary-fixed shadow-[0_0_12px_rgba(232,226,255,0.9)]"></span>
        </div>

        <div
          v-if="!reviewing"
          class="pointer-events-none absolute inset-4"
          aria-hidden="true"
        >
          <span class="absolute top-0 left-0 w-5 h-5 border-t-2 border-l-2 border-surface-container-lowest/45 rounded-tl-sm"></span>
          <span class="absolute top-0 right-0 w-5 h-5 border-t-2 border-r-2 border-surface-container-lowest/45 rounded-tr-sm"></span>
          <span class="absolute bottom-0 left-0 w-5 h-5 border-b-2 border-l-2 border-surface-container-lowest/45 rounded-bl-sm"></span>
          <span class="absolute bottom-0 right-0 w-5 h-5 border-b-2 border-r-2 border-surface-container-lowest/45 rounded-br-sm"></span>
        </div>

        <div
          v-if="countdown > 0 && !reviewing"
          class="absolute inset-0 flex items-center justify-center pointer-events-none bg-[radial-gradient(circle_at_center,rgba(21,16,47,0.44)_0%,rgba(21,16,47,0.12)_48%,rgba(21,16,47,0)_74%)] z-30"
        >
          <span class="text-[120px] sm:text-[148px] leading-none font-bold text-on-primary-container tabular-nums drop-shadow-[0_10px_32px_rgba(21,16,47,0.55)] animate-countdown-bounce select-none">
            {{ countdown }}
          </span>
        </div>

        <div
          v-if="countdown === 0 && !flashing && !reviewing && !focusLocking && active"
          class="absolute bottom-md px-md py-xs rounded-full bg-primary-container/85 text-on-primary-container text-xs font-medium backdrop-blur-sm"
        >
          Bersiap untuk jepretan... Senyum ke arah lensa!
        </div>

        <div
          v-if="flashing"
          class="pointer-events-none absolute inset-0 bg-surface-container-lowest opacity-100 z-40 transition-opacity duration-200"
        ></div>
      </div>

      <aside class="bg-surface-container-lowest border border-rule rounded-md p-sm shadow-card flex flex-col gap-xs">
        <span class="text-xs font-semibold text-secondary text-center">Preview Strip ({{ poses }} Pose)</span>
        <div class="overflow-hidden rounded-sm border border-rule/80 bg-surface-container-lowest [&>div]:justify-start">
          <Print4RCanvas
            :photos="photos"
            :frame-color="frameColor"
            :filter-css="filterCss"
            :layout="layout"
            :frame-geometry="frameGeometry"
            :display-width="previewWidth"
            :single-strip="true"
            :strip-index="0"
            :show-crop-guide="false"
          />
        </div>
      </aside>
    </div>

    <div class="min-h-12 flex flex-wrap items-center justify-center gap-md pt-xs">
      <template v-if="reviewing && captureMode === 'review'">
        <button type="button" @click="emit('retake')" class="kiosk-btn kiosk-btn--outline kiosk-btn--lg">
          <span class="material-symbols-outlined text-[18px]">refresh</span>
          <span>Foto Ulang Pose {{ currentPose }}</span>
        </button>
        <button type="button" @click="emit('confirm')" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg">
          <span>{{ currentPose < poses ? `Lanjut ke Pose ${currentPose + 1}` : 'Lihat Hasil Foto' }}</span>
          <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </button>
      </template>

      <div v-else-if="reviewing" class="kiosk-pill">
        <span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span>
        <span>Menyimpan Pose {{ currentPose }}...</span>
      </div>

      <template v-else>
        <p class="kiosk-pill">
          <span class="w-2 h-2 rounded-full bg-primary-container animate-pulse" aria-hidden="true"></span>
          Tahan pose terbaikmu, kamera memotret otomatis
        </p>
      </template>
    </div>
  </section>
</template>

<script setup>
import Print4RCanvas from '@/components/Print4RCanvas.vue'

defineProps({
  active: { type: Boolean, default: false },
  reviewing: { type: Boolean, default: false },
  capturedPhoto: { type: String, default: '' },
  currentPose: { type: Number, default: 1 },
  poses: { type: Number, default: 0 },
  countdown: { type: Number, default: 0 },
  flashing: { type: Boolean, default: false },
  focusLocking: { type: Boolean, default: false },
  focusZoom: { type: Number, default: 1 },
  captureMode: { type: String, default: 'review' },
  photos: { type: Array, default: () => [] },
  frameColor: { type: String, default: '#f9f9fb' },
  filterCss: { type: String, default: 'none' },
  layout: { type: String, default: 'single' },
  frameGeometry: { type: Object, default: null },
  previewWidth: { type: Number, default: 150 },
  objectPosition: { type: String, default: '50% 50%' },
  slotAspect: { type: Number, default: 1.476 },
  demoMode: { type: Boolean, default: false },
  setVideoRef: { type: Function, required: true }
})

const emit = defineEmits(['toggleCamera', 'toggleDemo', 'retake', 'confirm', 'snap', 'cancelCountdown'])
</script>

<style scoped>
@keyframes countdown-bounce {
  0% {
    transform: scale(1.16);
    opacity: 0.6;
  }
  40% {
    transform: scale(1);
    opacity: 1;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

.animate-countdown-bounce {
  animation: countdown-bounce 1s ease-out infinite;
}

/* Reticle fokus yang mengekang saat jepretan (desain Booth 06). */
@keyframes focus-lock {
  0% {
    transform: translate(-50%, -50%) scale(1.35);
    opacity: 0;
  }
  35% {
    opacity: 1;
  }
  100% {
    transform: translate(-50%, -50%) scale(1);
    opacity: 1;
  }
}

.animate-focus-lock {
  animation: focus-lock 320ms ease-out forwards;
}
</style>
