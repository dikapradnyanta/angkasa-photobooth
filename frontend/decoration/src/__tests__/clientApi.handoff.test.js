import { afterEach, describe, expect, it, vi } from 'vitest'
import { clientApi } from '../api/clientApi'

describe('clientApi handoff', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('menukar handoff token lewat POST body', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ data: { client_token: 'client-123' } })
    })
    vi.stubGlobal('fetch', fetchMock)

    const result = await clientApi.handoffExchange('handoff-abc')

    expect(result.data.client_token).toBe('client-123')
    const [url, options] = fetchMock.mock.calls[0]
    expect(url).toMatch(/\/client\/handoff\/exchange$/)
    expect(options.method).toBe('POST')
    expect(JSON.parse(options.body)).toEqual({ handoff_token: 'handoff-abc' })
    expect(options.headers['X-Client-Token']).toBeUndefined()
  })
})
