import { describe, it, expect } from 'vitest'
import { createSSRApp } from 'vue'
import { renderToString } from 'vue/server-renderer'
import Print4RCanvas from '../components/Print4RCanvas.vue'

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
    padding: '8px 16px'
  }
}

async function renderCanvas(props) {
  const app = createSSRApp(Print4RCanvas, {
    photos: [],
    decorElements: [],
    selectedElementId: '',
    displayWidth: 300,
    layout: 'strip_2x6',
    isInteractive: true,
    ...props
  })
  return renderToString(app)
}

describe('teks dekorasi berstyle', () => {
  it('kotak template di container, gaya teks di span, overlay tanpa background', async () => {
    const html = await renderCanvas({ decorElements: [styledText], selectedElementId: 'txt_1' })

    // Container elemen teks: gaya kotak template ikut (background + padding).
    const elementContainer = html.match(/class="[^"]*absolute select-none[^"]*" style="([^"]*)"/)
    expect(elementContainer?.[1] || '').toContain('background-color:#2f6b4f')
    expect(elementContainer?.[1] || '').toContain('padding:8px 16px')

    // Span teks: gaya warna/teks, tanpa background.
    const textSpan = html.match(/<span class="block whitespace-nowrap"[^>]*>HALO<\/span>/)
    expect(textSpan?.[0] || '').toContain('color:#ffffff')
    expect(textSpan?.[0] || '').not.toContain('background-color')

    // Overlay terpilih tidak boleh melukis background di atas teks.
    const overlay = html.match(/class="absolute z-\[70\] pointer-events-none" style="([^"]*)"/)
    expect(overlay?.[1] || '').not.toContain('background-color')
  })
})
