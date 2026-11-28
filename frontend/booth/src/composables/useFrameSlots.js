const clamp = (value, min, max) => Math.min(max, Math.max(min, Number(value) || 0))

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
    columns: [0.0434, 0.5434],
    rows: [0.0265, 0.2354, 0.4443, 0.6532],
    width: 0.4133,
    height: 0.1839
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

// Rasio celah foto 4R dihitung dari template yang sama dengan slot renderer, bukan konstanta terpisah.
export function photoSlotAspect(count = 4) {
  const template = FRAME_TEMPLATES[normalizePhotoCount(count)]
  return (template.width * template.canvas.width) / (template.height * template.canvas.height)
}

export function photoCropRect(sourceWidth, sourceHeight, count = 4) {
  const width = Number(sourceWidth)
  const height = Number(sourceHeight)
  if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) {
    return { x: 0, y: 0, width: 0, height: 0 }
  }

  const target = photoSlotAspect(count)
  const focus = templateSlots(count)[0]?.focal_point || { x: 0.5, y: 0.5 }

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

  const photos = normalizePhotoCount((Array.isArray(geometry?.slots) ? geometry.slots.length : 8) / 2)
  const slots = templateSlots(photos)

  return slots.map((slot, slotIndex) => ({
    slot,
    slotIndex,
    photoIndex: Math.floor(slotIndex / 2),
    stripIndex: slot.x >= 0.5 ? 1 : 0,
    ...resolveSlotRect(slot, containerWidth, containerHeight)
  }))
}

export function migrateDecorationElements(elements = [], count = 4) {
  const slots = templateSlots(count)

  return elements.map((element) => {
    if (!element || typeof element !== 'object') return element
    const { photoIdx, ...rest } = element
    const slot = slots[Number(photoIdx)]
    const normalized = {
      ...rest,
      scale: element.scale == null ? 1 : clamp(element.scale, 0.35, 3),
      rotation: Number(element.rotation) || 0
    }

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
