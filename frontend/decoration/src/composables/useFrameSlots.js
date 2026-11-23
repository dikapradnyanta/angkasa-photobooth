const clamp = (value, min, max) => Math.min(max, Math.max(min, Number(value) || 0))

export const FRAME_CANVAS = {
  strip_2x6: { ratio: 1 / 3, width: 600, height: 1800, label: 'Strip 2x6in (rasio 1:3)', duplicate: true },
  full_4r: { ratio: 2 / 3, width: 1200, height: 1800, label: 'Full 4R (rasio 2:3)', duplicate: false }
}

export const ANCHORS = ['top-left', 'top-center', 'center']
export const SHAPES = ['rect', 'rounded', 'circle', 'oval']
export const FIT_MODES = ['cover', 'contain']
export const BACKGROUNDS = ['transparent', 'white', 'black', 'sample_edge']

export function legacyLayoutToCanvas(layout) {
  return layout === 'sheet' ? 'full_4r' : 'strip_2x6'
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

export function buildSlots(count, canvas = 'strip_2x6', padding = {}) {
  const total = Math.max(1, Math.min(20, Number(count) || 1))
  const columns = canvas === 'full_4r' ? Math.ceil(Math.sqrt(total)) : 1
  const rows = Math.ceil(total / columns)
  const gap = 0.02
  const pad = {
    top: clamp(padding.top ?? 0.06, 0, 0.4),
    right: clamp(padding.right ?? 0.08, 0, 0.4),
    bottom: clamp(padding.bottom ?? 0.1, 0, 0.4),
    left: clamp(padding.left ?? 0.08, 0, 0.4)
  }
  const usableW = Math.max(0.1, 1 - pad.left - pad.right)
  const usableH = Math.max(0.1, 1 - pad.top - pad.bottom)
  const width = (usableW - (columns - 1) * gap) / columns
  const height = (usableH - (rows - 1) * gap) / rows

  return Array.from({ length: total }, (_, index) => ({
    x: Number((pad.left + (index % columns) * (width + gap)).toFixed(4)),
    y: Number((pad.top + Math.floor(index / columns) * (height + gap)).toFixed(4)),
    w: Number(width.toFixed(4)),
    h: Number(height.toFixed(4)),
    anchor: 'top-left',
    rotation: 0,
    shape: 'rect',
    fit: 'cover',
    focal_point: { x: 0.5, y: 0.35 },
    background: 'transparent'
  }))
}

export function resolveSlotRect(slot, width, height, stripIndex = 0, mirror = false) {
  const w = clamp(slot.w, 0, 1) * width
  const h = clamp(slot.h, 0, 1) * height
  const x = clamp(slot.x, 0, 1) * width
  const y = clamp(slot.y, 0, 1) * height

  let left = x
  let top = y

  if (slot.anchor === 'top-center') {
    left = x - w / 2
  } else if (slot.anchor === 'center') {
    left = x - w / 2
    top = y - h / 2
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
  const slots = Array.isArray(geometry?.slots) ? geometry.slots : []
  if (!slots.length || !containerWidth || !containerHeight) return []

  const canvas = geometry?.canvas?.layout || geometry?.layout
  const duplicate = Boolean(geometry?.canvas?.duplicate ?? legacyLayoutToCanvas(canvas) === 'strip_2x6')
  const stripCount = duplicate ? 2 : 1
  const stripWidth = containerWidth / stripCount
  const mirror = Boolean(geometry?.canvas?.mirror)

  return slots.flatMap((slot, slotIndex) => Array.from({ length: stripCount }, (_, stripIndex) => ({
    slot,
    slotIndex,
    stripIndex,
    ...resolveSlotRect(slot, stripWidth, containerHeight, stripIndex, mirror)
  })))
}

export function photoFitStyle(slot, frameColor = 'transparent') {
  const focal = slot?.focal_point || {}
  const background = slot?.background || 'transparent'

  return {
    objectFit: FIT_MODES.includes(slot?.fit) ? slot.fit : 'cover',
    objectPosition: `${clamp(focal.x ?? 0.5, 0, 1) * 100}% ${clamp(focal.y ?? 0.35, 0, 1) * 100}%`,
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
