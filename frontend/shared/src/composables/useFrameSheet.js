/**
 * useFrameSheet — satu sumber kebenaran untuk "lembar cetak" beserta posisi foto.
 *
 * Duluan tiap tampilan menghitung sendiri (preview share, unduhan share),
 * hasilnya tidak sinkron: ukuran lembar diambil dari `geometry.canvas` (600×1800)
 * padahal berkas bingkai aslinya 1200×1800, jadi gambar gepeng dan slot foto meleset
 * dari placeholder di desain.
 *
 * Aturan di sini:
 * - Sheet = berkas bingkai itu sendiri (ukuran asli gambar), slot = fraksi dari berkas.
 * - Mode 'twin4r' → dua strip kembar. Mode 'single' → satu strip.
 * - Aset 2 kolom (lembar 4R) → 'single' memakai kolom kiri saja.
 * - Aset 1 kolom (strip 2×6) → 'twin4r' menduplikasi strip ke samping.
 *
 * Semua koordinat sheet = piksel berkas bingkai (1:1, tanpa penskalaan).
 *
 * @module useFrameSheet
 */
import { clamp, geometrySlotList } from './useFrameSlots.js'

function rectFromSlot(slot, sheetWidth, sheetHeight) {
  const w = clamp(slot.w, 0, 1) * sheetWidth
  const h = clamp(slot.h, 0, 1) * sheetHeight
  const x = clamp(slot.x, 0, 1) * sheetWidth
  const y = clamp(slot.y, 0, 1) * sheetHeight

  return {
    x,
    y,
    width: w,
    height: h,
    top: slot.anchor === 'bottom' ? Math.max(0, y - h) : y,
    focus: slot.focal_point || { x: 0.5, y: 0.5 }
  }
}

// Nomor foto per baris: slot pada baris yang sama memakai foto yang sama
// (kolom kiri & kanan = strip kembar).
function rowPhotoIndexes(slots) {
  const indexes = new Map()

  return slots.map(slot => {
    const key = Math.round(slot.y * 10000)
    if (!indexes.has(key)) indexes.set(key, indexes.size)
    return indexes.get(key)
  })
}

/**
 * @param {object} options
 * @param {number} options.frameWidth  lebar berkas bingkai (px asli)
 * @param {number} options.frameHeight tinggi berkas bingkai (px asli)
 * @param {object|null} options.geometry meta bingkai (slots + canvas)
 * @param {'twin4r'|'single'} options.mode
 */
export function resolveFrameSheet({ frameWidth = 0, frameHeight = 0, geometry = null, mode = 'twin4r' } = {}) {
  const frameW = Number(frameWidth)
  const frameH = Number(frameHeight)
  const slots = geometrySlotList(geometry)

  if (!Number.isFinite(frameW) || !Number.isFinite(frameH) || frameW <= 0 || frameH <= 0) {
    return null
  }

  const twin = mode !== 'single'
  const hasRightColumn = slots.some(slot => slot.x >= 0.5)
  const leftSlots = slots.filter(slot => slot.x < 0.5).sort((a, b) => a.y - b.y)

  const sheet = {
    width: frameW,
    height: frameH,
    frameWidth: frameW,
    frameHeight: frameH,
    copies: [],
    slots: [],
    columns: hasRightColumn ? 2 : 1,
    slotAspect: 0
  }

  if (hasRightColumn) {
    // Bingkai 2 kolom: tiap kolom satu strip.
    if (twin) {
      sheet.width = frameW
      sheet.height = frameH
      sheet.copies.push({ x: 0, y: 0, width: frameW, height: frameH, srcX: 0, srcY: 0, srcWidth: frameW, srcHeight: frameH })
      const photoIndexes = rowPhotoIndexes(slots)
      slots.forEach((slot, index) => {
        const rect = rectFromSlot(slot, frameW, frameH)
        sheet.slots.push({ ...rect, photoIndex: photoIndexes[index] })
      })
    } else {
      sheet.width = frameW / 2
      sheet.height = frameH
      sheet.copies.push({ x: 0, y: 0, width: frameW / 2, height: frameH, srcX: 0, srcY: 0, srcWidth: frameW / 2, srcHeight: frameH })
      // Slot kolom kiri tetap dihitung dalam piksel berkas utuh.
      leftSlots.forEach((slot, index) => {
        const rect = rectFromSlot(slot, frameW, frameH)
        sheet.slots.push({ ...rect, photoIndex: index })
      })
    }
  } else if (twin) {
    // Bingkai 1 kolom: duplikasi strip ke samping supaya jadi dua strip kembar.
    sheet.width = frameW * 2
    sheet.height = frameH
    sheet.copies.push({ x: 0, y: 0, width: frameW, height: frameH, srcX: 0, srcY: 0, srcWidth: frameW, srcHeight: frameH })
    sheet.copies.push({ x: frameW, y: 0, width: frameW, height: frameH, srcX: 0, srcY: 0, srcWidth: frameW, srcHeight: frameH })
    slots.forEach((slot, index) => {
      const rect = rectFromSlot(slot, frameW, frameH)
      sheet.slots.push({ ...rect, photoIndex: index })
      sheet.slots.push({ ...rect, x: rect.x + frameW, photoIndex: index })
    })
  } else {
    sheet.width = frameW
    sheet.height = frameH
    sheet.copies.push({ x: 0, y: 0, width: frameW, height: frameH, srcX: 0, srcY: 0, srcWidth: frameW, srcHeight: frameH })
    slots.forEach((slot, index) => {
      const rect = rectFromSlot(slot, frameW, frameH)
      sheet.slots.push({ ...rect, photoIndex: index })
    })
  }

  const first = sheet.slots[0]
  sheet.slotAspect = first && first.height > 0 ? first.width / first.height : sheet.width / sheet.height

  return sheet
}

/**
 * Rasio slot foto di sheet yang sudah resolve — dipakai untuk crop foto ke slot.
 */
export function sheetSlotAspect(sheet, fallback = 1) {
  if (!sheet || !(Number(sheet.slotAspect) > 0)) return fallback
  return sheet.slotAspect
}
