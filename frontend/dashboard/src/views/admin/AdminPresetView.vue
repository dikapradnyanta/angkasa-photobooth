<template>
  <AdminLayout title="Manajemen Preset Photobooth" subtitle="Kelola paket foto, harga, dan jumlah cetak yang tersedia di booth.">
    <div class="p-4 md:p-8 max-w-7xl mx-auto">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h2 class="text-xl font-bold text-primary">Daftar Preset</h2>
          <p class="text-xs text-on-surface-variant mt-1">Perubahan langsung tersedia untuk booth dan pesanan baru.</p>
        </div>
        <button
          @click="openCreate"
          class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold hover:opacity-95 transition-colors flex items-center gap-2 shadow-soft-sm"
        >
          <span class="material-symbols-outlined text-[16px]">add</span> Tambah Preset
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="item in presets"
          :key="item.id"
          class="bg-surface-container-lowest rounded-3xl p-5 border border-surface-container-high/60 shadow-soft-sm flex flex-col"
        >
          <div class="flex justify-between items-start mb-4">
            <div class="w-12 h-12 rounded-2xl bg-secondary-fixed flex items-center justify-center">
              <span class="material-symbols-outlined text-secondary">view_carousel</span>
            </div>
            <span
              class="px-2.5 py-1 rounded-full text-[10px] font-bold"
              :class="item.active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
            >
              {{ item.active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>

          <h3 class="font-bold text-primary text-lg">{{ item.name }}</h3>
          <p class="text-xs text-on-surface-variant mt-1 flex-1">{{ item.description || '-' }}</p>

          <div class="grid grid-cols-2 gap-3 my-5">
            <div class="p-3 rounded-2xl bg-surface-container-low">
              <p class="text-[10px] text-on-surface-variant uppercase font-bold">Harga</p>
              <p class="text-sm font-bold text-primary">{{ formatRupiah(item.price) }}</p>
            </div>
            <div class="p-3 rounded-2xl bg-surface-container-low">
              <p class="text-[10px] text-on-surface-variant uppercase font-bold">Foto / Cetak</p>
              <p class="text-sm font-bold text-primary">{{ item.poses }} / {{ item.prints }}</p>
            </div>
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              @click="openEdit(item)"
              class="flex-1 py-2 rounded-xl bg-surface-container text-primary font-semibold text-[11px] hover:bg-secondary-fixed transition-colors flex items-center justify-center gap-1"
            >
              <span class="material-symbols-outlined text-[14px]">edit</span> Ubah
            </button>
            <button
              @click="duplicatePreset(item)"
              :disabled="isSaving"
              class="flex-1 py-2 rounded-xl bg-surface-container text-primary font-semibold text-[11px] hover:bg-secondary-fixed transition-colors flex items-center justify-center gap-1 disabled:opacity-50"
            >
              <span class="material-symbols-outlined text-[14px]">content_copy</span> Duplikat
            </button>
            <button
              @click="togglePreset(item)"
              :disabled="isSaving"
              class="w-9 h-9 rounded-xl bg-surface-container flex items-center justify-center text-secondary hover:bg-secondary-fixed transition-colors disabled:opacity-50"
              :title="item.active ? 'Nonaktifkan' : 'Aktifkan'"
            >
              <span class="material-symbols-outlined text-[16px]">
                {{ item.active ? 'visibility_off' : 'visibility' }}
              </span>
            </button>
            <button
              @click="confirmDelete(item)"
              :disabled="isSaving"
              class="w-9 h-9 rounded-xl bg-error-container/30 flex items-center justify-center text-error hover:bg-error-container/60 transition-colors disabled:opacity-50"
              title="Hapus"
            >
              <span class="material-symbols-outlined text-[16px]">delete</span>
            </button>
          </div>
        </div>
      </div>

      <div
        v-if="showModal"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4"
        @click.self="closeModal"
      >
        <div class="bg-surface-container-lowest w-full max-w-lg rounded-[20px] p-6 shadow-2xl border border-surface-container-high/60">
          <h3 class="text-xl font-bold text-primary mb-1">{{ editingPresetId ? 'Ubah Preset' : 'Tambah Preset' }}</h3>
          <p class="text-xs text-on-surface-variant mb-5">Perubahan langsung tersedia untuk booth dan pesanan baru.</p>

          <div class="space-y-3">
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Nama Paket</label>
              <input
                v-model="presetForm.name"
                type="text"
                class="w-full p-3 rounded-2xl bg-surface border border-surface-container-high text-sm font-bold text-primary outline-none focus:border-secondary"
              />
            </div>
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Deskripsi</label>
              <input
                v-model="presetForm.description"
                type="text"
                class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
              />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Harga (Rp)</label>
                <input
                  v-model.number="presetForm.price_idr"
                  type="number"
                  min="0"
                  step="5000"
                  class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                />
              </div>
              <div>
                <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Durasi (detik)</label>
                <input
                  v-model.number="presetForm.duration_sec"
                  type="number"
                  min="30"
                  max="3600"
                  class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                />
              </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Kategori</label>
                <input
                  v-model="presetForm.category"
                  type="text"
                  class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                />
              </div>
              <div>
                <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Foto</label>
                <input
                  v-model.number="presetForm.photo_count"
                  type="number"
                  min="1"
                  max="20"
                  class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                />
              </div>
              <div>
                <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Cetak</label>
                <input
                  v-model.number="presetForm.prints"
                  type="number"
                  min="0"
                  max="20"
                  class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none"
                />
              </div>
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold text-primary">
              <input v-model="presetForm.is_active" type="checkbox" class="accent-primary" />
              Tampilkan di booth
            </label>
            <div>
              <label class="block font-bold text-primary mb-1.5 uppercase text-[10px] tracking-wider">Frame aktif (bisa lebih dari satu)</label>
              <div class="mt-2 grid max-h-56 grid-cols-2 gap-2 overflow-y-auto">
                <label
                  v-for="frame in activeAssetFrames"
                  :key="frame.id"
                  class="flex items-center gap-2 rounded-xl border border-surface-container-high p-2 cursor-pointer"
                >
                  <input v-model="presetForm.frameIds" type="checkbox" :value="frame.id" class="accent-secondary" />
                  <img :src="frame.thumbnail" :alt="frame.name" class="h-10 w-8 rounded-lg object-cover" />
                  <span class="truncate text-[11px] font-semibold text-primary">{{ frame.name }}</span>
                </label>
              </div>
              <p v-if="!activeAssetFrames.length" class="mt-2 text-[11px] text-on-surface-variant">
                Belum ada frame aktif. Unggah frame di halaman Pustaka Aset terlebih dahulu.
              </p>
              <div v-if="previewFrame?.geometry" class="mt-3 flex justify-center rounded-2xl bg-primary p-3">
                <FramePreview
                  :image-url="previewFrame.thumbnail"
                  :geometry="previewFrame.geometry"
                  :width="120"
                />
              </div>
            </div>
          </div>

          <div class="mt-6 pt-4 border-t border-surface-container-high/60 flex items-center justify-end gap-3">
            <button
              @click="closeModal"
              class="px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary"
            >
              Batal
            </button>
            <button
              @click="submitPreset"
              :disabled="isSaving"
              class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:opacity-95 disabled:opacity-50"
            >
              {{ isSaving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import FramePreview from '@shared/components/FramePreview.vue'
import { showToast, formatRupiah, assetFrames, loadAssets } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'

const presets = ref([])

onMounted(async () => {
  if (!assetFrames.value.length) {
    await loadAssets()
  }
})

async function loadPresets() {
  try {
    const res = await dashboardApi.getAdminPresets()
    presets.value = (res.data || []).map(item => ({
      id: item.id || item._id,
      name: item.name || '-',
      description: item.description || '',
      active: Boolean(item.is_active),
      price: Number(item.price_idr || 0),
      poses: Number(item.photo_count || 0),
      prints: Number(item.layout?.free_prints_included || 0)
    }))
  } catch (err) {
    showToast(err.message || 'Gagal memuat preset.', 'error')
  }
}

loadPresets()

const showModal = ref(false)
const isSaving = ref(false)
const editingPresetId = ref(null)
let editingLayout = {}
const presetForm = ref({
  name: '',
  description: '',
  price_idr: 35000,
  duration_sec: 90,
  category: 'Photostrip',
  photo_count: 4,
  prints: 2,
  is_active: true,
  frameIds: []
})

function framePhotoCount(frame) {
  const slots = frame.geometry?.slots
  return Array.isArray(slots) && slots.length ? slots.length / 2 : 4
}

const activeAssetFrames = computed(() => assetFrames.value.filter(
  frame => frame.active && framePhotoCount(frame) === Number(presetForm.value.photo_count)
))

watch(() => presetForm.value.photo_count, () => {
  presetForm.value.frameIds = presetForm.value.frameIds.filter(
    id => activeAssetFrames.value.some(frame => frame.id === id)
  )
})

const previewFrame = computed(() => activeAssetFrames.value.find(frame => presetForm.value.frameIds?.includes(frame.id)) || null)

function resetForm() {
  editingPresetId.value = null
  editingLayout = {}
  presetForm.value = {
    name: '',
    description: '',
    price_idr: 35000,
    duration_sec: 90,
    category: 'Photostrip',
    photo_count: 4,
    prints: 2,
    is_active: true,
    frameIds: []
  }
}

function openCreate() {
  resetForm()
  showModal.value = true
}

async function openEdit(item) {
  isSaving.value = true
  try {
    const res = await dashboardApi.getAdminPreset(item.id)
    const raw = res.data
    editingPresetId.value = item.id
    editingLayout = raw.layout || {}
    presetForm.value = {
      name: raw.name || '',
      description: raw.description || '',
      price_idr: raw.price_idr ?? 0,
      duration_sec: raw.duration_sec ?? 90,
      category: editingLayout.category || item.category || 'Photostrip',
      photo_count: raw.photo_count ?? 4,
      prints: editingLayout.free_prints_included ?? item.prints ?? 2,
      is_active: raw.is_active ?? item.active,
      frameIds: (editingLayout.active_frame_ids || []).map(String)
    }
    presetForm.value.frameIds = presetForm.value.frameIds.filter(
      id => activeAssetFrames.value.some(frame => frame.id === id)
    )
    showModal.value = true
  } catch (err) {
    showToast(err.message || 'Gagal memuat preset.', 'error')
  } finally {
    isSaving.value = false
  }
}

function closeModal() {
  showModal.value = false
  resetForm()
}

function buildPayload() {
  const form = presetForm.value
  return {
    name: form.name.trim(),
    description: form.description.trim() || null,
    price_idr: Number(form.price_idr),
    duration_sec: Number(form.duration_sec),
    photo_count: Number(form.photo_count),
    is_active: Boolean(form.is_active),
    layout: {
      ...editingLayout,
      category: form.category.trim() || 'Photostrip',
      free_prints_included: Number(form.prints),
      active_frame_ids: (form.frameIds || []).map(String)
    }
  }
}

async function submitPreset() {
  isSaving.value = true
  try {
    if (editingPresetId.value) {
      await dashboardApi.updatePreset(editingPresetId.value, buildPayload())
      showToast('Preset berhasil diperbarui.')
    } else {
      await dashboardApi.createPreset(buildPayload())
      showToast('Preset berhasil ditambahkan.')
    }
    closeModal()
    await loadPresets()
  } catch (err) {
    showToast(err.message || 'Gagal menyimpan preset.', 'error')
  } finally {
    isSaving.value = false
  }
}

async function togglePreset(item) {
  isSaving.value = true
  try {
    await dashboardApi.updatePreset(item.id, { is_active: !item.active })
    showToast(item.active ? 'Preset dinonaktifkan.' : 'Preset diaktifkan.')
    await loadPresets()
  } catch (err) {
    showToast(err.message || 'Gagal mengubah status preset.', 'error')
  } finally {
    isSaving.value = false
  }
}

async function duplicatePreset(item) {
  isSaving.value = true
  try {
    await dashboardApi.duplicatePreset(item.id)
    showToast('Preset berhasil diduplikat.')
    await loadPresets()
  } catch (err) {
    showToast(err.message || 'Gagal menduplikat preset.', 'error')
  } finally {
    isSaving.value = false
  }
}

async function confirmDelete(item) {
  if (!window.confirm(`Hapus preset "${item.name}"?`)) return

  isSaving.value = true
  try {
    await dashboardApi.deletePreset(item.id)
    showToast('Preset berhasil dihapus.')
    await loadPresets()
  } catch (err) {
    showToast(err.message || 'Gagal menghapus preset.', 'error')
  } finally {
    isSaving.value = false
  }
}
</script>
