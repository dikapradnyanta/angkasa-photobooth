<template>
  <section
    ref="stageEl"
    class="relative flex-1 flex flex-col items-center justify-center p-xl text-center gap-xl overflow-hidden cursor-pointer select-none"
    @click="handleStageClick"
  >
    <div class="pointer-events-none absolute inset-0 flex items-center justify-center" aria-hidden="true">
      <div class="w-[460px] h-[460px] rounded-full border border-rule/50"></div>
    </div>

    <h1 class="relative z-10 font-display text-display-mobile lg:text-display text-on-surface text-balance max-w-2xl">
      Abadikan Momen Manismu <span class="text-secondary">di Angkasa Photobooth</span>
    </h1>

    <div class="relative z-10 flex items-center justify-center gap-xl py-md">
      <div class="w-40 bg-surface-container-lowest border border-rule rounded-md p-sm shadow-card -rotate-3 flex flex-col gap-sm">
        <span class="w-10 h-3 bg-secondary-fixed rounded-sm mx-auto -mt-4"></span>
        <div class="h-24 rounded-md bg-surface-container flex items-center justify-center text-on-surface-variant">
          <span class="material-symbols-outlined text-[24px]">photo_camera</span>
        </div>
        <div class="h-24 rounded-md bg-surface-container flex items-center justify-center text-on-surface-variant">
          <span class="material-symbols-outlined text-[24px]">photo_camera</span>
        </div>
      </div>

      <div class="w-40 bg-surface-container-lowest border border-rule rounded-md p-sm shadow-card rotate-3 flex flex-col gap-sm">
        <span class="w-10 h-3 bg-secondary-fixed rounded-sm mx-auto -mt-4"></span>
        <div class="h-24 rounded-md bg-surface-container flex items-center justify-center text-on-surface-variant">
          <span class="material-symbols-outlined text-[24px]">photo_camera</span>
        </div>
        <div class="h-24 rounded-md bg-surface-container flex items-center justify-center text-on-surface-variant">
          <span class="material-symbols-outlined text-[24px]">photo_camera</span>
        </div>
      </div>
    </div>

    <div class="relative z-10 flex flex-col items-center gap-xs">
      <button
        ref="ctaBtn"
        type="button"
        :class="['kiosk-cta', { 'is-swept': swept }]"
        class="relative overflow-hidden inline-flex items-center min-h-14 pl-16 pr-xl py-xs rounded-full bg-surface-container-lowest border border-rule shadow-[0_10px_32px_rgba(21,16,47,0.10)] active:scale-[0.97] transition-transform duration-micro focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        @click.stop="emit('start')"
      >
        <span
          class="kiosk-cta-fill absolute left-1.5 top-1.5 bottom-1.5 w-11 rounded-full bg-primary-container pointer-events-none flex items-center justify-end"
          aria-hidden="true"
        >
          <span ref="ctaArrow" class="w-11 h-11 rounded-full text-on-primary-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">arrow_forward</span>
          </span>
        </span>
        <span class="kiosk-cta-label relative z-10 inline-flex items-center gap-xs text-md font-semibold text-on-surface">
          Sentuh Layar untuk Mulai Foto
        </span>
      </button>
      <span class="inline-flex items-center gap-2xs text-xs text-on-surface-variant">
        <span class="w-1.5 h-1.5 rounded-full bg-secondary animate-pulse" aria-hidden="true"></span>
        Ketuk di mana saja pada layar ini
      </span>
    </div>

    <div
      class="kiosk-hand-cue pointer-events-none absolute z-20 -translate-x-1/2 -translate-y-1/2"
      :class="{ 'is-tapping': tapping }"
      :style="cuePos"
      aria-hidden="true"
    >
      <div class="relative w-20 h-20 flex items-center justify-center">
        <span
          v-if="rippleKey"
          :key="'ring-a-' + rippleKey"
          class="kiosk-ripple-ring is-rippling absolute inset-0 rounded-full border-2 border-secondary/55"
        ></span>
        <span
          v-if="rippleKey"
          :key="'ring-b-' + rippleKey"
          class="kiosk-ripple-ring kiosk-ripple-ring-delay is-rippling absolute inset-2 rounded-full border-2 border-primary-container/45"
        ></span>
        <span class="kiosk-hand-badge relative w-12 h-12 rounded-full bg-surface-container-lowest/95 backdrop-blur-sm border border-rule shadow-[0_10px_28px_rgba(21,16,47,0.22)] flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined text-[28px]">touch_app</span>
        </span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue'
import { GESTURE_SEQUENCE, TOUCH_POINTS, resolveTouchPoint } from '@/composables/idleTouchPoints.js'

const emit = defineEmits(['start'])

const stageEl = ref(null)
const ctaBtn = ref(null)
const ctaArrow = ref(null)
const cuePos = ref({ left: '78%', top: '25%' })
const tapping = ref(false)
const swept = ref(false)
const rippleKey = ref(0)

// Urutan gesture dan posisi tiap titik sentuh ada di composables/idleTouchPoints.js
// (dipisah agar bisa diuji tanpa merender komponen).

let timer = null
let cancelled = false

const wait = (ms) => new Promise((resolve) => {
  timer = setTimeout(resolve, ms)
})

function resolveWaypoint(wp, stageRect) {
  return resolveTouchPoint(wp, stageRect, {
    ctaArrow: ctaArrow.value,
    ctaBtn: ctaBtn.value
  })
}

async function runCue() {
  let index = 0
  while (!cancelled) {
    const stage = stageEl.value
    if (!stage) return

    const wp = TOUCH_POINTS[GESTURE_SEQUENCE[index]]
    const stageRect = stage.getBoundingClientRect()
    // Posisi dihitung di sini, SEBELUM sweep tombol dijalankan, supaya titik 5
    // memakai posisi panah saat tombol diam (panah bergeser saat sweep).
    const pos = resolveWaypoint(wp, stageRect)
    if (!pos) return

    cuePos.value = pos

    await wait(880)
    if (cancelled) return

    tapping.value = true
    await nextTick()
    rippleKey.value += 1

    if (wp.type === 'cta') {
      swept.value = true
      await wait(1250)
      swept.value = false
    } else {
      await wait(260)
    }

    tapping.value = false

    await wait(wp.type === 'cta' ? 900 : 480)
    index = (index + 1) % GESTURE_SEQUENCE.length
  }
}

onMounted(() => {
  timer = setTimeout(runCue, 500)
})

onUnmounted(() => {
  cancelled = true
  clearTimeout(timer)
})

function handleStageClick(event) {
  const stage = stageEl.value
  if (!stage) return
  const rect = stage.getBoundingClientRect()
  const ripple = document.createElement('span')
  ripple.className = 'kiosk-tap-ripple pointer-events-none absolute rounded-full border-2 border-secondary/60 bg-primary-container/25'
  ripple.style.left = `${event.clientX - rect.left}px`
  ripple.style.top = `${event.clientY - rect.top}px`
  stage.appendChild(ripple)
  requestAnimationFrame(() => {
    ripple.style.transform = 'scale(2.2)'
    ripple.style.opacity = '0'
  })
  setTimeout(() => {
    ripple.remove()
    emit('start')
  }, 420)
}
</script>

<style scoped>
.kiosk-cta-fill,
.kiosk-cta-label {
  transition: all 500ms ease-in-out;
}

.kiosk-cta:hover .kiosk-cta-fill,
.kiosk-cta.is-swept .kiosk-cta-fill {
  width: calc(100% - 12px);
}

.kiosk-cta:hover .kiosk-cta-label,
.kiosk-cta.is-swept .kiosk-cta-label {
  color: #ffffff;
  transform: translateX(-34px);
}

.kiosk-hand-cue {
  transition: left 850ms cubic-bezier(0.22, 1, 0.36, 1), top 850ms cubic-bezier(0.22, 1, 0.36, 1);
}

.kiosk-hand-badge {
  transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.kiosk-hand-cue.is-tapping .kiosk-hand-badge {
  transform: scale(0.84) translateY(3px);
}

.kiosk-ripple-ring {
  opacity: 0;
  transform: scale(0.55);
}

.kiosk-ripple-ring.is-rippling {
  animation: kiosk-tap-ripple 900ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

.kiosk-ripple-ring-delay.is-rippling {
  animation-delay: 140ms;
}

.kiosk-tap-ripple {
  width: 6rem;
  height: 6rem;
  margin: -3rem 0 0 -3rem;
  transform: scale(0.35);
  transition: transform 500ms ease-out, opacity 500ms ease-out;
}

@keyframes kiosk-tap-ripple {
  0% {
    transform: scale(0.55);
    opacity: 0.9;
  }
  100% {
    transform: scale(1.95);
    opacity: 0;
  }
}
</style>
