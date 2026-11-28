/**
 * useMobileSession — shared reactive state for mobile photobooth flow.
 * Used by MobileEditorView and any child components.
 */
import { ref, computed } from 'vue'

// ──────────────────────────────────────────────
// Session state (set when QR is scanned)
// ──────────────────────────────────────────────
const sessionId   = ref('')
const sessionPkg  = ref('Paket Standard')
const sessionPhotos = ref([])

function setSessionPhotos(photos) {
  sessionPhotos.value = Array.isArray(photos) ? photos.filter(Boolean) : []
}

// ──────────────────────────────────────────────
// Decoration state
// ──────────────────────────────────────────────
const selectedFrame  = ref('#f9f9fb')
const selectedFilter = ref('none')
const placedStickers = ref([])
const stripText      = ref('')
const textOnPhoto    = ref('')
const textTargetPhoto = ref(0)
const textColor      = ref('#ffffff')

// ──────────────────────────────────────────────
// Data: Frames
// ──────────────────────────────────────────────

// ──────────────────────────────────────────────
// Data: Filters
// ──────────────────────────────────────────────
const filters = [
  { name: 'Normal',    value: 'none' },
  { name: 'Vivid',     value: 'saturate(1.9) contrast(1.1)' },
  { name: 'Vintage',   value: 'sepia(0.55) contrast(1.1) brightness(0.9)' },
  { name: 'Cool',      value: 'hue-rotate(30deg) saturate(1.3)' },
  { name: 'Warm',      value: 'sepia(0.3) saturate(1.5) brightness(1.05)' },
  { name: 'B&W',       value: 'grayscale(1) contrast(1.25)' },
  { name: 'Dreamy',    value: 'brightness(1.1) contrast(0.85) saturate(1.4) blur(0.4px)' },
  { name: 'Moody',     value: 'brightness(0.82) contrast(1.35) saturate(0.75)' },
  { name: 'Cinematic', value: 'contrast(1.2) saturate(0.65) brightness(0.88) sepia(0.18)' },
]

// ──────────────────────────────────────────────
// Data: Stickers
// ──────────────────────────────────────────────

// ──────────────────────────────────────────────
// Computed helpers
// ──────────────────────────────────────────────
const currentFilterName = computed(() => filters.find(f => f.value === selectedFilter.value)?.name || 'Custom')

// ──────────────────────────────────────────────
// Actions
// ──────────────────────────────────────────────
function addSticker(emoji) {
  const photoIdx = Math.floor(Math.random() * sessionPhotos.value.length)
  placedStickers.value.push({
    id: Date.now() + Math.random(),
    emoji,
    photoIdx,
    x: 15 + Math.random() * 70,
    y: 15 + Math.random() * 70,
    size: 18 + Math.floor(Math.random() * 12),
    rotation: -20 + Math.random() * 40,
  })
}

function resetDecor() {
  selectedFrame.value = '#f9f9fb'
  selectedFilter.value = 'none'
  placedStickers.value = []
  stripText.value = ''
  textOnPhoto.value = ''
  textTargetPhoto.value = 0
}

export function useMobileSession() {
  return {
    // Session
    sessionId, sessionPkg, sessionPhotos,
    // Decor state
    selectedFrame, selectedFilter, placedStickers,
    stripText, textOnPhoto, textTargetPhoto, textColor,
    // Data
    filters,
    // Computed
    currentFilterName,
    // Actions
    addSticker, resetDecor, setSessionPhotos,
  }
}
