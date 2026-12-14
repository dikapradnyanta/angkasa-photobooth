/**
 * Template teks untuk editor kiosk (Booth 09).
 * Gaya & nama mengikuti desain: Marker Kilau, Blok Cutout, 3D Pop, Komik Retro, Stiker Pil, Tag Tanggal.
 * Warna diambil dari palet tema (sama dengan tailwind.config.js), bukan hex baru.
 */
export const KIOSK_TEXT_PRESETS = [
  {
    id: 'marker',
    name: 'Marker Kilau',
    previewText: 'Besties! ✨',
    style: {
      color: '#15102f',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      letterSpacing: '-0.02em',
      // Highlight spidol di belakang teks (warna secondary-fixed dari palet tema).
      background: 'linear-gradient(180deg, transparent 48%, #e3dfff 48%, #e3dfff 92%, transparent 92%)',
      padding: '2px 6px',
      borderRadius: '6px'
    }
  },
  {
    id: 'cutout',
    name: 'Blok Cutout',
    previewText: "OPEN '26",
    style: {
      color: '#fbfaff',
      backgroundColor: '#15102f',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      textTransform: 'uppercase',
      letterSpacing: '0.06em',
      padding: '3px 10px',
      borderRadius: '2px',
      transform: 'rotate(-2deg)',
      clipPath: 'polygon(3% 8%, 97% 0%, 100% 88%, 82% 96%, 0% 100%, 2% 45%)'
    }
  },
  {
    id: '3dpop',
    name: '3D Pop',
    previewText: 'SNAP NOW!',
    style: {
      color: '#15102f',
      backgroundColor: '#8a5a12',
      border: '1px solid #15102f',
      boxShadow: '3px 4px 0 #15102f',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '-0.01em',
      padding: '3px 10px',
      borderRadius: '4px',
      transform: 'rotate(-2deg)'
    }
  },
  {
    id: 'komik',
    name: 'Komik Retro',
    previewText: 'YAY!!',
    style: {
      color: '#8a5a12',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '0.08em',
      textShadow: '2px 2px 0 #15102f, -1px -1px 0 #15102f, 1px -1px 0 #15102f, -1px 1px 0 #15102f, 0 3px 0 #15102f',
      backgroundColor: 'transparent',
      padding: '2px 6px',
      transform: 'rotate(-3deg)'
    }
  },
  {
    id: 'pil',
    name: 'Stiker Pil',
    previewText: 'Core Memory',
    style: {
      color: '#5854a6',
      backgroundColor: '#fbfaff',
      border: '1px solid rgba(88, 84, 166, 0.4)',
      boxShadow: '0 1px 3px rgba(21, 16, 47, 0.12)',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      padding: '3px 12px',
      borderRadius: '9999px'
    }
  },
  {
    id: 'tag',
    name: 'Tag Tanggal',
    previewText: '12.12.26',
    style: {
      color: '#15102f',
      backgroundColor: '#e3dfff',
      border: '1px solid rgba(88, 84, 166, 0.3)',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '700',
      letterSpacing: '0.12em',
      padding: '4px 10px',
      borderRadius: '4px'
    }
  }
]
