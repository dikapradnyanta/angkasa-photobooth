<template>
  <AdminLayout title="Aset Booth" subtitle="Kelola frame dan stiker yang dipakai saat sesi foto.">
    <div class="flex flex-col gap-lg">
      <!-- Page Heading + Primary Action -->
      <div class="flex flex-wrap items-center justify-between gap-md">
        <div>
          <h2 class="text-2xl text-on-surface">Pustaka Aset</h2>
          <p class="text-sm text-on-surface-variant">Berkas tersimpan di storage dan langsung dipakai booth.</p>
        </div>
        <button
          type="button"
          @click="openUpload"
          class="shrink-0 inline-flex items-center gap-xs min-h-[44px] px-lg py-sm rounded-full bg-primary-container text-on-primary shadow-soft-sm hover:bg-primary transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload</span>
          <span class="text-sm">Unggah Aset</span>
        </button>
      </div>

      <!-- Category Tabs -->
      <div role="tablist" aria-label="Kategori aset" class="inline-flex items-center gap-xs w-fit">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="activeTab === tab.key"
          @click="activeTab = tab.key"
          class="min-h-10 px-md py-xs rounded-full text-sm tabular-nums transition-colors duration-micro"
          :class="activeTab === tab.key
            ? 'bg-primary-container text-on-primary'
            : 'bg-surface-container-low text-on-surface-variant hover:bg-paper-2'"
        >
          {{ tab.label }} ({{ tab.count }})
        </button>
      </div>

      <!-- Asset Grid -->
      <section
        v-if="assetList.length"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-md"
      >
        <article
          v-for="item in assetList"
          :key="item.id"
          class="bg-surface-container-lowest border border-rule rounded-md p-sm shadow-soft-sm flex flex-col gap-sm"
        >
          <div class="relative aspect-[3/4] rounded-sm bg-surface-container-low overflow-hidden flex items-center justify-center p-xs">
            <img
              v-if="item.thumbnail"
              :src="item.thumbnail"
              :alt="item.name"
              width="4"
              height="3"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-contain rounded-2xs"
            />
            <span
              class="absolute top-2 left-2 px-sm py-2xs rounded-full text-xs font-medium"
              :class="item.active ? 'bg-success-container text-on-success-container' : 'bg-surface-container text-on-surface-variant'"
            >
              {{ item.active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>

          <div class="px-2xs">
            <h3 class="text-sm text-on-surface font-semibold leading-snug truncate">{{ item.name }}</h3>
            <p class="text-xs text-on-surface-variant truncate mt-2xs tabular-nums">{{ assetMeta(item) }}</p>
          </div>

          <div class="flex items-center gap-xs pt-xs border-t border-rule">
            <button
              type="button"
              @click="toggleAsset(item)"
              :disabled="isSaving"
              class="flex-1 min-h-10 px-md py-xs rounded-full text-xs font-medium transition-colors duration-micro disabled:opacity-50"
              :class="item.active
                ? 'bg-surface-container-low hover:bg-paper-2 text-on-surface'
                : 'bg-secondary-fixed hover:bg-secondary-fixed/80 text-secondary'"
            >
              {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
            <button
              type="button"
              @click="confirmDelete(item)"
              :disabled="isSaving"
              :aria-label="`Hapus ${item.name}`"
              class="w-10 h-10 rounded-full bg-error-container/50 text-on-error-container hover:bg-error-container flex items-center justify-center shrink-0 transition-colors duration-micro disabled:opacity-50"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
            </button>
          </div>
        </article>

        <!-- Upload Dropzone (Frame) -->
        <button
          v-if="activeTab === 'frame'"
          type="button"
          @click="openUpload"
          class="bg-surface-container-lowest border border-dashed border-rule hover:border-secondary rounded-md p-lg flex flex-col items-center justify-center text-center gap-sm min-h-[280px] transition-colors duration-micro"
        >
          <span class="w-12 h-12 rounded-full bg-secondary-fixed text-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">add_photo_alternate</span>
          </span>
          <span>
            <span class="block text-sm text-on-surface font-semibold">Tambah Frame Baru</span>
            <span class="block text-xs text-on-surface-variant mt-2xs">PNG transparan · Rasio 4R (1200×1800 px)</span>
          </span>
        </button>
      </section>

      <!-- Empty State -->
      <section
        v-else
        class="bg-surface-container-lowest border border-dashed border-rule rounded-md p-2xl flex flex-col items-center justify-center text-center gap-md min-h-[300px]"
      >
        <div class="w-14 h-14 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center">
          <span class="material-symbols-outlined text-[28px]" aria-hidden="true">{{ activeTab === 'stiker' ? 'mood' : 'image_frame' }}</span>
        </div>
        <div class="flex flex-col gap-2xs">
          <h3 class="text-title text-on-surface">{{ activeTab === 'stiker' ? 'Belum ada stiker' : 'Belum ada aset' }}</h3>
          <p class="text-sm text-on-surface-variant">
            {{ activeTab === 'stiker'
              ? 'Unggah stiker PNG atau WebP transparan (maks. 2 MB) untuk dekorasi foto tamu.'
              : 'Unggah frame atau stiker pertama Anda.' }}
          </p>
        </div>
        <button
          type="button"
          @click="openUpload"
          class="inline-flex items-center gap-xs min-h-11 px-lg py-sm rounded-full bg-secondary-fixed text-secondary hover:bg-secondary-fixed/80 text-sm font-medium transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload</span>
          <span>{{ activeTab === 'stiker' ? 'Unggah Stiker' : 'Unggah Frame' }}</span>
        </button>
      </section>

      <!-- Upload Modal -->
      <div
        v-if="showUploadModal"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/40 backdrop-blur-sm p-md"
        @click.self="closeUpload"
      >
        <div class="bg-surface-container-lowest w-full max-w-md rounded-md p-lg shadow-soft-xl border border-rule">
          <h3 class="text-title text-on-surface">Unggah Aset</h3>
          <p class="text-sm text-on-surface-variant mt-2xs">Berkas tersimpan di storage dan langsung dipakai booth.</p>

          <div class="flex flex-col gap-md mt-lg">
            <div>
              <label class="block text-xs text-on-surface font-semibold mb-2xs">Nama Aset</label>
              <input
                v-model="uploadForm.name"
                type="text"
                class="w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
              />
            </div>
            <div>
              <label class="block text-xs text-on-surface font-semibold mb-2xs">Jenis</label>
              <select
                v-model="uploadForm.type"
                class="w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
              >
                <option value="FRAME">Frame</option>
                <option value="STICKER">Stiker</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'">
              <label class="block text-xs text-on-surface font-semibold mb-2xs">Jenis Cetak</label>
              <select
                v-model="uploadForm.layout"
                class="w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
                @change="onLayoutChange"
              >
                <option value="single">Strip 2x6in, 2 strip di 1 lembar 4R</option>
                <option value="sheet">Lembar penuh 4R, 2 kolom foto</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'" class="grid grid-cols-2 gap-sm">
              <label class="block text-xs text-on-surface font-semibold">
                Jumlah Foto
                <select
                  v-model.number="uploadForm.photoCount"
                  class="mt-2xs w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
                >
                  <option v-for="count in SESSION_PHOTO_OPTIONS" :key="count" :value="count">{{ count }} foto</option>
                </select>
              </label>
              <label class="block text-xs text-on-surface font-semibold">
                Posisi Frame
                <select
                  v-model="uploadForm.frameLayer"
                  class="mt-2xs w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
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
                class="w-full flex items-center justify-between px-md py-sm rounded-sm bg-surface-container-low text-xs font-semibold text-on-surface-variant whitespace-nowrap"
              >
                <span>Ukuran Template (opsional)</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ showTemplateOptions ? 'expand_less' : 'expand_more' }}</span>
              </button>
              <div v-if="showTemplateOptions" class="grid grid-cols-2 gap-sm mt-sm">
                <label class="block text-xs text-on-surface font-semibold">
                  Lebar Template (px)
                  <input
                    v-model.number="templateWidth"
                    type="number"
                    min="1"
                    class="mt-2xs w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
                    @input="onTemplateWidthInput"
                  />
                </label>
                <label class="block text-xs text-on-surface font-semibold">
                  Tinggi Template (px)
                  <input
                    v-model.number="templateHeight"
                    type="number"
                    min="1"
                    class="mt-2xs w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-secondary"
                    @input="onTemplateHeightInput"
                  />
                </label>
                <p class="col-span-2 flex items-center gap-2xs text-xs text-on-surface-variant">
                  <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span>
                  Rasio terkunci {{ canvasLayout === 'strip_2x6' ? '1:3' : '2:3' }}, mengubah satu sisi otomatis menyesuaikan sisi lainnya.
                </p>
                <button
                  type="button"
                  @click="downloadTemplate"
                  class="col-span-2 inline-flex items-center justify-center gap-xs min-h-11 px-md py-sm rounded-full border border-secondary/40 text-sm font-medium text-secondary hover:bg-surface-container-low transition-colors duration-micro"
                >
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                  Unduh Template
                </button>
              </div>
            </div>
            <div>
              <label class="block text-xs text-on-surface font-semibold mb-2xs">Berkas Gambar</label>
              <input
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml"
                class="w-full text-xs text-on-surface-variant file:mr-sm file:px-md file:py-sm file:rounded-sm file:border-0 file:bg-surface-container-low file:text-on-surface file:font-semibold"
                @change="onFileChange"
              />
              <p v-if="uploadWarning" class="mt-xs text-xs font-semibold text-on-warning-container">{{ uploadWarning }}</p>
              <div v-if="uploadPreview" class="mt-md rounded-sm border border-rule bg-surface p-md">
                <FramePreview
                  v-if="uploadForm.type === 'FRAME'"
                  :image-url="uploadPreview"
                  :geometry="frameGeometry"
                />
                <img
                  v-else
                  :src="uploadPreview"
                  :width="uploadImageSize?.width || 4"
                  :height="uploadImageSize?.height || 3"
                  alt="Pratinjau berkas terpilih"
                  class="mx-auto h-40 rounded-sm object-contain"
                  loading="lazy"
                  decoding="async"
                />
                <p class="mt-xs text-center text-xs text-on-surface-variant">
                  {{ uploadForm.type === 'FRAME' ? `Pratinjau ${canvasLabel(canvasLayout, imageOrientation)} • 2 kolom • ${uploadForm.photoCount} foto • frame ${uploadForm.frameLayer}` : 'Pratinjau berkas terpilih' }}
                </p>
              </div>
            </div>
          </div>

          <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
            <button
              type="button"
              @click="closeUpload"
              class="px-md py-sm rounded-full text-sm font-medium text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
            >
              Batal
            </button>
            <button
              type="button"
              @click="submitUpload"
              :disabled="isSaving"
              class="px-lg py-sm rounded-full bg-primary-container text-on-primary shadow-soft-sm hover:bg-primary transition-colors duration-micro disabled:opacity-50"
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
