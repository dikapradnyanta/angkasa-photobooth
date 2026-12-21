import { describe, it, expect } from 'vitest'
import { reactive } from 'vue'
import { usePrint4RCanvas } from '../composables/usePrint4RCanvas.js'

function setupCanvas(decorElements = []) {
  const props = reactive({
    decorElements,
    selectedElementId: '',
    displayWidth: 300,
    layout: 'strip_2x6',
    frameGeometry: null,
    photos: [],
    singleStrip: false,
    stripIndex: 0,
    embeddedTrash: false,
    trashTarget: null
  })
  return usePrint4RCanvas(props, () => {})
}

const styledText = {
  id: 'txt_1',
  type: 'text',
  content: 'HALO',
  x: 50,
  y: 48,
  fontSize: 13,
  style: {
    color: '#ffffff',
    fontWeight: '800',
    backgroundColor: '#2f6b4f',
    padding: '8px 16px',
    transform: 'rotate(-2deg)'
  }
}

describe('decorStyle elemen teks', () => {
  it('container teks membawa gaya kotak template (background + padding)', () => {
    const style = setupCanvas([styledText]).decorStyle(styledText)
    expect(style.backgroundColor).toBe('#2f6b4f')
    expect(style.padding).toBe('8px 16px')
    expect(style.width).toBe('max-content')
    expect(style.fontSize).toBe('13px')
  })

  it('gaya teks (warna/ketebalan) jadi gaya span, bukan container', () => {
    const { decorStyle, decorTextStyle } = setupCanvas([styledText])
    expect(decorStyle(styledText).color).toBeUndefined()
    expect(decorTextStyle(styledText)).toMatchObject({ color: '#ffffff', fontWeight: '800' })
  })

  it('rotasi preset digabung ke transform posisi (tetap di tengah kanvas)', () => {
    const style = setupCanvas([styledText]).decorStyle(styledText)
    expect(style.transform).toBe('translate(-50%, -50%) rotate(0deg) rotate(-2deg)')
  })

  it('overlay terpilih pakai gaya plain supaya tidak menutupi teks', () => {
    const style = setupCanvas([styledText]).decorStyle(styledText, { plain: true })
    expect(style.backgroundColor).toBeUndefined()
    // Padding tetap dipakai supaya kotak resize pas dengan teks.
    expect(style.padding).toBe('8px 16px')
    expect(style.width).toBe('max-content')
  })

  it('container stiker tetap memakai ukuran piksel', () => {
    const sticker = { id: 'stk_1', type: 'sticker', x: 20, y: 30, scale: 1 }
    const style = setupCanvas([sticker]).decorStyle(sticker)
    expect(style.width).toMatch(/px$/)
    expect(style.height).toBe(style.width)
  })
})
