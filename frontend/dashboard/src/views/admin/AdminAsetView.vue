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
                @change="checkRatioWarning"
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
                  class="relative mx-auto w-40 aspect-[2/3] overflow-hidden rounded-xl border border-white/20 bg-primary"
                >
                  <div class="grid h-full gap-1" :class="uploadForm.layout === 'single' ? 'grid-cols-2' : 'grid-cols-1'">
                    <div
                      v-for="strip in previewStrips"
                      :key="'preview-strip-' + strip"
                      class="relative h-full overflow-hidden"
                      :class="strip > 0 ? 'border-l border-dashed border-white/60' : ''"
                    >
                      <img :src="uploadPreview" alt="" class="absolute inset-0 h-full w-full object-fill opacity-60" />
                      <div class="relative flex h-full flex-col gap-1 p-1.5">
                        <div
                          v-for="pose in previewPoses"
                          :key="'pose-' + strip + '-' + pose"
                          class="min-h-0 flex-1 rounded border border-dashed border-white/70 bg-white/10"
                        ></div>
                      </div>
                    </div>
                  </div>
                </div>
                <img v-else :src="uploadPreview" alt="Pratinjau berkas terpilih" class="mx-auto h-40 rounded-xl object-contain" />
                <p class="mt-2 text-center text-[9px] text-on-surface-variant">
                  {{ uploadForm.type === 'FRAME' ? `Pratinjau ${uploadForm.layout === 'single' ? '2 strip / lembar 4R' : '1 lembar penuh 4R'} • ${previewPoses} pose` : 'Pratinjau berkas terpilih' }}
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
import {
  assetFrames,
  assetStickers,
  loadAssets,
  showToast
} from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'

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

const layoutSpecs = {
  single: { ratio: 1 / 3, minWidth: 600, minHeight: 1800, label: 'single 2x6in (rasio 1:3)' },
  sheet: { ratio: 2 / 3, minWidth: 1200, minHeight: 1800, label: 'sheet 4x6in (rasio 2:3)' }
}

const showUploadModal = ref(false)
const isSaving = ref(false)
const uploadForm = ref({ name: '', type: 'FRAME', layout: 'single', file: null })
const uploadPreview = ref('')
const uploadWarning = ref('')
const uploadImageSize = ref(null)
const previewPoses = ref(4)

const previewStrips = computed(() => uploadForm.value.layout === 'single' ? [0, 1] : [0])

function checkRatioWarning() {
  const size = uploadImageSize.value
  if (!size?.width || !size.height || uploadForm.value.type !== 'FRAME') {
    uploadWarning.value = ''
    return
  }

  const spec = layoutSpecs[uploadForm.value.layout] || layoutSpecs.single
  const issues = []

  if (Math.abs(size.width / size.height - spec.ratio) > 0.02) {
    issues.push(`rasio gambar ${size.width}x${size.height} tidak cocok dengan ${spec.label}`)
  }

  if (size.width < spec.minWidth || size.height < spec.minHeight) {
    issues.push(`resolusi di bawah ${spec.minWidth}x${spec.minHeight}px untuk ±300 DPI`)
  }

  uploadWarning.value = issues.length ? `Peringatan: ${issues.join('; ')}.` : ''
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

  const formData = new FormData()
  formData.append('name', uploadForm.value.name.trim())
  formData.append('type', uploadForm.value.type)
  formData.append('layout', uploadForm.value.type === 'FRAME' ? uploadForm.value.layout : 'single')
  formData.append('file', uploadForm.value.file)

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
