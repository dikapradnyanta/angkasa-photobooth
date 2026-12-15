import { describe, it, expect } from 'vitest'
import {
  canTriggerCapture,
  planCaptureFailure,
  resolveCaptureSource,
  runCaptureSequence,
  shouldFallbackToDemo
} from '../utils/captureFlow.js'

describe('captureFlow', () => {
  it('urutan efek jepretan: kunci fokus -> kilat -> foto masuk', async () => {
    const steps = []
    await runCaptureSequence({
      onFocusLock: () => steps.push('lock'),
      onFocusSnap: () => steps.push('snap'),
      onFlash: () => steps.push('flash'),
      onCaptured: () => steps.push('captured')
    }, { sleep: async () => {} })
    expect(steps).toEqual(['lock', 'snap', 'flash', 'captured'])
  })

  it('jeda kunci fokus dan kilat mengikuti desain', async () => {
    const waits = []
    await runCaptureSequence({
      onFocusLock: () => {},
      onFocusSnap: () => {},
      onFlash: () => {},
      onCaptured: () => {}
    }, { sleep: async (ms) => { waits.push(ms) } })
    expect(waits).toEqual([320, 180])
  })
  it('tidak memicu capture saat busy atau sedang review', () => {
    expect(canTriggerCapture({ captureBusy: false, isReviewingPose: false })).toBe(true)
    expect(canTriggerCapture({ captureBusy: true, isReviewingPose: false })).toBe(false)
    expect(canTriggerCapture({ captureBusy: false, isReviewingPose: true })).toBe(false)
  })

  it('kegagalan pertama (nilai produksi null): restart countdown, tanpa toast', () => {
    const plan = planCaptureFailure({
      captureFailures: 0,
      isWebcamActive: true,
      lastFailureToastAt: null,
      now: 5000
    })
    expect(plan.captureFailures).toBe(1)
    expect(plan.canRetry).toBe(true)
    expect(plan.shouldRecoverStream).toBe(false)
    expect(plan.shouldToast).toBe(false)
  })

  it('kegagalan ke-2 masih retry tanpa toast', () => {
    const plan = planCaptureFailure({
      captureFailures: 1,
      isWebcamActive: true,
      lastFailureToastAt: null,
      now: 5000
    })
    expect(plan.captureFailures).toBe(2)
    expect(plan.canRetry).toBe(true)
    expect(plan.shouldRecoverStream).toBe(false)
    expect(plan.shouldToast).toBe(false)
  })

  it('kegagalan ke-3 (batas): recover stream + toast sekali, bukan silent hang', () => {
    const plan = planCaptureFailure({
      captureFailures: 2,
      isWebcamActive: true,
      lastFailureToastAt: null,
      now: 5000
    })
    expect(plan.captureFailures).toBe(3)
    expect(plan.canRetry).toBe(false)
    expect(plan.shouldRecoverStream).toBe(true)
    expect(plan.shouldToast).toBe(true)
    expect(plan.nextToastAt).toBe(5000)
  })

  it('toast di-throttle saat masih dalam cooldown', () => {
    const plan = planCaptureFailure({
      captureFailures: 2,
      isWebcamActive: true,
      lastFailureToastAt: 4000,
      now: 7000
    })
    expect(plan.shouldToast).toBe(false)
    expect(plan.shouldRecoverStream).toBe(true)
    expect(plan.nextToastAt).toBe(4000)
  })

  it('kamera mati: tidak retry/recover stream, caller bisa tampilkan error aktivasi', () => {
    const plan = planCaptureFailure({
      captureFailures: 0,
      isWebcamActive: false,
      lastFailureToastAt: null,
      now: 5000
    })
    expect(plan.captureFailures).toBe(1)
    expect(plan.canRetry).toBe(false)
    expect(plan.shouldRecoverStream).toBe(false)
    expect(plan.shouldToast).toBe(false)
  })

  it('sumber jepretan: webcam > mode demo > tidak ada', () => {
    expect(resolveCaptureSource({ isWebcamActive: true, isDemoMode: false })).toBe('webcam')
    expect(resolveCaptureSource({ isWebcamActive: false, isDemoMode: true })).toBe('demo')
    expect(resolveCaptureSource({ isWebcamActive: false, isDemoMode: false })).toBe(null)
    expect(resolveCaptureSource({ isWebcamActive: true, isDemoMode: true })).toBe('webcam')
  })

  it('fallback ke Mode Demo hanya saat webcam tidak mengirim frame', () => {
    expect(shouldFallbackToDemo({ source: 'webcam', ready: false })).toBe(true)
    expect(shouldFallbackToDemo({ source: 'webcam', ready: true })).toBe(false)
    expect(shouldFallbackToDemo({ source: 'demo', ready: false })).toBe(false)
  })
})
