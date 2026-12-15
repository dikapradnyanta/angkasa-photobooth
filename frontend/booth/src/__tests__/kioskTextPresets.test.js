import { describe, it, expect } from 'vitest'
import { KIOSK_TEXT_PRESETS } from '@/composables/kioskTextPresets'

describe('kioskTextPresets', () => {
  it('backgroundImage harus berupa url() CSS yang lengkap', () => {
    KIOSK_TEXT_PRESETS.forEach(preset => {
      const background = preset.style.backgroundImage
      if (!background) return
      // Penutup ")" tanpa kutip penutup membuat browser membuang deklarasi
      // backgroundImage, jadi coretan lime "Marker Kilau" tidak muncul.
      expect(background.startsWith('url("data:image/svg+xml,')).toBe(true)
      expect(background.endsWith('")')).toBe(true)
    })
  })

  it('preset Marker Kilau memakai coretan lime', () => {
    const marker = KIOSK_TEXT_PRESETS.find(preset => preset.id === 'marker')
    expect(marker.style.backgroundImage).toContain('%23D9F99D')
  })
})
