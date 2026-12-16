import { beforeAll, describe, expect, it, vi } from 'vitest'
import { dashboardApi } from '../api/dashboardApi'

// usePhotobooth membaca localStorage saat dimuat — stub sebelum import dinamis.
let useSessionExport

beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  useSessionExport = await import('../composables/useSessionExport')
})

describe('useSessionExport', () => {
  it('mengambil semua halaman sesi sampai has_next_page false', async () => {
    const spy = vi.spyOn(dashboardApi, 'getSessions')
      .mockResolvedValueOnce({
        data: [{ id: 'S1' }],
        meta: { current_page: 1, has_next_page: true }
      })
      .mockResolvedValueOnce({
        data: [{ id: 'S2' }],
        meta: { current_page: 2, has_next_page: false }
      })

    const { sessions, isTruncated } = await useSessionExport.fetchAllSessions({ limit: 100 })

    expect(sessions.map(s => s.id)).toEqual(['S1', 'S2'])
    expect(isTruncated).toBe(false)
    expect(spy).toHaveBeenCalledTimes(2)
    expect(spy.mock.calls[1][0].page).toBe(2)
    spy.mockRestore()
  })

  it('menandai terpotong saat server tidak memberi metadata halaman', async () => {
    const rows = Array.from({ length: 100 }, (_, i) => ({ id: `S${i}` }))
    const spy = vi.spyOn(dashboardApi, 'getSessions')
      .mockResolvedValue({ data: rows, meta: { current_page: 1 } })

    const { sessions, isTruncated } = await useSessionExport.fetchAllSessions({ limit: 100 })

    expect(sessions).toHaveLength(100)
    expect(isTruncated).toBe(true)
    expect(spy).toHaveBeenCalledTimes(1)
    spy.mockRestore()
  })

  it('menyusun CSV dengan header dan sel ter-escape', () => {
    expect(useSessionExport.csvCell('a"b')).toBe('"a""b"')
    const csv = useSessionExport.sessionsToCsv([
      { id: 'S1', customer_name: 'Budi', preset: { name: 'Paket' }, created_at_formatted: '2026-01-01', amount: 35000, status_label: 'Lunas' }
    ])
    expect(csv.split('\n')).toHaveLength(2)
    expect(csv).toContain('"S1"')
    expect(csv).toContain('"Paket"')
  })

  it('menghitung tanggal Jakarta memakai offset hari yang diminta', () => {
    expect(useSessionExport.jakartaDate(0)).toMatch(/^\d{4}-\d{2}-\d{2}$/)
  })
})
