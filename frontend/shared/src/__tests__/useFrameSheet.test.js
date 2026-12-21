import { describe, it, expect } from 'vitest'
import { resolveFrameSheet, sheetSlotAspect } from '../composables/useFrameSheet.js'

// Bingkai 4R asli: 1200×1800, dua kolom (strip kembar), 4 foto per strip.
function sheetGeometry() {
  const slots = []
  const columns = [0.0475, 0.5458]
  const rows = [0.025, 0.2333, 0.4417, 0.6517]

  for (const y of rows) {
    for (const x of columns) {
      slots.push({ x, y, w: 0.4033, h: 0.1833, anchor: 'top', focal_point: { x: 0.5, y: 0.5 } })
    }
  }

  return {
    canvas: { layout: 'strip_2x6', width: 600, height: 1800 },
    slots
  }
}

// Bingkai strip tunggal: 600×1800, satu kolom.
function stripGeometry() {
  const slots = []
  const rows = [0.025, 0.2333, 0.4417, 0.6517]

  for (const y of rows) {
    slots.push({ x: 0.0434, y, w: 0.9132, h: 0.1833, anchor: 'top', focal_point: { x: 0.5, y: 0.5 } })
  }

  return { canvas: { layout: 'strip_2x6', width: 600, height: 1800 }, slots }
}

// Bingkai 3 foto: 1200×1800, 3 baris × 2 kolom.
function sheet3Geometry() {
  const slots = []
  const columns = [0.0436, 0.5419]
  const rows = [0.0905, 0.3245, 0.5585]

  for (const y of rows) {
    for (const x of columns) {
      slots.push({ x, y, w: 0.4136, h: 0.2145, anchor: 'top', focal_point: { x: 0.5, y: 0.5 } })
    }
  }

  return { canvas: { layout: 'full_4r', width: 1200, height: 1800 }, slots }
}

describe('resolveFrameSheet', () => {
  it('lembar 2 kolom pada mode twin: keluar seukuran berkas bingkai', () => {
    const sheet = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheetGeometry(), mode: 'twin4r' })

    expect(sheet.width).toBe(1200)
    expect(sheet.height).toBe(1800)
    expect(sheet.columns).toBe(2)
    expect(sheet.slots).toHaveLength(8)
    expect(sheet.copies).toHaveLength(1)
  })

  it('lembar 2 kolom pada mode single: hanya kolom kiri, posisi tetap dalam piksel berkas', () => {
    const sheet = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheetGeometry(), mode: 'single' })

    expect(sheet.width).toBe(600)
    expect(sheet.height).toBe(1800)
    expect(sheet.slots).toHaveLength(4)
    expect(sheet.slots.map(slot => slot.photoIndex)).toEqual([0, 1, 2, 3])
    // Slot kolom kiri: x 0,0475 dan w 0,4033 dari berkas 1200 px → 57 + 484 = 541 < 600.
    expect(sheet.slots[0].x).toBeCloseTo(0.0475 * 1200, 6)
    expect(sheet.slots[0].width).toBeCloseTo(0.4033 * 1200, 6)
    sheet.slots.forEach(slot => {
      expect(slot.x + slot.width).toBeLessThanOrEqual(600.0001)
    })
  })

  it('lembar 2 kolom pada mode twin: foto sama per baris (strip kembar)', () => {
    const sheet = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheetGeometry(), mode: 'twin4r' })

    expect(sheet.slots.map(slot => slot.photoIndex)).toEqual([0, 0, 1, 1, 2, 2, 3, 3])
  })

  it('strip tunggal pada mode single: tetap satu strip', () => {
    const sheet = resolveFrameSheet({ frameWidth: 600, frameHeight: 1800, geometry: stripGeometry(), mode: 'single' })

    expect(sheet.width).toBe(600)
    expect(sheet.height).toBe(1800)
    expect(sheet.slots).toHaveLength(4)
    expect(sheet.slots.map(slot => slot.photoIndex)).toEqual([0, 1, 2, 3])
  })

  it('strip tunggal pada mode twin: diduplikasi ke samping', () => {
    const sheet = resolveFrameSheet({ frameWidth: 600, frameHeight: 1800, geometry: stripGeometry(), mode: 'twin4r' })

    expect(sheet.width).toBe(1200)
    expect(sheet.height).toBe(1800)
    expect(sheet.slots).toHaveLength(8)
    expect(sheet.copies).toHaveLength(2)

    const first = sheet.slots[0]
    const mirrored = sheet.slots[1]
    expect(mirrored.photoIndex).toBe(first.photoIndex)
    expect(mirrored.x).toBeCloseTo(first.x + 600, 6)
  })

  it('rasio slot memakai ukuran berkas, bukan canvas meta', () => {
    const sheet = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheetGeometry(), mode: 'twin4r' })

    // 0.4033 × 1200 px lebar, 0.1833 × 1800 px tinggi → ~1,47 (bukan 0,73 dari canvas 600)
    expect(sheetSlotAspect(sheet)).toBeCloseTo((0.4033 * 1200) / (0.1833 * 1800), 3)
  })

  it('lembar 3 foto (3x2): twin memakai 3 foto, single 3 slot', () => {
    const twin = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheet3Geometry(), mode: 'twin4r' })

    expect(twin.width).toBe(1200)
    expect(twin.slots).toHaveLength(6)
    expect(twin.slots.map(slot => slot.photoIndex)).toEqual([0, 0, 1, 1, 2, 2])

    const single = resolveFrameSheet({ frameWidth: 1200, frameHeight: 1800, geometry: sheet3Geometry(), mode: 'single' })

    expect(single.width).toBe(600)
    expect(single.slots).toHaveLength(3)
    expect(single.slots.map(slot => slot.photoIndex)).toEqual([0, 1, 2])
    single.slots.forEach(slot => {
      expect(slot.x + slot.width).toBeLessThanOrEqual(600.0001)
    })
  })

  it('tanpa geometry tetap mengembalikan ukuran berkas', () => {
    const sheet = resolveFrameSheet({ frameWidth: 900, frameHeight: 1600, geometry: null, mode: 'single' })

    expect(sheet.width).toBe(900)
    expect(sheet.height).toBe(1600)
    expect(sheet.slots).toHaveLength(0)
  })

  it('berkas tanpa ukuran → null', () => {
    expect(resolveFrameSheet({ frameWidth: 0, frameHeight: 0, geometry: sheetGeometry() })).toBeNull()
  })
})
