<template>
  <AdminLayout title="Manajemen Preset Photobooth">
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
          class="shrink-0 inline-flex items-center gap-xs min-h-[44px] px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
          <span class="text-sm">Tambah Preset</span>
        </button>
      </div>

      <!-- Preset Cards -->
      <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-lg">
        <PresetCard
          v-for="item in presets"
          :key="item.id"
          :item="item"
          :icon="presetIcon(item)"
          :menu-open="openMenuId === item.id"
          :is-saving="isSaving"
          @edit="openEdit"
          @toggle-menu="openMenuId = openMenuId === $event ? null : $event"
          @close-menu="openMenuId = null"
          @duplicate="duplicatePreset(item); openMenuId = null"
          @toggle-active="togglePreset(item); openMenuId = null"
          @delete="confirmDelete(item); openMenuId = null"
        />
      </section>

      <PresetFormModal
        :show="showModal"
        :editing-preset-id="editingPresetId"
        :is-saving="isSaving"
        :preset-form="presetForm"
        :active-asset-frames="activeAssetFrames"
        :preview-frame="previewFrame"
        @close="closeModal"
        @submit="submitPreset"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/components/AdminLayout.vue'
import PresetCard from '@/components/admin/preset/PresetCard.vue'
import PresetFormModal from '@/components/admin/preset/PresetFormModal.vue'
import { usePresets } from '@/composables/usePresets'

const {
  presets,
  openMenuId,
  showModal,
  isSaving,
  editingPresetId,
  presetForm,
  activeAssetFrames,
  previewFrame,
  openCreate,
  openEdit,
  closeModal,
  submitPreset,
  togglePreset,
  duplicatePreset,
  confirmDelete,
} = usePresets()

// template-only helper: ikon kartu mengikuti kategori preset
function presetIcon(item) {
  const category = String(item.category || '').toLowerCase()
  if (category.includes('grid')) return 'grid_view'
  if (category.includes('event')) return 'auto_awesome'
  if (category.includes('landscape')) return 'crop_landscape'
  if (category.includes('collage')) return 'grid_view'
  return 'view_column'
}
</script>
