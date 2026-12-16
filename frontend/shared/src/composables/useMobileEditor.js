/**
 * useMobileEditor — inti editor dekorasi (mobile) yang dipakai app booth & decoration.
 *
 * Bagian yang sama persis antar app diletakkan di sini; hal yang spesifik per app
 * (clientApi, router, pembayaran QRIS, kunci dekorasi) disuntikkan lewat parameter.
 */
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { STICKER_CATEGORIES } from './stickerAssets'
import { TEXT_PRESETS } from './textPresets'
import { migrateDecorationElements } from './useFrameSlots'

// 1. Session verification & Token handling
export function useMobileEditorSession(route) {
  const rawSessionQuery = computed(() => route.query.session || '')
  const exchangedToken = ref('')
  const shareToken = computed(() => exchangedToken.value || route.query.share_token || rawSessionQuery.value || route.query.token || '')
  const hasValidSession = ref(Boolean(shareToken.value || route.query.token))
  const sessionId = ref(route.query.session || 'ANGKASA-SESSION')
  const sessionPackage = computed(() => route.query.package || 'Single Wide Polaroid Frame')
  const frameGeometry = ref(null)
  const frameOptions = ref([])
  const selectedFrameId = ref('')
  const exclusiveStickers = ref([])
  const frameLayout = computed(() => {
    const geometryLayout = frameGeometry.value?.canvas?.layout || frameGeometry.value?.layout
    if (geometryLayout === 'full_4r' || geometryLayout === 'sheet') return 'sheet'
    if (geometryLayout === 'strip_2x6' || geometryLayout === 'single') return 'single'
    return route.query.frameLayout === 'sheet' ? 'sheet' : 'single'
  })
  const sessionExpiresAt = ref(null)

  function handleStartDemo(demoCode) {
    sessionId.value = demoCode
    hasValidSession.value = true
  }

  function handleSessionResolved(resolvedCode) {
    sessionId.value = resolvedCode
    hasValidSession.value = true
  }

  function handleSessionExpired() {
    alert('Waktu sesi dekorasi Anda telah berakhir! Hubungi operator bilik foto.')
  }

  return {
    rawSessionQuery,
    exchangedToken,
    shareToken,
    hasValidSession,
    sessionId,
    sessionPackage,
    frameGeometry,
    frameOptions,
    selectedFrameId,
    exclusiveStickers,
    frameLayout,
    sessionExpiresAt,
    handleStartDemo,
    handleSessionResolved,
    handleSessionExpired
  }
}

// 2. Navigation screens
export function useMobileEditorNav() {
  const screen = ref('welcome') // welcome, editor, preview, payment, success
  const showCropGuide = ref(true)

  // 3. Editor Tabs
  const activeTab = ref('stiker')
  const editorTabs = [
    { key: 'stiker', label: 'Stiker', icon: 'sentiment_very_satisfied' },
    { key: 'teks',   label: 'Teks',   icon: 'title' },
    { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
  ]

  return {
    screen,
    showCropGuide,
    activeTab,
    editorTabs
  }
}

// 4. Photos & decoration state (Ternormalisasi % terhadap kanvas)
export function useMobileEditorDecor(exclusiveStickers, isLocked = null) {
  // Photos (fetched from kiosk session API)
  const photos = ref([])

  const decorElements = ref([])
  const activeStickerCatId = ref('expressions')
  const allStickerCategories = computed(() => [
    ...STICKER_CATEGORIES,
    {
      id: 'exclusive',
      name: 'Stiker Eksklusif',
      icon: 'auto_awesome',
      stickers: exclusiveStickers.value,
    },
  ])
  const currentCategoryObj = computed(() =>
    allStickerCategories.value.find(c => c.id === activeStickerCatId.value) || allStickerCategories.value[0]
  )

  const placedStickersList = computed(() =>
    decorElements.value.filter(el => el.type === 'sticker')
  )

  const selectedTextToPlace = ref(null)
  const selectedElementId = ref('')
  const stickerDrag = ref(null)

  function clearPendingDecoration() {
    selectedTextToPlace.value = null
  }

  const clampPercent = value => Math.max(5, Math.min(95, value))

  function canvasPoint(event) {
    const rect = event.currentTarget.getBoundingClientRect()
    const clientX = event.touches ? event.touches[0].clientX : event.clientX
    const clientY = event.touches ? event.touches[0].clientY : event.clientY

    return {
      x: clampPercent(((clientX - rect.left) / rect.width) * 100),
      y: clampPercent(((clientY - rect.top) / rect.height) * 100)
    }
  }

  function addSticker(sticker, point) {
    const id = 'stk_' + Date.now() + Math.random().toString(36).substr(2, 4)
    decorElements.value.push({
      id,
      type: 'sticker',
      src: sticker.src,
      name: sticker.name,
      ...point,
      scale: 1,
      rotation: 0,
      zIndex: 50 + decorElements.value.length
    })
    selectedElementId.value = id
    clearPendingDecoration()
  }

  function handleCanvasClick({ event }) {
    if (!selectedTextToPlace.value) return

    decorElements.value.push({
      id: 'txt_' + Date.now(),
      type: 'text',
      content: selectedTextToPlace.value.content,
      ...canvasPoint(event),
      rotation: 0,
      fontSize: 13,
      style: { ...selectedTextToPlace.value.style },
      zIndex: 50 + decorElements.value.length
    })
    clearPendingDecoration()
  }

  function handleUpdateElement({ id, patch }) {
    const targetEl = decorElements.value.find(el => el.id === id)
    if (targetEl) Object.assign(targetEl, patch)
  }

  function startStickerDrag(sticker, event) {
    if (isLocked?.value || event.button > 0) return
    stickerDrag.value = {
      sticker,
      x: event.clientX,
      y: event.clientY,
      startX: event.clientX,
      startY: event.clientY,
      moved: false
    }
    event.currentTarget?.setPointerCapture?.(event.pointerId)
    event.preventDefault()
  }

  function moveStickerDrag(event) {
    const drag = stickerDrag.value
    if (!drag) return
    drag.x = event.clientX
    drag.y = event.clientY
    if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 8) drag.moved = true
  }

  function finishStickerDrag(event) {
    const drag = stickerDrag.value
    if (!drag) return
    stickerDrag.value = null
    if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
      event.currentTarget.releasePointerCapture(event.pointerId)
    }

    let point = { x: 50, y: 50 }
    if (drag.moved) {
      const canvas = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-print-canvas]')
      if (!canvas) return
      const rect = canvas.getBoundingClientRect()
      point = {
        x: clampPercent(((event.clientX - rect.left) / rect.width) * 100),
        y: clampPercent(((event.clientY - rect.top) / rect.height) * 100)
      }
    }
    addSticker(drag.sticker, point)
  }

  function removeDecorElement(id) {
    const idx = decorElements.value.findIndex(el => el.id === id)
    if (idx !== -1) decorElements.value.splice(idx, 1)
    if (selectedElementId.value === id) selectedElementId.value = ''
  }

  function clearAllStickers() {
    decorElements.value = decorElements.value.filter(el => el.type !== 'sticker')
    selectedElementId.value = ''
  }

  // 5. Teks & CapCut Presets
  const stripText = ref('')
  const customTextInput = ref('')
  const selectedTextPresetId = ref('bold_outline')

  function addCapCutText() {
    if (!customTextInput.value.trim()) return
    const preset = TEXT_PRESETS.find(p => p.id === selectedTextPresetId.value) || TEXT_PRESETS[0]

    selectedTextToPlace.value = {
      content: customTextInput.value.trim(),
      style: { ...preset.style }
    }
    selectedElementId.value = ''
    customTextInput.value = ''
  }

  // 6. Filters (frame mengikuti preset aktif dari dashboard)
  const selectedFrame = '#f9f9fb'

  const filters = [
    { name: 'Normal', value: 'none' },
    { name: 'Vivid', value: 'saturate(1.8) contrast(1.1)' },
    { name: 'Vintage', value: 'sepia(0.5) contrast(1.1) brightness(0.95)' },
    { name: 'B&W', value: 'grayscale(1) contrast(1.2)' },
    { name: 'Dreamy', value: 'brightness(1.08) saturate(1.3) contrast(0.9)' },
    { name: 'Moody', value: 'brightness(0.85) contrast(1.3) saturate(0.8)' },
  ]
  const selectedFilter = ref('none')

  return {
    photos,
    decorElements,
    activeStickerCatId,
    allStickerCategories,
    currentCategoryObj,
    placedStickersList,
    selectedTextToPlace,
    selectedElementId,
    stickerDrag,
    clearPendingDecoration,
    clampPercent,
    canvasPoint,
    addSticker,
    handleCanvasClick,
    handleUpdateElement,
    startStickerDrag,
    moveStickerDrag,
    finishStickerDrag,
    removeDecorElement,
    clearAllStickers,
    stripText,
    customTextInput,
    selectedTextPresetId,
    addCapCutText,
    selectedFrame,
    filters,
    selectedFilter
  }
}

// 7. Sinkronisasi ke backend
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
  async function persistFrameChoice() {
    if (!shareToken.value || !selectedFrameId.value) return
    try {
      const current = await clientApi.getDecoration(shareToken.value)
      await clientApi.saveDecoration(shareToken.value, {
        ...(current?.data?.decoration_data || {}),
        frame_asset_id: selectedFrameId.value
      })
    } catch (e) {
      console.warn('Could not sync frame choice:', e)
    }
  }

  async function selectFrame(option) {
    selectedFrameId.value = option.asset_id
    frameGeometry.value = option
    await persistFrameChoice()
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
  async function loadSessionData() {
    let loadedClientPhotos = false

    if (shareToken.value) {
      try {
        const sessionRes = await clientApi.getSession(shareToken.value)
        const data = sessionRes?.data || {}
        const options = data.preset_snapshot?.frame_options || []
        if (options.length) {
          frameOptions.value = options
          selectedFrameId.value = data.preset_snapshot?.selected_frame_id || options[0].asset_id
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
      } catch (e) {
        console.warn('Could not fetch client session:', e)
      }

      try {
        const decorRes = await clientApi.getDecoration(shareToken.value)
        const decorationData = decorRes?.data?.decoration_data || {}
        const frameId = decorationData.frame_asset_id
        if (frameId && frameOptions.value.some(option => option.asset_id === frameId)) {
          selectedFrameId.value = frameId
          frameGeometry.value = frameOptions.value.find(option => option.asset_id === frameId)
        }
        const elements = decorationData.decor_elements || []
        decorElements.value = migrateDecorationElements(elements, photos.value.length, frameGeometry.value)
        stripText.value = decorationData.strip_text || ''
      } catch (e) {
        console.warn('Could not fetch decoration:', e)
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
    persistFrameChoice,
    selectFrame,
    saveCurrentDecoration,
    loadSessionData
  }
}

// 8. Anti zoom & mobile gesture prevention
export function useMobileEditorGestures() {
  let lastTouchEnd = 0
  const handleTouchStart = (e) => {
    if (e.touches && e.touches.length > 1) e.preventDefault()
  }
  const handleTouchMove = (e) => {
    if (e.touches && e.touches.length > 1) e.preventDefault()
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
