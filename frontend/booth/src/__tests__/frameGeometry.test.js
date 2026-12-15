import { describe, it, expect } from 'vitest'
import {
  FRAME_TEMPLATES,
  resolveGeometrySlots,
  normalizePhotoCount
} from '@shared/composables/useFrameSlots'

function geometryFor(count) {
  const template = FRAME_TEMPLATES[count]
  const slots = []
  for (const y of template.rows) {
    for (const x of template.columns) {
      slots.push({
        x, y,
        w: template.width, h: template.height,
        anchor: 'top', rotation: 0, shape: 'rect', fit: 'cover',
        focal_point: { x: 0.5, y: 0.5 }, background: 'transparent'
      })
    }
  }
  return { canvas: template.canvas, slots }
}

describe('geometry template frame cetak', () => {
  it('template 4 pose punya 8 slot (4x2) dengan 2 strip', () => {
    const resolved = resolveGeometrySlots(geometryFor(4), 1204, 1795)
    expect(resolved).toHaveLength(8)
    expect(new Set(resolved.map(s => s.photoIndex)).size).toBe(4)
    expect(new Set(resolved.map(s => s.stripIndex)).size).toBe(2)
  })

  it('template 3 pose punya 6 slot (3x2) dengan 2 strip', () => {
    const resolved = resolveGeometrySlots(geometryFor(3), 1204, 1795)
    expect(resolved).toHaveLength(6)
    expect(new Set(resolved.map(s => s.photoIndex)).size).toBe(3)
    expect(new Set(resolved.map(s => s.stripIndex)).size).toBe(2)
  })

  it('tiap pose muncul identik di kedua strip', () => {
    for (const count of [3, 4]) {
      const resolved = resolveGeometrySlots(geometryFor(count), 1204, 1795)
      for (const photoIndex of new Set(resolved.map(s => s.photoIndex))) {
        const strips = resolved.filter(s => s.photoIndex === photoIndex).map(s => s.stripIndex).sort()
        expect(strips).toEqual([0, 1])
      }
    }
  })

  it('normalizePhotoCount hanya menerima 3 atau 4', () => {
    expect(normalizePhotoCount(3)).toBe(3)
    expect(normalizePhotoCount(4)).toBe(4)
    expect(normalizePhotoCount(9)).toBe(4)
    expect(normalizePhotoCount(0)).toBe(4)
  })

  // Lubang foto artwork frame 4R: kiri x=57..540, kanan x=655..1134 (dari 1200x1800).
  // Foto tidak boleh menutupi pita tengah frame, itu yang bikin jarak kolom hilang.
  it('template 4 pose menyisakan pita tengah frame', () => {
    const template = FRAME_TEMPLATES[4]
    const [left, right] = template.columns
    expect(left + template.width).toBeLessThanOrEqual(0.46)
    expect(right).toBeGreaterThanOrEqual(0.54)
  })
})
