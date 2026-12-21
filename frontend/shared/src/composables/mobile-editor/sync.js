/**
 * useMobileEditorSync — baca & tulis dekorasi ke backend.
 */
import { ref } from 'vue'
import { migrateDecorationElements } from '../useFrameSlots'

export function useMobileEditorSync({
  clientApi,
  shareToken,
  selectedFrameId,
  frameGeometry,
  frameOptions,
  sessionId,
  sessionExpiresAt,
  exclusiveStickers,
  photos,
  decorElements,
  stripText,
  selectedFilter,
  isLocked = null
}) {
  async function selectFrame(assetId) {
    // Frame hanya berubah di state lokal; disimpan backend saat "Simpan"/"Selesai".
    // Dulu setiap ketukan frame memanggil GET+PATCH, yang lambat dan bisa
    // saling balikin (race) kalau diketuk cepat.
    selectedFrameId.value = assetId
    const option = frameOptions.value.find(item => item.asset_id === assetId)
    if (option) frameGeometry.value = option
  }

  async function saveCurrentDecoration() {
    if (!shareToken.value) throw new Error('Sesi tidak ditemukan.')
    await clientApi.saveDecoration(shareToken.value, {
      decor_elements: decorElements.value,
      strip_text: stripText.value,
      filter: selectedFilter.value,
      frame_asset_id: selectedFrameId.value || undefined
    })
  }

  // Muat data sesi + dekorasi tersimpan dari backend
  const isLoading = ref(false)

  async function loadSessionData() {
    isLoading.value = true
    try {
      await loadSessionDataInner()
    } finally {
      isLoading.value = false
    }
  }

  async function loadSessionDataInner() {
    let loadedClientPhotos = false

    if (shareToken.value) {
      // Sesi & dekorasi diambil paralel: dulu berurutan (2x latensi).
      const [sessionResult, decorResult] = await Promise.allSettled([
        clientApi.getSession(shareToken.value),
        clientApi.getDecoration(shareToken.value),
      ])

      if (sessionResult.status === 'fulfilled') {
        const data = sessionResult.value?.data || {}
        const options = data.preset_snapshot?.frame_options || []
        if (options.length) {
          frameOptions.value = options
          // Frame bawaan preset: pakai yang tersimpan di preset, kalau tidak ada
          // pakai frame pertama yang tersedia.
          const presetFrameId = data.preset_snapshot?.selected_frame_id
            || data.preset_snapshot?.frame_geometry?.asset_id
          selectedFrameId.value = presetFrameId || options[0].asset_id
          frameGeometry.value = options.find(option => option.asset_id === selectedFrameId.value) || options[0]
        } else if (data.preset_snapshot?.frame_geometry) {
          frameGeometry.value = data.preset_snapshot.frame_geometry
          selectedFrameId.value = frameGeometry.value.asset_id || ''
        }
        exclusiveStickers.value = (data.preset_snapshot?.stickers || []).map((sticker) => ({
          id: sticker.id,
          name: sticker.name,
          src: sticker.src,
        }))
        const clientPhotos = (data.photos || [])
          .map((photo) => typeof photo === 'string' ? photo : (photo.url || photo.thumbnail_url || ''))
          .filter(Boolean)
        if (clientPhotos.length) {
          photos.value = clientPhotos
          loadedClientPhotos = true
        }
        if (data.share_link_expires_at || data.expires_at) {
          sessionExpiresAt.value = data.share_link_expires_at || data.expires_at
        }
        if (data.decoration_locked && isLocked) isLocked.value = true
      } else {
        console.warn('Could not fetch client session:', sessionResult.reason)
      }

      if (decorResult.status === 'fulfilled') {
        const decorationData = decorResult.value?.data?.decoration_data || {}
        const frameId = decorationData.frame_asset_id
        if (frameId && frameOptions.value.some(option => option.asset_id === frameId)) {
          selectedFrameId.value = frameId
          frameGeometry.value = frameOptions.value.find(option => option.asset_id === frameId)
        }
        const elements = decorationData.decor_elements || []
        decorElements.value = migrateDecorationElements(elements, photos.value.length, frameGeometry.value)
        stripText.value = decorationData.strip_text || ''
        if (decorationData.filter) selectedFilter.value = decorationData.filter
      } else {
        console.warn('Could not fetch decoration:', decorResult.reason)
      }
    }

    if (sessionId.value && !loadedClientPhotos) {
      try {
        const res = await fetch(`/api/session/${sessionId.value}`)
        if (res.ok) {
          const data = await res.json()
          if (data.photos && data.photos.length > 0) {
            photos.value = data.photos
          }
          if (data.expires_at) {
            sessionExpiresAt.value = data.expires_at
          }
        }
      } catch (e) {
        console.warn('Could not fetch session photos from API:', e)
      }
    }
  }

  return {
    selectFrame,
    saveCurrentDecoration,
    loadSessionData,
    isLoading
  }
}
