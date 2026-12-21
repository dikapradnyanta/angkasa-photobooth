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
  useMobileEditorText,
  useMobileEditorFilters,
  useMobileEditorSync,
  useMobileEditorGestures,
  useCanvasZoom
} from '@shared/composables/useMobileEditor'
import clientApi from '@/api/clientApi'

export function useMobileEditor(route) {
  const session = useMobileEditorSession(route)
  const nav = useMobileEditorNav()
  const decor = useMobileEditorDecor(session.exclusiveStickers)
  const text = useMobileEditorText(decor.decorElements, decor.selectedElementId, decor.selectedTextToPlace)
  const filter = useMobileEditorFilters()
  const sync = useMobileEditorSync({
    clientApi, ...session, ...nav, ...decor, ...text, ...filter
  })
  const zoom = useCanvasZoom()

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

  return { ...session, ...nav, ...decor, ...text, ...filter, ...sync, ...zoom, sendToKiosk }
}
