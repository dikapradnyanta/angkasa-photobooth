<template>
  <div class="min-h-screen bg-surface text-primary flex flex-col items-center justify-between p-4 sm:p-6 md:p-8 relative overflow-hidden font-sans selection:bg-secondary-fixed selection:text-primary">
    <!-- Ambient glowing backdrop blobs -->
    <div class="absolute -top-32 -left-32 w-80 h-80 bg-secondary-fixed/50 rounded-full blur-[110px] pointer-events-none"></div>
    <div class="absolute top-1/3 -right-32 w-96 h-96 bg-primary-fixed/30 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-32 left-1/3 w-80 h-80 bg-secondary-fixed/30 rounded-full blur-[100px] pointer-events-none"></div>

    <!-- Top Header -->
    <header class="w-full max-w-lg flex items-center justify-between py-2 relative z-10">
      <a :href="boothUrl" class="flex items-center gap-2.5 group">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-secondary to-primary-container flex items-center justify-center shadow-soft-sm group-hover:scale-105 transition-transform">
          <span class="material-symbols-outlined text-white text-[22px]">auto_awesome</span>
        </div>
        <div>
          <span class="font-bold text-base tracking-tight text-primary block leading-none">Angkasa</span>
          <span class="text-[10px] uppercase tracking-widest text-secondary block font-semibold mt-0.5">Photobooth Cloud</span>
        </div>
      </a>

      <!-- Expire status badge -->
      <div 
        class="px-3 py-1.5 rounded-full text-[11px] font-bold flex items-center gap-1.5 border transition-all"
        :class="badgeClass"
      >
        <span class="w-2 h-2 rounded-full" :class="badgeDotClass"></span>
        <span>{{ badgeText }}</span>
      </div>
    </header>

    <!-- Main Content Container -->
    <main class="w-full max-w-lg my-auto py-6 relative z-10">
      
      <!-- LOADING STATE -->
      <div v-if="isLoading" class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-8 text-center shadow-soft-sm space-y-4">
        <div class="w-14 h-14 rounded-2xl bg-secondary-fixed/60 text-secondary flex items-center justify-center mx-auto animate-spin">
          <span class="material-symbols-outlined text-[28px]">sync</span>
        </div>
        <div>
          <h2 class="text-base font-bold text-primary">Memuat Data Foto...</h2>
          <p class="text-xs text-on-surface-variant mt-1">Menghubungkan ke cloud storage Angkasa Photobooth</p>
        </div>
      </div>

      <!-- EXPIRED STATE -->
      <div v-else-if="isExpired" class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-8 text-center shadow-soft-sm">
        <div class="w-16 h-16 rounded-2xl bg-rose-50 border border-rose-200 text-rose-500 flex items-center justify-center mx-auto mb-4">
          <span class="material-symbols-outlined text-[32px]">link_off</span>
        </div>
        <h1 class="text-xl font-bold text-primary mb-2">Tautan Telah Kedaluwarsa</h1>
        <p class="text-xs text-on-surface-variant leading-relaxed mb-6">
          Sesuai kebijakan privasi Angkasa Photobooth, foto sesi disimpan selama maksimal 24 jam demi keamanan dan privasi kamu. Tautan ini sudah tidak dapat diakses lagi.
        </p>

        <div class="bg-surface-container-low rounded-2xl p-4 text-xs text-on-surface-variant mb-6 space-y-2 text-left border border-surface-container-high/60">
          <div class="flex justify-between items-center">
            <span class="font-medium">Kode Sesi</span>
            <span class="font-mono font-bold text-primary">{{ token || '-' }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="font-medium">Waktu Kedaluwarsa</span>
            <span class="text-primary font-medium">{{ expiredAt || '24 jam setelah sesi selesai' }}</span>
          </div>
        </div>

        <div class="space-y-2">
          <button 
            @click="testActiveMode" 
            class="w-full py-3 rounded-2xl bg-surface-container-low hover:bg-surface-container text-primary text-xs font-semibold border border-surface-container-high transition-all"
          >
            Simulasi Tautan Aktif (Demo)
          </button>
          <a :href="boothUrl" class="block text-center py-2 text-xs font-semibold text-secondary hover:underline transition-colors">
            Kembali ke Beranda Booth
          </a>
        </div>
      </div>

      <!-- ACTIVE STATE -->
      <div v-else class="space-y-6">
        
        <!-- Expire Warning Banner -->
        <div class="bg-amber-50 border border-amber-200/80 rounded-2xl px-4 py-3 flex items-center justify-between text-xs shadow-soft-sm">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-amber-600 text-[18px]">timer</span>
            <span class="text-amber-900">Foto akan dihapus otomatis dalam <strong class="text-amber-950 font-bold">{{ timeRemaining }}</strong></span>
          </div>
          <button @click="isExpired = true" class="text-[10px] text-amber-700/80 hover:text-amber-900 underline font-medium">
            Tes Kedaluwarsa
          </button>
        </div>

        <!-- STATE JIKA FOTO ADA -->
        <template v-if="sessionPhotos.length > 0">
          <!-- Photostrip Display Card -->
          <div class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-6 shadow-soft-sm flex flex-col items-center">
            <div class="flex items-center justify-between w-full mb-5">
              <div>
                <h2 class="text-base font-bold text-primary">Photostrip Digital</h2>
                <p class="text-[11px] text-on-surface-variant font-medium">Resolusi Tinggi (Original Print Quality)</p>
              </div>
              <span class="text-[11px] font-mono font-bold text-secondary bg-secondary-fixed/50 px-3 py-1 rounded-full border border-secondary-fixed">
                #{{ token }}
              </span>
            </div>

            <!-- Photostrip Visual -->
            <div 
              class="w-48 p-3 pb-6 rounded-2xl shadow-xl relative mb-6 transition-transform hover:scale-[1.02] duration-300 border border-surface-container-high/80"
              style="background: #ffffff; box-shadow: 0 14px 40px rgba(21, 16, 47, 0.08);"
            >
              <div class="space-y-2">
                <div 
                  v-for="(img, idx) in sessionPhotos" 
                  :key="idx" 
                  class="w-full aspect-[4/3] rounded-lg overflow-hidden bg-surface-container relative border border-surface-container-high/50"
                >
                  <img :src="img" :alt="'Pose ' + (idx + 1)" class="w-full h-full object-cover" />
                  <span class="absolute top-1 left-1.5 text-[8px] bg-primary/70 text-white px-1.5 py-0.5 rounded font-mono font-semibold">0{{ idx + 1 }}</span>
                </div>
              </div>

              <!-- Strip Footer Branding -->
              <div class="mt-4 text-center">
                <p class="text-[10px] font-bold text-primary tracking-wider">ANGKASA PHOTOBOOTH</p>
                <p class="text-[8px] text-on-surface-variant font-mono mt-0.5">{{ formattedDate }} • BOOTH #01</p>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="w-full space-y-2.5">
              <button 
                @click="downloadFullStrip"
                class="w-full py-3.5 rounded-2xl font-bold text-xs text-white flex items-center justify-center gap-2 shadow-soft-sm hover:opacity-95 transition-all active:scale-[0.98]"
                style="background: linear-gradient(135deg, #15102f, #5854a6)"
              >
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>Unduh Photostrip Lengkap (Ultra HD)</span>
              </button>

              <button 
                @click="copyShareLink"
                class="w-full py-3 rounded-2xl bg-surface-container-low hover:bg-surface-container text-primary text-xs font-bold flex items-center justify-center gap-2 border border-surface-container-high transition-all active:scale-[0.98]"
              >
                <span class="material-symbols-outlined text-[18px] text-secondary">{{ copied ? 'check_circle' : 'share' }}</span>
                <span>{{ copied ? 'Tautan Berhasil Disalin!' : 'Bagikan Tautan Unduhan' }}</span>
              </button>
            </div>
          </div>

          <!-- Individual Poses Grid -->
          <div class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-5 shadow-soft-sm">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-xs font-bold text-primary uppercase tracking-wider">Foto Asli Per Pose ({{ sessionPhotos.length }})</h3>
              <span class="text-[10px] text-on-surface-variant font-medium bg-surface-container px-2 py-0.5 rounded-md">Tanpa Frame</span>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div 
                v-for="(photo, index) in sessionPhotos" 
                :key="index"
                class="group relative rounded-xl overflow-hidden aspect-[4/3] bg-surface-container border border-surface-container-high shadow-sm"
              >
                <img :src="photo" class="w-full h-full object-cover transition-transform group-hover:scale-105 duration-300" />
                <button 
                  @click="downloadSinglePhoto(photo, index)"
                  class="absolute inset-0 bg-primary/75 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center gap-1 transition-opacity text-white"
                  title="Unduh Pose Ini"
                >
                  <span class="material-symbols-outlined text-[20px]">download</span>
                  <span class="text-[9px] font-bold">Pose {{ index + 1 }}</span>
                </button>
              </div>
            </div>
          </div>
        </template>

        <!-- STATE JIKA BELUM ADA FOTO (EMPTY STATE YANG BERSIH & ON-BRAND) -->
        <div v-else class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-8 text-center shadow-soft-sm space-y-5">
          <div class="w-16 h-16 rounded-2xl bg-secondary-fixed/50 border border-secondary-fixed text-secondary flex items-center justify-center mx-auto">
            <span class="material-symbols-outlined text-[32px]">photo_camera</span>
          </div>

          <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed/40 text-secondary text-[11px] font-bold mb-2">
              <span class="material-symbols-outlined text-[14px]">info</span>
              <span>Sesi #{{ token || 'Menunggu' }}</span>
            </div>
            <h2 class="text-lg font-bold text-primary">Foto Belum Tersedia</h2>
            <p class="text-xs text-on-surface-variant leading-relaxed mt-2 max-w-sm mx-auto">
              Foto akan otomatis muncul di sini begitu sesi foto dan upload dari booth selesai. Jika kamu baru saja selesai berfoto, silakan klik tombol muat ulang di bawah.
            </p>
          </div>

          <div class="pt-2 space-y-2.5 max-w-xs mx-auto">
            <button 
              @click="loadShareData"
              class="w-full py-3 rounded-2xl bg-primary text-white text-xs font-bold flex items-center justify-center gap-2 shadow-soft-sm hover:opacity-95 transition-all active:scale-[0.98]"
            >
              <span class="material-symbols-outlined text-[18px]">refresh</span>
              <span>Muat Ulang Status Foto</span>
            </button>

            <button 
              @click="useMockPhotos"
              class="w-full py-2.5 rounded-2xl bg-surface-container-low hover:bg-surface-container text-on-surface-variant text-xs font-medium border border-surface-container-high transition-all"
            >
              Tampilkan Contoh Foto (Pratinjau)
            </button>
          </div>
        </div>

      </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-lg text-center py-4 text-[11px] text-on-surface-variant/70 relative z-10 border-t border-surface-container-high/60">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { showToast } from '@/composables/usePhotobooth'
import { clientApi } from '@/api/clientApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'

const route = useRoute()
const token = computed(() => route.params.token || '')
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const isLoading = ref(true)
const isExpired = ref(false)
const timeRemaining = ref('23 Jam 59 Menit')
const expiredAt = ref('')
const copied = ref(false)

const formattedDate = computed(() => {
  const d = new Date()
  const months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES']
  return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`
})

const badgeClass = computed(() => {
  if (isLoading.value) return 'bg-surface-container text-on-surface-variant border-surface-container-high'
  if (isExpired.value) return 'bg-rose-50 border-rose-200 text-rose-700'
  return 'bg-emerald-50 border-emerald-200 text-emerald-700'
})

const badgeDotClass = computed(() => {
  if (isLoading.value) return 'bg-on-surface-variant/40'
  if (isExpired.value) return 'bg-rose-500'
  return 'bg-emerald-500 animate-pulse'
})

const badgeText = computed(() => {
  if (isLoading.value) return 'Memeriksa...'
  if (isExpired.value) return 'Tautan Kedaluwarsa'
  return `Aktif • ${timeRemaining.value}`
})

const sessionPhotos = ref([])

function formatRemaining(expiresAt) {
  const diff = new Date(expiresAt).getTime() - Date.now()
  if (!Number.isFinite(diff)) return '23 Jam 59 Menit'
  if (diff <= 0) return '0 Menit'
  const hours = Math.floor(diff / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  if (hours > 0) {
    return `${hours} Jam ${minutes} Menit`
  }
  return `${minutes} Menit`
}

async function loadShareData() {
  isLoading.value = true
  if (!token.value) {
    isLoading.value = false
    return
  }

  try {
    const response = await clientApi.shareData(token.value)
    const detail = response?.data || null
    const raw = detail?.photos
    
    sessionPhotos.value = Array.isArray(raw)
      ? raw.map(item => typeof item === 'string' ? item : (item?.raw_photo_url || item?.url || item?.thumbnail_url || '')).filter(Boolean)
      : []

    const expiresAt = detail?.share_link_expires_at
    expiredAt.value = expiresAt ? new Date(expiresAt).toLocaleString('id-ID') : ''
    timeRemaining.value = expiresAt ? formatRemaining(expiresAt) : '23 Jam 59 Menit'
    isExpired.value = expiresAt ? new Date(expiresAt).getTime() <= Date.now() : false
  } catch (e) {
    console.warn('Could not fetch share data from API:', e)
    // Jangan crash, pertahankan state kosong agar user dapat muat ulang atau melihat status
  } finally {
    isLoading.value = false
  }
}

function useMockPhotos() {
  sessionPhotos.value = [
    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=800&q=80'
  ]
  showToast('Memuat contoh foto photostrip!')
}

function testActiveMode() {
  isExpired.value = false
  timeRemaining.value = '23 Jam 45 Menit'
  useMockPhotos()
}

onMounted(async () => {
  await loadShareData()
})

function downloadFullStrip() {
  if (!sessionPhotos.value.length) return
  const link = document.createElement('a')
  link.href = sessionPhotos.value[0]
  link.download = `angkasa-strip-${token.value || 'download'}.jpg`
  link.click()
  showToast('Mengunduh Photostrip Ultra HD...')
}

function downloadSinglePhoto(url, index) {
  const link = document.createElement('a')
  link.href = url
  link.download = `angkasa-pose-${index + 1}-${token.value || 'download'}.jpg`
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
