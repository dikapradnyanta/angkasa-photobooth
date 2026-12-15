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
  style: { backgroundColor: '#2f6b4f', padding: '4px 10px', color: '#ffffff' }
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
  it('container elemen & overlay tidak mengulang background teks', async () => {
    const html = await renderCanvas({ decorElements: [styledText], selectedElementId: 'txt_1' })
    const containers = html.match(/style="[^"]*"/g) || []
    // Style teks (background/padding) hanya boleh muncul pada span, bukan pada container.
    const styledContainers = containers.filter(style => style.includes('background-color:#2f6b4f'))
    expect(styledContainers).toHaveLength(2) // span teks + span pengukur di overlay
    expect(styledContainers.every(style => style.includes('padding:4px 10px'))).toBe(true)
    // Container elemen teks tidak boleh membawa background (kalau iya, teks tertutup).
    const elementContainer = html.match(/class="[^"]*absolute select-none[^"]*" style="([^"]*)"/)
    expect(elementContainer?.[1] || '').not.toContain('background-color')
  })
})
