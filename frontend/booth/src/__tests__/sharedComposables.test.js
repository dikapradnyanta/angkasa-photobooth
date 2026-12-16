import { describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { useMobileEditorDecor } from '../../../shared/src/composables/useMobileEditor.js'
import { usePrint4RCanvas } from '../../../shared/src/composables/usePrint4RCanvas.js'

describe('useMobileEditorDecor (shared)', () => {
  it('menempelkan teks CapCut dan melepas elemen sebelumnya', () => {
    const decor = useMobileEditorDecor(ref([]))

    decor.decorElements.value.push({ id: 'stk_1', type: 'sticker' })
    decor.selectedElementId.value = 'stk_1'

    decor.customTextInput.value = '  Halo  '
    decor.addCapCutText()

    expect(decor.selectedTextToPlace.value.content).toBe('Halo')
    expect(decor.selectedTextToPlace.value.style).toBeTruthy()
    expect(decor.customTextInput.value).toBe('')
    expect(decor.selectedElementId.value).toBe('')
  })

  it('membuang stiker terpilih saat dihapus', () => {
    const decor = useMobileEditorDecor(ref([]))
    decor.addSticker({ src: 'a.svg', name: 'A' }, { x: 50, y: 50 })
    const id = decor.selectedElementId.value

    expect(decor.decorElements.value).toHaveLength(1)
    expect(id).toBeTruthy()

    decor.removeDecorElement(id)
    expect(decor.decorElements.value).toHaveLength(0)
    expect(decor.selectedElementId.value).toBe('')
  })
})

describe('usePrint4RCanvas (shared)', () => {
  const baseProps = {
    photos: [],
    frameColor: '#ffffff',
    filterCss: 'none',
    decorElements: [],
    stripText: '',
    layout: 'single',
    frameGeometry: { canvas: { layout: 'strip_2x6', orientation: 'portrait' } },
    displayWidth: 320,
    showCropGuide: true,
    isInteractive: false,
    isPlaceMode: false,
    selectedElementId: ''
  }

  it('menghitung label cetak dan terang/gelap frame', () => {
    const canvas = usePrint4RCanvas({ ...baseProps }, vi.fn())

    expect(canvas.canvasLayout.value).toBe('strip_2x6')
    expect(canvas.printLayoutLabel.value).toBe('4R CUT')
    expect(canvas.isDarkFrame.value).toBe(false)
    expect(canvas.frameImageLayers(0)).toHaveLength(2)
  })

  it('menonaktifkan tong sampah bila tidak ada embeddedTrash/trashTarget', () => {
    const emit = vi.fn()
    const canvas = usePrint4RCanvas({ ...baseProps }, emit)

    expect(canvas.trashEnabled.value).toBe(false)

    canvas.transform.value = { id: 'stk_1', mode: 'move' }
    canvas.overTrash.value = true
    canvas.endTransform({})

    expect(emit).not.toHaveBeenCalledWith('remove-sticker', 'stk_1')
  })
})
