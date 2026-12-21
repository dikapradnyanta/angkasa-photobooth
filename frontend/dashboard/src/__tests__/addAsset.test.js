import { beforeAll, describe, expect, it, vi } from 'vitest'

let usePhotobooth

beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  usePhotobooth = await import('../composables/usePhotobooth')
})

describe('addAsset', () => {
  it('menambahkan aset frame ke daftar lokal tanpa fetch ulang', () => {
    usePhotobooth.assetFrames.value = []
    usePhotobooth.assetStickers.value = []

    usePhotobooth.addAsset({
      _id: 'a1',
      name: 'Frame DNP',
      type: 'FRAME',
      url: 'https://cdn.example/frame.png',
      layout: 'strip_2x6',
    })

    expect(usePhotobooth.assetFrames.value).toHaveLength(1)
    expect(usePhotobooth.assetFrames.value[0].name).toBe('Frame DNP')
    expect(usePhotobooth.assetStickers.value).toHaveLength(0)
  })

  it('tidak menambah aset duplikat', () => {
    usePhotobooth.assetFrames.value = []
    usePhotobooth.assetStickers.value = []

    const asset = { _id: 'a2', name: 'Frame Kembar', type: 'FRAME', url: 'https://cdn.example/x.png' }
    usePhotobooth.addAsset(asset)
    usePhotobooth.addAsset(asset)

    expect(usePhotobooth.assetFrames.value).toHaveLength(1)
  })

  it('mengarahkan aset stiker ke daftar stiker', () => {
    usePhotobooth.assetFrames.value = []
    usePhotobooth.assetStickers.value = []

    usePhotobooth.addAsset({ _id: 'a3', name: 'Stiker Hati', type: 'STICKER', url: 'https://cdn.example/s.png' })

    expect(usePhotobooth.assetStickers.value).toHaveLength(1)
    expect(usePhotobooth.assetFrames.value).toHaveLength(0)
  })
})
