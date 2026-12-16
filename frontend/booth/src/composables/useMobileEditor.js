/**
 * useMobileEditor — wiring level app booth.
 * Inti editor dekorasi ada di @shared/composables/useMobileEditor; yang membedakan
 * hanya alur selesai booth (langsung kembali ke bilik foto, tanpa pembayaran).
 */
import { onMounted } from 'vue'
import {
  useMobileEditorSession,
  useMobileEditorNav,
  useMobileEditorDecor,
  useMobileEditorSync,
  useMobileEditorGestures
} from '@shared/composables/useMobileEditor'
import clientApi from '@/api/clientApi'

export function useMobileEditor(route) {
  const session = useMobileEditorSession(route)
  const nav = useMobileEditorNav()
  const decor = useMobileEditorDecor(session.exclusiveStickers)
  const sync = useMobileEditorSync({ clientApi, ...session, ...nav, ...decor })

  useMobileEditorGestures()

  onMounted(() => {
    sync.loadSessionData()
  })

  async function sendToKiosk() {
    if (session.shareToken.value) {
      try {
        await sync.saveCurrentDecoration()
      } catch (e) {
        console.warn('Could not sync decoration:', e)
      }
    }
    nav.screen.value = 'success'
  }

  return { ...session, ...nav, ...decor, ...sync, sendToKiosk }
}
