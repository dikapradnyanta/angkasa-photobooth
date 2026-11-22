/**
 * CapCut Style Text Presets
 * Kombinasi font-weight, stroke (outline), text-shadow, dan background badge sekali klik.
 */
export const TEXT_PRESETS = [
  {
    id: 'bold_outline',
    name: 'Bold Outline',
    label: 'OUTLINE',
    previewText: 'BOLD',
    style: {
      color: '#ffffff',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '0.05em',
      WebkitTextStroke: '1.5px #110e24',
      textShadow: '0 2px 0 #110e24, 0 3px 6px rgba(0,0,0,0.3)',
      backgroundColor: 'transparent',
      padding: '2px 8px',
      borderRadius: '6px'
    }
  },
  {
    id: 'pop_shadow',
    name: 'Pop Shadow',
    label: 'POP 3D',
    previewText: 'POP',
    style: {
      color: '#facc15',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '900',
      textTransform: 'uppercase',
      letterSpacing: '0.02em',
      WebkitTextStroke: '1.5px #1e1b4b',
      textShadow: '3px 3px 0 #1e1b4b, 4px 4px 0 #ec4899',
      backgroundColor: 'transparent',
      padding: '2px 8px',
      borderRadius: '6px'
    }
  },
  {
    id: 'comic_tag',
    name: 'Comic Badge',
    label: 'COMIC',
    previewText: 'TAG',
    style: {
      color: '#ffffff',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      textTransform: 'none',
      letterSpacing: '0.01em',
      WebkitTextStroke: '0.5px rgba(0,0,0,0.2)',
      textShadow: 'none',
      backgroundColor: '#f43f5e',
      padding: '4px 10px',
      borderRadius: '9999px',
      boxShadow: '0 2px 8px rgba(244,63,94,0.4), 0 2px 0 #9f1239'
    }
  },
  {
    id: 'clean_caption',
    name: 'Clean Aesthetic',
    label: 'CLEAN',
    previewText: 'pure',
    style: {
      color: '#1e1b4b',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '600',
      textTransform: 'none',
      letterSpacing: '0.04em',
      WebkitTextStroke: 'none',
      textShadow: 'none',
      backgroundColor: 'rgba(255, 255, 255, 0.85)',
      backdropFilter: 'blur(4px)',
      padding: '3px 10px',
      borderRadius: '9999px',
      border: '1px solid rgba(30, 27, 75, 0.15)'
    }
  },
  {
    id: 'cyber_neon',
    name: 'Cyber Lavender',
    label: 'NEON',
    previewText: 'GLOW',
    style: {
      color: '#ffffff',
      fontFamily: "'Plus Jakarta Sans', sans-serif",
      fontWeight: '800',
      textTransform: 'uppercase',
      letterSpacing: '0.08em',
      WebkitTextStroke: '1px #5854a6',
      textShadow: '0 0 8px rgba(168,85,247,0.7), 0 0 16px rgba(88,84,166,0.5)',
      backgroundColor: 'rgba(21,16,47,0.6)',
      padding: '3px 9px',
      borderRadius: '8px'
    }
  }
]
