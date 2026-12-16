/**
 * Gaya teks template untuk Canvas Editor.
 *
 * Sumber kebenaran: Stitch "Angkasa Digital Design System" → Deco 04 Canvas Editor,
 * panel Teks. Enam gaya (marker / cutout / 3dpop / komik / pil / tag) plus tiga
 * warna teks yang bisa dipilih user.
 *
 * `style` dipakai langsung sebagai inline style pada elemen teks di kanvas, jadi
 * isi objek harus berupa CSS inline yang valid (bukan class Tailwind).
 */

export const TEXT_STYLES = [
  {
    id: 'marker',
    name: 'Marker Kilau',
    label: 'MARKER',
    defaultText: 'Besties! ✨',
    defaultColor: '#15102F',
    preview: {
      background: '#D9F99D',
      color: '#15102F',
      fontWeight: '900',
      transform: 'rotate(-2deg)'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      fontSize: '13px',
      letterSpacing: '-0.02em',
      color: '#15102F',
      backgroundColor: '#D9F99D',
      padding: '3px 10px',
      borderRadius: '10px',
      transform: 'rotate(-2deg)',
      boxShadow: '0 2px 0 rgba(21,16,47,0.85)'
    }
  },
  {
    id: 'cutout',
    name: 'Blok Cutout',
    label: 'CUTOUT',
    defaultText: "OPEN '26",
    defaultColor: '#FFFFFF',
    preview: {
      background: '#15102F',
      color: '#FFFFFF',
      fontWeight: '900',
      textTransform: 'uppercase',
      transform: 'rotate(-2deg)'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      fontSize: '13px',
      letterSpacing: '0.06em',
      textTransform: 'uppercase',
      color: '#FFFFFF',
      backgroundColor: '#15102F',
      padding: '3px 10px',
      borderRadius: '4px',
      transform: 'rotate(-2deg)'
    }
  },
  {
    id: '3dpop',
    name: '3D Pop',
    label: 'POP',
    defaultText: 'SNAP NOW!',
    defaultColor: '#15102F',
    preview: {
      background: '#8a5a12',
      color: '#15102F',
      fontWeight: '900',
      textTransform: 'uppercase',
      transform: 'rotate(-2deg)'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      fontSize: '13px',
      letterSpacing: '-0.01em',
      textTransform: 'uppercase',
      color: '#15102F',
      backgroundColor: '#FBBF24',
      border: '1px solid #15102F',
      padding: '3px 9px',
      borderRadius: '4px',
      transform: 'rotate(-2deg)'
    }
  },
  {
    id: 'komik',
    name: 'Komik Retro',
    label: 'KOMIK',
    defaultText: 'YAY!!',
    defaultColor: '#FBBF24',
    preview: {
      background: 'transparent',
      color: '#FBBF24',
      fontWeight: '900',
      textTransform: 'uppercase',
      transform: 'rotate(-3deg)'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      fontSize: '15px',
      letterSpacing: '0.08em',
      textTransform: 'uppercase',
      color: '#FBBF24',
      backgroundColor: 'transparent',
      padding: '2px 4px',
      borderRadius: '0px',
      WebkitTextStroke: '1.5px #15102F',
      transform: 'rotate(-3deg)'
    }
  },
  {
    id: 'pil',
    name: 'Stiker Pil',
    label: 'PIL',
    defaultText: 'Core Memory',
    defaultColor: '#5854A6',
    preview: {
      background: '#fbfaff',
      color: '#5854A6',
      fontWeight: '700',
      borderRadius: '9999px'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      fontSize: '12px',
      color: '#5854A6',
      backgroundColor: '#fbfaff',
      border: '1px solid rgba(88,84,166,0.4)',
      padding: '3px 12px',
      borderRadius: '9999px',
      boxShadow: '0 1px 2px rgba(21,16,47,0.06)'
    }
  },
  {
    id: 'tag',
    name: 'Tag Tanggal',
    label: 'TAG',
    defaultText: '12.12.26',
    defaultColor: '#15102F',
    preview: {
      background: '#e3dfff',
      color: '#15102F',
      fontWeight: '700',
      borderRadius: '4px'
    },
    style: {
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      fontSize: '12px',
      letterSpacing: '0.12em',
      color: '#15102F',
      backgroundColor: '#e3dfff',
      border: '1px solid rgba(88,84,166,0.3)',
      padding: '3px 10px',
      borderRadius: '4px'
    }
  }
]

export const TEXT_COLORS = [
  { id: 'ink', value: '#15102F', label: 'Warna Teks Gelap' },
  { id: 'accent', value: '#5854A6', label: 'Warna Teks Ungu' },
  { id: 'white', value: '#FFFFFF', label: 'Warna Teks Putih' }
]

/** Preset caption di bawah strip (kiri = "Tanpa Judul" = kosong). */
export const CAPTION_PRESETS = [
  { id: 'none', label: 'Tanpa Judul', value: '' },
  { id: 'angkasa', label: 'ANGKASA', value: 'ANGKASA' },
  { id: 'open_campus', label: "OPEN CAMPUS '26", value: "OPEN CAMPUS '26" },
  { id: 'besties', label: 'BESTIES DAY', value: 'BESTIES DAY' }
]

export function findTextStyle(id) {
  return TEXT_STYLES.find((style) => style.id === id) || TEXT_STYLES[0]
}

/** Gabungkan gaya template dengan warna pilihan user. */
export function buildTextStyle(styleId, color) {
  const base = findTextStyle(styleId)
  return { ...base.style, ...(color ? { color } : {}) }
}
