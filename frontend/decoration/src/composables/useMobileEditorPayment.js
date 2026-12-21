/**
 * useMobileEditorPayment — QRIS tagihan + polling status pembayaran.
 *
 * KHUSUS app decoration (app booth tidak punya layar pembayaran).
 *
 * Tagihan dibuat di kiosk (layar "qr-connect") sebelum user buka HP-nya, jadi
 * app dekorasi TIDAK membuat tagihan baru: dia pakai tagihan yang sudah ada
 * lewat endpoint status. `charge` hanya dipanggil kalau memang belum ada
 * tagihan (mis. user membuka /editor langsung tanpa lewat kiosk).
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
  // QR dirender dari qr_string (payload QRIS asli), sama seperti kiosk.
  // qr_url adalah halaman web Midtrans, bukan isi QR.
  const paymentQrUrls = computed(() => {
    const url = paymentData.value?.qr_url || paymentData.value?.qr_url_v2
    return url ? [{ name: 'generate-qr-code', label: 'Tautan QRIS', url }] : []
  })
  const isSimulatedQris = computed(() => Boolean(paymentData.value && !paymentData.value.qr_url && !paymentData.value.qr_url_v2))
  const paymentError = ref('')
  const isPaid = ref(false)
  const sessionStatus = ref('')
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
      const data = response?.data || {}
      if (data.session_status) sessionStatus.value = data.session_status
      if (data.is_paid === true || data.status === 'PAID') {
        isPaid.value = true
        stopPaymentPolling()
        return
      }
      // Simpan data tagihan dari status supaya layar pembayaran tidak perlu
      // memanggil endpoint lain lagi.
      if (data.has_invoice) paymentData.value = data
    } catch (e) {
      console.warn('Gagal memeriksa status pembayaran:', e)
      paymentPollErrors += 1
    }
    startPaymentPolling()
  }

  watch([() => paymentData.value?.qr_string, paymentQrPayload], async ([, payload]) => {
    paymentQrUrl.value = payload ? await qrDataUrl(payload, 224) : ''
  }, { immediate: true })

  // Begitu pembayaran lunas, langsung tampilkan layar pembayaran berhasil
  // tanpa menunggu pengguna menekan tombol.
  watch(isPaid, (paid) => {
    if (paid && screen.value === 'payment') screen.value = 'success'
  })

  watch(screen, async (value) => {
    stopPaymentPolling()
    paymentPollErrors = 0
    if (value !== 'payment') return

    paymentError.value = ''
    if (!shareToken.value) {
      paymentError.value = 'Sesi tidak ditemukan.'
      return
    }

    // Pakai tagihan yang sudah dibuat kiosk; jangan charge dua kali.
    try {
      const response = await clientApi.paymentStatus(shareToken.value)
      const data = response?.data || {}
      if (data.has_invoice) {
        paymentData.value = data
      } else {
        // Belum ada tagihan sama sekali (user tidak lewat kiosk): buat satu.
        const chargeResponse = await clientApi.charge(shareToken.value, 'QRIS')
        paymentData.value = chargeResponse?.data || null
      }
    } catch (e) {
      paymentError.value = e?.message || 'Gagal memuat tagihan QRIS.'
      showToast(paymentError.value, 'error')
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
    sessionStatus,
    startPaymentPolling,
    pollPaymentStatus
  }
}
