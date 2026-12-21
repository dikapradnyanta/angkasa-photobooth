/**
 * Gestur mobile: cegah zoom halaman, tapi biarkan pinch-zoom kanvas.
 */
import { onMounted, onUnmounted } from 'vue'

export function useMobileEditorGestures() {
  let lastTouchEnd = 0

  // Browser zoom (iOS gesture*) dan pinch dua jari di luar kanvas diblokir;
  // pinch di kanvas ditangani sendiri lewat useCanvasZoom.
  const isOnCanvas = (target) => Boolean(target?.closest?.('[data-zoom-surface]'))

  const handleTouchStart = (e) => {
    if (e.touches?.length > 1 && !isOnCanvas(e.target)) e.preventDefault()
  }
  const handleTouchMove = (e) => {
    if (e.touches?.length > 1 && !isOnCanvas(e.target)) e.preventDefault()
  }
  const handleTouchEnd = (e) => {
    const now = Date.now()
    if (now - lastTouchEnd <= 300) e.preventDefault()
    lastTouchEnd = now
  }
  const preventGesture = (e) => {
    e.preventDefault()
  }

  onMounted(() => {
    window.addEventListener('touchstart', handleTouchStart, { passive: false })
    window.addEventListener('touchmove', handleTouchMove, { passive: false })
    window.addEventListener('touchend', handleTouchEnd, { passive: false })
    window.addEventListener('gesturestart', preventGesture, { passive: false })
    window.addEventListener('gesturechange', preventGesture, { passive: false })
    window.addEventListener('gestureend', preventGesture, { passive: false })
  })

  onUnmounted(() => {
    window.removeEventListener('touchstart', handleTouchStart)
    window.removeEventListener('touchmove', handleTouchMove)
    window.removeEventListener('touchend', handleTouchEnd)
    window.removeEventListener('gesturestart', preventGesture)
    window.removeEventListener('gesturechange', preventGesture)
    window.removeEventListener('gestureend', preventGesture)
  })
}
