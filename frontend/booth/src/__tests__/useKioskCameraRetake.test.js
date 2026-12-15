import { describe, it, expect } from 'vitest'
import { ref } from 'vue'
import { useKioskCamera } from '@/composables/useKioskCamera'

describe('alur foto ulang kiosk', () => {
  it('foto ulang mengulang sesi dari nol: foto sebelumnya dibuang', async () => {
    const stage = ref('photos-ready')
    const capturedPhotos = ref(['a', 'b', 'c', 'd'])
    const firstSessionPhotos = ref(['a', 'b', 'c', 'd'])
    const selectedPhotos = ref(['a', 'b', 'c', 'd'])

    const camera = useKioskCamera({
      stage,
      selectedPreset: ref({ poses: 4 }),
      frameGeometry: ref(null),
      captureMode: ref('auto'),
      selectedShutterDuration: ref(3),
      shutterDurationOptions: [],
      capturedPhotos,
      firstSessionPhotos,
      selectedPhotos
    })

    camera.retakePhotos()
    await Promise.resolve()

    expect(firstSessionPhotos.value).toEqual([])
    expect(capturedPhotos.value).toEqual([])
    expect(selectedPhotos.value).toEqual([])
    expect(stage.value).toBe('camera')
  })
})
