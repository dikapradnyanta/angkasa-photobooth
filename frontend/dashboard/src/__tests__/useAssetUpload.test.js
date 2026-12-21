import { beforeAll, describe, expect, it, vi } from 'vitest'

// useAssetUpload membaca localStorage saat dimuat — stub sebelum import dinamis.
let useAssetUpload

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
})
