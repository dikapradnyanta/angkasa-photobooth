import { describe, it, expect } from 'vitest'
import { ref } from 'vue'
import { useKioskCamera } from '@/composables/useKioskCamera'

function setupKiosk() {
  return useKioskCamera({
    stage: ref('camera'),
    selectedPreset: ref({ poses: 4 }),
    frameGeometry: ref(null),
    captureMode: ref('review'),
    selectedShutterDuration: ref(3),
    shutterDurationOptions: [{ value: 3 }],
    capturedPhotos: ref([]),
    firstSessionPhotos: ref([]),
    retakeSessionPhotos: ref([]),
    selectedPhotos: ref([])
  })
}

describe('rasio slot di kiosk', () => {
  it('viewfinder memakai rasio yang sama dengan hasil jepretan', () => {
    const camera = setupKiosk()

    // Tanpa artwork yang termuat, rasio template (3:2 landscape) dipakai — bukan
    // canvas metadata yang bisa membuat viewfinder tegak dan memotong foto.
    expect(camera.slotAspect.value).toBeCloseTo(1.4758, 4)
  })
})
