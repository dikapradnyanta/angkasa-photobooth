import { beforeAll, describe, expect, it, vi } from 'vitest'

// useAssetUpload membaca localStorage saat dimuat — stub sebelum import dinamis.
let useAssetUpload
let dashboardApi
let assetStickers
let closeToast

beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  // jsdom tidak dipakai di test node; onFileChange hanya butuh FileReader ada.
  vi.stubGlobal('FileReader', class {
    readAsDataURL() {}
  })
  useAssetUpload = (await import('../composables/useAssetUpload')).useAssetUpload
  ;({ dashboardApi } = await import('../api/dashboardApi'))
  ;({ assetStickers, closeToast } = await import('../composables/usePhotobooth'))
})

function fakeFileEvent(name, type = 'image/png') {
  return { target: { files: [{ name, type }] } }
}

describe('useAssetUpload', () => {
  it('mengisi nama aset dari nama berkas saat berkas dipilih', () => {
    const { uploadForm, onFileChange } = useAssetUpload()

    onFileChange(fakeFileEvent('frame-dnp-4r.png'))

    expect(uploadForm.value.name).toBe('frame-dnp-4r')
  })

  it('tidak menimpa nama aset yang sudah diisi manual', () => {
    const { uploadForm, onFileChange } = useAssetUpload()

    uploadForm.value.name = 'Nama Manual'
    onFileChange(fakeFileEvent('frame-dnp-4r.png'))

    expect(uploadForm.value.name).toBe('Nama Manual')
  })

  it('tidak mengisi nama aset untuk berkas non-gambar', () => {
    const { uploadForm, onFileChange } = useAssetUpload()

    onFileChange(fakeFileEvent('dokumen.pdf', 'application/pdf'))

    expect(uploadForm.value.name).toBe('')
  })

  it('tidak memanggil onSubmit saat nama atau berkas belum diisi', async () => {
    const spy = vi.spyOn(dashboardApi, 'uploadAsset').mockResolvedValue({ data: null })
    const onSubmit = vi.fn()
    const { submit } = useAssetUpload({ onSubmit })

    await submit()

    expect(onSubmit).not.toHaveBeenCalled()
    expect(spy).not.toHaveBeenCalled()
    closeToast()
    spy.mockRestore()
  })

  it('memanggil onSubmit segera saat unggah dimulai lalu menambah aset setelah selesai', async () => {
    let resolveUpload
    const pendingUpload = new Promise((resolve) => {
      resolveUpload = resolve
    })
    const spy = vi.spyOn(dashboardApi, 'uploadAsset').mockReturnValue(pendingUpload)
    const onSubmit = vi.fn()
    const { submit, uploadForm, isSaving } = useAssetUpload({ onSubmit })

    uploadForm.value.name = 'Stiker Baru'
    uploadForm.value.type = 'STICKER'
    uploadForm.value.file = { name: 'stiker.png', type: 'image/png' }
    const pending = submit()
    const duplicate = submit()

    expect(onSubmit).toHaveBeenCalledTimes(1)
    expect(onSubmit).toHaveBeenCalledWith('STICKER')
    expect(isSaving.value).toBe(true)
    expect(spy).toHaveBeenCalledTimes(1)
    expect(assetStickers.value.some(item => item.id === 'asset-baru')).toBe(false)

    resolveUpload({
      data: {
        _id: 'asset-baru',
        name: 'Stiker Baru',
        type: 'STICKER',
        url: 'https://example.com/stiker.png',
        thumbnail_url: 'https://example.com/stiker.png',
        layout: 'single',
        is_active: true,
        tags: [],
        meta: {}
      }
    })
    await Promise.all([pending, duplicate])

    expect(isSaving.value).toBe(false)
    expect(assetStickers.value[0]).toMatchObject({ id: 'asset-baru', type: 'STICKER' })
    assetStickers.value = assetStickers.value.filter(item => item.id !== 'asset-baru')
    closeToast()
    spy.mockRestore()
  })
})
