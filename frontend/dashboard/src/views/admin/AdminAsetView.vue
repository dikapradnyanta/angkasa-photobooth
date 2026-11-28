<template>
  <AdminLayout title="Aset Booth" subtitle="Kelola frame dan stiker yang dipakai saat sesi foto.">
    <div class="p-4 md:p-8 max-w-7xl mx-auto">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h2 class="text-xl font-bold text-primary">Pustaka Aset</h2>
          <p class="text-xs text-on-surface-variant mt-1">Berkas tersimpan di storage dan langsung dipakai booth.</p>
        </div>
        <button
          @click="openUpload"
          class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold hover:opacity-95 transition-colors flex items-center gap-2 shadow-soft-sm"
        >
          <span class="material-symbols-outlined text-[16px]">upload</span> Unggah Aset
        </button>
      </div>

      <div class="flex gap-2 mb-6">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          @click="activeTab = tab.key"
          class="px-5 py-2 rounded-full text-xs font-bold transition-colors tabular-nums"
          :class="activeTab === tab.key ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-secondary-fixed'"
        >
          {{ tab.label }} ({{ tab.count }})
        </button>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        <div
          v-for="item in assetList"
          :key="item.id"
          class="bg-surface-container-lowest rounded-2xl overflow-hidden border border-surface-container-high/60 shadow-soft-sm group"
        >
          <div class="aspect-square bg-surface-container-low overflow-hidden relative">
            <img :src="item.thumbnail" :alt="item.name" width="4" height="3" loading="lazy" decoding="async" class="w-full h-full object-cover" />
            <span
              class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[11px] font-bold"
              :class="item.active ? 'bg-success-container text-on-success-container' : 'bg-surface-container-high text-muted'"
            >
              {{ item.active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
          <div class="p-3.5">
            <h4 class="text-xs font-bold text-primary truncate">{{ item.name }}</h4>
            <p class="text-[11px] text-on-surface-variant truncate mt-0.5 tabular-nums">{{ assetMeta(item) }}</p>
            <div class="flex gap-2 mt-3">
              <button
                @click="toggleAsset(item)"
                :disabled="isSaving"
                class="flex-1 py-1.5 rounded-lg bg-surface-container text-primary text-[11px] font-bold hover:bg-secondary-fixed transition-colors disabled:opacity-50"
              >
                {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
              </button>
              <button
                @click="confirmDelete(item)"
                :disabled="isSaving"
                class="w-8 h-8 rounded-lg bg-error-container/30 flex items-center justify-center text-error hover:bg-error-container/60 transition-colors disabled:opacity-50"
                title="Hapus"
              >
                <span class="material-symbols-outlined text-[15px]">delete</span>
              </button>
            </div>
          </div>
        </div>

        <div
          v-if="assetList.length === 0"
          class="col-span-full py-16 rounded-3xl border border-dashed border-surface-container-high text-center"
        >
          <span class="material-symbols-outlined text-4xl text-outline">image_frame</span>
          <p class="text-sm font-bold text-primary mt-3">Belum ada aset</p>
          <p class="text-xs text-on-surface-variant">Unggah frame atau stiker pertama Anda.</p>
        </div>
      </div>

      <div
        v-if="showUploadModal"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
        @click.self="closeUpload"
      >
        <div class="bg-surface-container-lowest w-full max-w-md rounded-[20px] p-6 shadow-2xl border border-surface-container-high/60">
          <h3 class="text-xl font-bold text-primary mb-1">Unggah Aset</h3>
          <p class="text-xs text-on-surface-variant mb-5">Berkas tersimpan di storage dan langsung dipakai booth.</p>

          <div class="space-y-3">
            <div>
              <label class="block font-bold text-primary mb-1.5 text-[11px]">Nama Aset</label>
              <input
                v-model="uploadForm.name"
                type="text"
                class="w-full p-3 rounded-2xl bg-surface border border-surface-container-high text-sm font-bold text-primary outline-none focus:border-secondary"
              />
            </div>
            <div>
              <label class="block font-bold text-primary mb-1.5 text-[11px]">Jenis</label>
              <select
                v-model="uploadForm.type"
                class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
              >
                <option value="FRAME">Frame</option>
                <option value="STICKER">Stiker</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'">
              <label class="block font-bold text-primary mb-1.5 text-[11px]">Jenis Cetak</label>
              <select
                v-model="uploadForm.layout"
                class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                @change="onLayoutChange"
              >
                <option value="single">Strip 2x6in, 2 strip di 1 lembar 4R</option>
                <option value="sheet">Lembar penuh 4R, 2 kolom foto</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'" class="grid grid-cols-2 gap-2">
              <label class="block font-bold text-primary mb-1.5 text-[11px]">
                Jumlah Foto
                <select
                  v-model.number="uploadForm.photoCount"
                  class="mt-1 w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                >
                  <option v-for="count in SESSION_PHOTO_OPTIONS" :key="count" :value="count">{{ count }} foto</option>
                </select>
              </label>
              <label class="block font-bold text-primary mb-1.5 text-[11px]">
                Posisi Frame
                <select
                  v-model="uploadForm.frameLayer"
                  class="mt-1 w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                >
                  <option value="background">Background (di bawah foto)</option>
                  <option value="foreground">Foreground (di atas foto)</option>
                </select>
              </label>
            </div>
            <div v-if="uploadForm.type === 'FRAME'">
              <button
                type="button"
                @click="showTemplateOptions = !showTemplateOptions"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-surface-container text-[11px] font-bold text-on-surface-variant whitespace-nowrap"
              >
                <span>Ukuran Template (opsional)</span>
                <span class="material-symbols-outlined text-[16px]">{{ showTemplateOptions ? 'expand_less' : 'expand_more' }}</span>
              </button>
              <div v-if="showTemplateOptions" class="grid grid-cols-2 gap-2 mt-2">
                <label class="block font-bold text-primary mb-1.5 text-[11px]">
                  Lebar Template (px)
                  <input
                    v-model.number="templateWidth"
                    type="number"
                    min="1"
                    class="mt-1 w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                    @input="onTemplateWidthInput"
                  />
                </label>
                <label class="block font-bold text-primary mb-1.5 text-[11px]">
                  Tinggi Template (px)
                  <input
                    v-model.number="templateHeight"
                    type="number"
                    min="1"
                    class="mt-1 w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                    @input="onTemplateHeightInput"
                  />
                </label>
                <p class="col-span-2 flex items-center gap-1 text-[11px] text-on-surface-variant">
                  <span class="material-symbols-outlined text-[13px]">lock</span>
                  Rasio terkunci {{ canvasLayout === 'strip_2x6' ? '1:3' : '2:3' }}, mengubah satu sisi otomatis menyesuaikan sisi lainnya.
                </p>
                <button
                  type="button"
                  @click="downloadTemplate"
                  class="col-span-2 flex items-center justify-center gap-2 px-4 py-2.5 rounded-full border border-secondary/40 text-xs font-bold text-secondary hover:bg-surface-container"
                >
                  <span class="material-symbols-outlined text-[16px]">download</span>
                  Unduh Template
                </button>
              </div>
            </div>
            <div>
              <label class="block font-bold text-primary mb-1.5 text-[11px]">Berkas Gambar</label>
              <input
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml"
                class="w-full text-xs text-on-surface-variant file:mr-3 file:px-3 file:py-2 file:rounded-xl file:border-0 file:bg-surface-container file:text-primary file:font-bold"
                @change="onFileChange"
              />
              <p v-if="uploadWarning" class="mt-2 text-[11px] font-semibold text-on-warning-container">{{ uploadWarning }}</p>
              <div v-if="uploadPreview" class="mt-3 rounded-2xl border border-surface-container-high bg-surface p-3">
                  <FramePreview
                    v-if="uploadForm.type === 'FRAME'"
                    :image-url="uploadPreview"
                    :geometry="frameGeometry"
                  />
                <img v-else :src="uploadPreview" :width="uploadImageSize?.width || 4" :height="uploadImageSize?.height || 3" alt="Pratinjau berkas terpilih" class="mx-auto h-40 rounded-xl object-contain" loading="lazy" decoding="async" />
                <p class="mt-2 text-center text-[11px] text-on-surface-variant">
                  {{ uploadForm.type === 'FRAME' ? `Pratinjau ${canvasLabel(canvasLayout, imageOrientation)} • 2 kolom • ${uploadForm.photoCount} foto • frame ${uploadForm.frameLayer}` : 'Pratinjau berkas terpilih' }}
                </p>
              </div>
            </div>

          </div>

          <div class="mt-6 pt-4 border-t border-surface-container-high/60 flex items-center justify-end gap-3">
            <button
              @click="closeUpload"
              class="px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary"
            >
              Batal
            </button>
            <button
              @click="submitUpload"
              :disabled="isSaving"
              class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:opacity-95 disabled:opacity-50"
            >
              {{ isSaving ? 'Mengunggah...' : 'Unggah' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import FramePreview from '@shared/components/FramePreview.vue'
import {
  assetFrames,
  assetStickers,
  loadAssets,
  showToast
} from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import {
  FRAME_TEMPLATES,
  SESSION_PHOTO_OPTIONS,
  canvasLabel,
  expectedRatio,
  legacyLayoutToCanvas,
  minimumSize,
  templateSlots
} from '@/composables/useFrameSlots'

function formatDate(value) {
  return value ? new Date(value).toLocaleDateString('id-ID') : '-'
}

function assetMeta(item) {
  const format = item.type === 'FRAME' ? (item.layout === 'sheet' ? 'Sheet 4R' : 'Strip 2x6') : 'Stiker'
  return [item.category, format, item.created ? formatDate(item.created) : ''].filter(Boolean).join(' • ')
}

loadAssets()

const activeTab = ref('frame')
const tabs = computed(() => [
  { key: 'frame', label: 'Frame', count: assetFrames.value.length },
  { key: 'sticker', label: 'Stiker', count: assetStickers.value.length }
])
const assetList = computed(() => activeTab.value === 'frame' ? assetFrames.value : assetStickers.value)

const showUploadModal = ref(false)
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

function onLayoutChange() {
  resetTemplateSize()
  checkRatioWarning()
}

function resetTemplateSize() {
  const size = minimumSize(canvasLayout.value)
  templateWidth.value = size.width
  templateHeight.value = size.height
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
  if (uploadWarning.value) {
    showToast(uploadWarning.value, 'warning', 6000)
  }
}

function onFileChange(event) {
  const file = event.target.files?.[0] || null
  uploadForm.value.file = file
  uploadPreview.value = ''
  uploadWarning.value = ''
  uploadImageSize.value = null

  if (!file || !file.type.startsWith('image/')) return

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

function openUpload() {
  uploadForm.value = {
    name: '',
    type: activeTab.value === 'sticker' ? 'STICKER' : 'FRAME',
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
  showUploadModal.value = true
}

function closeUpload() {
  showUploadModal.value = false
  uploadPreview.value = ''
  uploadWarning.value = ''
  uploadImageSize.value = null
}

async function submitUpload() {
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
  try {
    await dashboardApi.uploadAsset(formData)
    await loadAssets()
    activeTab.value = uploadForm.value.type === 'STICKER' ? 'sticker' : 'frame'
    showToast('Aset berhasil diunggah.')
    closeUpload()
  } catch (err) {
    showToast(err.message || 'Gagal mengunggah aset.', 'error')
  } finally {
    isSaving.value = false
  }
}

async function toggleAsset(item) {
  isSaving.value = true
  try {
    await dashboardApi.updateAsset(item.id, { is_active: !item.active })
    await loadAssets()
    showToast(item.active ? 'Aset dinonaktifkan.' : 'Aset diaktifkan.')
  } catch (err) {
    showToast(err.message || 'Gagal mengubah status aset.', 'error')
  } finally {
    isSaving.value = false
  }
}

async function confirmDelete(item) {
  if (!window.confirm(`Hapus aset "${item.name}"?`)) return

  isSaving.value = true
  try {
    await dashboardApi.deleteAsset(item.id)
    await loadAssets()
    showToast('Aset berhasil dihapus.')
  } catch (err) {
    showToast(err.message || 'Gagal menghapus aset.', 'error')
  } finally {
    isSaving.value = false
  }
}
</script>
