export const CAPTURE_FAILURE_TOAST_COOLDOWN_MS = 5000

// Sumber frame untuk jepretan: webcam sungguhan, atau mode demo (komputer tanpa kamera).
export function resolveCaptureSource({ isWebcamActive, isDemoMode }) {
  if (isWebcamActive) return 'webcam'
  if (isDemoMode) return 'demo'
  return null
}

// Webcam terbuka tapi tidak mengirim frame (kamera dummy/virtual): jepret via Mode Demo.
export function shouldFallbackToDemo({ source, ready }) {
  return source === 'webcam' && !ready
}

export function canTriggerCapture({
  captureBusy,
  isReviewingPose
}) {
  return !captureBusy && !isReviewingPose
}

export function planCaptureFailure({
  captureFailures,
  isWebcamActive,
  maxFailures = 3,
  lastFailureToastAt = null,
  now = Date.now(),
  toastCooldownMs = CAPTURE_FAILURE_TOAST_COOLDOWN_MS
}) {
  const failures = captureFailures + 1
  const reachedLimit = failures >= maxFailures
  const shouldToast = Boolean(isWebcamActive) && reachedLimit && (
    lastFailureToastAt == null || now - lastFailureToastAt >= toastCooldownMs
  )
  return {
    captureFailures: reachedLimit ? maxFailures : failures,
    canRetry: Boolean(isWebcamActive) && !reachedLimit,
    shouldRecoverStream: Boolean(isWebcamActive) && reachedLimit,
    shouldToast,
    nextToastAt: shouldToast ? now : lastFailureToastAt
  }
}
