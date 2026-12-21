/**
 * useMobileEditorDecor — state dekorasi kanvas: foto, elemen, stiker, drag & drop.
 *
 * Semua koordinat elemen disimpan sebagai persen terhadap kanvas (0-100),
 * jadi tampilan responsif di HP maupun kiosk.
 */
import { ref, computed } from 'vue'
import { STICKER_CATEGORIES } from '../stickerAssets'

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
    const x = Number.isFinite(point?.x) ? point.x : 50
    const y = Number.isFinite(point?.y) ? point.y : 50
    const id = 'stk_' + Date.now() + Math.random().toString(36).substr(2, 4)
    decorElements.value.push({
      id,
      type: 'sticker',
      src: sticker.src,
      name: sticker.name,
      x,
      y,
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

  function cancelStickerDrag() {
    stickerDrag.value = null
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
    cancelStickerDrag,
    removeDecorElement,
    clearAllStickers
  }
}
