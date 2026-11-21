<template>
  <div class="min-h-screen bg-[#070512] text-white flex flex-col items-center justify-between p-4 sm:p-8 relative overflow-hidden font-sans">
    <!-- Ambient glowing backdrop blobs -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-purple-600/20 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-pink-600/15 rounded-full blur-[120px] pointer-events-none"></div>

    <!-- Top Header -->
    <header class="w-full max-w-lg flex items-center justify-between py-2 relative z-10">
      <router-link to="/" class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-2xl bg-gradient-to-tr from-purple-600 to-pink-500 flex items-center justify-center shadow-lg shadow-purple-500/30">
          <span class="material-symbols-outlined text-white text-[20px]">auto_awesome</span>
        </div>
        <div>
          <span class="font-bold text-sm tracking-tight text-white block">Angkasa</span>
          <span class="text-[9px] uppercase tracking-widest text-purple-300 block -mt-1 font-semibold">Photobooth Cloud</span>
        </div>
      </router-link>

      <!-- Expire status badge -->
      <div 
        class="px-3 py-1 rounded-full text-[11px] font-bold flex items-center gap-1.5 border"
        :class="isExpired ? 'bg-rose-500/10 border-rose-500/30 text-rose-300' : 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300'"
      >
        <span class="w-2 h-2 rounded-full" :class="isExpired ? 'bg-rose-500' : 'bg-emerald-400 animate-pulse'"></span>
        <span>{{ isExpired ? 'Tautan Kedaluwarsa' : 'Aktif ' + timeRemaining }}</span>
      </div>
    </header>

    <!-- Main Content Container -->
    <main class="w-full max-w-lg my-auto py-6 relative z-10">
      
      <!-- EXPIRED STATE -->
      <div v-if="isExpired" class="bg-white/5 border border-white/10 rounded-3xl p-8 text-center backdrop-blur-xl">
        <div class="w-16 h-16 rounded-2xl bg-rose-500/20 border border-rose-500/30 text-rose-400 flex items-center justify-center mx-auto mb-4">
          <span class="material-symbols-outlined text-[32px]">link_off</span>
        </div>
        <h1 class="text-xl font-bold text-white mb-2">Tautan Telah Kedaluwarsa</h1>
        <p class="text-xs text-white/60 leading-relaxed mb-6">
          Sesuai kebijakan privasi Angkasa Photobooth, foto sesi disimpan selama maksimal 24 jam demi keamanan dan privasi kamu. Tautan ini sudah tidak dapat diakses lagi.
        </p>

        <div class="bg-white/5 rounded-2xl p-4 text-xs text-white/50 mb-6 space-y-1.5 text-left border border-white/5">
          <div class="flex justify-between">
            <span>Kode Sesi</span>
            <span class="font-mono font-semibold text-white/80">{{ token || '-' }}</span>
          </div>
          <div class="flex justify-between">
            <span>Waktu Selesai</span>
            <span class="text-white/80">{{ expiredAt || '-' }}</span>
          </div>
        </div>

        <router-link to="/" class="block text-center py-2 text-xs text-purple-300 hover:text-white transition-colors">
          Kembali ke Beranda
        </router-link>
      </div>

      <!-- ACTIVE STATE -->
      <div v-else class="space-y-6">
        <!-- Expire Warning Banner -->
        <div class="bg-amber-500/10 border border-amber-500/20 rounded-2xl px-4 py-3 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-amber-400 text-[18px]">timer</span>
            <span class="text-amber-200">Foto akan dihapus otomatis dalam <strong>{{ timeRemaining }}</strong></span>
          </div>
        </div>

        <!-- Photostrip Display Card -->
        <div v-if="sessionPhotos.length" class="bg-white/5 border border-white/10 rounded-3xl p-6 backdrop-blur-xl shadow-2xl flex flex-col items-center">
          <div class="flex items-center justify-between w-full mb-4">
            <div>
              <h2 class="text-base font-bold text-white">Photostrip Digital</h2>
              <p class="text-[11px] text-white/50">Resolusi Tinggi (Original Print Quality)</p>
            </div>
            <span class="text-[11px] font-mono font-bold text-purple-300 bg-purple-500/20 px-2.5 py-1 rounded-full border border-purple-400/30">
              #{{ token }}
            </span>
          </div>

          <!-- Photostrip Visual -->
          <div 
            class="w-48 p-3 pb-6 rounded-2xl shadow-2xl relative mb-6 transition-transform hover:scale-[1.02] duration-300"
            style="background: #181329; box-shadow: 0 10px 40px rgba(124, 58, 237, 0.35);"
          >
            <div class="space-y-2">
              <div v-for="(img, idx) in sessionPhotos" :key="idx" class="w-full aspect-[4/3] rounded-lg overflow-hidden bg-black/40 relative">
                <img :src="img" :alt="'Pose ' + (idx + 1)" class="w-full h-full object-cover" />
                <span class="absolute top-1 left-1.5 text-[8px] bg-black/50 text-white/80 px-1 rounded font-mono">0{{ idx + 1 }}</span>
              </div>
            </div>

            <!-- Strip Footer Branding -->
            <div class="mt-3 text-center">
              <p class="text-[9px] font-bold text-purple-300 tracking-wider">ANGKASA PHOTOBOOTH</p>
              <p class="text-[7px] text-white/40 font-mono mt-0.5">ANGKASA PHOTOBOOTH • {{ token }}</p>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="w-full space-y-2.5">
            <button 
              @click="downloadFullStrip"
              class="w-full py-3.5 rounded-2xl font-bold text-xs text-white flex items-center justify-center gap-2 shadow-lg shadow-purple-600/30 hover:opacity-95 transition-all active:scale-[0.98]"
              style="background: linear-gradient(135deg, #7c3aed, #ec4899)"
            >
              <span class="material-symbols-outlined text-[18px]">download</span>
              <span>Unduh Photostrip Lengkap (Ultra HD)</span>
            </button>

            <button 
              @click="copyShareLink"
              class="w-full py-3 rounded-2xl bg-white/10 hover:bg-white/15 text-white text-xs font-semibold flex items-center justify-center gap-2 border border-white/10 transition-all active:scale-[0.98]"
            >
              <span class="material-symbols-outlined text-[18px]">share</span>
              <span>{{ copied ? 'Tautan Berhasil Disalin!' : 'Bagikan Tautan Unduhan' }}</span>
            </button>
          </div>
        </div>

        <!-- Individual Poses Grid -->
        <div v-if="sessionPhotos.length" class="bg-white/5 border border-white/10 rounded-3xl p-5 backdrop-blur-xl">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-xs font-bold text-white uppercase tracking-wider">Foto Asli Per Pose ({{ sessionPhotos.length }})</h3>
            <span class="text-[10px] text-white/40">Tanpa Frame</span>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div 
              v-for="(photo, index) in sessionPhotos" 
              :key="index"
              class="group relative rounded-xl overflow-hidden aspect-[4/3] bg-white/5 border border-white/10"
            >
              <img :src="photo" class="w-full h-full object-cover transition-transform group-hover:scale-105 duration-300" />
              <button 
                @click="downloadSinglePhoto(photo, index)"
                class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center gap-1 transition-opacity text-white"
                title="Unduh Pose Ini"
              >
                <span class="material-symbols-outlined text-[20px]">download</span>
                <span class="text-[9px] font-bold">Pose {{ index + 1 }}</span>
              </button>
            </div>
          </div>
        </div>
        <div v-else class="bg-white/5 border border-white/10 rounded-3xl p-8 text-center backdrop-blur-xl">
          <span class="material-symbols-outlined text-4xl text-purple-300/70 block mb-2">photo_library</span>
          <p class="text-sm font-bold text-white">Belum ada foto untuk tautan ini</p>
          <p class="text-xs text-white/50 mt-1">Foto akan muncul setelah sesi booth selesai dan tautan dibagikan.</p>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-lg text-center py-4 text-[11px] text-white/30 relative z-10 border-t border-white/5">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { showToast, fetchSessionDetail } from '@/composables/usePhotobooth'
import { boothApi } from '@/api/boothApi'

const route = useRoute()
const token = computed(() => route.params.token || '')

const isExpired = ref(false)
const timeRemaining = ref('-')
const expiredAt = ref('')
const copied = ref(false)

const sessionPhotos = ref([])

function formatRemaining(expiresAt) {
  const diff = new Date(expiresAt).getTime() - Date.now()
  if (!Number.isFinite(diff)) return '-'
  if (diff <= 0) return '0 Jam 0 Menit'
  const hours = Math.floor(diff / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  return `${hours} Jam ${minutes} Menit`
}

async function loadShareData() {
  if (!token.value) return
  const [detailResult, syncedResult] = await Promise.allSettled([
    fetchSessionDetail(token.value),
    boothApi.getSessionPhotos(token.value)
  ])
  const detail = detailResult.status === 'fulfilled' ? detailResult.value : null
  const synced = syncedResult.status === 'fulfilled' ? syncedResult.value?.data : null
  const raw = detail?.photos?.length ? detail.photos : synced?.photos
  sessionPhotos.value = Array.isArray(raw)
    ? raw.map(item => typeof item === 'string' ? item : (item?.raw_photo_url || item?.url || item?.thumbnail_url || '')).filter(Boolean)
    : []

  const expiresAt = detail?.tokens?.share_expires_at
  expiredAt.value = expiresAt ? new Date(expiresAt).toLocaleString('id-ID') : ''
  timeRemaining.value = expiresAt ? formatRemaining(expiresAt) : '-'
  isExpired.value = expiresAt ? new Date(expiresAt).getTime() <= Date.now() : false
}

onMounted(async () => {
  try {
    await loadShareData()
  } catch (e) {
    console.warn('Could not fetch share data from API:', e)
  }
})

function downloadFullStrip() {
  if (!sessionPhotos.value.length) return
  const link = document.createElement('a')
  link.href = sessionPhotos.value[0]
  link.download = `angkasa-strip-${token.value}.jpg`
  link.click()
  showToast('Mengunduh Photostrip Ultra HD...')
}

function downloadSinglePhoto(url, index) {
  const link = document.createElement('a')
  link.href = url
  link.download = `angkasa-pose-${index + 1}-${token.value}.jpg`
  link.click()
  showToast(`Mengunduh Foto Pose ${index + 1}...`)
}

function copyShareLink() {
  navigator.clipboard?.writeText(window.location.href)
  copied.value = true
  showToast('Tautan telah disalin ke clipboard!')
  setTimeout(() => {
    copied.value = false
  }, 2500)
}
</script>
