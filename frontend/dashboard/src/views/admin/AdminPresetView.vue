<template>
  <AdminLayout title="Katalog Preset Photobooth" subtitle="Atur pilihan format foto, harga paket, jumlah pose, dan ketersediaan di layar booth">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
      <div class="flex items-center gap-3 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-72">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari preset foto..."
            class="w-full pl-11 pr-4 py-2.5 rounded-full bg-surface-container-lowest border border-surface-container-high text-xs text-on-surface placeholder:text-outline focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 shadow-soft-sm"
          />
        </div>

        <select
          v-model="selectedCategory"
          class="px-4 py-2.5 rounded-full bg-surface-container-lowest border border-surface-container-high text-xs text-on-surface focus:outline-none focus:border-secondary shadow-soft-sm cursor-pointer"
        >
          <option v-for="category in categories" :key="category" :value="category">
            {{ category === 'Semua' ? 'Semua Kategori' : category }}
          </option>
        </select>
      </div>

      <button
        @click="showFeatureUnavailable"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-semibold shadow-soft-sm hover:shadow-soft-md hover:scale-[1.02] transition-all"
      >
        <span class="material-symbols-outlined text-[18px]">add_circle</span>
        <span>Tambah Preset Baru</span>
      </button>
    </div>

    <div v-if="presetState === 'loading'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div v-for="i in 4" :key="i" class="h-80 rounded-3xl bg-surface-container-low animate-pulse"></div>
    </div>

    <div v-else-if="presetState === 'error'" class="p-12 rounded-3xl bg-surface-container-lowest border border-error/30 text-center max-w-lg mx-auto my-12">
      <span class="material-symbols-outlined text-4xl text-error mb-2">cloud_off</span>
      <h4 class="text-base font-bold text-primary mb-2">Gagal Memuat Preset</h4>
      <p class="text-xs text-on-surface-variant mb-6">{{ presetError }}</p>
      <button
        @click="loadPresets"
        class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold"
      >
        Coba Muat Ulang
      </button>
    </div>

    <template v-else>
      <div v-if="filteredPresets.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div
          v-for="item in filteredPresets"
          :key="item.id"
          class="rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 p-5 shadow-soft-sm hover:shadow-soft-md transition-all flex flex-col justify-between"
        >
          <div>
            <div class="relative w-full h-40 rounded-2xl overflow-hidden mb-4 bg-surface-container flex items-center justify-center">
              <img v-if="item.previewImage" :src="item.previewImage" :alt="item.name" class="w-full h-full object-cover" />
              <span v-else class="material-symbols-outlined text-5xl text-secondary">photo_camera</span>
              <div class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-surface-container-lowest/90 backdrop-blur-sm text-secondary shadow-xs">
                {{ item.category }}
              </div>
              <div class="absolute top-2.5 right-2.5">
                <span
                  class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                  :class="item.active ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container text-on-surface-variant'"
                >
                  {{ item.active ? 'Aktif di Booth' : 'Nonaktif' }}
                </span>
              </div>
            </div>

            <h3 class="text-base font-bold text-primary mb-1">{{ item.name }}</h3>
            <p class="text-xs text-on-surface-variant mb-4 line-clamp-2 leading-relaxed">{{ item.description }}</p>

            <div class="flex items-center justify-between p-3 rounded-2xl bg-surface-container-low mb-4 text-xs">
              <div>
                <span class="text-[10px] uppercase font-bold text-on-surface-variant block">Harga Sesi</span>
                <span class="font-bold text-primary text-sm">{{ formatRupiah(item.price) }}</span>
              </div>
              <div class="text-right">
                <span class="text-[10px] uppercase font-bold text-on-surface-variant block">Format</span>
                <span class="font-semibold text-secondary">{{ item.poses }} Pose • {{ item.prints }} Cetak</span>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2 pt-3 border-t border-surface-container-high/50">
            <button
              @click="showFeatureUnavailable"
              class="flex-1 py-2 rounded-full bg-surface-container hover:bg-surface-container-high text-xs font-semibold text-primary transition-colors flex items-center justify-center gap-1"
            >
              <span class="material-symbols-outlined text-[16px]">edit</span>
              <span>Ubah</span>
            </button>

            <button
              @click="showFeatureUnavailable"
              class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant hover:text-secondary transition-colors"
              title="Duplikat preset"
            >
              <span class="material-symbols-outlined text-[18px]">content_copy</span>
            </button>

            <button
              @click="showFeatureUnavailable"
              class="p-2 rounded-full hover:bg-surface-container transition-colors"
              :title="item.active ? 'Nonaktifkan preset' : 'Aktifkan preset'"
            >
              <span class="material-symbols-outlined text-[20px]" :class="item.active ? 'text-emerald-600' : 'text-outline'">
                {{ item.active ? 'toggle_on' : 'toggle_off' }}
              </span>
            </button>

            <button
              @click="showFeatureUnavailable"
              class="p-2 rounded-full hover:bg-rose-50 text-rose-600 transition-colors"
              title="Hapus preset"
            >
              <span class="material-symbols-outlined text-[18px]">delete</span>
            </button>
          </div>
        </div>
      </div>

      <div v-else class="text-center py-20 rounded-3xl bg-surface-container-lowest border border-dashed border-surface-container-high p-8">
        <span class="material-symbols-outlined text-4xl text-outline mb-2">filter_frames</span>
        <h4 class="text-base font-bold text-primary">Tidak Ada Preset Ditemukan</h4>
        <p class="text-xs text-on-surface-variant mt-1">Coba sesuaikan kata kunci pencarian atau kategori filter.</p>
      </div>
    </template>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import {
  presets,
  presetState,
  presetError,
  loadPresets,
  formatRupiah,
  showFeatureUnavailable
} from '@/composables/usePhotobooth'

const searchQuery = ref('')
const selectedCategory = ref('Semua')

const categories = computed(() => ['Semua', ...new Set(presets.value.map(item => item.category))])

const filteredPresets = computed(() => {
  const query = searchQuery.value.toLowerCase()
  return presets.value.filter(item => {
    const matchesSearch = item.name.toLowerCase().includes(query) ||
                          (item.description || '').toLowerCase().includes(query)
    const matchesCategory = selectedCategory.value === 'Semua' || item.category === selectedCategory.value
    return matchesSearch && matchesCategory
  })
})

onMounted(() => {
  loadPresets()
})
</script>
