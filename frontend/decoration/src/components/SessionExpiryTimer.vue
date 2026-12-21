<template>
  <!-- Expiration Badge (pill, sesuai header ringkas Stitch) -->
  <div
    class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full font-xs text-xs font-medium whitespace-nowrap"
    :class="badgeClasses"
  >
    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ badgeIcon }}</span>
    <span class="tracking-tight tabular-nums">{{ timerDisplayText }}</span>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  sessionId: {
    type: String,
    default: ''
  },
  // Waktu kadaluarsa dalam format ISO string atau milidetik timestamp (dari backend)
  expiresAt: {
    type: [String, Number, Date],
    default: null
  },
  // Default durasi jika expiresAt belum disediakan (misal 45 menit dari sekarang)
  defaultDurationMinutes: {
    type: Number,
    default: 45
  }
})

const emit = defineEmits(['session-expired'])

const now = ref(Date.now())
let intervalId = null
let expiredEmitted = false

// Resolusi target expiration time
const targetTime = computed(() => {
  if (props.expiresAt) {
    const parsed = new Date(props.expiresAt).getTime()
    if (!isNaN(parsed)) return parsed
  }
  // Fallback: 45 menit dari awal komponen dimount
  return fallbackTargetTime.value
})

const fallbackTargetTime = ref(Date.now() + props.defaultDurationMinutes * 60 * 1000)

// Hitung selisih waktu secara real-time
const remainingMs = computed(() => Math.max(0, targetTime.value - now.value))
const remainingMinutes = computed(() => Math.floor(remainingMs.value / (60 * 1000)))
const isExpired = computed(() => remainingMs.value <= 0)
const isUrgent = computed(() => !isExpired.value && remainingMs.value < 5 * 60 * 1000) // < 5 menit

/**
 * Aturan format tampilan:
 * - Jika sisa waktu > 1 jam: format timestamp jam berakhir sesi (cth: "Berakhir 14:30 WIB")
 * - Jika sisa waktu < 1 jam: format countdown MM:SS (cth: "30:55")
 * - Jika habis: "Sesi Berakhir"
 */
const timerDisplayText = computed(() => {
  if (isExpired.value) {
    return 'Waktu Sesi Habis'
  }

  // Sisa waktu > 1 jam (3600 detik)
  if (remainingMinutes.value >= 60) {
    const end = new Date(targetTime.value)
    const hours = String(end.getHours()).padStart(2, '0')
    const mins = String(end.getMinutes()).padStart(2, '0')
    return `Berakhir ${hours}:${mins} WIB`
  }

  // Sisa waktu < 1 jam: Format Countdown MM:SS
  const totalSeconds = Math.floor(remainingMs.value / 1000)
  const m = Math.floor(totalSeconds / 60)
  const s = totalSeconds % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})

const badgeIcon = computed(() => {
  if (isExpired.value) return 'timer_off'
  if (isUrgent.value) return 'alarm'
  if (remainingMinutes.value >= 60) return 'schedule'
  return 'hourglass_top'
})

const badgeClasses = computed(() => {
  if (isExpired.value) {
    return 'bg-error-container text-on-error-container'
  }
  if (isUrgent.value) {
    return 'bg-warning-container text-on-warning-container'
  }
  return 'bg-secondary-fixed text-on-secondary-fixed'
})

function startTimer() {
  intervalId = setInterval(() => {
    now.value = Date.now()
    if (!expiredEmitted && remainingMs.value <= 0) {
      expiredEmitted = true
      clearInterval(intervalId)
      intervalId = null
      emit('session-expired')
    }
  }, 1000)
}

// Sesi baru harus bisa mengirim notifikasi kadaluarsa lagi
watch([() => props.sessionId, () => props.expiresAt], () => {
  expiredEmitted = false
  if (!intervalId) startTimer()
})

onMounted(startTimer)

onUnmounted(() => {
  if (intervalId) clearInterval(intervalId)
})
</script>
