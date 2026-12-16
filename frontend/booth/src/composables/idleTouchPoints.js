// Titik sentuh/gesture untuk layar siaga kiosk, ditandai pada desain Stitch.
// Titik 1 dan 4 berpasangan di baris atas (kiri-atas & kanan-atas).
// Titik 2 dan 3 berpasangan di baris bawah, sejajar horizontal dengan tombol CTA:
// koordinat X tetap mengikuti lebar stage, koordinat Y diambil dari tombol CTA.
// Titik 5 menempel pada panah di dalam tombol CTA.
// type 'stage' -> posisi relatif terhadap area stage (persentase)
// type 'ctaRow' -> X dari stage, Y sejajar dengan tombol CTA
// type 'cta'   -> panah di dalam tombol CTA

export const TOUCH_POINTS = {
  1: { type: 'stage', xPct: 0.232, yPct: 0.254 },
  2: { type: 'ctaRow', xPct: 0.232 },
  3: { type: 'ctaRow', xPct: 0.766 },
  4: { type: 'stage', xPct: 0.766, yPct: 0.254 },
  5: { type: 'cta' }
}

// Urutan gesture satu siklus penuh: 4 → 1 → CTA → 2 → 3 → CTA, lalu kembali ke 4.
export const GESTURE_SEQUENCE = [4, 1, 5, 2, 3, 5]

/**
 * Menghitung posisi kursor gesture (px, relatif terhadap stage) untuk satu titik sentuh.
 *
 * Posisi tiap langkah dihitung SEBELUM efek sweep tombol dijalankan, sehingga
 * titik CTA selalu memakai posisi panah saat tombol masih diam.
 *
 * @param {object} wp titik sentuh dari TOUCH_POINTS
 * @param {DOMRect} stageRect ukuran area stage
 * @param {{ctaArrow?: HTMLElement|null, ctaBtn?: HTMLElement|null}} anchorEls elemen acuan
 * @returns {{left: string, top: string}|null} null bila acuan belum ter-mount
 */
export function resolveTouchPoint(wp, stageRect, anchorEls = {}) {
  if (wp.type === 'cta') {
    const arrow = anchorEls.ctaArrow
    if (!arrow) return null
    const r = arrow.getBoundingClientRect()
    return {
      left: `${r.left - stageRect.left + r.width / 2}px`,
      top: `${r.top - stageRect.top + r.height / 2}px`
    }
  }

  if (wp.type === 'ctaRow') {
    // Baris titik 2 & 3: X dari stage, Y sejajar dengan tengah tombol CTA.
    const btn = anchorEls.ctaBtn
    if (!btn) return null
    const r = btn.getBoundingClientRect()
    return {
      left: `${stageRect.width * wp.xPct}px`,
      top: `${r.top - stageRect.top + r.height / 2}px`
    }
  }

  return {
    left: `${stageRect.width * wp.xPct}px`,
    top: `${stageRect.height * wp.yPct}px`
  }
}
