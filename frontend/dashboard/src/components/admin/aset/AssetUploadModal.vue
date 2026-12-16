<template>
  <div
    class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/40 backdrop-blur-sm p-md"
    @click.self="$emit('close')"
  >
    <div class="bg-surface-container-lowest w-full max-w-md rounded-md p-lg shadow-soft-xl border border-rule max-h-[90vh] overflow-y-auto">
      <h3 class="adm-title">Unggah Aset</h3>
      <p class="text-sm text-on-surface-variant mt-2xs">Berkas tersimpan di storage dan langsung dipakai booth.</p>

      <div class="flex flex-col gap-md mt-lg">
        <div>
          <label class="block text-xs text-on-surface font-semibold mb-2xs">Nama Aset</label>
          <input
            v-model="uploadForm.name"
            type="text"
            class="adm-input focus:border-secondary"
          />
        </div>
        <div>
          <label class="block text-xs text-on-surface font-semibold mb-2xs">Jenis</label>
          <select
            v-model="uploadForm.type"
            class="adm-input focus:border-secondary"
          >
            <option value="FRAME">Frame</option>
            <option value="STICKER">Stiker</option>
          </select>
        </div>
        <div v-if="uploadForm.type === 'FRAME'">
          <label class="block text-xs text-on-surface font-semibold mb-2xs">Jenis Cetak</label>
          <select
            v-model="uploadForm.layout"
            class="adm-input focus:border-secondary"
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
              class="mt-2xs adm-input focus:border-secondary"
            >
              <option v-for="count in SESSION_PHOTO_OPTIONS" :key="count" :value="count">{{ count }} foto</option>
            </select>
          </label>
          <label class="block text-xs text-on-surface font-semibold">
            Posisi Frame
            <select
              v-model="uploadForm.frameLayer"
              class="mt-2xs adm-input focus:border-secondary"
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
                class="mt-2xs adm-input focus:border-secondary"
                @input="onTemplateWidthInput"
              />
            </label>
            <label class="block text-xs text-on-surface font-semibold">
              Tinggi Template (px)
              <input
                v-model.number="templateHeight"
                type="number"
                min="1"
                class="mt-2xs adm-input focus:border-secondary"
                @input="onTemplateHeightInput"
              />
            </label>
            <p class="col-span-2 flex items-center gap-2xs adm-meta">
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
            class="w-full adm-meta file:mr-sm file:px-md file:py-sm file:rounded-sm file:border-0 file:bg-surface-container-low file:text-on-surface file:font-semibold"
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
            <p class="mt-xs text-center adm-meta">
              {{ uploadForm.type === 'FRAME' ? `Pratinjau ${canvasLabel(canvasLayout, imageOrientation)} • 2 kolom • ${uploadForm.photoCount} foto • frame ${uploadForm.frameLayer}` : 'Pratinjau berkas terpilih' }}
            </p>
          </div>
        </div>
      </div>

      <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
        <button
          type="button"
          @click="$emit('close')"
          class="px-md py-sm rounded-full text-sm font-medium text-on-surface-variant hover:text-on-surface transition-colors duration-micro"
        >
          Batal
        </button>
        <button
          type="button"
          @click="submit"
          :disabled="isSaving"
          class="px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary transition-colors duration-micro disabled:opacity-50"
        >
          {{ isSaving ? 'Mengunggah...' : 'Unggah' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import FramePreview from '@shared/components/FramePreview.vue'
import { canvasLabel } from '@/composables/useFrameSlots'
import { useAssetUpload } from '@/composables/useAssetUpload'

const props = defineProps({
  defaultType: { type: String, default: 'FRAME' },
})

const emit = defineEmits(['close', 'uploaded'])

const {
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
  frameGeometry,
  onLayoutChange,
  onTemplateWidthInput,
  onTemplateHeightInput,
  onFileChange,
  downloadTemplate,
  reset,
  submit,
} = useAssetUpload({
  onUploaded: async (type) => {
    emit('uploaded', type)
  },
})

onMounted(() => {
  reset(props.defaultType)
})
</script>
