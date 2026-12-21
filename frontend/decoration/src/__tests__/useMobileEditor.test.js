import { beforeAll, describe, expect, it, vi } from 'vitest'

let useMobileEditor
let clientApi

beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  ;({ useMobileEditor } = await import('../composables/useMobileEditor'))
  clientApi = (await import('../api/clientApi')).default
})

function makeEditor() {
  const route = { query: { share_token: 'tok-share-123' } }
  const router = { push: vi.fn() }
  const editor = useMobileEditor(route, router)
  return { editor, router }
}

describe('useMobileEditor.finishDecoration', () => {
  it('langsung membuka halaman share saat sesi sudah DONE tanpa memanggil lock', async () => {
    const { editor, router } = makeEditor()
    editor.sessionStatus.value = 'DONE'
    const lockSpy = vi.spyOn(clientApi, 'lockDecoration')

    await editor.finishDecoration()

    expect(lockSpy).not.toHaveBeenCalled()
    expect(router.push).toHaveBeenCalledWith({
      name: 'share-download',
      params: { token: 'tok-share-123' }
    })
    lockSpy.mockRestore()
  })

  it('tetap membuka halaman share bila lock ditolak 410 SESSION_ENDED setelah lunas', async () => {
    const { editor, router } = makeEditor()
    editor.decorationSaved.value = true
    editor.isPaid.value = true
    const lockSpy = vi.spyOn(clientApi, 'lockDecoration').mockRejectedValue({
      status: 410,
      payload: { error: { code: 'SESSION_ENDED', message: 'Sesi sudah berakhir dan tidak bisa diakses.' } }
    })

    await editor.finishDecoration()

    expect(router.push).toHaveBeenCalledWith({
      name: 'share-download',
      params: { token: 'tok-share-123' }
    })
    expect(editor.paymentError.value).toBe('')
    lockSpy.mockRestore()
  })
})
