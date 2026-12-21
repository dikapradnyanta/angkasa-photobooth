/**
 * useCanvasZoom — zoom in/out kanvas pakai dua jari (pinch).
 *
 * Zoom bekerja pada wrapper kanvas (bukan pada elemen dekorasi), jadi posisi
 * stiker/teks tetap relatif terhadap kanvas dan tidak bergeser saat zoom.
 */
import { ref, computed } from 'vue'

export function useCanvasZoom({ min = 1, max = 2.5, initial = min } = {}) {
  const zoom = ref(initial)
  const isZooming = ref(false)
  let startDistance = 0
  let startZoom = initial

  function distance(touches) {
    const [a, b] = touches
    return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY)
  }

  function onTouchStart(event) {
    if (event.touches?.length !== 2) return
    startDistance = distance(event.touches)
    startZoom = zoom.value
    isZooming.value = true
  }

  function onTouchMove(event) {
    if (!isZooming.value || event.touches?.length !== 2 || !startDistance) return
    event.preventDefault()
    const ratio = distance(event.touches) / startDistance
    zoom.value = Math.min(max, Math.max(min, startZoom * ratio))
  }

  function onTouchEnd(event) {
    if (event.touches?.length === 0) {
      isZooming.value = false
      startDistance = 0
    }
  }

  function resetZoom() {
    zoom.value = initial
    isZooming.value = false
  }

  function zoomBy(delta) {
    zoom.value = Math.min(max, Math.max(min, zoom.value + delta))
  }

  // Style transform: scale + origin di tengah supaya kanvas tetap di tengah layar.
  const zoomStyle = computed(() => ({
    transform: `scale(${zoom.value})`,
    transformOrigin: 'center center',
  }))

  return {
    zoom,
    zoomStyle,
    isZooming,
    min,
    max,
    onTouchStart,
    onTouchMove,
    onTouchEnd,
    resetZoom,
    zoomBy,
  }
}
