import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { dashboardApi } from '../api/dashboardApi'

function response(body, { status = 200, etag = null } = {}) {
  return {
    status,
    ok: status >= 200 && status < 300,
    headers: { get: (name) => (name.toLowerCase() === 'etag' ? etag : null) },
    json: async () => body
  }
}

describe('dashboardApi ETag', () => {
  beforeEach(() => {
    vi.stubGlobal('localStorage', {
      getItem: () => 'test-token',
      setItem: vi.fn(),
      removeItem: vi.fn()
    })
  })

  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('mengirim If-None-Match pada request kedua dan memakai ulang body cache untuk 304', async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(response({ data: { ok: true } }, { etag: '"v1"' }))
      .mockResolvedValueOnce(response(null, { status: 304, etag: '"v1"' }))
    vi.stubGlobal('fetch', fetchMock)

    const first = await dashboardApi.getDashboardSummary({ range: 'Harian' })
    expect(first).toEqual({ data: { ok: true } })
    expect(fetchMock.mock.calls[0][1].headers['If-None-Match']).toBeUndefined()

    const second = await dashboardApi.getDashboardSummary({ range: 'Harian' })
    expect(second).toEqual({ data: { ok: true } })
    expect(fetchMock.mock.calls[1][1].headers['If-None-Match']).toBe('"v1"')
  })
})
