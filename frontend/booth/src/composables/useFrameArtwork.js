import { ref, watch } from 'vue'

/**
 * Ukuran berkas bingkai asli (artwork) untuk satu URL frame.
 *
 * Slot foto pada frame adalah fraksi dari berkas itu, jadi rasio slot harus
 * dihitung dari artwork asli. Metadata canvas yang tersimpan (mis. 600x1800)
 * belum tentu sama dengan artwork-nya (mis. 1200x1800) — kalau tidak dihitung
 * dari artwork, viewfinder dan hasil jepretan jadi berbeda rasio sehingga
 * foto terpotong diam-diam saat masuk ke slot.
 *
 * @param {import('vue').Ref<string>|(() => string)} urlGetter URL frame aktif
 */
export function useFrameArtwork(urlGetter) {
  const artworkSize = ref({ width: 0, height: 0 })
  let token = 0

  watch(urlGetter, (url) => {
    const current = ++token
    artworkSize.value = { width: 0, height: 0 }
    if (!url || typeof Image === 'undefined') return

    const img = new Image()
    img.onload = () => {
      if (current !== token) return
      artworkSize.value = { width: img.naturalWidth, height: img.naturalHeight }
    }
    img.src = url
  }, { immediate: true })

  return { artworkSize }
}
