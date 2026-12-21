import { ref, computed, watch, onUnmounted } from 'vue'
import { showToast, fetchPresets, fetchBoothStatus } from '@/composables/usePhotobooth'
import { boothApi } from '@/api/boothApi'
import { clientApi } from '@/api/clientApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import { migrateDecorationElements } from '@/composables/useFrameSlots'
import { qrDataUrl } from '@shared/composables/qrImage'
import { createCharge, fetchStatus } from '@/services/paymentGateway'

export function useKioskPayment({
  stage,
  selectedPreset,
  selectedFrameId,
  frameOptions,
  frameGeometry,
  frameLayout,
  displayPhotos,
  capturedPhotos,
  decorElements,
  stripText,
  selectedFilter,
  sessionToken,
  handoffToken,
  sessionId,
  sessionNumber,
  isContinuing,
  isReleasing,
  authRequired,
  resetPose,
  resetDecoration
}) {
  const sessionCode = computed(() => sessionNumber.value ? `ANGKASA-${String(sessionNumber.value).padStart(4, '0')}` : 'ANGKASA--')
  const paymentData = ref(null)
  const paymentQrUrl = ref('')
  const paymentQrPayload = computed(() => paymentData.value?.qrPayload || '')
  const paymentQrUrls = computed(() => paymentData.value?.qrUrl
    ? [{ name: 'generate-qr-code', label: 'Tautan QRIS', url: paymentData.value.qrUrl }]
    : [])
  const isSimulatedQris = computed(() => Boolean(paymentData.value?.isSimulated))
  const paymentStatusLabel = ref('Menunggu')
  const paymentNow = ref(Date.now())
  const paymentCountdown = computed(() => {
    if (!paymentData.value?.expiredAt) return '--:--'
    const seconds = Math.max(0, Math.floor((new Date(paymentData.value.expiredAt).getTime() - paymentNow.value) / 1000))
    return `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`
  })

  const isLocalNetwork = computed(() => {
    const hostnameValue = window.location.hostname
    return hostnameValue === 'localhost' || hostnameValue === '127.0.0.1' || /^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.)/.test(hostnameValue)
  })
  const networkHost = computed(() => {
    if (!isLocalNetwork.value) {
      return window.location.host
    }
    const hostnameValue = window.location.hostname
    return `${hostnameValue === 'localhost' ? '192.168.1.12' : hostnameValue}:5173`
  })
  const mobileEditorUrl = computed(() => {
    if (!sessionToken.value) return ''
    const handoff = handoffToken.value ? `&handoff_token=${encodeURIComponent(handoffToken.value)}` : ''
    return `${decorationOrigin.value}/editor?share_token=${encodeURIComponent(sessionToken.value)}${handoff}&package=${encodeURIComponent(selectedPreset.value?.name || 'Standard')}&frameLayout=${encodeURIComponent(frameLayout.value)}`
  })
  const decorationOrigin = computed(() => {
    const configured = import.meta.env.VITE_DECORATION_URL
    if (configured) {
      return stripTrailingSlash(configured)
    }
    if (isLocalNetwork.value) {
      return `http://${networkHost.value.replace(/:\d+$/, ':5175')}`
    }
    return appUrl('decoration')
  })
  const shareUrl = computed(() => sessionToken.value ? `${decorationOrigin.value}/share/${sessionToken.value}` : '#')
  const dashboardOrigin = computed(() => {
    const configured = import.meta.env.VITE_DASHBOARD_URL
    if (configured) {
      return stripTrailingSlash(configured)
    }
    if (isLocalNetwork.value) {
      return `http://${networkHost.value.replace(/:\d+$/, ':5174')}`
    }
    return appUrl('dashboard')
  })
  const dashboardUrl = computed(() => `${dashboardOrigin.value}/`)
  const mobileEditorQR = ref('')

  const printProgress = ref(0)
  const printRequestedAt = ref(null)

  let paymentTimer = null
  let paymentTick = 0
  let isCompletingPayment = false

  async function loadKioskData() {
    const hasBoothToken = Boolean(localStorage.getItem('angkasa_booth_token'))
    if (!hasBoothToken) {
      authRequired.value = true
      return
    }

    try {
      const list = await fetchPresets()
      if (!selectedPreset.value && list.length) {
        selectedPreset.value = list[0]
      }
    } catch (e) {
      console.warn('Gagal memuat preset dari API:', e)
    }

    try {
      await fetchBoothStatus()
    } catch (e) {
      console.warn('Gagal memuat status booth dari API:', e)
    }
  }

  async function continueAfterPhotos() {
    if (isContinuing.value) return
    isContinuing.value = true

    try {
      if (! sessionToken.value) {
        const response = await boothApi.createSession(selectedPreset.value.id, selectedFrameId.value || null)
        sessionToken.value = response?.data?.share_token || ''
        handoffToken.value = response?.data?.handoff_token || ''
        sessionId.value = response?.data?.id || ''
        sessionNumber.value = response?.data?.session_number ?? null
      }

      if (sessionToken.value) {
        await clientApi.savePhotos(sessionToken.value, {
          preset: selectedPreset.value?.name,
          photos: displayPhotos.value
        })
      }

      stage.value = 'qr-connect'
    } catch (e) {
      console.warn('Failed to create/sync session:', e)
      showToast('Gagal membuat sesi. Foto masih tersimpan, coba lagi.', 'error')
    } finally {
      isContinuing.value = false
    }
  }

  async function startPayment() {
    if (!sessionToken.value) {
      showToast('Sesi belum dibuat di server. Ulangi pengambilan foto.', 'error')
      return
    }

    if (paymentData.value) {
      stage.value = 'payment'
      return
    }

    try {
      const current = await clientApi.getDecoration(sessionToken.value)
      const currentData = { ...(current?.data?.decoration_data || {}) }
      // Foto sudah tersimpan sebagai URL Cloudinary di session.photos.
      delete currentData.photos

      await clientApi.saveDecoration(sessionToken.value, {
        ...currentData,
        decor_elements: decorElements.value,
        strip_text: stripText.value,
        filter: selectedFilter.value,
        frame_asset_id: selectedFrameId.value || currentData.frame_asset_id
      })

      paymentData.value = await createCharge(sessionToken.value)
      stage.value = 'payment'
    } catch (e) {
      console.warn('Failed to start payment:', e)
      showToast(e?.message || 'Gagal membuat tagihan. Coba lagi.', 'error')
    }
  }

  async function completePaidSession() {
    if (isCompletingPayment || stage.value !== 'payment') return
    isCompletingPayment = true

    try {
      const current = await clientApi.getDecoration(sessionToken.value)
      const decorationData = current?.data?.decoration_data || {}
      const editorFrameId = decorationData.frame_asset_id

      if (editorFrameId && frameOptions.value.some(option => option.asset_id === editorFrameId)) {
        selectedFrameId.value = editorFrameId
      }

      const elements = decorationData.decor_elements || []
      decorElements.value = migrateDecorationElements(elements, displayPhotos.value.length, frameGeometry.value)
      stripText.value = decorationData.strip_text || ''
      if (decorationData.filter) selectedFilter.value = decorationData.filter
    } catch (e) {
      console.warn('Failed to load decoration for print:', e)
      decorElements.value = []
    }

    stage.value = 'print-success'
    isCompletingPayment = false
    printProgress.value = 10
    showToast('Pembayaran berhasil diverifikasi!')

    // Catat print_requested_at dan otomatis trigger print dialog/kiosk printing
    printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    setTimeout(() => {
      triggerBrowserPrint()
    }, 600)

    const timer = setInterval(() => {
      if (printProgress.value < 100) {
        printProgress.value += 20
      } else {
        clearInterval(timer)
        showToast('Cetak foto selesai!')
      }
    }, 400)
  }

  function triggerBrowserPrint() {
    printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    window.print()
    showToast('Mencetak lembar photostrip fisik (print_requested_at tercatat)...', 'info')
  }

  function onBeforePrint() {
    if (!printRequestedAt.value) {
      printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    }
  }

  function onAfterPrint() {
    showToast('Sinyal cetak terkirim ke printer hardware!', 'success')
  }

  async function pollPaymentStatus() {
    if (!sessionToken.value) return
    try {
      const status = await fetchStatus(sessionToken.value)
      paymentStatusLabel.value = status.statusLabel
      if (status.isPaid) await completePaidSession()
    } catch (e) {
      console.warn('Gagal memeriksa status pembayaran:', e)
    }
  }

  function resetSession() {
    resetPose()
    stage.value = 'idle'
    printProgress.value = 0
    printRequestedAt.value = null
    resetDecoration()
    sessionToken.value = ''
    handoffToken.value = ''
    sessionId.value = ''
    sessionNumber.value = null
    paymentData.value = null
    paymentStatusLabel.value = 'Menunggu'
  }

  function finishSession() {
    resetSession()
  }

  async function finishAndFreeBooth() {
    if (!sessionId.value) {
      showToast('Sesi belum tersinkron ke server. Tunggu sebentar lalu coba lagi.', 'error')
      return
    }

    isReleasing.value = true
    const currentCode = sessionCode.value

    try {
      // force: true — kalau pengunjung belum scan QR, sesi dibatalkan dan
      // bilik tetap bisa dipakai untuk antrean berikutnya (AB-79).
      await boothApi.releaseSession(sessionId.value, { force: true })
      resetSession()
      showToast(`Sesi ${currentCode} tervalidasi. Bilik kamera siap untuk antrean berikutnya.`, 'success', 6000)
    } catch (e) {
      showToast(e?.message || 'Validasi kasir gagal. Coba lagi.', 'error')
    } finally {
      isReleasing.value = false
    }
  }

  /**
   * Lanjutkan sesi yang tertinggal (mis. setelah refresh / timeout layar).
   * Backend mengembalikan sesi aktif milik kiosk; QR sesi ditampilkan lagi
   * supaya pengunjung bisa melanjutkan di HP (AB-79).
   */
  async function resumeSession() {
    try {
      const response = await boothApi.getCurrentSession()
      const data = response?.data

      if (!data) return false

      const snapshot = data.preset || {}

      sessionToken.value = data.share_token || ''
      handoffToken.value = data.handoff_token || ''
      sessionId.value = data.id || ''
      sessionNumber.value = data.session_number ?? null
      selectedPreset.value = {
        id: '',
        name: snapshot.name || 'Paket Foto',
        price: Number(snapshot.price_idr || 0),
        poses: Number(snapshot.photo_count || 0),
        frameLayout: snapshot.layout?.frame_layout || 'single',
        frameGeometry: snapshot.frame_geometry || null,
      }
      selectedFrameId.value = snapshot.selected_frame_id || ''
      stage.value = 'qr-connect'

      showToast(`Sesi ${sessionCode.value} dilanjutkan.`, 'info', 4000)

      return true
    } catch (e) {
      console.warn('Gagal melanjutkan sesi terakhir:', e)
      return false
    }
  }

  watch(mobileEditorUrl, async (url) => {
    mobileEditorQR.value = await qrDataUrl(url)
  }, { immediate: true })

  watch([() => paymentData.value?.qrUrl, paymentQrPayload], async ([url, payload]) => {
    paymentQrUrl.value = url || (payload ? await qrDataUrl(payload) : '')
  }, { immediate: true })

  watch([stage, sessionToken], async ([currentStage, token]) => {
    if (currentStage !== 'qr-connect' || !token || paymentData.value) return
    try {
      paymentData.value = await createCharge(token)
      paymentStatusLabel.value = 'Menunggu'
    } catch (e) {
      console.warn('Gagal membuat tagihan QRIS:', e)
      showToast('Bayar juga bisa lewat HP', 'info')
    }
  })

  watch(stage, (value) => {
    if (paymentTimer) {
      clearInterval(paymentTimer)
      paymentTimer = null
    }
    paymentTick = 0
    if (value !== 'payment') return

    paymentNow.value = Date.now()
    pollPaymentStatus()
    paymentTimer = setInterval(() => {
      paymentNow.value = Date.now()
      paymentTick += 1
      if (paymentTick % 10 === 0) pollPaymentStatus()
    }, 1000)
  })

  onUnmounted(() => {
    if (paymentTimer) clearInterval(paymentTimer)
  })

  return {
    // session
    sessionCode,
    // payment
    paymentData,
    paymentQrUrl,
    paymentQrPayload,
    paymentQrUrls,
    isSimulatedQris,
    paymentStatusLabel,
    paymentCountdown,
    // tautan & QR
    isLocalNetwork,
    networkHost,
    decorationOrigin,
    dashboardOrigin,
    dashboardUrl,
    mobileEditorUrl,
    mobileEditorQR,
    shareUrl,
    // cetak
    printProgress,
    printRequestedAt,
    // action
    loadKioskData,
    continueAfterPhotos,
    startPayment,
    completePaidSession,
    triggerBrowserPrint,
    onBeforePrint,
    onAfterPrint,
    pollPaymentStatus,
    resetSession,
    finishSession,
    finishAndFreeBooth,
    resumeSession
  }
}
