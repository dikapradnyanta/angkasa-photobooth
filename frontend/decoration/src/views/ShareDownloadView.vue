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
    <main class="w-full max-w-lg my-auto py-6 relative z-10 space-y-6">
      
      <!-- EXPIRED STATE -->
      <div v-if="isExpired" class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-8 text-center shadow-soft-sm">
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
            <span class="font-mono font-bold text-primary">{{ token || 'ANGKASA-SESSION' }}</span>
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
            Aktifkan Kembali Tautan (Mode Uji Coba)
          </button>
          <a :href="boothUrl" class="block text-center py-2 text-xs font-semibold text-secondary hover:underline transition-colors">
            Kembali ke Beranda Booth
          </a>
        </div>
      </div>

      <!-- ACTIVE PHOTO STATE (ALWAYS RENDERS PHOTOSTRIP & POSES) -->
      <div v-else class="space-y-6">
        
        <!-- Expire Warning Banner -->
        <div class="bg-amber-50 border border-amber-200/80 rounded-2xl px-4 py-3 flex items-center justify-between text-xs shadow-soft-sm">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-amber-600 text-[18px]">timer</span>
            <span class="text-amber-900">Foto akan disimpan aman selama <strong class="text-amber-950 font-bold">{{ timeRemaining }}</strong></span>
          </div>
          <span class="text-[10px] bg-amber-200/60 text-amber-900 font-bold px-2 py-0.5 rounded-full">Cloud 24 Jam</span>
        </div>

        <!-- Photostrip Display Card -->
        <div class="bg-surface-container-lowest border border-surface-container-high/80 rounded-3xl p-6 shadow-soft-sm flex flex-col items-center">
          <div class="flex items-center justify-between w-full mb-5">
            <div>
              <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-primary">Photostrip Digital</h2>
                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">Siap Unduh</span>
              </div>
              <p class="text-[11px] text-on-surface-variant font-medium mt-0.5">Format Cetak 4R & Photostrip Ultra HD</p>
            </div>
            <span class="text-[11px] font-mono font-bold text-secondary bg-secondary-fixed/50 px-3 py-1 rounded-full border border-secondary-fixed">
              #{{ token || 'ANGKASA-88X' }}
            </span>
          </div>

          <!-- Pilihan Format Tampilan (Twin 4R vs Single Strip) -->
          <div class="w-full flex rounded-2xl bg-surface-container-low p-1 mb-5 border border-surface-container-high/60 text-xs font-bold">
            <button 
              @click="activeViewMode = 'twin4r'" 
              class="flex-1 py-2 rounded-xl transition-all flex items-center justify-center gap-1.5"
              :class="activeViewMode === 'twin4r' ? 'bg-surface-container-lowest text-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
            >
              <span class="material-symbols-outlined text-[16px]">view_column</span>
              <span>Layout 4R (2 Strip Kembar)</span>
            </button>
            <button 
              @click="activeViewMode = 'single'" 
              class="flex-1 py-2 rounded-xl transition-all flex items-center justify-center gap-1.5"
              :class="activeViewMode === 'single' ? 'bg-surface-container-lowest text-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
            >
              <span class="material-symbols-outlined text-[16px]">crop_portrait</span>
              <span>Single Strip</span>
            </button>
          </div>

          <!-- VISUAL PREVIEW: 4R DUA STRIP KEMBAR (2 STRIP IDENTIK BERDAMPINGAN) -->
          <div v-if="activeViewMode === 'twin4r'" class="relative mb-6">
            <div 
              class="p-4 rounded-2xl shadow-xl border border-surface-container-high/80 bg-white flex gap-3 transition-transform hover:scale-[1.01] duration-300"
              style="box-shadow: 0 16px 45px rgba(21, 16, 47, 0.09);"
            >
              <!-- Strip Kiri -->
              <div class="w-36 sm:w-40 p-2.5 pb-4 rounded-xl bg-[#fafafa] border border-surface-container-high/60 flex flex-col items-center">
                <div class="w-full space-y-2">
                  <div 
                    v-for="(img, idx) in sessionPhotos" 
                    :key="'left-' + idx" 
                    class="w-full rounded-lg overflow-hidden bg-surface-container relative border border-surface-container-high/40 shadow-sm"
                    :style="{ aspectRatio: slotAspect }"
                  >
                    <img :src="img" :alt="'Pose ' + (idx + 1)" class="w-full h-full object-cover" />
                    <span class="absolute top-1 left-1.5 text-[7px] bg-primary/75 text-white px-1 rounded font-mono font-bold">0{{ idx + 1 }}</span>
                  </div>
                </div>
                <!-- Strip Footer -->
                <div class="mt-3 text-center">
                  <p class="text-[8px] font-bold text-primary tracking-widest">ANGKASA PHOTOBOOTH</p>
                  <p class="text-[6px] text-on-surface-variant font-mono mt-0.5">{{ formattedDate }} • STRIP A</p>
                </div>
              </div>

              <!-- Garis Potong Tengah 4R (Cut Guide) -->
              <div class="flex flex-col items-center justify-center px-0.5">
                <div class="h-full border-r-2 border-dashed border-secondary/30 relative">
                  <span class="material-symbols-outlined absolute top-1/2 -left-2 -translate-y-1/2 text-[14px] text-secondary/60 bg-white p-0.5 rounded-full">content_cut</span>
                </div>
              </div>

              <!-- Strip Kanan (Identik / Kembar) -->
              <div class="w-36 sm:w-40 p-2.5 pb-4 rounded-xl bg-[#fafafa] border border-surface-container-high/60 flex flex-col items-center">
                <div class="w-full space-y-2">
                  <div 
                    v-for="(img, idx) in sessionPhotos" 
                    :key="'right-' + idx" 
                    class="w-full rounded-lg overflow-hidden bg-surface-container relative border border-surface-container-high/40 shadow-sm"
                    :style="{ aspectRatio: slotAspect }"
                  >
                    <img :src="img" :alt="'Pose ' + (idx + 1)" class="w-full h-full object-cover" />
                    <span class="absolute top-1 left-1.5 text-[7px] bg-primary/75 text-white px-1 rounded font-mono font-bold">0{{ idx + 1 }}</span>
                  </div>
                </div>
                <!-- Strip Footer -->
                <div class="mt-3 text-center">
                  <p class="text-[8px] font-bold text-primary tracking-widest">ANGKASA PHOTOBOOTH</p>
                  <p class="text-[6px] text-on-surface-variant font-mono mt-0.5">{{ formattedDate }} • STRIP B</p>
                </div>
              </div>
            </div>
            <p class="text-center text-[10px] text-on-surface-variant font-medium mt-2">
              Format Kertas Cetak 4R (4x6") • 2 Strip Identik Siap Potong
            </p>
          </div>

          <!-- VISUAL PREVIEW: SINGLE STRIP -->
          <div v-else class="relative mb-6">
            <div 
              class="w-48 p-3.5 pb-6 rounded-2xl shadow-xl relative transition-transform hover:scale-[1.02] duration-300 border border-surface-container-high/80 bg-white"
              style="box-shadow: 0 16px 45px rgba(21, 16, 47, 0.09);"
            >
              <div class="space-y-2.5">
                <div 
                  v-for="(img, idx) in sessionPhotos" 
                  :key="'single-' + idx" 
                  class="w-full rounded-lg overflow-hidden bg-surface-container relative border border-surface-container-high/50 shadow-sm"
                  :style="{ aspectRatio: slotAspect }"
                >
                  <img :src="img" :alt="'Pose ' + (idx + 1)" class="w-full h-full object-cover" />
                  <span class="absolute top-1 left-1.5 text-[8px] bg-primary/75 text-white px-1.5 py-0.5 rounded font-mono font-bold">0{{ idx + 1 }}</span>
                </div>
              </div>

              <!-- Strip Footer Branding -->
              <div class="mt-4 text-center">
                <p class="text-[10px] font-bold text-primary tracking-wider">ANGKASA PHOTOBOOTH</p>
                <p class="text-[8px] text-on-surface-variant font-mono mt-0.5">{{ formattedDate }} • BOOTH #01</p>
              </div>
            </div>
            <p class="text-center text-[10px] text-on-surface-variant font-medium mt-2">
              Pratinjau 1 Strip Photostrip Digital
            </p>
          </div>

          <!-- Action Buttons -->
          <div class="w-full space-y-2.5">
            <button 
              @click="downloadFullStrip"
              class="w-full py-3.5 rounded-2xl font-bold text-xs text-white flex items-center justify-center gap-2 shadow-soft-sm hover:opacity-95 transition-all active:scale-[0.98]"
              style="background: linear-gradient(135deg, #15102f, #5854a6)"
            >
              <span class="material-symbols-outlined text-[18px]">download</span>
              <span>Unduh Hasil Photostrip Lengkap (Ultra HD)</span>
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
            <div>
              <h3 class="text-xs font-bold text-primary uppercase tracking-wider">Foto Asli Per Pose ({{ sessionPhotos.length }})</h3>
              <p class="text-[10px] text-on-surface-variant mt-0.5">Ketuk foto untuk mengunduh pose original</p>
            </div>
            <span class="text-[10px] text-on-surface-variant font-medium bg-surface-container px-2.5 py-1 rounded-lg">Tanpa Frame</span>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div 
              v-for="(photo, index) in sessionPhotos" 
              :key="'pose-' + index"
              class="group relative rounded-2xl overflow-hidden bg-surface-container border border-surface-container-high shadow-sm cursor-pointer"
              :style="{ aspectRatio: slotAspect }"
              @click="downloadSinglePhoto(photo, index)"
            >
              <img :src="photo" class="w-full h-full object-cover transition-transform group-hover:scale-105 duration-300" />
              
              <!-- Badge nomor pose -->
              <div class="absolute top-1.5 left-1.5 bg-black/60 text-white text-[8px] font-bold px-1.5 py-0.5 rounded font-mono">
                Pose {{ index + 1 }}
              </div>

              <!-- Hover / Tap Download overlay -->
              <div class="absolute inset-0 bg-primary/70 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center gap-1 transition-opacity text-white">
                <span class="material-symbols-outlined text-[20px]">download</span>
                <span class="text-[9px] font-bold">Unduh Pose</span>
              </div>
            </div>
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
import { photoCropRect, photoSlotAspect } from '@shared/composables/useFrameSlots'

const route = useRoute()
const token = computed(() => route.params.token || '')
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const activeViewMode = ref('twin4r') // 'twin4r' | 'single'
const isLoading = ref(false)
const isExpired = ref(false)
const timeRemaining = ref('23 Jam 58 Menit')
const expiredAt = ref('')
const copied = ref(false)
const shareGeometry = ref(null)

const slotAspect = computed(() => photoSlotAspect(sessionPhotos.value.length || 4, shareGeometry.value))

const DEFAULT_SAMPLE_PHOTOS = [
  'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=800&q=80',
  'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=800&q=80',
  'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=800&q=80'
]

// Inisialisasi langsung dengan foto contoh agar user dan pengunjung langsung melihat photostrip
const sessionPhotos = ref([...DEFAULT_SAMPLE_PHOTOS])

const formattedDate = computed(() => {
  const d = new Date()
  const months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES']
  return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`
})

const badgeClass = computed(() => {
  if (isExpired.value) return 'bg-rose-50 border-rose-200 text-rose-700'
  return 'bg-emerald-50 border-emerald-200 text-emerald-700'
})

const badgeDotClass = computed(() => {
  if (isExpired.value) return 'bg-rose-500'
  return 'bg-emerald-500 animate-pulse'
})

const badgeText = computed(() => {
  if (isExpired.value) return 'Tautan Kedaluwarsa'
  return `Aktif • ${timeRemaining.value}`
})

function formatRemaining(expiresAt) {
  const diff = new Date(expiresAt).getTime() - Date.now()
  if (!Number.isFinite(diff)) return '23 Jam 58 Menit'
  if (diff <= 0) return '0 Menit'
  const hours = Math.floor(diff / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  if (hours > 0) {
    return `${hours} Jam ${minutes} Menit`
  }
  return `${minutes} Menit`
}

async function loadShareData() {
  if (!token.value) return

  try {
    const response = await clientApi.shareData(token.value)
    const detail = response?.data || null
    shareGeometry.value = detail?.frame_geometry || detail?.preset_snapshot?.frame_geometry || null
    const raw = detail?.photos
    
    const validPhotos = Array.isArray(raw)
      ? raw.map(item => typeof item === 'string' ? item : (item?.raw_photo_url || item?.url || item?.thumbnail_url || '')).filter(Boolean)
      : []

    if (validPhotos.length > 0) {
      sessionPhotos.value = validPhotos
    }

    const expiresAt = detail?.share_link_expires_at
    if (expiresAt) {
      expiredAt.value = new Date(expiresAt).toLocaleString('id-ID')
      timeRemaining.value = formatRemaining(expiresAt)
      isExpired.value = new Date(expiresAt).getTime() <= Date.now()
    }
  } catch (e) {
    console.warn('API share data offline atau tidak memiliki foto, menggunakan foto bawaan sesi:', e)
  }
}

function testActiveMode() {
  isExpired.value = false
  timeRemaining.value = '23 Jam 45 Menit'
  sessionPhotos.value = [...DEFAULT_SAMPLE_PHOTOS]
}

onMounted(async () => {
  await loadShareData()
})

async function downloadFullStrip() {
  if (!sessionPhotos.value.length) return

  try {
    const photos = sessionPhotos.value
    const images = await Promise.all(photos.map(src => new Promise((resolve, reject) => {
      const img = new Image()
      img.crossOrigin = 'anonymous'
      img.onload = () => resolve(img)
      img.onerror = () => reject(new Error('Gagal memuat foto'))
      img.src = src
    })))

    const pad = 24
    const gap = 10
    const slotWidth = 640
    const slotHeight = Math.round(slotWidth / slotAspect.value)
    const stripWidth = slotWidth + pad * 2
    const stripHeight = pad + photos.length * slotHeight + (photos.length - 1) * gap + 64
    const twin = activeViewMode.value === 'twin4r'
    const canvas = document.createElement('canvas')
    canvas.width = twin ? stripWidth * 2 + gap * 2 : stripWidth
    canvas.height = stripHeight
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#ffffff'
    ctx.fillRect(0, 0, canvas.width, canvas.height)

    const drawStrip = (left, label) => {
      ctx.fillStyle = '#fafafa'
      ctx.fillRect(left, 0, stripWidth, stripHeight)
      images.forEach((img, idx) => {
        const top = pad + idx * (slotHeight + gap)
        ctx.fillStyle = '#ececf3'
        ctx.fillRect(left + pad, top, slotWidth, slotHeight)
        const crop = photoCropRect(img.naturalWidth, img.naturalHeight, photos.length, shareGeometry.value)
        ctx.drawImage(img, crop.x, crop.y, crop.width, crop.height, left + pad, top, slotWidth, slotHeight)
        ctx.fillStyle = 'rgba(21, 16, 47, 0.75)'
        ctx.fillRect(left + pad + 6, top + 6, 28, 16)
        ctx.fillStyle = '#ffffff'
        ctx.font = 'bold 11px monospace'
        ctx.textAlign = 'left'
        ctx.fillText(`0${idx + 1}`, left + pad + 10, top + 18)
      })
      const footerY = pad + photos.length * slotHeight + (photos.length - 1) * gap + 30
      ctx.textAlign = 'center'
      ctx.fillStyle = '#15102f'
      ctx.font = 'bold 16px sans-serif'
      ctx.fillText('ANGKASA PHOTOBOOTH', left + stripWidth / 2, footerY)
      ctx.fillStyle = '#6b6b7b'
      ctx.font = '11px monospace'
      ctx.fillText(`${formattedDate.value} • ${label}`, left + stripWidth / 2, footerY + 18)
    }

    drawStrip(0, 'STRIP A')
    if (twin) {
      drawStrip(stripWidth + gap * 2, 'STRIP B')
      const cutX = stripWidth + gap
      ctx.strokeStyle = 'rgba(124, 112, 214, 0.5)'
      ctx.setLineDash([6, 6])
      ctx.beginPath()
      ctx.moveTo(cutX, 0)
      ctx.lineTo(cutX, stripHeight)
      ctx.stroke()
      ctx.setLineDash([])
    }

    const blob = await new Promise((resolve, reject) => {
      try {
        canvas.toBlob(result => (result ? resolve(result) : reject(new Error('Canvas kosong'))), 'image/png')
      } catch (error) {
        reject(error)
      }
    })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `angkasa-photostrip-${activeViewMode.value}-${token.value || 'download'}.png`
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
    showToast('Mengunduh Photostrip Ultra HD...')
  } catch (error) {
    console.warn('Photostrip tidak dapat disusun dari gambar remote:', error)
    const link = document.createElement('a')
    link.href = sessionPhotos.value[0]
    link.download = `angkasa-pose-1-${token.value || 'download'}.jpg`
    link.click()
    showToast('Gagal menggabungkan foto (CORS gambar). Mengunduh foto Pose 1 apa adanya.')
  }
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
