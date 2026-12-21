import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { createRenderer } from 'vue'

let dashboardApi
let useRiwayat
let clearRiwayatCache

const { createApp } = createRenderer({
  patchProp() {},
  insert() {},
  remove() {},
  createElement: (tag) => ({ tag }),
  createText: (text) => ({ text }),
  createComment: (text) => ({ comment: text }),
  setText() {},
  setElementText() {},
  parentNode: () => null,
  nextSibling: () => null
})

// usePhotobooth membaca localStorage saat dimuat — stub sebelum import dinamis.
beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  ;({ dashboardApi } = await import('../api/dashboardApi'))
  ;({ useRiwayat, clearRiwayatCache } = await import('../composables/useRiwayat'))
})

const mountedApps = []

function mountComposable() {
  let result
  const app = createApp({
    setup() {
      result = useRiwayat()
      return () => null
    }
  })
  app.mount({})
  mountedApps.push(app)
  return result
}

function row(id, overrides = {}) {
  return {
    id,
    _id: `raw-${id}`,
    customer_name: 'Budi',
    preset: { name: 'Paket A', category: 'Photostrip' },
    created_at_formatted: '21 Dec 2026, 17:00 WIB',
    payment: { id: `inv-${id}`, method: 'QRIS', status: 'PAID' },
    amount: 35000,
    status: 'DONE',
    status_label: 'Lunas',
    booth_held: false,
    print_status: 'Tercetak',
    download_count: 2,
    preview_image_url: null,
    ...overrides
  }
}

function sessionsResponse(id, { page = 1, ...overrides } = {}) {
  return {
    data: [row(id, overrides)],
    meta: {
      current_page: page,
      per_page: 10,
      total: 1,
      total_pages: 1,
      has_next_page: false,
      has_prev_page: page > 1
    }
  }
}

const flush = () => new Promise((resolve) => setTimeout(resolve, 0))

let now = 1_000_000

beforeEach(() => {
  clearRiwayatCache()
  now = 1_000_000
  vi.spyOn(Date, 'now').mockImplementation(() => now)
})

afterEach(() => {
  while (mountedApps.length) mountedApps.pop().unmount()
  clearRiwayatCache()
  vi.restoreAllMocks()
})

describe('useRiwayat cache', () => {
  it('memuat sekali, prefetch tab status lain, lalu pindah tab dan mount ulang tanpa fetch', async () => {
    const statuses = []
    const spy = vi.spyOn(dashboardApi, 'getSessions').mockImplementation(async ({ status = '' } = {}) => {
      statuses.push(status)
      return sessionsResponse(status === '' ? 'S-SEMUA' : `S-${status.toUpperCase()}`)
    })

    const riwayat = mountComposable()
    await riwayat.fetchSessions(1)
    await flush()

    expect(spy).toHaveBeenCalledTimes(5)
    expect(statuses.sort()).toEqual(['', 'Dibatalkan', 'Kedaluwarsa', 'Lunas', 'Proses'].sort())
    expect(riwayat.sessions.value[0].id).toBe('S-SEMUA')
    expect(riwayat.isLoading.value).toBe(false)

    await riwayat.handleStatusChange('Lunas')
    await flush()
    expect(riwayat.sessions.value[0].id).toBe('S-LUNAS')
    expect(spy).toHaveBeenCalledTimes(5)

    const remounted = mountComposable()
    expect(remounted.sessions.value[0].id).toBe('S-SEMUA')
    await remounted.fetchSessions(1)
    await flush()
    expect(spy).toHaveBeenCalledTimes(5)
  })

  it('menampilkan cache basi dulu sambil refresh di belakang layar', async () => {
    let version = 1
    const spy = vi.spyOn(dashboardApi, 'getSessions').mockImplementation(async ({ status = '' } = {}) => {
      if (status !== '') return sessionsResponse(`T-${status.toUpperCase()}`)
      return sessionsResponse(`S-V${version}`)
    })

    const riwayat = mountComposable()
    await riwayat.fetchSessions(1)
    await flush()
    expect(riwayat.sessions.value[0].id).toBe('S-V1')

    now += 31_000
    version = 2
    let resolveSlow
    const slow = new Promise((resolve) => {
      resolveSlow = resolve
    })
    const callsBefore = spy.mock.calls.length
    spy.mockImplementation(({ status = '' } = {}) => {
      if (status !== '') return Promise.resolve(sessionsResponse(`T-${status.toUpperCase()}`))
      return slow
    })

    const refresh = riwayat.fetchSessions(1)
    await flush()
    expect(riwayat.sessions.value[0].id).toBe('S-V1')
    expect(riwayat.isLoading.value).toBe(false)

    resolveSlow(sessionsResponse('S-V2'))
    await refresh
    expect(riwayat.sessions.value[0].id).toBe('S-V2')
    expect(spy.mock.calls.length).toBe(callsBefore + 1)
  })

  it('mengabaikan respons lama saat user pindah tab sebelum request selesai', async () => {
    let resolveSemua
    let resolveLunas
    vi.spyOn(dashboardApi, 'getSessions').mockImplementation(({ status = '' } = {}) => {
      if (status === '') {
        return new Promise((resolve) => {
          resolveSemua = resolve
        })
      }
      if (status === 'Lunas') {
        return new Promise((resolve) => {
          resolveLunas = resolve
        })
      }
      return Promise.resolve(sessionsResponse(`OTHER-${status}`))
    })

    const riwayat = mountComposable()
    const first = riwayat.fetchSessions(1)
    const second = riwayat.handleStatusChange('Lunas')

    resolveLunas(sessionsResponse('LUNAS-1'))
    await second
    expect(riwayat.sessions.value[0].id).toBe('LUNAS-1')
    expect(riwayat.isLoading.value).toBe(false)

    resolveSemua(sessionsResponse('SEMUA-1'))
    await first
    expect(riwayat.sessions.value[0].id).toBe('LUNAS-1')
  })

  it('menyimpan baris lama dan menampilkan error saat refresh gagal', async () => {
    const spy = vi.spyOn(dashboardApi, 'getSessions').mockResolvedValue(sessionsResponse('S-1'))

    const riwayat = mountComposable()
    await riwayat.fetchSessions(1)
    await flush()

    now += 31_000
    spy.mockRejectedValue(new Error('network down'))
    await riwayat.fetchSessions(1)

    expect(riwayat.sessions.value[0].id).toBe('S-1')
    expect(riwayat.errorMessage.value).toBe('Gagal memuat riwayat transaksi dari server')
    expect(riwayat.isLoading.value).toBe(false)
  })
})

describe('useRiwayat mutasi dan ringkasan', () => {
  it('membatalkan sesi lalu invalidasi cache dan memuat ulang daftar + ringkasan', async () => {
    let cancelled = false
    const sessionsSpy = vi.spyOn(dashboardApi, 'getSessions').mockImplementation(async ({ status = '' } = {}) => {
      if (status !== '') return sessionsResponse(`T-${status.toUpperCase()}`)
      return sessionsResponse(
        cancelled ? 'S-BATAL' : 'S-AKTIF',
        cancelled ? { status: 'CANCELLED', status_label: 'Dibatalkan' } : { status: 'ACTIVE', status_label: 'Proses' }
      )
    })
    const cancelSpy = vi.spyOn(dashboardApi, 'cancelSession').mockImplementation(async () => {
      cancelled = true
      return { status: 'success' }
    })
    let summaryCalls = 0
    const summarySpy = vi.spyOn(dashboardApi, 'getDashboardSummary').mockImplementation(async () => {
      summaryCalls += 1
      return {
        data: {
          summary: {
            today: { sessions: summaryCalls, revenue: 45000, revenue_formatted: 'Rp 45.000', prints: 4 }
          }
        }
      }
    })

    const riwayat = mountComposable()
    await riwayat.fetchSessions(1)
    await flush()
    await riwayat.loadTodaySummary()
    expect(riwayat.todaySummary.value).toEqual({ sessions: 1, revenue: 'Rp 45.000', prints: 4 })

    const callsBefore = sessionsSpy.mock.calls.length
    await riwayat.cancelSession({ id: 'S-AKTIF', rawId: 'raw-S-AKTIF', statusCode: 'ACTIVE' })
    await flush()

    expect(cancelSpy).toHaveBeenCalledWith('raw-S-AKTIF')
    expect(sessionsSpy.mock.calls.length).toBeGreaterThan(callsBefore)
    expect(riwayat.sessions.value[0].id).toBe('S-BATAL')
    expect(riwayat.sessions.value[0].status).toBe('Dibatalkan')
    expect(summarySpy).toHaveBeenCalledTimes(2)
    expect(riwayat.todaySummary.value.sessions).toBe(2)
  })

  it('meng-cache ringkasan harian, dedupe request paralel, dan refresh saat force', async () => {
    const spy = vi.spyOn(dashboardApi, 'getDashboardSummary').mockResolvedValue({
      data: {
        summary: {
          today: { sessions: 3, revenue: 45000, revenue_formatted: 'Rp 45.000', prints: 6 }
        }
      }
    })

    const riwayat = mountComposable()
    await Promise.all([riwayat.loadTodaySummary(), riwayat.loadTodaySummary()])
    expect(spy).toHaveBeenCalledTimes(1)
    expect(riwayat.todaySummary.value).toEqual({ sessions: 3, revenue: 'Rp 45.000', prints: 6 })

    await riwayat.loadTodaySummary()
    expect(spy).toHaveBeenCalledTimes(1)

    now += 61_000
    await riwayat.loadTodaySummary()
    expect(spy).toHaveBeenCalledTimes(2)

    await riwayat.loadTodaySummary({ force: true })
    expect(spy).toHaveBeenCalledTimes(3)
  })
})
