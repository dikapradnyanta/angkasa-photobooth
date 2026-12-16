// Hitung mundur sesi di header kiosk.
//
// Angka ini memakai screen_timeout_seconds dari API booth (30-600 detik).
// Hitung mundur berjalan saat pengguna sudah memilih paket (tahap 'select-preset'
// dan seterusnya), lalu kembali ke layar siaga saat habis.
//
// Nilai 0 berarti pengaturan tidak tersedia -> angka disembunyikan.

import { ref, computed } from 'vue'

const remaining = ref(0)
let ticker = null

export function useSessionCountdown() {
  const isRunning = computed(() => remaining.value > 0)

  function start(totalSeconds) {
    stop()
    const total = Number(totalSeconds)
    if (!Number.isFinite(total) || total <= 0) {
      remaining.value = 0
      return
    }
    remaining.value = Math.floor(total)
    ticker = setInterval(() => {
      if (remaining.value <= 1) {
        remaining.value = 0
        stop()
        return
      }
      remaining.value -= 1
    }, 1000)
  }

  function stop() {
    if (ticker) {
      clearInterval(ticker)
      ticker = null
    }
    remaining.value = 0
  }

  function reset() {
    stop()
  }

  return { remaining, isRunning, start, stop, reset }
}
