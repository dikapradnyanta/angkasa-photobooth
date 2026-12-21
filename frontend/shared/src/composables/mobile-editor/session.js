/**
 * useMobileEditorSession — verifikasi sesi + token share.
 *
 * Sumber token berurutan: token hasil tukar handoff > share_token > session > token.
 */
import { ref, computed } from 'vue'

export function useMobileEditorSession(route) {
  const rawSessionQuery = computed(() => route.query.session || '')
  const exchangedToken = ref('')
  const shareToken = computed(() => exchangedToken.value || route.query.share_token || rawSessionQuery.value || route.query.token || '')
  const hasValidSession = ref(Boolean(shareToken.value || route.query.token))
  const sessionId = ref(route.query.session || 'ANGKASA-SESSION')
  const sessionPackage = computed(() => route.query.package || 'Single Wide Polaroid Frame')
  const frameGeometry = ref(null)
  const frameOptions = ref([])
  const selectedFrameId = ref('')
  const exclusiveStickers = ref([])
  const frameLayout = computed(() => {
    const geometryLayout = frameGeometry.value?.canvas?.layout || frameGeometry.value?.layout
    if (geometryLayout === 'full_4r' || geometryLayout === 'sheet') return 'sheet'
    if (geometryLayout === 'strip_2x6' || geometryLayout === 'single') return 'single'
    return route.query.frameLayout === 'sheet' ? 'sheet' : 'single'
  })
  // Warna kertas frame mengikuti frame yang sedang dipilih (bukan konstanta).
  const selectedFrame = computed(() => frameGeometry.value?.color || '#f9f9fb')
  const sessionExpiresAt = ref(null)

  function handleStartDemo(demoCode) {
    sessionId.value = demoCode
    hasValidSession.value = true
  }

  function handleSessionResolved(resolvedCode) {
    sessionId.value = resolvedCode
    hasValidSession.value = true
  }

  function handleSessionExpired() {
    alert('Waktu sesi dekorasi Anda telah berakhir! Hubungi operator bilik foto.')
  }

  return {
    rawSessionQuery,
    exchangedToken,
    shareToken,
    hasValidSession,
    sessionId,
    sessionPackage,
    frameGeometry,
    frameOptions,
    selectedFrameId,
    exclusiveStickers,
    frameLayout,
    selectedFrame,
    sessionExpiresAt,
    handleStartDemo,
    handleSessionResolved,
    handleSessionExpired
  }
}
