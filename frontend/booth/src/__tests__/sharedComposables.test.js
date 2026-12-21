import { describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { useMobileEditorDecor } from '../../../shared/src/composables/useMobileEditor.js'
import { useMobileEditorText } from '../../../shared/src/composables/mobile-editor/text.js'
import { useCanvasZoom } from '../../../shared/src/composables/mobile-editor/zoom.js'
import { useMobileEditorSync } from '../../../shared/src/composables/mobile-editor/sync.js'
import { usePrint4RCanvas } from '../../../shared/src/composables/usePrint4RCanvas.js'

describe('useMobileEditorDecor (shared)', () => {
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

  it('stiker tanpa titik jatuh ke tengah kanvas', () => {
    const decor = useMobileEditorDecor(ref([]))
    decor.addSticker({ src: 'a.svg', name: 'A' })
    expect(decor.decorElements.value[0]).toMatchObject({ x: 50, y: 50 })
  })
})

describe('useMobileEditorText (shared)', () => {
  it('menempelkan teks kustom dan melepas elemen sebelumnya', () => {
    const decor = useMobileEditorDecor(ref([]))
    const text = useMobileEditorText(decor.decorElements, decor.selectedElementId, decor.selectedTextToPlace)

    decor.decorElements.value.push({ id: 'stk_1', type: 'sticker' })
    decor.selectedElementId.value = 'stk_1'

    text.customTextInput.value = '  Halo  '
    text.addCapCutText()

    expect(decor.selectedTextToPlace.value.content).toBe('Halo')
    expect(decor.selectedTextToPlace.value.style).toBeTruthy()
    expect(text.customTextInput.value).toBe('')
    expect(decor.selectedElementId.value).toBe('')
  })

  it('mengganti gaya teks terpilih saat preset baru dipilih', () => {
    const decor = useMobileEditorDecor(ref([]))
    const text = useMobileEditorText(decor.decorElements, decor.selectedElementId, decor.selectedTextToPlace)

    decor.decorElements.value.push({ id: 'txt_1', type: 'text', content: 'Hi', style: { color: '#111' } })
    decor.selectedElementId.value = 'txt_1'

    text.applyTextPreset('komik')

    expect(decor.decorElements.value[0].style.color).toBe('#FBBF24')
    expect(text.selectedTextPresetId.value).toBe('komik')
  })

  it('menaruh teks preset di tengah kanvas saat tidak ada elemen terpilih', () => {
    const decor = useMobileEditorDecor(ref([]))
    const text = useMobileEditorText(decor.decorElements, decor.selectedElementId, decor.selectedTextToPlace)

    text.applyTextPreset('marker')

    expect(decor.decorElements.value).toHaveLength(1)
    expect(decor.decorElements.value[0].type).toBe('text')
    expect(decor.decorElements.value[0].content).toBe('Besties! ✨')
  })
})

describe('useCanvasZoom (shared)', () => {
  it('mulai dari 100%, bisa zoom-out sampai batas minimum, dan reset ke 100%', () => {
    const zoom = useCanvasZoom({ min: 0.1, initial: 1 })

    expect(zoom.zoom.value).toBe(1)
    zoom.zoomBy(-0.1)
    expect(zoom.zoom.value).toBeCloseTo(0.9)
    zoom.zoomBy(-5)
    expect(zoom.zoom.value).toBeCloseTo(0.1)
    zoom.zoomBy(5)
    expect(zoom.zoom.value).toBeCloseTo(2.5)
    zoom.resetZoom()
    expect(zoom.zoom.value).toBe(1)
  })
})

describe('useMobileEditorSync (shared)', () => {
  it('menandai loading selama memuat sesi lalu bersih setelah selesai', async () => {
    let resolveSession
    const sync = useMobileEditorSync({
      clientApi: {
        getSession: vi.fn(() => new Promise(resolve => { resolveSession = resolve })),
        getDecoration: vi.fn(() => Promise.resolve({ data: { decoration_data: {} } }))
      },
      shareToken: ref('token'),
      selectedFrameId: ref(''),
      frameGeometry: ref(null),
      frameOptions: ref([]),
      sessionId: ref(''),
      sessionExpiresAt: ref(null),
      exclusiveStickers: ref([]),
      photos: ref([]),
      decorElements: ref([]),
      stripText: ref(''),
      selectedFilter: ref('none')
    })

    const pending = sync.loadSessionData()
    expect(sync.isLoading.value).toBe(true)
    resolveSession({ data: {} })
    await pending
    expect(sync.isLoading.value).toBe(false)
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
