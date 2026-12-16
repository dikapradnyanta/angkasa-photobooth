import { describe, expect, it } from 'vitest'
import { TEXT_STYLES, TEXT_COLORS, CAPTION_PRESETS, buildTextStyle, findTextStyle } from '../composables/textStyles'
import { FRAME_PRESETS, FILTERS, findFramePreset } from '../composables/framePresets'

describe('textStyles', () => {
  it('punya preset teks dan warna Stitch', () => {
    expect(TEXT_STYLES.map((s) => s.id)).toEqual(['marker', 'cutout', '3dpop', 'komik', 'pil', 'tag'])
    expect(TEXT_COLORS[0].value).toBe('#15102F')
    expect(CAPTION_PRESETS[0]).toEqual({ id: 'none', label: 'Tanpa Judul', value: '' })
  })

  it('buildTextStyle menggabungkan font + warna', () => {
    const style = buildTextStyle('marker', '#B85C5C')
    expect(style.fontFamily).toContain('Plus Jakarta Sans')
    expect(style.color).toBe('#B85C5C')
  })

  it('findTextStyle fallback ke marker', () => {
    expect(findTextStyle('nope').id).toBe('marker')
  })
})

describe('framePresets', () => {
  it('frame dan filter tersedia', () => {
    expect(FRAME_PRESETS[0]).toMatchObject({ id: 'opencampus' })
    expect(FILTERS.length).toBeGreaterThanOrEqual(4)
    expect(findFramePreset('midnight').bg).toBe('#15102F')
  })
})
