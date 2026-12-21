/**
 * useMobileEditorText — preset teks, warna, dan caption strip.
 *
 * Preset diambil dari @shared/composables/kioskTextPresets supaya app booth &
 * app decoration memakai gaya yang sama persis.
 */
import { ref } from 'vue'
import {
  KIOSK_TEXT_PRESETS,
  KIOSK_CAPTION_PRESETS,
  KIOSK_TEXT_COLORS
} from '../kioskTextPresets'

export function useMobileEditorText(decorElements, selectedElementId, selectedTextToPlace) {
  const stripText = ref('')
  const customTextInput = ref('')
  const selectedTextPresetId = ref('marker')
  const textColors = KIOSK_TEXT_COLORS
  const textColor = ref('#15102f')
  const textPresets = KIOSK_TEXT_PRESETS
  const captionPresets = KIOSK_CAPTION_PRESETS

  function currentTextPreset() {
    return textPresets.find(p => p.id === selectedTextPresetId.value) || textPresets[0]
  }

  /** Teks baru dengan gaya preset aktif (+ warna terpilih kalau ada). */
  function buildTextElement(content) {
    const preset = currentTextPreset()
    return {
      content,
      style: { ...preset.style, ...(textColor.value ? { color: textColor.value } : {}) },
      rotation: 0,
      scale: 1,
      fontSize: 13,
    }
  }

  /** Teks kustom: gaya preset aktif, tap kanvas untuk menentukan posisi. */
  function addCapCutText() {
    if (!customTextInput.value.trim()) return
    const preset = currentTextPreset()

    selectedTextToPlace.value = {
      content: customTextInput.value.trim(),
      style: { ...preset.style }
    }
    selectedElementId.value = ''
    customTextInput.value = ''
  }

  /**
   * Tap kartu template: kalau ada teks yang sedang dipilih, gayanya diganti;
   * kalau tidak, teks baru dengan isi contoh preset dibuat di tengah kanvas.
   */
  function applyTextPreset(id) {
    const preset = textPresets.find(p => p.id === id) || textPresets[0]
    selectedTextPresetId.value = preset.id

    const selected = decorElements.value.find(el => el.id === selectedElementId.value)
    if (selected && selected.type === 'text') {
      selected.style = { ...preset.style }
      return
    }

    decorElements.value.push({
      id: 'txt_' + Date.now(),
      type: 'text',
      content: preset.previewText,
      x: 50,
      y: 48,
      rotation: 0,
      scale: 1,
      fontSize: 13,
      style: { ...preset.style },
      zIndex: 50 + decorElements.value.length
    })
  }

  /** Teks kustom dengan gaya preset aktif, langsung ditempel di titik tertentu. */
  function addTextAt(content, point) {
    const text = (content || '').trim()
    if (!text) return
    const element = buildTextElement(text)
    decorElements.value.push({
      id: 'txt_' + Date.now(),
      type: 'text',
      ...element,
      ...point,
      zIndex: 50 + decorElements.value.length
    })
    selectedElementId.value = decorElements.value[decorElements.value.length - 1].id
  }

  return {
    stripText,
    customTextInput,
    selectedTextPresetId,
    textPresets,
    textColors,
    textColor,
    captionPresets,
    currentTextPreset,
    addCapCutText,
    applyTextPreset,
    addTextAt
  }
}
