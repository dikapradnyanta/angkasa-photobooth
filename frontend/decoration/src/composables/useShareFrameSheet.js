/**
 * useShareFrameSheet — memuat ukuran asli berkas bingkai lalu menghitung
 * lembar cetak (slot foto) dari `resolveFrameSheet`.
 *
 * Dipakai halaman share: preview dan unduhan harus memakai lembar yang sama.
 */
import { computed, ref, watch } from 'vue'
import { resolveFrameSheet } from '@shared/composables/useFrameSheet'

export function useShareFrameSheet(geometry, mode) {
  const frameSize = ref(null)

  const frameUrl = computed(() => geometry?.value?.url || '')

  watch(frameUrl, (url) => {
    frameSize.value = null
    if (!url) return

    const img = new Image()
    img.onload = () => {
      frameSize.value = { width: img.naturalWidth, height: img.naturalHeight }
    }
    img.src = url
  }, { immediate: true })

  const sheet = computed(() => {
    if (!frameSize.value) return null
    return resolveFrameSheet({
      frameWidth: frameSize.value.width,
      frameHeight: frameSize.value.height,
      geometry: geometry?.value || null,
      mode: mode?.value || 'twin4r'
    })
  })

  return { frameSize, sheet }
}
