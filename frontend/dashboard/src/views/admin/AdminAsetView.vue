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
          class="px-5 py-2 rounded-full text-xs font-bold transition-colors"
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
            <img :src="item.thumbnail" :alt="item.name" class="w-full h-full object-cover" />
            <span
              class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[9px] font-bold"
              :class="item.active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
            >
              {{ item.active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
          <div class="p-3.5">
            <h4 class="text-xs font-bold text-primary truncate">{{ item.name }}</h4>
            <p class="text-[10px] text-on-surface-variant truncate mt-0.5">{{ item.category }} • {{ item.type === 'FRAME' ? (item.layout === 'sheet' ? 'Sheet 4R' : 'Strip 2x6') : 'Stiker' }} • {{ formatDate(item.created) }}</p>
            <div class="flex gap-2 mt-3">
              <button
                @click="toggleAsset(item)"
                :disabled="isSaving"
                class="flex-1 py-1.5 rounded-lg bg-surface-container text-primary text-[10px] font-bold hover:bg-secondary-fixed transition-colors disabled:opacity-50"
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
        <div class="bg-surface-container-lowest w-full max-w-md rounded-3xl p-6 shadow-2xl border border-surface-container-high/60">
          <h3 class="text-xl font-bold text-primary mb-1">Unggah Aset</h3>
          <p class="text-xs text-on-surface-variant mb-5">Berkas tersimpan di storage dan langsung dipakai booth.</p>

          <div class="space-y-3">
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Nama Aset</label>
              <input
                v-model="uploadForm.name"
                type="text"
                class="w-full p-3 rounded-2xl bg-surface border border-surface-container-high text-sm font-bold text-primary outline-none focus:border-secondary"
              />
            </div>
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Jenis</label>
              <select
                v-model="uploadForm.type"
                class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
              >
                <option value="FRAME">Frame</option>
                <option value="STICKER">Stiker</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'">
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Layout Frame</label>
              <select
                v-model="uploadForm.layout"
                class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                @change="onLayoutChange"
              >
                <option value="single">Strip 2x6in — 2 strip di 1 lembar 4R</option>
                <option value="sheet">Lembar penuh 4x6in — tanpa duplikasi</option>
              </select>
            </div>
            <div v-if="uploadForm.type === 'FRAME'">
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Jumlah Pose Pratinjau</label>
              <input
                v-model.number="previewPoses"
                type="number"
                min="1"
                max="20"
                class="w-24 p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                @input="rebuildSlots"
              />
            </div>
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Berkas Gambar</label>
              <input
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml"
                class="w-full text-xs text-on-surface-variant file:mr-3 file:px-3 file:py-2 file:rounded-xl file:border-0 file:bg-surface-container file:text-primary file:font-bold"
                @change="onFileChange"
              />
              <p v-if="uploadWarning" class="mt-2 text-[10px] font-semibold text-amber-700">{{ uploadWarning }}</p>
              <div v-if="uploadPreview" class="mt-3 rounded-2xl border border-surface-container-high bg-surface p-3">
                  <div
                    v-if="uploadForm.type === 'FRAME'"
                    class="relative mx-auto w-40 overflow-hidden rounded-xl border border-white/20 bg-primary"
                    :style="{ aspectRatio: previewAspect }"
                  >
                    <img
                      v-for="strip in previewStrips"
                      :key="'preview-strip-' + strip"
                      :src="uploadPreview"
                      alt=""
                      class="absolute inset-y-0 object-fill opacity-60"
                      :style="{ left: `${strip * (100 / previewStrips.length)}%`, width: `${100 / previewStrips.length}%` }"
                    />
                    <div
                      v-if="previewStrips.length > 1"
                      class="absolute inset-y-0 left-1/2 w-px border-l border-dashed border-white/60"
                    ></div>
                    <div
                      v-for="rect in previewRects"
                      :key="'slot-' + rect.stripIndex + '-' + rect.slotIndex"
                      class="absolute border border-dashed border-white/80"
                      :style="[rectStyle(rect), { backgroundColor: slotBackground(rect.slot) }]"
                    >
                      <span class="absolute left-0.5 top-0.5 text-[7px] font-bold text-white">P{{ rect.slotIndex + 1 }}</span>
                      <span
                        class="absolute h-1.5 w-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-amber-300 ring-1 ring-black/40"
                        :style="focalStyle(rect.slot)"
                      ></span>
                    </div>
                  </div>
                <img v-else :src="uploadPreview" alt="Pratinjau berkas terpilih" class="mx-auto h-40 rounded-xl object-contain" />
                <p class="mt-2 text-center text-[9px] text-on-surface-variant">
                  {{ uploadForm.type === 'FRAME' ? `Pratinjau ${canvasLabel(canvasLayout, imageOrientation)} • ${canvasSpec.duplicate ? 'duplikat 2 strip' : 'tanpa duplikasi'} • ${previewPoses} pose` : 'Pratinjau berkas terpilih' }}
                </p>
              </div>
            </div>

            <details v-if="uploadForm.type === 'FRAME'" class="rounded-2xl border border-surface-container-high bg-surface-container-lowest p-3">
              <summary class="cursor-pointer text-[10px] font-bold text-primary">Atur padding, slot, anchor &amp; titik fokus</summary>
              <div class="mt-3 grid grid-cols-4 gap-2">
                <label
                  v-for="key in ['top', 'right', 'bottom', 'left']"
                  :key="'padding-' + key"
                  class="text-[9px] font-bold text-on-surface-variant uppercase"
                >
                  {{ key }}
                  <input
                    v-model.number="slotPadding[key]"
                    type="number"
                    min="0"
                    max="0.5"
                    step="0.01"
                    class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface text-[10px] text-primary"
                    @input="rebuildSlots"
                  />
                </label>
              </div>
              <div class="mt-3 space-y-3 max-h-56 overflow-y-auto pr-1">
                <div v-for="(slot, index) in frameSlots" :key="'slot-editor-' + index" class="rounded-xl bg-surface p-2">
                  <p class="text-[10px] font-bold text-primary mb-2">Slot {{ index + 1 }}</p>
                  <div class="grid grid-cols-5 gap-2 text-[9px] text-on-surface-variant">
                    <label class="col-span-1">
                      Anchor
                      <select v-model="slot.anchor" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary">
                        <option v-for="anchor in ANCHORS" :key="anchor" :value="anchor">{{ anchor }}</option>
                      </select>
                    </label>
                    <label>
                      X
                      <input v-model.number="slot.x" type="number" min="0" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      Y
                      <input v-model.number="slot.y" type="number" min="0" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      W
                      <input v-model.number="slot.w" type="number" min="0.01" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      H
                      <input v-model.number="slot.h" type="number" min="0.01" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      Bentuk
                      <select v-model="slot.shape" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary">
                        <option v-for="shape in SHAPES" :key="shape" :value="shape">{{ shape }}</option>
                      </select>
                    </label>
                    <label>
                      Fit
                      <select v-model="slot.fit" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary">
                        <option v-for="mode in FIT_MODES" :key="mode" :value="mode">{{ mode }}</option>
                      </select>
                    </label>
                    <label>
                      Latar
                      <select v-model="slot.background" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary">
                        <option v-for="background in BACKGROUNDS" :key="background" :value="background">{{ background }}</option>
                      </select>
                    </label>
                    <label>
                      Rotasi
                      <input v-model.number="slot.rotation" type="number" min="-360" max="360" step="1" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      Fokal X
                      <input v-model.number="slot.focal_point.x" type="number" min="0" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                    <label>
                      Fokal Y
                      <input v-model.number="slot.focal_point.y" type="number" min="0" max="1" step="0.01" class="w-full p-1.5 rounded-lg border border-surface-container-high bg-surface-container-lowest text-[10px] text-primary" />
                    </label>
                  </div>
                </div>
              </div>
            </details>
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
import {
  assetFrames,
  assetStickers,
  loadAssets,
  showToast
} from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import {
  ANCHORS,
  BACKGROUNDS,
  FIT_MODES,
  SHAPES,
  buildSlots,
  canvasLabel,
  expectedRatio,
  legacyLayoutToCanvas,
  minimumSize,
  photoFitStyle,
  resolveGeometrySlots,
  shapeStyle
} from '@/composables/useFrameSlots'

function formatDate(value) {
  return value ? new Date(value).toLocaleDateString('id-ID') : '-'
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
const uploadForm = ref({ name: '', type: 'FRAME', layout: 'single', file: null })
const uploadPreview = ref('')
const uploadWarning = ref('')
const uploadImageSize = ref(null)
const previewPoses = ref(4)
const slotPadding = ref({ top: 0.06, right: 0.08, bottom: 0.10, left: 0.08 })
const frameSlots = ref([])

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
    duplicate: canvasLayout.value === 'strip_2x6',
    mirror: false
  }
})
const frameGeometry = computed(() => ({
  layout: uploadForm.value.layout,
  canvas: canvasSpec.value,
  slots: frameSlots.value
}))
const previewRects = computed(() => resolveGeometrySlots(frameGeometry.value, 160, 240))
const previewAspect = computed(() => canvasSpec.value.orientation === 'landscape' ? '3 / 2' : '2 / 3')
const previewStrips = computed(() => canvasSpec.value.duplicate ? [0, 1] : [0])

function rebuildSlots() {
  frameSlots.value = buildSlots(previewPoses.value, canvasLayout.value, slotPadding.value)
}

function onLayoutChange() {
  rebuildSlots()
  checkRatioWarning()
}

function rectStyle(rect) {
  return {
    left: `${rect.left}px`,
    top: `${rect.top}px`,
    width: `${rect.width}px`,
    height: `${rect.height}px`,
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

function slotBackground(slot) {
  return photoFitStyle(slot, '#8E8AE0').backgroundColor
}

function focalStyle(slot) {
  return {
    left: `${Math.min(1, Math.max(0, Number(slot.focal_point?.x ?? 0.5))) * 100}%`,
    top: `${Math.min(1, Math.max(0, Number(slot.focal_point?.y ?? 0.35))) * 100}%`
  }
}

rebuildSlots()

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
    file: null
  }
  uploadPreview.value = ''
  uploadWarning.value = ''
  uploadImageSize.value = null
  previewPoses.value = 4
  slotPadding.value = { top: 0.06, right: 0.08, bottom: 0.10, left: 0.08 }
  rebuildSlots()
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

  if (uploadForm.value.type === 'FRAME') {
    if (uploadWarning.value) {
      showToast('Perbaiki validasi layout frame sebelum mengunggah.', 'error')
      return
    }

    const invalidSlot = frameSlots.value.some((slot) => (
      [slot.x, slot.y, slot.w, slot.h].some((value) => Number(value) < 0 || Number(value) > 1)
      || Number(slot.x) + Number(slot.w) > 1
      || Number(slot.y) + Number(slot.h) > 1
    ))
    if (invalidSlot) {
      showToast('Koordinat slot harus berada di dalam kanvas 0..1.', 'error')
      return
    }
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
