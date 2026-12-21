/**
 * Template teks untuk editor dekorasi (Booth & Decoration PWA).
 *
 * Gaya, warna, jarak, dan kemiringan mengikuti desain Stitch "Booth 09 Editor Kiosk":
 * - "kotak" (background/padding/border) ditempel ke container elemen,
 * - "teks" (warna, ketebalan/outline) ditempel ke span di dalamnya.
 * Warna memakai palet tema (tailwind.config.js); khusus coretan Marker Kilau
 * ikut warna desain karena palet tema tidak punya lime.
 */

// Coretan spidol "Marker Kilau" mengikuti desain (lime). Warna ini bagian dari
// konten teks, bukan token UI; palet tema tidak punya lime.
const KIOSK_MARKER_HIGHLIGHT = `url("data:image/svg+xml,${encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 140 44" preserveAspectRatio="none">'
  + '<path d="M8 14c28-5 92-6 124-2 3 8 1 18-3 22-35 4-94 5-120 1-4-6-4-15-1-21z" fill="#D9F99D"/>'
  + '<path d="M12 37c34-3 82-2 114 0" stroke="#15102F" stroke-width="1.8" stroke-linecap="round" fill="none"/>'
  + '<path d="M126 3l2 4 4 2-4 2-2 4-2-4-4-2 4-2z" fill="#15102F"/>'
  + '</svg>'
)}")`

export const KIOSK_TEXT_PRESETS = [
  {
    id: 'marker',
    name: 'Marker Kilau',
    previewText: 'Besties! ✨',
    style: {
      color: '#15102F',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      letterSpacing: '-0.01em',
      backgroundImage: KIOSK_MARKER_HIGHLIGHT,
      backgroundSize: '100% 100%',
      backgroundRepeat: 'no-repeat',
      padding: '8px 16px'
    }
  },
  {
    id: 'cutout',
    name: 'Blok Cutout',
    previewText: "OPEN '26",
    style: {
      color: '#FFFFFF',
      backgroundColor: '#15102F',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      textTransform: 'uppercase',
      letterSpacing: '0.025em',
      padding: '8px 16px',
      clipPath: 'polygon(3% 8%, 97% 0%, 100% 88%, 82% 96%, 0% 100%, 2% 45%)',
      transform: 'rotate(-2deg)'
    }
  },
  {
    id: '3dpop',
    name: '3D Pop',
    previewText: 'SNAP NOW!',
    style: {
      color: '#15102F',
      backgroundColor: '#8A5A12',
      border: '1px solid #15102F',
      boxShadow: '3px 4px 0 #15102F',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '-0.01em',
      padding: '8px 16px',
      borderRadius: '8px',
      transform: 'rotate(-2deg)'
    }
  },
  {
    id: 'komik',
    name: 'Komik Retro',
    previewText: 'YAY!!',
    style: {
      color: '#FBBF24',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '0.05em',
      textShadow: '2px 2px 0 #15102F, -1px -1px 0 #15102F, 1px -1px 0 #15102F, -1px 1px 0 #15102F, 0 3px 0 #15102F',
      backgroundColor: 'transparent',
      padding: '4px 12px',
      transform: 'rotate(-3deg)'
    }
  },
  {
    id: 'pil',
    name: 'Stiker Pil',
    previewText: 'Core Memory',
    style: {
      color: '#5854A6',
      backgroundColor: '#FBFAFF',
      border: '1px solid rgba(88, 84, 166, 0.4)',
      boxShadow: '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      padding: '4px 16px',
      borderRadius: '9999px'
    }
  },
  {
    id: 'tag',
    name: 'Tag Tanggal',
    previewText: '12.12.26',
    style: {
      color: '#15102F',
      backgroundColor: '#E3DFFF',
      border: '1px solid rgba(88, 84, 166, 0.3)',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      letterSpacing: '0.1em',
      fontVariantNumeric: 'tabular-nums',
      padding: '4px 16px',
      borderRadius: '8px'
    }
  }
]

/**
 * Filter foto (CSS filter). Hanya diterapkan ke foto, bukan frame atau stiker.
 *
 * Nilai harus tetap kompatibel dengan `filter` yang disimpan di decoration_data
 * supaya sesi yang sama dibuka sama persis di booth dan decoration.
 */
export const KIOSK_FILTERS = [
  { name: 'Normal', value: 'none', desc: 'Warna asli kamera' },
  { name: 'Vivid', value: 'contrast(1.12) saturate(1.28)', desc: 'Cerah & kontras tajam' },
  { name: 'Warm', value: 'sepia(0.35) saturate(1.1) brightness(1.04)', desc: 'Nuansa hangat klasik' },
  { name: 'B&W', value: 'grayscale(1) contrast(1.12)', desc: 'Monokrom abadi' },
  { name: 'Retro', value: 'sepia(0.62) saturate(1.35) contrast(1.05) brightness(1.02)', desc: 'Film lama' },
  { name: 'Dreamy', value: 'brightness(1.08) saturate(1.25) contrast(0.92) blur(0.3px)', desc: 'Halus & lembut' },
  { name: 'Moody', value: 'brightness(0.88) contrast(1.28) saturate(0.82)', desc: 'Gelap sinematik' },
  { name: 'Bright', value: 'brightness(1.14) saturate(1.06) contrast(0.96)', desc: 'Lebih terang' },
  { name: 'Cool', value: 'saturate(1.05) hue-rotate(-12deg) brightness(1.02) contrast(1.05)', desc: 'Toner dingin' },
  { name: 'Pink', value: 'sepia(0.22) hue-rotate(-28deg) saturate(1.42) brightness(1.05)', desc: 'Nuansa rose' },
  { name: 'Golden', value: 'sepia(0.48) saturate(1.5) brightness(1.05) contrast(1.02)', desc: 'Emas hangat' },
  { name: 'Faded', value: 'contrast(0.86) saturate(0.82) brightness(1.08)', desc: 'Warna pudar' },
  { name: 'Crisp', value: 'contrast(1.3) saturate(1.12) brightness(1.02)', desc: 'Tajam & detail' },
  { name: 'Soft B&W', value: 'grayscale(1) contrast(0.92) brightness(1.08)', desc: 'Hitam putih lembut' },
  { name: 'Noir', value: 'grayscale(1) contrast(1.45) brightness(0.92)', desc: 'Dramatis pekat' }
]

/** Judul bawah strip (opsional). */
export const KIOSK_CAPTION_PRESETS = [
  { label: 'Tanpa Judul', value: '' },
  { label: 'ANGKASA', value: 'ANGKASA' },
  { label: 'OPEN CAMPUS ’26', value: 'OPEN CAMPUS ’26' },
  { label: 'BESTIES DAY', value: 'BESTIES DAY' }
]

/** Warna teks yang bisa dipilih. */
export const KIOSK_TEXT_COLORS = [
  { name: 'Gelap', value: '#15102f', swatch: 'bg-on-surface' },
  { name: 'Ungu', value: '#5854a6', swatch: 'bg-secondary' },
  { name: 'Putih', value: '#ffffff', swatch: 'bg-surface-container-lowest' }
]
