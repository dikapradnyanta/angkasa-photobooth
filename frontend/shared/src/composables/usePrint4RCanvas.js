/**
 * usePrint4RCanvas — logika kanvas cetak 4R (app booth & decoration).
 *
 * Fitur yang hanya dipakai kiosk (single strip, tong sampah, petunjuk gestur)
 * aktif lewat props opsional: singleStrip / stripIndex / embeddedTrash / trashTarget.
 */
import { computed, ref, watch } from 'vue'
import {
  legacyLayoutToCanvas,
  photoFitStyle,
  photoSlotAspect,
  resolveGeometrySlots,
  shapeStyle
} from './useFrameSlots'

// Gaya teks dipisah dua bagian, mengikuti desain Stitch: "kotak" (background,
// padding, border) menempel di container, "teks" (warna, ketebalan, outline)
// menempel di span di dalamnya. Kalau digabung, background ikut memotong
// huruf dan overlay seleksi menutupi teksnya sendiri.
const TEXT_STYLE_KEYS = [
  'color', 'fontFamily', 'fontWeight', 'fontStyle', 'fontVariant', 'letterSpacing',
  'lineHeight', 'textTransform', 'textShadow', 'textDecoration', 'textDecorationColor',
  'fontVariantNumeric'
]

// Overlay terpilih memakai gaya "polos": hanya jarak & radius, tanpa isian
// supaya teks di bawahnya tetap terlihat.
const PLAIN_DROP_KEYS = [
  'backgroundColor', 'backgroundImage', 'backgroundSize', 'backgroundRepeat',
  'backgroundPosition', 'backgroundClip', 'backgroundOrigin', 'boxShadow',
  'clipPath', 'border', 'borderWidth', 'borderStyle', 'borderColor'
]

export function splitTextStyle(style) {
  const box = {}
  const text = {}
  Object.entries(style || {}).forEach(([key, value]) => {
    if (key === 'transform') return
    if (TEXT_STYLE_KEYS.includes(key)) text[key] = value
    else box[key] = value
  })
  return { box, text }
}

export function usePrint4RCanvas(props, emit) {
  const geometry = computed(() => props.frameGeometry)
  const hasGeometrySlots = computed(() => Array.isArray(geometry.value?.slots) && geometry.value.slots.length > 0)
  const frameImageUrl = computed(() => geometry.value?.url || '')
  const canvasLayout = computed(() => legacyLayoutToCanvas(geometry.value?.canvas?.layout ?? props.layout))
  const canvasOrientation = computed(() => geometry.value?.canvas?.orientation ?? 'portrait')
  const duplicate = computed(() => Boolean(geometry.value?.canvas?.duplicate ?? canvasLayout.value === 'strip_2x6'))
  const frameLayer = computed(() => geometry.value?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background')

  const artworkAspect = ref(0)

  function onFrameImageLoad(event) {
    const img = event?.target
    const naturalWidth = Number(img?.naturalWidth)
    const naturalHeight = Number(img?.naturalHeight)
    if (naturalWidth && naturalHeight) {
      artworkAspect.value = naturalWidth / naturalHeight
    }
  }

  const declaredCanvasAspect = computed(() => {
    const cWidth = Number(geometry.value?.canvas?.width)
    const cHeight = Number(geometry.value?.canvas?.height)
    if (cWidth && cHeight) {
      return cWidth / cHeight
    }
    return canvasLayout.value === 'strip_2x6' ? 1 / 3 : 2 / 3
  })

  // Ukur file aslinya: metadata canvas pada asset sering tidak cocok dengan artwork yang diunggah
  // (mis. ditandai strip_2x6 600x1800 tapi gambarnya lembar 4R 2 kolom 2408x3590).
  const isStripArtwork = computed(() => (artworkAspect.value || declaredCanvasAspect.value) < 0.5)

  const effectiveGeometry = computed(() => ({
    ...(geometry.value || {}),
    canvas: {
      layout: canvasLayout.value,
      orientation: canvasOrientation.value,
      duplicate: duplicate.value,
      mirror: Boolean(geometry.value?.canvas?.mirror)
    }
  }))

  const displayHeight = computed(() => {
    if (props.singleStrip) {
      return props.displayWidth * 3
    }
    return canvasOrientation.value === 'landscape'
      ? props.displayWidth / 1.5
      : props.displayWidth * 1.5
  })
  const canvasStyle = computed(() => ({
    width: props.displayWidth + 'px',
    height: displayHeight.value + 'px',
    backgroundColor: props.frameColor
  }))
  const slotRects = computed(() => {
    if (!hasGeometrySlots.value) return []
    if (props.singleStrip) {
      const rawSlots = resolveGeometrySlots(effectiveGeometry.value, props.displayWidth * 2, displayHeight.value)
      const targetStrip = props.stripIndex || 0
      return rawSlots
        .filter(r => r.stripIndex === targetStrip)
        .map(r => ({
          ...r,
          left: r.left - (targetStrip * props.displayWidth)
        }))
    }
    return resolveGeometrySlots(effectiveGeometry.value, props.displayWidth, displayHeight.value)
  })
  const stripIndexes = computed(() => props.singleStrip ? [0] : [0, 1])
  const canvasRoot = ref(null)
  const stickerSize = computed(() => props.displayWidth * 0.14)
  const selectedOverlay = computed(() => props.decorElements.find(el => el.id === props.selectedElementId) || null)
  // Coach-mark gestur hanya muncul sekali, pada stiker pertama yang dipilih,
  // lalu hilang setelah elemen itu digeser (bukan tiap kali stiker diklik).
  const gestureHintElementId = ref('')
  const gestureHintDone = ref(false)
  watch(selectedOverlay, (el) => {
    if (el?.type === 'sticker' && !gestureHintElementId.value) {
      gestureHintElementId.value = el.id
    }
  }, { immediate: true })
  const showGestureHint = computed(() =>
    !gestureHintDone.value
    && selectedOverlay.value?.type === 'sticker'
    && selectedOverlay.value.id === gestureHintElementId.value
  )

  const transform = ref(null)
  const overTrash = ref(false)

  // Tong sampah hanya aktif di kiosk (embedded atau di pojok kartu induk).
  const trashEnabled = computed(() => Boolean(props.embeddedTrash || props.trashTarget))

  // Induk (kiosk) menampilkan tong sampahnya sendiri di pojok kartu.
  watch([transform, overTrash], () => {
    if (!trashEnabled.value) return
    emit('transform-state', { active: Boolean(transform.value), overTrash: overTrash.value })
  })
  const scaleCorners = [
    { key: 'tl', className: '-top-1.5 -left-1.5', cursor: 'cursor-nwse-resize' },
    { key: 'tr', className: '-top-1.5 -right-1.5', cursor: 'cursor-nesw-resize' },
    { key: 'bl', className: '-bottom-1.5 -left-1.5', cursor: 'cursor-nesw-resize' },
    { key: 'br', className: '-bottom-1.5 -right-1.5', cursor: 'cursor-nwse-resize' }
  ]

  // Tong sampah: elemen induk (kiosk) atau sudut kanan bawah kanvas saat elemen digeser.
  function pointerOverTrashRect(clientX, clientY) {
    if (props.trashTarget) {
      const trash = props.trashTarget.getBoundingClientRect()
      const pad = 16
      return clientX >= trash.left - pad && clientX <= trash.right + pad
        && clientY >= trash.top - pad && clientY <= trash.bottom + pad
    }
    const rect = canvasRoot.value?.getBoundingClientRect()
    if (!rect) return false
    return clientX >= rect.right - 88 && clientX <= rect.right && clientY >= rect.bottom - 88 && clientY <= rect.bottom
  }
  const printLayoutLabel = computed(() => {
    if (props.singleStrip) return '2x6 STRIP'
    return canvasLayout.value === 'strip_2x6'
      ? '4R CUT'
      : (canvasOrientation.value === 'landscape' ? '4R LANDSCAPE' : '4R SHEET')
  })

  const isDarkFrame = computed(() => {
    const hex = props.frameColor.replace('#', '')
    if (hex.length === 6) {
      const r = parseInt(hex.substring(0, 2), 16)
      const g = parseInt(hex.substring(2, 4), 16)
      const b = parseInt(hex.substring(4, 6), 16)
      const brightness = (r * 299 + g * 587 + b * 114) / 1000
      return brightness < 128
    }
    return true
  })

  function frameImageLayers(zIndex) {
    if (props.singleStrip) {
      if (isStripArtwork.value) {
        // Frame 1 strip (rasio 1:3) mengisi container single strip langsung tanpa stretch
        return [{
          key: 'single',
          style: {
            zIndex,
            top: 0,
            left: 0,
            width: '100%',
            height: '100%',
            objectFit: 'cover',
            objectPosition: 'left center'
          }
        }]
      }

      // Frame sheet utuh (2 kolom, rasio 2:3) dipotong setengah untuk strip yang dipilih
      return [{
        key: 'split',
        style: {
          zIndex,
          top: 0,
          left: `${-(props.stripIndex || 0) * props.displayWidth}px`,
          width: `${props.displayWidth * 2}px`,
          height: `${displayHeight.value}px`,
          objectFit: 'cover',
          objectPosition: 'left center'
        }
      }]
    }

    // Tampilan lembar utuh (bukan singleStrip)
    if (isStripArtwork.value && duplicate.value) {
      // Frame 1 strip diduplikasi ke strip kiri dan strip kanan
      return [
        {
          key: 'strip-0',
          style: {
            zIndex,
            top: 0,
            left: 0,
            width: '50%',
            height: '100%',
            objectFit: 'cover'
          }
        },
        {
          key: 'strip-1',
          style: {
            zIndex,
            top: 0,
            left: '50%',
            width: '50%',
            height: '100%',
            objectFit: 'cover'
          }
        }
      ]
    }

    // Frame utuh 4R covering seluruh sheet
    return [{
      key: 'full',
      style: {
        zIndex,
        top: 0,
        left: 0,
        width: '100%',
        height: '100%',
        objectFit: 'cover'
      }
    }]
  }

  function onCanvasClick(event) {
    if (props.isPlaceMode) {
      emit('canvas-click', { event })
    }
  }

  function onDecorPointerDown(el, event) {
    if (!props.isInteractive || event.button > 0) return
    emit('select-element', el.id)
    beginTransform('move', el, event)
  }

  function beginTransform(mode, el, event) {
    const rect = canvasRoot.value?.getBoundingClientRect()
    if (!rect || !props.isInteractive) return

    event.currentTarget?.setPointerCapture?.(event.pointerId)
    const cx = rect.left + (Number(el.x) / 100) * rect.width
    const cy = rect.top + (Number(el.y) / 100) * rect.height
    const dx = event.clientX - cx
    const dy = event.clientY - cy

    transform.value = {
      id: el.id,
      mode,
      rect,
      cx,
      cy,
      startScale: Number(el.scale) || 1,
      startRotation: Number(el.rotation) || 0,
      startRadius: Math.hypot(dx, dy) || 1,
      startAngle: Math.atan2(dy, dx) * 180 / Math.PI
    }
    event.preventDefault()
  }

  function onTransformMove(event) {
    const active = transform.value
    if (!active) return
    event.preventDefault()
    active.moved = true

    if (active.mode === 'move') {
      const x = Math.max(5, Math.min(95, ((event.clientX - active.rect.left) / active.rect.width) * 100))
      const y = Math.max(5, Math.min(95, ((event.clientY - active.rect.top) / active.rect.height) * 100))
      overTrash.value = trashEnabled.value && pointerOverTrashRect(event.clientX, event.clientY)
      emit('update-element', { id: active.id, patch: { x, y } })
      return
    }

    if (active.mode === 'resize') {
      const radius = Math.max(1, Math.hypot(event.clientX - active.cx, event.clientY - active.cy))
      const scale = Math.max(0.35, Math.min(3, active.startScale * radius / active.startRadius))
      emit('update-element', { id: active.id, patch: { scale: Math.round(scale * 100) / 100 } })
      return
    }

    const angle = Math.atan2(event.clientY - active.cy, event.clientX - active.cx) * 180 / Math.PI
    const rotation = active.startRotation + angle - active.startAngle
    emit('update-element', { id: active.id, patch: { rotation: Math.round(rotation) % 360 } })
  }

  function endTransform(event) {
    if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
      event.currentTarget.releasePointerCapture(event.pointerId)
    }
    const active = transform.value
    if (active && active.mode === 'move' && trashEnabled.value && overTrash.value) {
      emit('remove-sticker', active.id)
    }
    // Petunjuk gestur selesai setelah elemen pertama benar-benar digeser.
    if (active?.moved) gestureHintDone.value = true
    overTrash.value = false
    transform.value = null
  }

  function decorStyle(el, { plain = false } = {}) {
    const rawZ = Number(el.zIndex) || 0
    // Stiker dan teks wajib berada di layer paling atas mutlak (di atas foreground frame zIndex 20 & text zIndex 30)
    const zIndex = rawZ >= 50 ? rawZ : (50 + rawZ)

    const scale = Number(el.scale) || 1
    // Rotasi preset digabung ke transform posisi; kalauoverride, teks kehilangan
    // translate(-50%, -50%) dan tidak lagi berada di tengah.
    const presetTransform = el.style?.transform ? ' ' + el.style.transform : ''
    const base = {
      left: `${el.x}%`,
      top: `${el.y}%`,
      transform: `translate(-50%, -50%) rotate(${Number(el.rotation) || 0}deg)${presetTransform}`,
      zIndex
    }

    if (el.type === 'sticker') {
      const size = scale * stickerSize.value + 'px'
      return { ...base, width: size, height: size }
    }

    const fontSize = Math.round((Number(el.fontSize) || 12) * scale)
    const { box } = splitTextStyle(el.style)
    const style = {
      ...base,
      fontSize: fontSize + 'px',
      // max-content menyertakan padding dari preset sehingga overlay resize mengikuti teks sebenarnya.
      width: 'max-content'
    }
    Object.entries(box).forEach(([key, value]) => {
      if (plain && PLAIN_DROP_KEYS.includes(key)) return
      style[key] = value
    })
    return style
  }

  // Gaya teks (warna, ketebalan, outline) untuk span di dalam container.
  function decorTextStyle(el) {
    return splitTextStyle(el.style).text
  }

  function slotBoxStyle(rect) {
    return {
      left: rect.left + 'px',
      top: rect.top + 'px',
      width: rect.width + 'px',
      height: rect.height + 'px',
      transform: `rotate(${rect.rotation}deg)`,
      ...shapeStyle(rect.slot)
    }
  }

  function photoImageStyle(slot) {
    const { objectFit, objectPosition } = photoFitStyle(slot, props.frameColor)
    return { objectFit, objectPosition }
  }

  function slotInteractionClass(rect) {
    if (rect.stripIndex > 0) return 'pointer-events-none'
    if (props.isPlaceMode) return 'cursor-crosshair ring-2 ring-secondary/60 touch-none'
    return ''
  }

  return {
    geometry,
    hasGeometrySlots,
    frameImageUrl,
    canvasLayout,
    canvasOrientation,
    duplicate,
    frameLayer,
    artworkAspect,
    onFrameImageLoad,
    declaredCanvasAspect,
    isStripArtwork,
    effectiveGeometry,
    displayHeight,
    canvasStyle,
    slotRects,
    stripIndexes,
    canvasRoot,
    stickerSize,
    selectedOverlay,
    showGestureHint,
    transform,
    overTrash,
    trashEnabled,
    scaleCorners,
    printLayoutLabel,
    isDarkFrame,
    frameImageLayers,
    onCanvasClick,
    onDecorPointerDown,
    beginTransform,
    onTransformMove,
    endTransform,
    decorStyle,
    decorTextStyle,
    slotBoxStyle,
    photoImageStyle,
    slotInteractionClass,
    photoFitStyle,
    photoSlotAspect
  }
}
