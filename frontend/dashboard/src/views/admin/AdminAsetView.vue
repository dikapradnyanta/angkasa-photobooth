<template>
  <AdminLayout title="Katalog Frame & Stiker" subtitle="Kelola aset dekorasi visual yang dapat dipilih pelanggan saat mempercantik fotonya">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
      <div class="flex items-center gap-1.5 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60">
        <button
          @click="activeTab = 'frame'"
          class="flex items-center gap-2 px-5 py-2 rounded-full text-xs font-semibold transition-all"
          :class="activeTab === 'frame' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
        >
          <span class="material-symbols-outlined text-[18px]">crop_portrait</span>
          <span>Frame Photostrip ({{ assetFrames.length }})</span>
        </button>
        <button
          @click="activeTab = 'stiker'"
          class="flex items-center gap-2 px-5 py-2 rounded-full text-xs font-semibold transition-all"
          :class="activeTab === 'stiker' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
        >
          <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
          <span>Stiker Dekorasi ({{ assetStickers.length }})</span>
        </button>
      </div>

      <div class="flex items-center gap-3">
        <button
          @click="showFeatureUnavailable"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-lowest border border-surface-container-high/80 text-primary text-xs font-semibold shadow-soft-sm hover:bg-surface-container-low transition-all"
        >
          <span class="material-symbols-outlined text-[18px]">folder_shared</span>
          <span>Impor dari Google Drive</span>
        </button>

        <button
          @click="showFeatureUnavailable"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-semibold shadow-soft-sm hover:shadow-soft-md hover:scale-[1.02] transition-all"
        >
          <span class="material-symbols-outlined text-[18px]">upload</span>
          <span>Unggah {{ activeTab === 'frame' ? 'Frame' : 'Stiker' }} Baru</span>
        </button>
      </div>
    </div>

    <div v-if="assetState === 'loading'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
      <div v-for="i in 5" :key="i" class="h-64 rounded-3xl bg-surface-container-low animate-pulse"></div>
    </div>

    <div v-else-if="assetState === 'error'" class="p-12 rounded-3xl bg-surface-container-lowest border border-error/30 text-center max-w-lg mx-auto my-12">
      <span class="material-symbols-outlined text-4xl text-error mb-2">cloud_off</span>
      <h4 class="text-base font-bold text-primary mb-2">Gagal Memuat Aset</h4>
      <p class="text-xs text-on-surface-variant mb-6">{{ assetError }}</p>
      <button
        @click="loadAssets"
        class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold"
      >
        Coba Muat Ulang
      </button>
    </div>

    <div v-else-if="assetState === 'empty'" class="text-center py-20 rounded-3xl bg-surface-container-lowest border border-dashed border-surface-container-high p-8">
      <span class="material-symbols-outlined text-4xl text-outline mb-2">inbox</span>
      <h4 class="text-base font-bold text-primary">Belum Ada Aset</h4>
      <p class="text-xs text-on-surface-variant mt-1">Aset dekorasi akan muncul setelah tersedia di server.</p>
    </div>

    <template v-else>
      <div v-if="activeTab === 'frame'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
        <div
          v-for="item in assetFrames"
          :key="item.id"
          class="rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 p-4 shadow-soft-sm hover:shadow-soft-md transition-all flex flex-col justify-between"
        >
          <div>
            <div class="w-full h-44 rounded-2xl bg-gradient-to-br from-secondary-fixed/30 via-primary-fixed/20 to-surface-container flex items-center justify-center p-3 mb-3 border border-secondary-fixed/50 relative group overflow-hidden">
              <img v-if="item.thumbnail" :src="item.thumbnail" :alt="item.name" class="w-full h-full object-contain" />
              <div v-else class="w-20 h-28 border-2 border-dashed border-secondary/50 rounded-lg flex flex-col items-center justify-center bg-white/70 shadow-xs">
                <span class="material-symbols-outlined text-secondary text-[24px]">crop_original</span>
              </div>
              <span class="absolute bottom-2 text-[9px] font-mono text-outline truncate max-w-full">{{ item.file }}</span>
            </div>

            <h4 class="text-xs font-bold text-primary truncate">{{ item.name }}</h4>
            <p class="text-[10px] text-on-surface-variant mb-3">{{ item.category }}</p>

            <div class="flex items-center justify-between text-[11px] text-on-surface-variant pt-2 border-t border-surface-container-high/50">
              <span>Dipakai: <b class="text-primary">{{ item.uses }}x</b></span>
              <span class="px-2 py-0.5 rounded-full text-[9px] font-bold" :class="item.active ? 'bg-emerald-100 text-emerald-800' : 'bg-surface-container text-outline'">
                {{ item.active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>
          </div>

          <div class="flex items-center gap-2 mt-4 pt-2 border-t border-surface-container-high/40">
            <button
              @click="showFeatureUnavailable"
              class="flex-1 py-1.5 rounded-full bg-surface-container text-[11px] font-semibold text-primary hover:bg-surface-container-high transition-colors"
            >
              {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
            <button
              @click="showFeatureUnavailable"
              class="p-1.5 rounded-full text-rose-600 hover:bg-rose-50 transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]">delete</span>
            </button>
          </div>
        </div>
      </div>

      <div v-else class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6">
        <div
          v-for="item in assetStickers"
          :key="item.id"
          class="rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 p-4 shadow-soft-sm hover:shadow-soft-md transition-all flex flex-col justify-between text-center"
        >
          <div>
            <div class="w-20 h-20 mx-auto rounded-2xl bg-secondary-fixed/40 flex items-center justify-center text-secondary mb-3 shadow-soft-sm overflow-hidden">
              <img v-if="item.thumbnail" :src="item.thumbnail" :alt="item.name" class="w-full h-full object-contain" />
              <span v-else class="material-symbols-outlined text-[36px]">{{ item.icon }}</span>
            </div>
            <h4 class="text-xs font-bold text-primary truncate">{{ item.name }}</h4>
            <p class="text-[10px] text-on-surface-variant mb-2">{{ item.category }}</p>
            <span class="text-[10px] text-outline block">Dipakai {{ item.uses }} kali</span>
          </div>

          <div class="flex items-center justify-center gap-2 mt-4 pt-2 border-t border-surface-container-high/40">
            <button
              @click="showFeatureUnavailable"
              class="px-3 py-1 rounded-full bg-surface-container text-[10px] font-semibold text-primary hover:bg-surface-container-high"
            >
              {{ item.active ? 'Aktif' : 'Off' }}
            </button>
            <button
              @click="showFeatureUnavailable"
              class="p-1 rounded-full text-rose-600 hover:bg-rose-50"
            >
              <span class="material-symbols-outlined text-[14px]">delete</span>
            </button>
          </div>
        </div>
      </div>
    </template>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import {
  assetFrames,
  assetStickers,
  assetState,
  assetError,
  loadAssets,
  showFeatureUnavailable
} from '@/composables/usePhotobooth'

const activeTab = ref('frame')

onMounted(() => {
  loadAssets()
})
</script>
