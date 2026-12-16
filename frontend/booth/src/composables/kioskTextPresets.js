/**
 * Template teks untuk editor kiosk (Booth 09).
 * Gaya, warna, jarak, dan kemiringan mengikuti desain Stitch "Booth 09 Editor Kiosk":
 * - "kotak" (background/padding/border) ditempel ke container elemen,
 * - "teks" (warna/ketebalan/outline) ditempel ke span di dalamnya.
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
