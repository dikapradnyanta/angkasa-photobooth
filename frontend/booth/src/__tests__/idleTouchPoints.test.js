import { describe, it, expect } from 'vitest'
import {
  GESTURE_SEQUENCE,
  TOUCH_POINTS,
  resolveTouchPoint
} from '../composables/idleTouchPoints.js'

const stageRect = { left: 0, top: 0, width: 1024, height: 692 }
const ctaBtn = { left: 345, top: 611, width: 334, height: 56 }

function el(rect) {
  return { getBoundingClientRect: () => rect }
}

const anchors = { ctaBtn: el(ctaBtn), ctaArrow: el({ left: 352, top: 617, width: 44, height: 44 }) }

describe('titik sentuh layar siaga', () => {
  it('punya 5 titik dengan jenis target yang valid', () => {
    expect(Object.keys(TOUCH_POINTS).sort()).toEqual(['1', '2', '3', '4', '5'])
    expect(Object.values(TOUCH_POINTS).every((wp) => ['stage', 'ctaRow', 'cta'].includes(wp.type))).toBe(true)
  })

  it('urutan gesture satu siklus penuh sesuai desain', () => {
    // 4 → 1 → CTA(5) → 2 → 3 → CTA(5), lalu kembali ke 4.
    expect(GESTURE_SEQUENCE).toEqual([4, 1, 5, 2, 3, 5])
    expect(GESTURE_SEQUENCE.every((n) => TOUCH_POINTS[n])).toBe(true)

    const next = [...GESTURE_SEQUENCE.slice(1), GESTURE_SEQUENCE[0]]
    expect(next).toEqual([1, 5, 2, 3, 5, 4])
  })

  it('titik 1 dan 4 berpasangan di baris atas, lebar stage', () => {
    const p1 = resolveTouchPoint(TOUCH_POINTS[1], stageRect)
    const p4 = resolveTouchPoint(TOUCH_POINTS[4], stageRect)

    expect(parseFloat(p1.left)).toBeCloseTo(1024 * 0.232, 6)
    expect(parseFloat(p4.left)).toBeCloseTo(1024 * 0.766, 6)
    // baris atas: 1 dan 4 sama tinggi
    expect(parseFloat(p1.top)).toBeCloseTo(parseFloat(p4.top), 6)
    expect(parseFloat(p1.top)).toBeCloseTo(692 * 0.254, 6)
  })

  it('titik 2 dan 3 sejajar horizontal dengan tombol CTA', () => {
    const p2 = resolveTouchPoint(TOUCH_POINTS[2], stageRect, anchors)
    const p3 = resolveTouchPoint(TOUCH_POINTS[3], stageRect, anchors)
    const p5 = resolveTouchPoint(TOUCH_POINTS[5], stageRect, anchors)

    // semua satu baris: 2, 5 (panah), 3
    expect(parseFloat(p2.top)).toBeCloseTo(parseFloat(p5.top), 6)
    expect(parseFloat(p3.top)).toBeCloseTo(parseFloat(p5.top), 6)

    // X tetap mengikuti lebar stage
    expect(parseFloat(p2.left)).toBeCloseTo(1024 * 0.232, 6)
    expect(parseFloat(p3.left)).toBeCloseTo(1024 * 0.766, 6)
    expect(parseFloat(p2.left)).toBeLessThan(parseFloat(p3.left))
  })

  it('titik 2 dan 3 ikut naik turun saat tombol bergeser', () => {
    const moved = { ctaBtn: el({ left: 345, top: 500, width: 334, height: 56 }) }
    const p2 = resolveTouchPoint(TOUCH_POINTS[2], stageRect, moved)
    const p3 = resolveTouchPoint(TOUCH_POINTS[3], stageRect, moved)

    expect(parseFloat(p2.top)).toBeCloseTo(528, 6)
    expect(parseFloat(p3.top)).toBeCloseTo(528, 6)
  })

  it('titik cta menempel di tengah panah tombol', () => {
    const pos = resolveTouchPoint(TOUCH_POINTS[5], stageRect, {
      ctaArrow: el({ left: 100, top: 200, width: 44, height: 44 })
    })
    expect(pos).toEqual({ left: '122px', top: '222px' })
  })

  it('mengembalikan null bila acuan belum ter-mount', () => {
    expect(resolveTouchPoint(TOUCH_POINTS[5], stageRect, {})).toBeNull()
    expect(resolveTouchPoint(TOUCH_POINTS[2], stageRect, {})).toBeNull()
    expect(resolveTouchPoint(TOUCH_POINTS[3], stageRect, {})).toBeNull()
  })
})
