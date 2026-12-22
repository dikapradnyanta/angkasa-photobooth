export const clamp = (value, min, max) => Math.min(max, Math.max(min, Number(value) || 0))

export const FRAME_CANVAS = {
  strip_2x6: { ratio: 1 / 3, width: 600, height: 1800, label: 'Strip 2x6in (rasio 1:3)' },
  full_4r: { ratio: 2 / 3, width: 1200, height: 1800, label: 'Full 4R (rasio 2:3)' }
}

export const FRAME_TEMPLATES = {
  3: {
    canvas: { width: 1204, height: 1795 },
    columns: [0.0436, 0.5419],
    rows: [0.0905, 0.3245, 0.5585],
    width: 0.4136,
    height: 0.2145
  },
  4: {
    canvas: { width: 1204, height: 1795 },
    columns: [0.0475, 0.5458],
    rows: [0.0250, 0.2333, 0.4417, 0.6517],
    width: 0.4033,
    height: 0.1833
  }
}

export const SESSION_PHOTO_OPTIONS = [3, 4]
export const ANCHORS = ['top', 'bottom']
export const SHAPES = ['rect', 'rounded', 'circle', 'oval']
export const FIT_MODES = ['cover', 'contain']
export const BACKGROUNDS = ['transparent', 'white', 'black', 'sample_edge']

export function normalizePhotoCount(count) {
  return Number(count) === 3 ? 3 : 4
}

export function templateSlots(count = 4) {
  const template = FRAME_TEMPLATES[normalizePhotoCount(count)]
  const slots = []

  for (const y of template.rows) {
    for (const x of template.columns) {
      slots.push({
        x,
        y,
        w: template.width,
        h: template.height,
        anchor: 'top',
        rotation: 0,
        shape: 'rect',
        fit: 'cover',
        focal_point: { x: 0.5, y: 0.5 },
        background: 'transparent'
      })
    }
  }

  return slots
}

export function buildSlots(count = 4) {
  return templateSlots(count)
}

// Slot dari admin memakai anchor 'top-left'; renderer hanya butuh pembeda top/bottom.
export function geometrySlotList(geometry) {
  if (!Array.isArray(geometry?.slots) || geometry.slots.length === 0) return []

  return geometry.slots
    .filter(slot => slot && typeof slot === 'object')
    .map(slot => ({
      ...slot,
      x: Number(slot.x) || 0,
      y: Number(slot.y) || 0,
      w: Number(slot.w) || 0,
      h: Number(slot.h) || 0,
      anchor: slot.anchor === 'bottom' ? 'bottom' : 'top',
      rotation: Number(slot.rotation) || 0,
      shape: slot.shape || 'rect',
      fit: slot.fit || 'cover',
      focal_point: slot.focal_point && typeof slot.focal_point === 'object'
        ? slot.focal_point
        : { x: 0.5, y: 0.5 },
      background: slot.background || 'transparent'
    }))
}

function primaryGeometrySlot(geometry) {
  return geometrySlotList(geometry).find(slot => slot.w > 0 && slot.h > 0) || null
}

// Rasio diambil dari slot yang dirender, bukan konstanta terpisah.
// `artwork` = ukuran berkas bingkai asli (px). Slot adalah fraksi dari berkas itu,
// jadi kalau metadata canvas (mis. 600x1800) tidak sama dengan artwork (mis. 1200x1800),
// rasio slot jadi keliru: hasil jepretan terpotong jauh lebih sempit daripada viewfinder.
export function photoSlotAspect(count = 4, geometry = null, artwork = null) {
  const template = FRAME_TEMPLATES[normalizePhotoCount(count)]
  const slot = primaryGeometrySlot(geometry)
  const artWidth = Number(artwork?.width) > 0 ? Number(artwork.width) : 0
  const artHeight = Number(artwork?.height) > 0 ? Number(artwork.height) : 0

  if (slot) {
    const canvasWidth = artWidth || (Number(geometry?.canvas?.width) > 0 ? Number(geometry.canvas.width) : template.canvas.width)
    const canvasHeight = artHeight || (Number(geometry?.canvas?.height) > 0 ? Number(geometry.canvas.height) : template.canvas.height)
    return (slot.w * canvasWidth) / (slot.h * canvasHeight)
  }

  return (template.width * (artWidth || template.canvas.width)) / (template.height * (artHeight || template.canvas.height))
}

export function photoCropRect(sourceWidth, sourceHeight, count = 4, geometry = null, targetAspect = null) {
  const width = Number(sourceWidth)
  const height = Number(sourceHeight)
  if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) {
    return { x: 0, y: 0, width: 0, height: 0 }
  }

  const target = Number(targetAspect) > 0 ? Number(targetAspect) : photoSlotAspect(count, geometry)
  const focus = primaryGeometrySlot(geometry)?.focal_point
    || templateSlots(count)[0]?.focal_point
    || { x: 0.5, y: 0.5 }

  if (width / height > target) {
    const cropWidth = height * target
    return { x: clamp(focus.x, 0, 1) * (width - cropWidth), y: 0, width: cropWidth, height }
  }

  const cropHeight = width / target
  return { x: 0, y: clamp(focus.y, 0, 1) * (height - cropHeight), width, height: cropHeight }
}

export function legacyLayoutToCanvas(layout) {
  return layout === 'sheet' || layout === 'full_4r' ? 'full_4r' : 'strip_2x6'
}

export function canvasLabel(canvas, orientation = 'portrait') {
  if (canvas === 'full_4r' && orientation === 'landscape') return 'Full 4R landscape (rasio 3:2)'
  return FRAME_CANVAS[canvas]?.label || FRAME_CANVAS.strip_2x6.label
}

export function expectedRatio(canvas, orientation = 'portrait') {
  if (canvas === 'full_4r' && orientation === 'landscape') return 3 / 2
  return FRAME_CANVAS[canvas]?.ratio || FRAME_CANVAS.strip_2x6.ratio
}

export function minimumSize(canvas, orientation = 'portrait') {
  if (canvas === 'full_4r' && orientation === 'landscape') return { width: 1800, height: 1200 }
  const spec = FRAME_CANVAS[canvas] || FRAME_CANVAS.strip_2x6
  return { width: spec.width, height: spec.height }
}

export function resolveSlotRect(slot, width, height, stripIndex = 0, mirror = false) {
  const w = clamp(slot.w, 0, 1) * width
  const h = clamp(slot.h, 0, 1) * height
  const x = clamp(slot.x, 0, 1) * width
  const y = clamp(slot.y, 0, 1) * height

  let left = x
  let top = y

  if (slot.anchor === 'bottom') {
    top = y - h
  }

  left = clamp(left, 0, Math.max(0, width - w))
  top = clamp(top, 0, Math.max(0, height - h))

  if (mirror && stripIndex % 2 === 1) {
    left = width - (left + w)
  }

  return {
    left: left + stripIndex * width,
    top,
    width: w,
    height: h,
    rotation: Number(slot.rotation) || 0
  }
}

export function resolveGeometrySlots(geometry, containerWidth, containerHeight) {
  if (!containerWidth || !containerHeight) return []

  const customSlots = geometrySlotList(geometry)
  const slots = customSlots.length
    ? customSlots
    : templateSlots(normalizePhotoCount((Array.isArray(geometry?.slots) ? geometry.slots.length : 8) / 2))

  return slots.map((slot, slotIndex) => ({
    slot,
    slotIndex,
    photoIndex: Math.floor(slotIndex / 2),
    stripIndex: slot.x >= 0.5 ? 1 : 0,
    ...resolveSlotRect(slot, containerWidth, containerHeight)
  }))
}

export function migrateDecorationElements(elements = [], count = 4, geometry = null) {
  const customSlots = geometrySlotList(geometry)
  const slots = customSlots.length ? customSlots : templateSlots(count)

  return elements.map((element) => {
    if (!element || typeof element !== 'object') return element
    const { photoIdx, ...rest } = element
    // Penanda coords='abs' mencegah koordinat absolut dikonversi ulang tiap kali data dimuat.
    const normalized = {
      ...rest,
      coords: 'abs',
      scale: element.scale == null ? 1 : clamp(element.scale, 0.35, 3),
      rotation: Number(element.rotation) || 0
    }
    if (!Number.isFinite(Number(normalized.x))) normalized.x = 50
    if (!Number.isFinite(Number(normalized.y))) normalized.y = 50

    if (element.coords === 'abs') return normalized

    const slot = slots[Number(photoIdx)]
    if (!slot) return normalized

    return {
      ...normalized,
      x: clamp((slot.x + (Number(element.x) || 0) / 100 * slot.w) * 100, 0, 100),
      y: clamp((slot.y + (Number(element.y) || 0) / 100 * slot.h) * 100, 0, 100)
    }
  })
}

export function photoFitStyle(slot, frameColor = 'transparent') {
  const background = slot?.background || 'transparent'
  // Slot 4R selalu di-crop (cover) agar foto kamera menutupi celah frame, bukan menyisakan background.
  const focusX = clamp(slot?.focal_point?.x ?? 0.5, 0, 1)
  const focusY = clamp(slot?.focal_point?.y ?? 0.5, 0, 1)

  return {
    objectFit: 'cover',
    objectPosition: `${focusX * 100}% ${focusY * 100}%`,
    backgroundColor: background === 'white'
      ? '#ffffff'
      : background === 'black'
        ? '#000000'
        : background === 'sample_edge'
          ? (frameColor || 'transparent')
          : 'transparent'
  }
}

export function shapeStyle(slot) {
  if (slot?.shape === 'circle' || slot?.shape === 'oval') return { borderRadius: '50%' }
  if (slot?.shape === 'rounded') return { borderRadius: '12px' }
  return { borderRadius: '0' }
}
