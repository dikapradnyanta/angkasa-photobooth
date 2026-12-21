import { afterEach, describe, expect, it, vi } from 'vitest'
import { downloadPhotoResource, photoDownloadName } from '../composables/useShareDownload'

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
  vi.useRealTimers()
})

describe('photoDownloadName', () => {
  it('mempertahankan ekstensi dari URL Cloudinary', () => {
    expect(photoDownloadName('https://res.cloudinary.com/x/image/upload/a.png', 0, 'tok')).toBe('angkasa-pose-1-tok.png')
    expect(photoDownloadName('https://res.cloudinary.com/x/image/upload/a.jpg?v=1', 1, 'tok')).toBe('angkasa-pose-2-tok.jpg')
  })

  it('fallback ke png untuk data URL png dan jpg untuk lainnya', () => {
    expect(photoDownloadName('data:image/png;base64,abc', 0, 'tok')).toBe('angkasa-pose-1-tok.png')
    expect(photoDownloadName('data:image/jpeg;base64,abc', 0, 'tok')).toBe('angkasa-pose-1-tok.jpg')
  })
})

describe('downloadPhotoResource', () => {
  it('mengunduh URL Cloudinary lewat blob agar atribut download dihormati', async () => {
    vi.useFakeTimers()
    const link = { href: '', download: '', rel: '', click: vi.fn(), remove: vi.fn() }
    const appendChild = vi.fn()
    vi.stubGlobal('document', {
      createElement: vi.fn(() => link),
      body: { appendChild },
    })
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
      ok: true,
      blob: async () => new Blob(['foto']),
    }))
    vi.stubGlobal('URL', {
      createObjectURL: vi.fn(() => 'blob:foto'),
      revokeObjectURL: vi.fn(),
    })
    vi.stubGlobal('window', { open: vi.fn() })

    const ok = await downloadPhotoResource('https://res.cloudinary.com/x/image/upload/a.jpg', 'foto.jpg')

    expect(ok).toBe(true)
    expect(link.href).toBe('blob:foto')
    expect(link.download).toBe('foto.jpg')
    expect(link.click).toHaveBeenCalledOnce()
    expect(appendChild).toHaveBeenCalledWith(link)
    vi.runAllTimers()
    expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:foto')
  })

  it('membuka URL di tab baru kalau fetch gagal', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('CORS')))
    const open = vi.fn()
    vi.stubGlobal('window', { open })

    const ok = await downloadPhotoResource('https://res.cloudinary.com/x/image/upload/a.jpg', 'foto.jpg')

    expect(ok).toBe(false)
    expect(open).toHaveBeenCalledWith('https://res.cloudinary.com/x/image/upload/a.jpg', '_blank', 'noopener')
  })
})
