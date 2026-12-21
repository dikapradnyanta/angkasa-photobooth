/**
 * useMobileEditorNav — state layar & tab editor.
 */
import { ref } from 'vue'

export function useMobileEditorNav() {
  const screen = ref('welcome') // welcome, editor, preview, payment, success
  const showCropGuide = ref(true)

  const activeTab = ref('stiker')
  const editorTabs = [
    { key: 'stiker', label: 'Stiker', icon: 'sentiment_very_satisfied' },
    { key: 'teks',   label: 'Teks',   icon: 'title' },
    { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
  ]

  return {
    screen,
    showCropGuide,
    activeTab,
    editorTabs
  }
}
