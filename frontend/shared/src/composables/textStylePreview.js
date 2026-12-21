/**
 * Helper pratinjau preset teks.
 *
 * Gaya preset dipecah dua: bagian "kotak" (background/padding/border) dan
 * bagian "teks" (warna/kemebalan/outline). Pemisahan ini sama dengan yang
 * dipakai saat merender elemen teks di kanvas (lihat splitTextStyle), supaya
 * kartu pratinjau benar-benar mencerminkan hasil akhir.
 */
import { splitTextStyle } from './usePrint4RCanvas'

/** Gaya untuk container kartu pratinjau (kotak). */
export function previewBoxStyle(style) {
  const { box } = splitTextStyle(style)
  return {
    ...box,
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
  }
}

/** Gaya untuk teks di dalam kartu pratinjau. */
export function previewTextStyle(style) {
  const { text } = splitTextStyle(style)
  return {
    ...text,
    fontSize: '13px',
    lineHeight: '1.2',
    whiteSpace: 'nowrap',
  }
}
