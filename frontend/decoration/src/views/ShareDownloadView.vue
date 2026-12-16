<template>
  <div class="min-h-dvh bg-surface text-on-surface flex flex-col items-center justify-between p-4 sm:p-6 md:p-8 relative overflow-hidden font-sans selection:bg-secondary-fixed selection:text-primary">
    <!-- Ambient glowing backdrop blobs -->

    <!-- Top Header -->
    <header class="w-full max-w-lg flex items-center justify-between py-2 relative z-10">
      <a :href="boothUrl" class="flex items-center gap-2.5 group">
        <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0">
          <AngkasaLogo :size="20" />
        </span>
        <div class="flex flex-col">
          <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Angkasa</span>
          <span class="font-xs text-xs text-secondary leading-tight">Photobooth Cloud</span>
        </div>
      </a>

      <!-- Expire status badge -->
      <div 
        class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full font-xs text-xs font-medium whitespace-nowrap"
        :class="badgeClass"
      >
        <span class="w-2 h-2 rounded-full" :class="badgeDotClass" aria-hidden="true"></span>
        <span>{{ badgeText }}</span>
      </div>
    </header>

    <!-- Main Content Container -->
    <main class="w-full max-w-lg my-auto py-6 relative z-10 space-y-6">
      
      <!-- EXPIRED STATE -->
      <div v-if="isExpired" class="bg-surface-container-lowest border border-rule rounded-md p-lg text-center shadow-[0_8px_30px_rgba(21,16,47,0.08)]">
        <div class="w-14 h-14 rounded-full bg-error-container text-on-error-container flex items-center justify-center mx-auto mb-4">
          <span class="material-symbols-outlined text-[32px]" aria-hidden="true">link_off</span>
        </div>
        <h1 class="font-xl text-xl text-on-surface font-semibold mb-2">Tautan Telah Kedaluwarsa</h1>
        <p class="font-xs text-xs text-on-surface-variant leading-relaxed mb-6">
          Sesuai kebijakan privasi Angkasa Photobooth, foto sesi disimpan selama maksimal 24 jam demi keamanan dan privasi kamu. Tautan ini sudah tidak dapat diakses lagi.
        </p>

        <div class="bg-surface border border-rule rounded-md p-sm text-xs text-on-surface-variant mb-6 space-y-2 text-left">
          <div class="flex justify-between items-center">
            <span class="font-medium">Kode Sesi</span>
            <span class="font-semibold text-on-surface tabular-nums">{{ token || 'ANGKASA-SESSION' }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="font-medium">Waktu Kedaluwarsa</span>
            <span class="text-on-surface font-medium">{{ expiredAt || '24 jam setelah sesi selesai' }}</span>
          </div>
        </div>

        <div class="space-y-2">
          <button 
            @click="testActiveMode" 
            class="w-full inline-flex items-center justify-center gap-2xs min-h-11 px-md rounded-full bg-primary-container text-on-primary-container font-xs text-xs font-semibold hover:bg-primary transition-colors"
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
        <div class="bg-warning-container border border-warning-container/80 rounded-md px-sm py-2.5 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-warning text-[18px]" aria-hidden="true">timer</span>
            <span v-if="isInProgress" class="text-on-warning-container">Sesi masih berlangsung. Foto di bawah pratinjau sementara.</span>
            <span v-else class="text-on-warning-container">Foto akan disimpan aman selama <strong class="font-bold">{{ timeRemaining }}</strong></span>
          </div>
          <span class="text-[11px] bg-warning text-on-warning font-bold px-2 py-0.5 rounded-full">{{ isInProgress ? 'Proses' : 'Cloud 24 Jam' }}</span>
        </div>

        <!-- Photostrip Display Card -->
        <div class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_8px_30px_rgba(21,16,47,0.08)] flex flex-col items-center">
          <div class="flex items-center justify-between w-full mb-5">
            <div>
              <div class="flex items-center gap-2">
                <h2 class="font-sm text-sm text-on-surface font-semibold">Photostrip Digital</h2>
                <span class="px-sm py-2xs rounded-full bg-success-container text-on-success-container font-xs text-xs font-semibold">{{ isInProgress ? 'Sedang Berlangsung' : 'Siap Unduh' }}</span>
              </div>
              <p class="font-xs text-xs text-on-surface-variant mt-0.5">Format Cetak 4R & Photostrip Ultra HD</p>
            </div>
            <span class="px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed font-xs text-xs font-semibold">
              #{{ token || 'ANGKASA-88X' }}
            </span>
          </div>

          <!-- Pilihan Format Tampilan (Twin 4R vs Single Strip) -->
          <div class="w-full flex rounded-2xl bg-surface border border-rule p-1 mb-5 text-xs font-bold">
            <button 
              @click="activeViewMode = 'twin4r'" 
              class="flex-1 py-2 rounded-xl transition-colors flex items-center justify-center gap-1.5"
              :class="activeViewMode === 'twin4r' ? 'bg-surface-container-lowest text-on-surface' : 'text-on-surface-variant hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">view_column</span>
              <span>Layout 4R (2 Strip Kembar)</span>
            </button>
            <button 
              @click="activeViewMode = 'single'" 
              class="flex-1 py-2 rounded-xl transition-colors flex items-center justify-center gap-1.5"
              :class="activeViewMode === 'single' ? 'bg-surface-container-lowest text-on-surface' : 'text-on-surface-variant hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">crop_portrait</span>
              <span>Single Strip</span>
            </button>
          </div>

          <!-- VISUAL PREVIEW: 4R DUA STRIP KEMBAR (2 STRIP IDENTIK BERDAMPINGAN) -->
          <div v-if="activeViewMode === 'twin4r'" class="relative mb-6 overflow-x-auto">
            <div 
              class="p-md rounded-md border border-rule bg-surface-container-lowest flex gap-3 min-w-max"
              style="box-shadow: 0 16px 45px rgba(21, 16, 47, 0.09);"
            >
              <!-- Strip Kiri -->
              <div class="w-36 sm:w-40 p-2.5 pb-4 rounded-sm bg-surface-container-lowest border border-rule flex flex-col items-center">
                <div class="w-full space-y-2">
                  <div 
                    v-for="(img, idx) in sessionPhotos" 
                    :key="'left-' + idx" 
                    class="w-full rounded-xs overflow-hidden bg-surface-container relative border border-rule"
                    :style="{ aspectRatio: slotAspect }"
                  >
                    <img :src="img" :alt="photoAlt(img, idx + 1)" class="w-full h-full object-cover" />
                    <span class="absolute top-1 left-1.5 text-[7px] bg-primary/75 text-on-primary px-1 rounded font-bold">0{{ idx + 1 }}</span>
                  </div>
                </div>
                <!-- Strip Footer -->
                <div class="mt-3 text-center">
                  <p class="font-xs text-[10px] font-bold text-on-surface">ANGKASA PHOTOBOOTH</p>
                  <p class="text-[7px] text-on-surface-variant mt-0.5">{{ formattedDate }}, STRIP A</p>
                </div>
              </div>

              <!-- Garis Potong Tengah 4R (Cut Guide) -->
              <div class="flex flex-col items-center justify-center px-0.5">
                <div class="h-full border-r-2 border-dashed border-secondary/30 relative">
                  <span class="material-symbols-outlined absolute top-1/2 -left-2 -translate-y-1/2 text-[14px] text-secondary/60 bg-surface-container-lowest p-0.5 rounded-full">content_cut</span>
                </div>
              </div>

              <!-- Strip Kanan (Identik / Kembar) -->
              <div class="w-36 sm:w-40 p-2.5 pb-4 rounded-sm bg-surface-container-lowest border border-rule flex flex-col items-center">
                <div class="w-full space-y-2">
                  <div 
                    v-for="(img, idx) in sessionPhotos" 
                    :key="'right-' + idx" 
                    class="w-full rounded-xs overflow-hidden bg-surface-container relative border border-rule"
                    :style="{ aspectRatio: slotAspect }"
                  >
                    <img :src="img" :alt="photoAlt(img, idx + 1)" class="w-full h-full object-cover" />
                    <span class="absolute top-1 left-1.5 text-[7px] bg-primary/75 text-on-primary px-1 rounded font-bold">0{{ idx + 1 }}</span>
                  </div>
                </div>
                <!-- Strip Footer -->
                <div class="mt-3 text-center">
                  <p class="font-xs text-[10px] font-bold text-on-surface">ANGKASA PHOTOBOOTH</p>
                  <p class="text-[7px] text-on-surface-variant mt-0.5">{{ formattedDate }}, STRIP B</p>
                </div>
              </div>
            </div>
            <p class="text-center font-xs text-xs text-on-surface-variant mt-2">
              Format Kertas Cetak 4R (4x6"), 2 Strip Identik Siap Potong
            </p>
          </div>

          <!-- VISUAL PREVIEW: SINGLE STRIP -->
          <div v-else class="relative mb-6">
            <div 
              class="w-48 p-3.5 pb-6 rounded-md relative transition-transform hover:scale-[1.02] duration-300 border border-rule bg-surface-container-lowest shadow-[0_16px_45px_rgba(21,16,47,0.09)]"
              style="box-shadow: 0 16px 45px rgba(21, 16, 47, 0.09);"
            >
              <div class="space-y-2.5">
                <div 
                  v-for="(img, idx) in sessionPhotos" 
                  :key="'single-' + idx" 
                  class="w-full rounded-xs overflow-hidden bg-surface-container relative border border-rule"
                  :style="{ aspectRatio: slotAspect }"
                >
                  <img :src="img" :alt="photoAlt(img, idx + 1)" class="w-full h-full object-cover" />
                  <span class="absolute top-1 left-1.5 text-[8px] bg-primary/75 text-on-primary px-1.5 py-0.5 rounded font-bold">0{{ idx + 1 }}</span>
                </div>
              </div>

              <!-- Strip Footer Branding -->
              <div class="mt-4 text-center">
                <p class="font-xs text-xs font-bold text-on-surface">ANGKASA PHOTOBOOTH</p>
                <p class="text-[9px] text-on-surface-variant mt-0.5">{{ formattedDate }}, BOOTH #01</p>
              </div>
            </div>
            <p class="text-center font-xs text-xs text-on-surface-variant mt-2">
              Pratinjau 1 Strip Photostrip Digital
            </p>
          </div>

          <!-- Action Buttons -->
          <div class="w-full space-y-2.5">
            <button 
              @click="downloadFullStrip"
              class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg rounded-full bg-primary-container text-on-primary-container font-sm text-sm font-semibold shadow-[0_4px_16px_rgba(42,37,69,0.08)] hover:bg-primary transition-colors active:scale-[0.98]"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
              <span>Unduh Hasil Photostrip Lengkap (Ultra HD)</span>
            </button>

            <button 
              @click="copyShareLink"
              class="w-full inline-flex items-center justify-center gap-xs min-h-11 px-md rounded-full bg-surface-container-lowest border border-rule text-on-surface font-xs text-xs font-semibold hover:bg-paper-2 transition-colors active:scale-[0.98]"
            >
              <span class="material-symbols-outlined text-[18px] text-secondary" aria-hidden="true">{{ copied ? 'check_circle' : 'share' }}</span>
              <span>{{ copied ? 'Tautan Berhasil Disalin!' : 'Bagikan Tautan Unduhan' }}</span>
            </button>
          </div>
        </div>

        <!-- Individual Poses Grid -->
        <div class="bg-surface-container-lowest border border-rule rounded-md p-md shadow-[0_4px_16px_rgba(42,37,69,0.04)]">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="font-xs text-xs font-bold text-on-surface">Foto Asli Per Pose ({{ sessionPhotos.length }})</h3>
              <p class="font-xs text-xs text-on-surface-variant mt-0.5">Ketuk foto untuk mengunduh pose original</p>
            </div>
            <span class="px-sm py-2xs rounded-full bg-surface border border-rule font-xs text-xs text-on-surface-variant">Tanpa Frame</span>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div 
              v-for="(photo, index) in sessionPhotos" 
              :key="'pose-' + index"
              class="group relative rounded-xs overflow-hidden bg-surface-container border border-rule cursor-pointer"
              :style="{ aspectRatio: slotAspect }"
              @click="downloadSinglePhoto(photo, index)"
            >
              <img :src="photo" :alt="photoAlt(photo, index + 1)" width="600" height="400" loading="lazy" decoding="async" class="w-full h-full object-cover transition-transform duration-300" />
              
              <!-- Badge nomor pose -->
              <div class="absolute top-1.5 left-1.5 bg-black/60 text-on-primary text-[8px] font-bold px-1.5 py-0.5 rounded">
                Pose {{ index + 1 }}
              </div>

              <!-- Hover / Tap Download overlay -->
              <div class="absolute inset-0 bg-primary/70 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center gap-1 transition-opacity text-on-primary">
                <span class="material-symbols-outlined text-[20px]">download</span>
                <span class="text-[11px] font-bold">Unduh Pose</span>
              </div>
            </div>
          </div>
        </div>

      </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-lg text-center py-4 font-xs text-xs text-on-surface-variant relative z-10 border-t border-rule">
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
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'

const route = useRoute()
const token = computed(() => route.params.token || '')
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const activeViewMode = ref('twin4r') // 'twin4r' | 'single'
const isLoading = ref(false)
const isInProgress = ref(false)
const isExpired = ref(false)
const timeRemaining = ref('23 Jam 58 Menit')
const expiredAt = ref('')
const copied = ref(false)
const shareGeometry = ref(null)

const slotAspect = computed(() => photoSlotAspect(sessionPhotos.value.length || 4, shareGeometry.value))

const SAMPLE_PHOTO = 'data:image/svg+xml;utf8,' + encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">' +
  '<rect width="600" height="400" fill="#efecf7"/>' +
  '<rect x="8" y="8" width="584" height="384" rx="16" fill="none" stroke="#d8d3e6" stroke-width="4"/>' +
  '<text x="300" y="205" fill="#15102f" font-family="sans-serif" font-size="44" font-weight="700" text-anchor="middle">Contoh Foto</text>' +
  '</svg>'
)
const DEFAULT_SAMPLE_PHOTOS = [SAMPLE_PHOTO, SAMPLE_PHOTO, SAMPLE_PHOTO]

// Alt menyebut "contoh" hanya untuk placeholder lokal, bukan foto sesi asli.
function photoAlt(photo, number) {
  return photo === SAMPLE_PHOTO ? `Contoh Foto Pose ${number}` : `Foto Pose ${number}`
}

// Mulai kosong: foto asli diisi dari API. Foto contoh hanya dipakai mode demo.
const sessionPhotos = ref([])

const formattedDate = computed(() => {
  const d = new Date()
  const months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES']
  return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`
})

const badgeClass = computed(() => {
  if (isExpired.value) return 'bg-error-container border-error-container text-on-error-container'
  return 'bg-success-container border-success-container text-success'
})

const badgeDotClass = computed(() => {
  if (isExpired.value) return 'bg-error'
  return 'bg-success '
})

const badgeText = computed(() => {
  if (isExpired.value) return 'Tautan Kedaluwarsa'
  if (isInProgress.value) return 'Sedang Berlangsung'
  return `Aktif, ${timeRemaining.value}`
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
    isInProgress.value = detail?.status === 'in_progress'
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
      ctx.fillText(`${formattedDate.value}, ${label}`, left + stripWidth / 2, footerY + 18)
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
