/**
 * Frame & filter untuk Canvas Editor.
 *
 * Sumber kebenaran: Stitch "Angkasa Digital Design System" → Deco 04 Canvas Editor,
 * panel Frame (4 desain) dan panel Filter (4 efek warna foto).
 *
 * Filter di Stitch sengaja hanya 4 dan berlaku khusus foto — bukan frame atau stiker.
 */

export const FRAME_PRESETS = [
  {
    id: 'opencampus',
    name: 'Open Campus',
    bg: '#15102F',
    accent: '#5854A6',
    title: 'OPEN',
    subtitle: 'CAMPUS'
  },
  {
    id: 'classic',
    name: 'Classic',
    bg: '#FBFAFF',
    accent: '#15102F',
    title: 'ANGKASA',
    subtitle: 'PHOTOBOOTH'
  },
  {
    id: 'lavender',
    name: 'Lavender',
    bg: '#EDE9FE',
    accent: '#5854A6',
    title: 'BOOTH',
    subtitle: 'OPEN'
  },
  {
    id: 'midnight',
    name: 'Midnight',
    bg: '#15102F',
    accent: '#FDE68A',
    title: 'NIGHT',
    subtitle: 'SESSION'
  }
]

export const FILTERS = [
  { name: 'Normal', value: 'none' },
  { name: 'Vivid', value: 'contrast(1.12) saturate(1.28)' },
  { name: 'Warm', value: 'sepia(0.35) saturate(1.1) brightness(1.04)' },
  { name: 'B&W', value: 'grayscale(1) contrast(1.12)' }
]

export function findFramePreset(id) {
  return FRAME_PRESETS.find((frame) => frame.id === id) || null
}
