<template>
  <div
    v-if="show"
    class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/40 backdrop-blur-sm p-md"
    @click.self="$emit('close')"
  >
    <div
      class="bg-surface-container-lowest w-full max-w-lg rounded-md p-lg shadow-soft-xl border border-rule max-h-[90vh] overflow-y-auto"
      role="dialog"
      aria-modal="true"
      aria-label="Form preset"
    >
      <h3 class="adm-title">{{ editingPresetId ? 'Ubah Preset' : 'Tambah Preset' }}</h3>
      <p class="adm-meta mt-2xs">Perubahan langsung tersedia untuk booth dan pesanan baru.</p>

      <div class="mt-lg flex flex-col gap-md">
        <div class="flex flex-col gap-xs">
          <label for="preset-name" class="adm-meta">Nama Paket</label>
          <input
            id="preset-name"
            v-model="presetForm.name"
            type="text"
            class="adm-input-soft"
          />
        </div>
        <div class="flex flex-col gap-xs">
          <label for="preset-description" class="adm-meta">Deskripsi</label>
          <input
            id="preset-description"
            v-model="presetForm.description"
            type="text"
            class="adm-input-soft"
          />
        </div>
        <div class="grid grid-cols-2 gap-md">
          <div class="flex flex-col gap-xs">
            <label for="preset-price" class="adm-meta">Harga (Rp)</label>
            <input
              id="preset-price"
              v-model.number="presetForm.price_idr"
              type="number"
              min="0"
              step="5000"
              class="adm-input-soft"
            />
          </div>
          <div class="flex flex-col gap-xs">
            <label for="preset-duration" class="adm-meta">Durasi (detik)</label>
            <input
              id="preset-duration"
              v-model.number="presetForm.duration_sec"
              type="number"
              min="30"
              max="3600"
              class="adm-input-soft"
            />
          </div>
        </div>
        <div class="grid grid-cols-3 gap-md">
          <div class="flex flex-col gap-xs">
            <label for="preset-category" class="adm-meta">Kategori</label>
            <input
              id="preset-category"
              v-model="presetForm.category"
              type="text"
              class="adm-input-soft"
            />
          </div>
          <div class="flex flex-col gap-xs">
            <label for="preset-photo" class="adm-meta">Foto</label>
            <input
              id="preset-photo"
              v-model.number="presetForm.photo_count"
              type="number"
              min="1"
              max="20"
              class="adm-input-soft"
            />
          </div>
          <div class="flex flex-col gap-xs">
            <label for="preset-prints" class="adm-meta">Cetak</label>
            <input
              id="preset-prints"
              v-model.number="presetForm.prints"
              type="number"
              min="0"
              max="20"
              class="adm-input-soft"
            />
          </div>
        </div>
        <label class="flex items-center gap-xs text-sm text-on-surface">
          <input v-model="presetForm.is_active" type="checkbox" class="accent-primary" />
          Tampilkan di booth
        </label>
        <div class="flex flex-col gap-xs">
          <span class="adm-meta">Frame aktif (bisa lebih dari satu)</span>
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
          <p v-if="!activeAssetFrames.length" class="adm-meta">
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
          @click="$emit('close')"
          class="px-md py-sm rounded-full text-sm text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
        >
          Batal
        </button>
        <button
          type="button"
          @click="$emit('submit')"
          :disabled="isSaving"
          class="inline-flex items-center gap-xs px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary transition-colors duration-micro disabled:opacity-50"
        >
          {{ isSaving ? 'Menyimpan...' : 'Simpan' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import FramePreview from '@shared/components/FramePreview.vue'

defineProps({
  show: { type: Boolean, default: false },
  editingPresetId: { type: String, default: null },
  isSaving: { type: Boolean, default: false },
  presetForm: { type: Object, required: true },
  activeAssetFrames: { type: Array, default: () => [] },
  previewFrame: { type: Object, default: null },
})

defineEmits(['close', 'submit'])
</script>
