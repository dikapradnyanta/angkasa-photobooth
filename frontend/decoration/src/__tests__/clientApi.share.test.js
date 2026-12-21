import { afterEach, describe, expect, it, vi } from 'vitest'
import { clientApi } from '../api/clientApi'

describe('clientApi shareData', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('errornya membawa status HTTP agar halaman share bisa membedakan 404/410', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: false,
      status: 410,
      json: async () => ({ error: { code: 'SHARE_LINK_EXPIRED', message: 'Tautan unduh foto sudah kedaluwarsa.', expired_at: '2026-12-17T10:00:00+07:00' } })
    })
    vi.stubGlobal('fetch', fetchMock)

    await expect(clientApi.shareData('token-lama')).rejects.toMatchObject({
      status: 410,
      message: 'Tautan unduh foto sudah kedaluwarsa.'
    })
  })

  it('respons 200 diteruskan apa adanya', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ data: { status: 'DONE', photo_count: 4 } })
    })
    vi.stubGlobal('fetch', fetchMock)

    const result = await clientApi.shareData('token-ok')

    expect(result.data.photo_count).toBe(4)
  })
})
