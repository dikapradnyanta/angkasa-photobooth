import { describe, it, expect } from 'vitest'
import { ref } from 'vue'
import { useKioskCamera } from '@/composables/useKioskCamera'

function setupKiosk() {
  const stage = ref('photos-ready')
  const capturedPhotos = ref([])
  const firstSessionPhotos = ref(['a', 'b', 'c', 'd'])
  const retakeSessionPhotos = ref([])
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
    retakeSessionPhotos,
    selectedPhotos
  })

  return { camera, stage, capturedPhotos, firstSessionPhotos, retakeSessionPhotos, selectedPhotos }
}

describe('alur foto ulang kiosk', () => {
  it('foto ulang tidak membuang sesi sebelumnya, tapi pilihan lama dibuang', async () => {
    const { camera, firstSessionPhotos, capturedPhotos, selectedPhotos } = setupKiosk()

    camera.retakePhotos()
    await Promise.resolve()

    expect(firstSessionPhotos.value).toEqual(['a', 'b', 'c', 'd'])
    expect(capturedPhotos.value).toEqual([])
    // Preview strip harus mengikuti foto yang sedang diambil, bukan sesi lama.
    expect(selectedPhotos.value).toEqual([])
  })

  it('foto sesi baru masuk ke sesi foto ulang, jadi total 8 foto', async () => {
    const { camera, stage, firstSessionPhotos, retakeSessionPhotos } = setupKiosk()

    camera.retakePhotos()
    await Promise.resolve()

    for (let pose = 0; pose < 4; pose += 1) {
      camera.currentCapturedPosePhoto.value = `baru-${pose}`
      await camera.confirmCurrentPose()
    }

    expect(firstSessionPhotos.value).toEqual(['a', 'b', 'c', 'd'])
    expect(retakeSessionPhotos.value).toEqual(['baru-0', 'baru-1', 'baru-2', 'baru-3'])
    expect(stage.value).toBe('photos-ready')
  })
})
