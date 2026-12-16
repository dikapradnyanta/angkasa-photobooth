/**
 * useMobileEditorPayment — pembuatan tagihan QRIS + polling status pembayaran.
 * KHUSUS app decoration (app booth tidak punya layar pembayaran).
 */
import { ref, computed, watch, onUnmounted } from 'vue'
import { qrDataUrl, simulatedQrisPayload } from '@shared/composables/qrImage'
import { showToast } from '@/composables/usePhotobooth'

const PAYMENT_POLL_BASE_MS = 10000
const PAYMENT_POLL_MAX_MS = 30000

export function useMobileEditorPayment({ clientApi, shareToken, screen }) {
  const paymentData = ref(null)
  const paymentQrUrl = ref('')
  const paymentQrPayload = computed(() => {
    const data = paymentData.value
    if (!data) return ''
    return data.qr_string || simulatedQrisPayload(data.order_id || data.invoice_ref, data.amount_idr)
  })
  // Cuma 1 tautan yang dipakai: QR dari aksi "generate-qr-code" (v2 dicadangkan).
  const paymentQrUrls = computed(() => {
    const url = paymentData.value?.qr_url || paymentData.value?.qr_url_v2
    return url ? [{ name: 'generate-qr-code', label: 'Tautan QRIS', url }] : []
  })
  const isSimulatedQris = computed(() => Boolean(paymentData.value && !paymentData.value.qr_url && !paymentData.value.qr_url_v2))
  const paymentError = ref('')
  const isPaid = ref(false)
  const paymentPollingTimer = ref(null)
  let paymentPollErrors = 0

  function stopPaymentPolling() {
    if (paymentPollingTimer.value) {
      clearInterval(paymentPollingTimer.value)
      paymentPollingTimer.value = null
    }
  }

  function startPaymentPolling() {
    stopPaymentPolling()
    const delay = Math.min(PAYMENT_POLL_BASE_MS + paymentPollErrors * PAYMENT_POLL_BASE_MS, PAYMENT_POLL_MAX_MS)
    paymentPollingTimer.value = setInterval(pollPaymentStatus, delay)
  }

  async function pollPaymentStatus() {
    if (!shareToken.value || isPaid.value) return
    try {
      const response = await clientApi.paymentStatus(shareToken.value)
      paymentPollErrors = 0
      if (response?.data?.is_paid === true || response?.data?.status === 'PAID') {
        isPaid.value = true
        stopPaymentPolling()
      } else {
        startPaymentPolling()
      }
    } catch (e) {
      console.warn('Gagal memeriksa status pembayaran:', e)
      paymentPollErrors += 1
      startPaymentPolling()
    }
  }

  watch([() => paymentData.value?.qr_url, paymentQrPayload], async ([url, payload]) => {
    paymentQrUrl.value = url || (payload ? await qrDataUrl(payload, 224) : '')
  }, { immediate: true })

  watch(screen, async (value) => {
    stopPaymentPolling()
    paymentPollErrors = 0
    if (value !== 'payment') return

    paymentError.value = ''
    if (!shareToken.value) {
      paymentError.value = 'Sesi tidak ditemukan.'
      return
    }

    if (!paymentData.value) {
      try {
        const response = await clientApi.charge(shareToken.value, 'QRIS')
        paymentData.value = response?.data || null
      } catch (e) {
        paymentError.value = e?.message || 'Gagal membuat tagihan QRIS.'
        showToast(paymentError.value, 'error')
      }
    }

    await pollPaymentStatus()
    if (!isPaid.value) {
      startPaymentPolling()
    }
  })

  onUnmounted(stopPaymentPolling)

  return {
    paymentData,
    paymentQrUrl,
    paymentQrPayload,
    paymentQrUrls,
    isSimulatedQris,
    paymentError,
    isPaid,
    startPaymentPolling,
    pollPaymentStatus
  }
}
