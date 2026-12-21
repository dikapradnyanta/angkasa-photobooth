<template>
  <AdminLayout title="Aset Booth">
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
          class="shrink-0 inline-flex items-center gap-xs min-h-[44px] px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary transition-colors duration-micro"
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
            ? 'bg-primary-container text-on-primary-container'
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
        <AssetCard
          v-for="item in assetList"
          :key="item.id"
          :item="item"
          :meta="assetMeta(item)"
          :is-saving="isSaving"
          @toggle="toggleAsset"
          @delete="confirmDelete"
        />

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
            <span class="block adm-meta mt-2xs">PNG transparan · Rasio 4R (1200×1800 px)</span>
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
          <h3 class="adm-title">{{ activeTab === 'stiker' ? 'Belum ada stiker' : 'Belum ada aset' }}</h3>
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
      <AssetUploadModal
        v-if="showUploadModal"
        :default-type="activeTab === 'stiker' ? 'STICKER' : 'FRAME'"
        @close="showUploadModal = false"
        @submitted="handleSubmitted"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import AssetCard from '@/components/admin/aset/AssetCard.vue'
import AssetUploadModal from '@/components/admin/aset/AssetUploadModal.vue'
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

function openUpload() {
  showUploadModal.value = true
}

function handleSubmitted(type) {
  // Modal ditutup segera; unggahan lanjut di belakang dan daftar aset
  // diperbarui dari respons saat selesai (lihat useAssetUpload).
  activeTab.value = type === 'STICKER' ? 'sticker' : 'frame'
  showUploadModal.value = false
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
