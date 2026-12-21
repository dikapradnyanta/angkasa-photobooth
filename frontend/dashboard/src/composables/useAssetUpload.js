/**
 * useAssetUpload — formulir unggah aset (frame & stiker).
 *
 * Memisahkan perhitungan geometry/rasio/template dari view supaya
 * AdminAsetView hanya menampilkan markup.
 *
 * @module useAssetUpload
 */
import { computed, ref } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { addAsset, showToast } from '@/composables/usePhotobooth'
import {
  FRAME_TEMPLATES,
  SESSION_PHOTO_OPTIONS,
  canvasLabel,
  expectedRatio,
  legacyLayoutToCanvas,
  minimumSize,
  templateSlots
} from '@/composables/useFrameSlots'

export function useAssetUpload({ onSubmit } = {}) {
  const isSaving = ref(false)
  const uploadForm = ref({ name: '', type: 'FRAME', layout: 'single', photoCount: 4, frameLayer: 'background', file: null })
  const uploadPreview = ref('')
  const uploadWarning = ref('')
  const uploadImageSize = ref(null)
  const templateWidth = ref(minimumSize('strip_2x6').width)
  const templateHeight = ref(minimumSize('strip_2x6').height)
  const showTemplateOptions = ref(false)

  const canvasLayout = computed(() => legacyLayoutToCanvas(uploadForm.value.layout))
  const imageOrientation = computed(() => {
    const size = uploadImageSize.value
    return canvasLayout.value === 'full_4r' && size?.width > size?.height ? 'landscape' : 'portrait'
  })
  const canvasSpec = computed(() => {
    const size = minimumSize(canvasLayout.value, imageOrientation.value)
    return {
      layout: canvasLayout.value,
      orientation: imageOrientation.value,
      width: size.width,
      height: size.height,
      duplicate: true,
      mirror: false,
      frame_layer: uploadForm.value.frameLayer
    }
  })
  const frameSlots = computed(() => templateSlots(uploadForm.value.photoCount))
  const frameGeometry = computed(() => ({
    layout: uploadForm.value.layout,
    canvas: canvasSpec.value,
    slots: frameSlots.value
  }))

  function resetTemplateSize() {
    const size = minimumSize(canvasLayout.value)
    templateWidth.value = size.width
    templateHeight.value = size.height
  }

  function checkRatioWarning() {
    const size = uploadImageSize.value
    if (!size?.width || !size.height || uploadForm.value.type !== 'FRAME') {
      uploadWarning.value = ''
      return
    }

    const canvas = canvasLayout.value
    const orientation = imageOrientation.value
    const ratioText = canvas === 'strip_2x6' ? '1:3' : (orientation === 'landscape' ? '3:2' : '2:3')
    const minimum = minimumSize(canvas, orientation)
    const issues = []

    if (Math.abs(size.width / size.height - expectedRatio(canvas, orientation)) > 0.02) {
      issues.push(
        `Rasio gambar ${size.width} x ${size.height} tidak sesuai dengan tipe layout ${canvasLabel(canvas, orientation)} (Rasio yang diharapkan: ${ratioText})`
      )
    }

    if (size.width < minimum.width || size.height < minimum.height) {
      issues.push(`Resolusi minimum ${minimum.width} x ${minimum.height}px untuk cetak ±300 DPI.`)
    }

    uploadWarning.value = issues.join(' ')
  }

  function onLayoutChange() {
    resetTemplateSize()
    checkRatioWarning()
  }

  function onTemplateWidthInput() {
    const width = Number(templateWidth.value)
    if (width > 0) {
      templateHeight.value = Math.round(width / expectedRatio(canvasLayout.value))
    }
  }

  function onTemplateHeightInput() {
    const height = Number(templateHeight.value)
    if (height > 0) {
      templateWidth.value = Math.round(height * expectedRatio(canvasLayout.value))
    }
  }

  function onFileChange(event) {
    const file = event.target.files?.[0] || null
    uploadForm.value.file = file
    uploadPreview.value = ''
    uploadWarning.value = ''
    uploadImageSize.value = null

    if (!file || !file.type.startsWith('image/')) return

    // Default nama aset dari nama berkas (tanpa extension), bisa diubah user.
    if (!uploadForm.value.name.trim()) {
      uploadForm.value.name = file.name.replace(/\.[^.]+$/, '')
    }

    const reader = new FileReader()
    reader.onload = () => {
      uploadPreview.value = reader.result
      const image = new Image()
      image.onload = () => {
        uploadImageSize.value = { width: image.naturalWidth, height: image.naturalHeight }
        checkRatioWarning()
      }
      image.onerror = () => {
        uploadImageSize.value = null
        uploadWarning.value = ''
      }
      image.src = reader.result
    }
    reader.readAsDataURL(file)
  }

  function downloadTemplate() {
    const width = Math.round(Number(templateWidth.value))
    const height = Math.round(Number(templateHeight.value))
    if (!width || !height || width < 1 || height < 1) {
      showToast('Ukuran template harus berupa angka positif.', 'error')
      return
    }

    const canvas = document.createElement('canvas')
    canvas.width = width
    canvas.height = height
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#ffffff'
    ctx.fillRect(0, 0, width, height)

    const isSheet = canvasLayout.value === 'full_4r'
    const layout = FRAME_TEMPLATES[uploadForm.value.photoCount] || FRAME_TEMPLATES[4]
    const slots = isSheet
      ? templateSlots(uploadForm.value.photoCount)
      : layout.rows.map(y => ({ x: 0.0434, y, w: 0.9132, h: layout.height }))

    const dash = Math.max(6, Math.round(width * 0.008))
    ctx.lineWidth = Math.max(2, Math.round(width / 400))
    ctx.strokeStyle = '#9ca3af'
    ctx.fillStyle = '#f3f4f6'
    ctx.font = `bold ${Math.max(14, Math.round(width * 0.035))}px sans-serif`
    ctx.textAlign = 'center'
    ctx.textBaseline = 'middle'

    slots.forEach((slot, index) => {
      const x = slot.x * width
      const y = slot.y * height
      const w = slot.w * width
      const h = slot.h * height
      ctx.setLineDash([dash, dash])
      ctx.fillRect(x, y, w, h)
      ctx.strokeRect(x, y, w, h)
      ctx.setLineDash([])
      ctx.fillStyle = '#6b7280'
      ctx.fillText(String(index + 1), x + w / 2, y + h / 2)
      ctx.fillStyle = '#f3f4f6'
    })

    if (isSheet) {
      ctx.setLineDash([dash, dash])
      ctx.strokeStyle = '#ef4444'
      ctx.beginPath()
      ctx.moveTo(width / 2, 0)
      ctx.lineTo(width / 2, height)
      ctx.stroke()
      ctx.setLineDash([])
      ctx.fillStyle = '#ef4444'
      ctx.fillText('GARIS POTONG', width / 2, height / 2)
    }

    canvas.toBlob((blob) => {
      if (!blob) {
        showToast('Gagal membuat template.', 'error')
        return
      }
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = `template-${canvasLayout.value}-${width}x${height}.jpg`
      link.click()
      setTimeout(() => URL.revokeObjectURL(url), 1000)
      showToast('Template berhasil diunduh.')
    }, 'image/jpeg', 0.92)
  }

  function reset(defaultType = 'FRAME') {
    uploadForm.value = {
      name: '',
      type: defaultType,
      layout: 'single',
      photoCount: 4,
      frameLayer: 'background',
      file: null
    }
    resetTemplateSize()
    showTemplateOptions.value = false
    uploadPreview.value = ''
    uploadWarning.value = ''
    uploadImageSize.value = null
  }

  async function submit() {
    if (isSaving.value) return

    if (!uploadForm.value.name.trim() || !uploadForm.value.file) {
      showToast('Nama dan berkas gambar wajib diisi.', 'error')
      return
    }

    if (uploadForm.value.type === 'FRAME' && uploadWarning.value) {
      showToast('Catatan: ' + uploadWarning.value + ' Gambar akan di-scale otomatis.', 'warning', 6000)
    }

    const formData = new FormData()
    formData.append('name', uploadForm.value.name.trim())
    formData.append('type', uploadForm.value.type)
    formData.append('layout', uploadForm.value.type === 'FRAME' ? uploadForm.value.layout : 'single')
    formData.append('file', uploadForm.value.file)

    if (uploadForm.value.type === 'FRAME') {
      formData.append('meta', JSON.stringify({
        canvas: canvasSpec.value,
        slots: frameSlots.value
      }))
    }

    isSaving.value = true
    // Modal langsung ditutup pemanggil; unggahan lanjut di belakang layar
    // dan hasilnya dilaporkan lewat toast.
    onSubmit?.(uploadForm.value.type)
    try {
      const res = await dashboardApi.uploadAsset(formData)
      showToast('Aset berhasil diunggah.')
      // Response unggah sudah berisi aset yang dibuat → masquerkan langsung
      // ke daftar, tanpa fetch ulang /admin/assets.
      addAsset(res?.data)
    } catch (err) {
      showToast(err.message || 'Gagal mengunggah aset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  return {
    SESSION_PHOTO_OPTIONS,
    isSaving,
    uploadForm,
    uploadPreview,
    uploadWarning,
    uploadImageSize,
    templateWidth,
    templateHeight,
    showTemplateOptions,
    canvasLayout,
    imageOrientation,
    canvasSpec,
    frameGeometry,
    onLayoutChange,
    onTemplateWidthInput,
    onTemplateHeightInput,
    onFileChange,
    downloadTemplate,
    reset,
    submit,
  }
}
