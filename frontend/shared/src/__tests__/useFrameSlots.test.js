import { describe, it, expect } from 'vitest'
import {
  FRAME_TEMPLATES,
  migrateDecorationElements,
  photoCropRect,
  photoFitStyle,
  photoSlotAspect,
  resolveGeometrySlots
} from '../composables/useFrameSlots.js'

function customGeometry() {
  return {
    canvas: { layout: 'full_4r', width: 1200, height: 1800 },
    slots: [
      {
        x: 0.1,
        y: 0.2,
        w: 0.5,
        h: 0.25,
        anchor: 'top-left',
        rotation: 15,
        shape: 'circle',
        fit: 'contain',
        focal_point: { x: 0.25, y: 0.75 },
        background: 'white'
      },
      { x: 0.6, y: 0.5, w: 0.3, h: 0.2, anchor: 'top' }
    ]
  }
}

describe('photoSlotAspect', () => {
  it('4 pose memakai rasio template 4R', () => {
    expect(photoSlotAspect(4)).toBeCloseTo(1.4758, 4)
    const template = FRAME_TEMPLATES[4]
    expect(photoSlotAspect(4)).toBeCloseTo(
      (template.width * template.canvas.width) / (template.height * template.canvas.height),
      6
    )
  })

  it('3 pose memakai rasio template', () => {
    expect(photoSlotAspect(3)).toBeCloseTo(1.2938, 3)
    const template = FRAME_TEMPLATES[3]
    expect(photoSlotAspect(3)).toBeCloseTo(
      (template.width * template.canvas.width) / (template.height * template.canvas.height),
      6
    )
  })

  it('mengikuti slot custom dari geometry admin', () => {
    expect(photoSlotAspect(4, customGeometry())).toBeCloseTo(1.3333, 4)
  })

  it('fallback ke template bila semua slot geometry tidak valid', () => {
    const geometry = { canvas: { width: 1200, height: 1800 }, slots: [{ x: 0, y: 0, w: 0, h: 0 }] }
    expect(photoSlotAspect(4, geometry)).toBeCloseTo(1.4758, 4)
  })

  it('memakai ukuran artwork asli saat metadata canvas tidak cocok', () => {
    // Canvas metadata bilang 600x1800, tapi berkas bingkai aslinya 1200x1800.
    const geometry = {
      canvas: { width: 600, height: 1800 },
      slots: [{ x: 0.0475, y: 0.025, w: 0.4033, h: 0.1833 }]
    }
    expect(photoSlotAspect(4, geometry)).toBeCloseTo(0.7334, 4)
    expect(photoSlotAspect(4, geometry, { width: 1200, height: 1800 })).toBeCloseTo(1.4668, 4)
  })
})

describe('photoCropRect', () => {
  it.each([
    [1920, 1080],
    [1600, 1200],
    [1000, 1000],
    [1080, 1920]
  ])('sumber %i x %i: crop tidak keluar bounds dan rasinya 4R', (sourceW, sourceH) => {
    const crop = photoCropRect(sourceW, sourceH, 4)

    expect(crop.x).toBeGreaterThanOrEqual(0)
    expect(crop.y).toBeGreaterThanOrEqual(0)
    expect(crop.width).toBeLessThanOrEqual(sourceW)
    expect(crop.height).toBeLessThanOrEqual(sourceH)
    expect(crop.x + crop.width).toBeLessThanOrEqual(sourceW)
    expect(crop.y + crop.height).toBeLessThanOrEqual(sourceH)
    expect(crop.width / crop.height).toBeCloseTo(1.4758, 2)
  })

  it('center-crop simetris untuk focus default 0.5', () => {
    const horizontal = photoCropRect(1920, 1080, 4)
    expect(horizontal.x).toBeCloseTo((1920 - horizontal.width) / 2, 2)
    expect(horizontal.y).toBeCloseTo((1080 - horizontal.height) / 2, 2)

    const vertical = photoCropRect(1080, 1920, 4)
    expect(vertical.x).toBeCloseTo((1080 - vertical.width) / 2, 2)
    expect(vertical.y).toBeCloseTo((1920 - vertical.height) / 2, 2)
  })

  it('memakai rasio dan focal point slot geometry custom', () => {
    const crop = photoCropRect(1920, 1080, 4, customGeometry())

    expect(crop.x).toBeGreaterThanOrEqual(0)
    expect(crop.x + crop.width).toBeLessThanOrEqual(1920)
    expect(crop.width / crop.height).toBeCloseTo(1.3333, 2)
    expect(crop.x).toBeCloseTo(0.25 * (1920 - crop.width), 2)
  })
})

describe('migrateDecorationElements', () => {
  const legacyData = [
    { photoIdx: 0, x: 10, y: 20, scale: 2, rotation: 45 },
    { photoIdx: 1, x: 5, y: 15, scale: 1, rotation: 0 },
    { photoIdx: 2, x: 0, y: 0 },
    { photoIdx: 3, x: 25, y: 30, scale: 3, rotation: 90 }
  ]

  const normalizedData = [
    { photoIdx: 0, x: 50, y: 60, scale: 2, rotation: 45, coords: 'abs' },
    { photoIdx: 1, x: 30, y: 40, scale: 1, rotation: 0, coords: 'abs' }
  ]

  it('idempoten pada data legacy tanpa penanda coords', () => {
    const run1 = migrateDecorationElements(legacyData, 4)
    const run2 = migrateDecorationElements(run1, 4)
    expect(run2).toEqual(run1)
  })

  it('idempoten pada data yang sudah bertanda coords abs', () => {
    const run1 = migrateDecorationElements(normalizedData, 4)
    const run2 = migrateDecorationElements(run1, 4)
    expect(run2).toEqual(run1)
  })

  it('scale default 1 saat tidak ada', () => {
    const result = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20 }], 4)
    expect(result[0].scale).toBe(1)
  })

  it('scale dibatasi maksimal 3', () => {
    const result = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20, scale: 5 }], 4)
    expect(result[0].scale).toBe(3)
  })

  it('scale dibatasi minimal 0.35', () => {
    const result = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20, scale: 0.1 }], 4)
    expect(result[0].scale).toBe(0.35)
  })

  it('rotation default 0 saat tidak ada', () => {
    const result = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20 }], 4)
    expect(result[0].rotation).toBe(0)
  })

  it('hasil konversi selalu bertanda coords abs', () => {
    const result = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20, scale: 2, rotation: 45 }], 4)
    expect(result[0].coords).toBe('abs')
    expect(result[0].scale).toBe(2)
    expect(result[0].rotation).toBe(45)
  })

  it('koordinat hilang jatuh ke tengah kanvas', () => {
    const result = migrateDecorationElements([
      { id: 'a', type: 'sticker', src: 'x.svg' },
      { id: 'b', type: 'sticker', src: 'y.svg', coords: 'abs' }
    ], 4)
    expect(result[0]).toMatchObject({ x: 50, y: 50 })
    expect(result[1]).toMatchObject({ x: 50, y: 50 })
  })

  it('memakai slot geometry custom dan tetap idempoten', () => {
    const geometry = customGeometry()
    const run1 = migrateDecorationElements([{ photoIdx: 0, x: 10, y: 20, scale: 5 }], 4, geometry)

    expect(run1[0]).toMatchObject({ coords: 'abs', scale: 3, rotation: 0 })
    expect(run1[0].x).toBeCloseTo(15, 6)
    expect(run1[0].y).toBeCloseTo(25, 6)
    expect(migrateDecorationElements(run1, 4, geometry)).toEqual(run1)
  })
})

describe('photoFitStyle', () => {
  it('objectFit selalu cover', () => {
    expect(photoFitStyle({ focal_point: { x: 0.5, y: 0.5 }, background: 'transparent' }).objectFit).toBe('cover')
    expect(photoFitStyle({ focal_point: { x: 0.2, y: 0.8 }, background: 'white', fit: 'contain' }).objectFit).toBe('cover')
  })
})

describe('resolveGeometrySlots', () => {
  it('memakai posisi, ukuran, dan atribut slot custom', () => {
    const rects = resolveGeometrySlots(customGeometry(), 200, 300)

    expect(rects).toHaveLength(2)
    expect(rects[0]).toMatchObject({
      left: 20,
      top: 60,
      width: 100,
      height: 75,
      rotation: 15,
      stripIndex: 0,
      photoIndex: 0
    })
    expect(rects[1]).toMatchObject({
      left: 120,
      top: 150,
      width: 60,
      height: 60,
      stripIndex: 1,
      photoIndex: 0
    })
    expect(rects[0].slot).toMatchObject({
      anchor: 'top',
      shape: 'circle',
      fit: 'contain',
      background: 'white',
      focal_point: { x: 0.25, y: 0.75 }
    })
  })

  it('fallback ke slot template bila geometry tidak punya slot', () => {
    const rects = resolveGeometrySlots({ slots: [] }, 200, 300)

    expect(rects).toHaveLength(8)
    expect(rects[0].left).toBeCloseTo(FRAME_TEMPLATES[4].columns[0] * 200, 6)
    expect(rects[0].width).toBeCloseTo(FRAME_TEMPLATES[4].width * 200, 6)
  })
})

