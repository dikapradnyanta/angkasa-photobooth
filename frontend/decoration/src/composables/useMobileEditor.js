/**
 * useMobileEditor — wiring level app decoration.
 * Inti editor dekorasi ada di @shared/composables/useMobileEditor; yang membedakan
 * adalah tukar token handoff, layar pembayaran QRIS, dan kunci dekorasi.
 */
import { ref, onMounted } from 'vue'
import {
  useMobileEditorSession,
  useMobileEditorNav,
  useMobileEditorDecor,
  useMobileEditorText,
  useMobileEditorFilters,
  useMobileEditorSync,
  useMobileEditorGestures,
  useCanvasZoom
} from '@shared/composables/useMobileEditor'
import { useMobileEditorPayment } from '@/composables/useMobileEditorPayment'
import { showToast } from '@/composables/usePhotobooth'
import clientApi from '@/api/clientApi'

export function useMobileEditor(route, router) {
  const session = useMobileEditorSession(route)
  const nav = useMobileEditorNav()
  const isLocked = ref(false)
  const isLocking = ref(false)
  const decorationSaved = ref(false)
  const decor = useMobileEditorDecor(session.exclusiveStickers, isLocked)
  const text = useMobileEditorText(decor.decorElements, decor.selectedElementId, decor.selectedTextToPlace)
  const filter = useMobileEditorFilters()
  const sync = useMobileEditorSync({
    clientApi, ...session, ...nav, ...decor, ...text, ...filter, isLocked
  })
  const payment = useMobileEditorPayment({
    clientApi,
    shareToken: session.shareToken,
    screen: nav.screen
  })
  const zoom = useCanvasZoom({ min: 0.1, initial: 1 })

  useMobileEditorGestures()

  onMounted(async () => {
    if (route.query.handoff_token) {
      try {
        const exchange = await clientApi.handoffExchange(route.query.handoff_token)
        const clientToken = exchange?.data?.client_token || ''
        if (clientToken) {
          session.exchangedToken.value = clientToken
          router.replace({
            query: { ...route.query, share_token: clientToken, handoff_token: undefined }
          })
        }
      } catch (e) {
        console.warn('Handoff exchange failed:', e)
        showToast('QR handoff tidak valid atau kedaluwarsa. Minta operator untuk sesi baru.', 'error')
      }
    }

    await sync.loadSessionData()
  })

  async function saveCurrentDecoration() {
    await sync.saveCurrentDecoration()
    decorationSaved.value = true
  }

  async function sendToKiosk() {
    if (isLocked.value) return
    try {
      await saveCurrentDecoration()
    } catch (e) {
      console.warn('Could not sync decoration:', e)
      showToast(e?.message || 'Gagal menyimpan dekorasi. Coba lagi.', 'error')
      return
    }
    nav.screen.value = 'payment'
  }

  async function finishDecoration() {
    if (isLocked.value || isLocking.value) return
    isLocking.value = true
    payment.paymentError.value = ''
    const goToShare = () => {
      isLocked.value = true
      router.push({ name: 'share-download', params: { token: session.shareToken.value } })
    }
    try {
      // Setelah lunas, sesi langsung DONE (terminal) dan tautan /share/{token}
      // sudah aktif 24 jam. Endpoint tulis client menolak sesi terminal dengan
      // 410 SESSION_ENDED, jadi langsung buka halaman unduh tanpa save/lock.
      if (payment.sessionStatus.value === 'DONE') {
        goToShare()
        return
      }
      if (!decorationSaved.value) await saveCurrentDecoration()
      await clientApi.lockDecoration(session.shareToken.value)
      goToShare()
      showToast('Dekorasi dikunci. Minta admin booth untuk membuka kembali.', 'success', 5000)
    } catch (e) {
      if (payment.isPaid.value && e?.payload?.error?.code === 'SESSION_ENDED') {
        goToShare()
        return
      }
      payment.paymentError.value = e?.message || 'Gagal mengunci dekorasi. Coba lagi.'
      showToast(payment.paymentError.value, 'error')
    } finally {
      isLocking.value = false
    }
  }

  return {
    ...session,
    ...nav,
    ...decor,
    ...text,
    ...filter,
    ...sync,
    ...payment,
    ...zoom,
    isLocked,
    isLocking,
    decorationSaved,
    saveCurrentDecoration,
    sendToKiosk,
    finishDecoration
  }
}
