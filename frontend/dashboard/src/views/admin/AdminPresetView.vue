<template>
  <AdminLayout title="Manajemen Preset Photobooth" subtitle="Kelola paket foto, harga, dan jumlah cetak yang tersedia di booth.">
    <div class="flex flex-col gap-xl">
      <!-- Page Head -->
      <div class="flex flex-wrap items-center justify-between gap-md">
        <div class="flex flex-col gap-2xs">
          <h2 class="text-2xl text-on-surface">Daftar Preset</h2>
          <p class="text-sm text-on-surface-variant">Perubahan langsung tersedia untuk booth dan pesanan baru.</p>
        </div>
        <button
          type="button"
          @click="openCreate"
          class="shrink-0 inline-flex items-center gap-xs min-h-[44px] px-lg py-sm rounded-full bg-primary-container text-on-primary shadow-soft-sm hover:bg-primary transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
          <span class="text-sm">Tambah Preset</span>
        </button>
      </div>

      <!-- Preset Cards -->
      <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
        <article
          v-for="item in presets"
          :key="item.id"
          class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-soft-lg flex flex-col justify-between gap-lg"
          @click="openMenuId = null"
        >
          <div class="flex flex-col gap-md">
            <div class="flex items-center justify-between gap-sm">
              <span class="w-11 h-11 rounded-full bg-surface-container-low border border-rule text-secondary flex items-center justify-center overflow-hidden shrink-0">
                <img
                  v-if="item.thumbnail"
                  :src="item.thumbnail"
                  :alt="item.name"
                  loading="lazy"
                  decoding="async"
                  class="w-full h-full object-cover"
                />
                <span v-else class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ presetIcon(item) }}</span>
              </span>
              <span
                class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full text-xs shrink-0"
                :class="item.active
                  ? 'bg-success-container text-on-success-container'
                  : 'bg-surface-container border border-rule text-on-surface-variant'"
              >
                <span
                  v-if="item.active"
                  class="w-1.5 h-1.5 rounded-full bg-success shrink-0"
                  aria-hidden="true"
                ></span>
                {{ item.active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div class="flex flex-col gap-2xs">
              <div class="flex items-center gap-xs text-xs text-on-surface-variant">
                <span class="font-medium text-on-surface">{{ item.category || 'Photostrip' }}</span>
                <span>·</span>
                <span>{{ item.poses }} Pose</span>
              </div>
              <h3 class="text-title text-on-surface line-clamp-1">{{ item.name }}</h3>
              <p class="text-xs text-on-surface-variant line-clamp-2">
                {{ item.description || 'Paket preset photobooth dengan tata letak cetak dan frame khusus.' }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-xs">
              <span class="px-sm py-2xs rounded-sm bg-surface-container-low border border-rule text-xs text-on-surface-variant">{{ item.poses }} Foto</span>
              <span class="px-sm py-2xs rounded-sm bg-surface-container-low border border-rule text-xs text-on-surface-variant">{{ item.prints }} Cetak</span>
            </div>
          </div>

          <div class="pt-md border-t border-rule flex flex-col gap-sm">
            <div class="flex flex-col">
              <span class="text-title text-on-surface tabular-nums block leading-tight whitespace-nowrap">{{ formatRupiah(item.price) }}</span>
              <span class="text-xs text-on-surface-variant">per sesi</span>
            </div>
            <div class="flex items-center gap-xs">
              <button
                type="button"
                @click="openEdit(item)"
                class="inline-flex items-center justify-center gap-2xs min-h-10 px-md py-xs rounded-md bg-primary-container text-on-primary hover:bg-primary text-xs font-medium transition-colors duration-micro flex-1"
              >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                Ubah Preset
              </button>
              <div class="relative">
                <button
                  type="button"
                  @click.stop="openMenuId = openMenuId === item.id ? null : item.id"
                  class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 transition-colors duration-micro"
                  title="Opsi lainnya"
                  aria-label="Opsi lainnya"
                >
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">more_vert</span>
                </button>
                <div
                  v-if="openMenuId === item.id"
                  class="absolute right-0 bottom-11 z-20 w-40 rounded-sm bg-surface-container-lowest border border-rule shadow-soft-lg p-2xs"
                >
                  <button
                    type="button"
                    @click.stop="duplicatePreset(item); openMenuId = null"
                    :disabled="isSaving"
                    class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-on-surface hover:bg-surface-container disabled:opacity-50"
                  >
                    Duplikat
                  </button>
                  <button
                    type="button"
                    @click.stop="togglePreset(item); openMenuId = null"
                    :disabled="isSaving"
                    class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-on-surface hover:bg-surface-container disabled:opacity-50"
                  >
                    {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                  <button
                    type="button"
                    @click.stop="confirmDelete(item); openMenuId = null"
                    :disabled="isSaving"
                    class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-error hover:bg-error-container disabled:opacity-50"
                  >
                    Hapus
                  </button>
                </div>
              </div>
            </div>
          </div>
        </article>
      </section>

      <!-- Modal -->
      <div
        v-if="showModal"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/40 backdrop-blur-sm p-md"
        @click.self="closeModal"
      >
        <div
          class="bg-surface-container-lowest w-full max-w-lg rounded-md p-lg shadow-soft-xl border border-rule max-h-[90vh] overflow-y-auto"
          role="dialog"
          aria-modal="true"
          aria-label="Form preset"
        >
          <h3 class="text-title text-on-surface">{{ editingPresetId ? 'Ubah Preset' : 'Tambah Preset' }}</h3>
          <p class="text-xs text-on-surface-variant mt-2xs">Perubahan langsung tersedia untuk booth dan pesanan baru.</p>

          <div class="mt-lg flex flex-col gap-md">
            <div class="flex flex-col gap-xs">
              <label for="preset-name" class="text-xs text-on-surface-variant">Nama Paket</label>
              <input
                id="preset-name"
                v-model="presetForm.name"
                type="text"
                class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
              />
            </div>
            <div class="flex flex-col gap-xs">
              <label for="preset-description" class="text-xs text-on-surface-variant">Deskripsi</label>
              <input
                id="preset-description"
                v-model="presetForm.description"
                type="text"
                class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
              />
            </div>
            <div class="grid grid-cols-2 gap-md">
              <div class="flex flex-col gap-xs">
                <label for="preset-price" class="text-xs text-on-surface-variant">Harga (Rp)</label>
                <input
                  id="preset-price"
                  v-model.number="presetForm.price_idr"
                  type="number"
                  min="0"
                  step="5000"
                  class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
                />
              </div>
              <div class="flex flex-col gap-xs">
                <label for="preset-duration" class="text-xs text-on-surface-variant">Durasi (detik)</label>
                <input
                  id="preset-duration"
                  v-model.number="presetForm.duration_sec"
                  type="number"
                  min="30"
                  max="3600"
                  class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
                />
              </div>
            </div>
            <div class="grid grid-cols-3 gap-md">
              <div class="flex flex-col gap-xs">
                <label for="preset-category" class="text-xs text-on-surface-variant">Kategori</label>
                <input
                  id="preset-category"
                  v-model="presetForm.category"
                  type="text"
                  class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
                />
              </div>
              <div class="flex flex-col gap-xs">
                <label for="preset-photo" class="text-xs text-on-surface-variant">Foto</label>
                <input
                  id="preset-photo"
                  v-model.number="presetForm.photo_count"
                  type="number"
                  min="1"
                  max="20"
                  class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
                />
              </div>
              <div class="flex flex-col gap-xs">
                <label for="preset-prints" class="text-xs text-on-surface-variant">Cetak</label>
                <input
                  id="preset-prints"
                  v-model.number="presetForm.prints"
                  type="number"
                  min="0"
                  max="20"
                  class="w-full px-md py-sm rounded-sm bg-surface-container-low border border-rule text-sm text-on-surface outline-none focus:border-focus"
                />
              </div>
            </div>
            <label class="flex items-center gap-xs text-sm text-on-surface">
              <input v-model="presetForm.is_active" type="checkbox" class="accent-primary" />
              Tampilkan di booth
            </label>
            <div class="flex flex-col gap-xs">
              <span class="text-xs text-on-surface-variant">Frame aktif (bisa lebih dari satu)</span>
              <div class="grid max-h-56 grid-cols-2 gap-xs overflow-y-auto">
                <label
                  v-for="frame in activeAssetFrames"
                  :key="frame.id"
                  class="flex items-center gap-xs rounded-sm border border-rule p-xs cursor-pointer"
                >
                  <input v-model="presetForm.frameIds" type="checkbox" :value="frame.id" class="accent-secondary" />
                  <img :src="frame.thumbnail" :alt="frame.name" width="32" height="40" loading="lazy" decoding="async" class="h-10 w-8 rounded-2xs object-cover" />
                  <span class="truncate text-xs font-medium text-on-surface">{{ frame.name }}</span>
                </label>
              </div>
              <p v-if="!activeAssetFrames.length" class="text-xs text-on-surface-variant">
                Belum ada frame aktif. Unggah frame di halaman Pustaka Aset terlebih dahulu.
              </p>
              <div v-if="previewFrame?.geometry" class="mt-xs flex justify-center rounded-sm bg-primary p-sm">
                <FramePreview
                  :image-url="previewFrame.thumbnail"
                  :geometry="previewFrame.geometry"
                  :width="120"
                />
              </div>
            </div>
          </div>

          <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
            <button
              type="button"
              @click="closeModal"
              class="px-md py-sm rounded-full text-sm text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
            >
              Batal
            </button>
            <button
              type="button"
              @click="submitPreset"
              :disabled="isSaving"
              class="inline-flex items-center gap-xs px-lg py-sm rounded-full bg-primary-container text-on-primary shadow-soft-sm hover:bg-primary transition-colors duration-micro disabled:opacity-50"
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
const openMenuId = ref(null)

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

// template-only helper: ikon kartu mengikuti kategori preset
function presetIcon(item) {
  const category = String(item.category || '').toLowerCase()
  if (category.includes('grid')) return 'grid_view'
  if (category.includes('event')) return 'auto_awesome'
  if (category.includes('landscape')) return 'crop_landscape'
  if (category.includes('collage')) return 'grid_view'
  return 'view_column'
}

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
