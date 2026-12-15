import { ref, computed, watch } from 'vue'
import { STICKER_CATEGORIES } from '@/composables/stickerAssets'
import { KIOSK_TEXT_PRESETS } from '@/composables/kioskTextPresets'
import { migrateDecorationElements } from '@/composables/useFrameSlots'
import { clientApi } from '@/api/clientApi'

// Label kategori mengikuti desain (nama asli aset dipakai di editor lain).
const KIOSK_STICKER_LABELS = {
  expressions: 'Ekspresi',
  characters: 'Karakter',
  comic_accents: 'Komik',
  exclusive: 'Eksklusif'
}

// Deskripsi frame mengikuti desain; frame tanpa padanan memakai teks bawaan.
const FRAME_DESCRIPTIONS = {
  'Open Campus ’26': 'Edisi Resmi',
  'Angkasa Classic': 'Putih Bersih',
  'Pastel Lavender': 'Lembut & Ceria',
  'Midnight Ink': 'Gelap Elegan'
}

export function useKioskDecoration({ selectedPreset, sessionToken, stage, displayPhotos }) {
  const frameBg = '#f9f9fb'
  const decorElements = ref([])
  const decorTab = ref('stiker')
  const decorTabs = [
    { key: 'stiker', label: 'Stiker', icon: 'sentiment_satisfied' },
    { key: 'teks', label: 'Teks', icon: 'title' },
    { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
    { key: 'frame', label: 'Frame', icon: 'filter_frames' }
  ]
  const exclusiveStickers = computed(() => {
    return (selectedPreset.value?.stickers || []).map((sticker) => ({
      id: sticker.id,
      name: sticker.name,
      src: sticker.src,
    }))
  })
  const stickerCategories = computed(() => {
    const categories = []
    // Eksklusif selalu di kiri dan jadi pilihan awal mengikuti desain.
    if (exclusiveStickers.value.length > 0) {
      categories.push({
        id: 'exclusive',
        name: KIOSK_STICKER_LABELS.exclusive,
        icon: 'auto_awesome',
        stickers: exclusiveStickers.value,
      })
    }
    for (const category of STICKER_CATEGORIES) {
      categories.push({
        ...category,
        name: KIOSK_STICKER_LABELS[category.id] || category.name
      })
    }
    return categories
  })
  const textPresets = KIOSK_TEXT_PRESETS
  const activeStickerCatId = ref('exclusive')

  watch(exclusiveStickers, (list, previous = []) => {
    // Preset dengan stiker eksklusif langsung menampilkan kategori Eksklusif saat termuat.
    if (list.length > 0 && previous.length === 0) activeStickerCatId.value = 'exclusive'
    if (list.length === 0 && activeStickerCatId.value === 'exclusive') activeStickerCatId.value = 'expressions'
  }, { immediate: true })

  const selectedDecorId = ref('')
  const showCutLine = ref(true)
  const textInputValue = ref('Besties! ✨')
  const selectedTextPresetId = ref('marker')
  const stripText = ref('')
  const selectedFilter = ref('none')
  const filters = [
    { name: 'Normal', value: 'none', desc: 'Warna asli kamera' },
    { name: 'Vivid', value: 'contrast(1.12) saturate(1.28)', desc: 'Cerah & kontras tajam' },
    { name: 'Warm', value: 'sepia(0.35) saturate(1.1) brightness(1.04)', desc: 'Nuansa hangat klasik' },
    { name: 'B&W', value: 'grayscale(1) contrast(1.12)', desc: 'Monokrom abadi' },
  ]
  const captionPresets = [
    { label: 'Tanpa Judul', value: '' },
    { label: 'ANGKASA', value: 'ANGKASA' },
    { label: 'OPEN CAMPUS ’26', value: 'OPEN CAMPUS ’26' },
    { label: 'BESTIES DAY', value: 'BESTIES DAY' }
  ]
  const textColors = [
    { name: 'Gelap', value: '#15102f', swatch: 'bg-on-surface' },
    { name: 'Ungu', value: '#5854a6', swatch: 'bg-secondary' },
    { name: 'Putih', value: '#ffffff', swatch: 'bg-surface-container-lowest' }
  ]
  const textColor = ref('#15102f')

  const selectedFrameId = ref('')
  const frameOptions = computed(() => (selectedPreset.value?.frames || []).map(option => ({
    ...option,
    description: option.description || FRAME_DESCRIPTIONS[option.name] || 'Desain Frame'
  })))
  const frameGeometry = computed(() => frameOptions.value.find(option => option.asset_id === selectedFrameId.value) || selectedPreset.value?.frameGeometry || null)
  const activeFrameName = computed(() => frameGeometry.value?.name || selectedPreset.value?.frameName || 'Frame bawaan preset')

  const frameLayout = computed(() => selectedPreset.value?.frameLayout || 'single')
  const decorFilterCss = computed(() => selectedFilter.value === 'none' ? 'none' : selectedFilter.value)
  const currentStickerCategory = computed(() =>
    stickerCategories.value.find(category => category.id === activeStickerCatId.value) || stickerCategories.value[0]
  )
  const selectedDecor = computed(() => decorElements.value.find(element => element.id === selectedDecorId.value) || null)
  const selectedTextDecor = computed(() => selectedDecor.value?.type === 'text' ? selectedDecor.value : null)
  const stripPreviewWidth = 150

  function selectPreset(item) {
    selectedPreset.value = item
    selectedFrameId.value = item.frames?.[0]?.asset_id || ''
  }

  function placeSticker(sticker) {
    placeStickerAt({ sticker, x: 26, y: 38 })
  }

  function placeStickerAt({ sticker, x, y }) {
    const id = `stk_${Date.now()}`
    decorElements.value.push({
      id,
      type: 'sticker',
      src: sticker.src,
      name: sticker.name,
      x,
      y,
      scale: 1,
      rotation: 0,
      zIndex: 50 + decorElements.value.length
    })
    selectedDecorId.value = id
  }

  function addTextElement(item, point) {
    const id = `txt_${Date.now()}`
    decorElements.value.push({
      id,
      type: 'text',
      content: item.content,
      ...point,
      rotation: 0,
      scale: 1,
      fontSize: 13,
      style: { ...item.style },
      zIndex: 50 + decorElements.value.length
    })
    selectedDecorId.value = id
  }

  function removeDecorElement(id) {
    decorElements.value = decorElements.value.filter(element => element.id !== id)
    if (selectedDecorId.value === id) selectedDecorId.value = ''
  }

  // Teks baru langsung menempel di tengah kanvas (menyesuaikan desain editor kiosk).
  function addKioskText() {
    const content = textInputValue.value.trim()
    if (!content) return
    const preset = textPresets.find(item => item.id === selectedTextPresetId.value) || textPresets[0]
    addTextElement({
      content,
      style: { ...preset.style, ...(textColor.value ? { color: textColor.value } : {}) }
    }, { x: 50, y: 48 })
  }

  // Ketuk template: kalau ada teks terpilih, gayanya diganti; kalau tidak, teks baru placed di tengah.
  function applyTextPreset(id) {
    const preset = textPresets.find(item => item.id === id) || textPresets[0]
    selectedTextPresetId.value = preset.id
    if (selectedTextDecor.value) {
      patchSelectedText({ style: { ...preset.style } })
      return
    }
    addTextElement({ content: preset.previewText, style: { ...preset.style } }, { x: 50, y: 48 })
  }

  // Ketuk 2x teks di kanvas: teks terpilih diambil untuk diedit lewat input atas.
  function editTextElement(id) {
    const element = decorElements.value.find(item => item.id === id)
    if (!element || element.type !== 'text') return
    selectedDecorId.value = id
    decorTab.value = 'teks'
    textInputValue.value = element.content
  }

  // Input atas mengedit teks terpilih secara langsung, atau jadi teks baru bila belum ada yang dipilih.
  function updateTextInput(value) {
    if (selectedTextDecor.value) {
      patchSelectedText({ content: value })
      return
    }
    textInputValue.value = value
  }

  function updateDecorElement({ id, patch }) {
    const element = decorElements.value.find(item => item.id === id)
    if (element) Object.assign(element, patch)
  }

  function patchSelectedText(patch) {
    if (!selectedTextDecor.value) return
    updateDecorElement({ id: selectedTextDecor.value.id, patch })
  }

  // Warna teks chosen di panel: dipakai untuk teks baru dan langsung diterapkan ke teks terpilih.
  function setTextColor(color) {
    textColor.value = color
    if (selectedTextDecor.value) {
      patchSelectedText({ style: { ...selectedTextDecor.value.style, color } })
    }
  }

  async function loadKioskDecoration() {
    if (!sessionToken.value) return
    try {
      const response = await clientApi.getDecoration(sessionToken.value)
      const decorationData = response?.data?.decoration_data || {}
      decorElements.value = migrateDecorationElements(decorationData.decor_elements || [], displayPhotos.value.length, frameGeometry.value)
      stripText.value = decorationData.strip_text || ''
      if (decorationData.filter) selectedFilter.value = decorationData.filter
      if (frameOptions.value.some(option => option.asset_id === decorationData.frame_asset_id)) {
        selectedFrameId.value = decorationData.frame_asset_id
      }
    } catch (e) {
      console.warn('Gagal memuat dekorasi kiosk:', e)
    }
  }

  async function openKioskDecorator() {
    stage.value = 'live-decor'
    await loadKioskDecoration()
  }

  function resetDecoration() {
    decorElements.value = []
    selectedDecorId.value = ''
    stripText.value = ''
    selectedFilter.value = 'none'
  }

  return {
    // state
    frameBg,
    decorElements,
    decorTab,
    decorTabs,
    stickerCategories,
    textPresets,
    activeStickerCatId,
    currentStickerCategory,
    selectedDecorId,
    showCutLine,
    textInputValue,
    selectedTextPresetId,
    stripText,
    selectedFilter,
    filters,
    captionPresets,
    textColors,
    textColor,
    selectedFrameId,
    frameOptions,
    frameGeometry,
    activeFrameName,
    frameLayout,
    decorFilterCss,
    selectedDecor,
    selectedTextDecor,
    stripPreviewWidth,
    // action
    selectPreset,
    placeSticker,
    placeStickerAt,
    addKioskText,
    applyTextPreset,
    editTextElement,
    updateTextInput,
    updateDecorElement,
    removeDecorElement,
    setTextColor,
    loadKioskDecoration,
    openKioskDecorator,
    resetDecoration
  }
}
