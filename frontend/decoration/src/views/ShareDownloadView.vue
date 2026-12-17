<template>
  <div class="min-h-dvh bg-surface text-on-surface flex flex-col items-center justify-between p-4 sm:p-6 md:p-8 relative overflow-hidden font-sans selection:bg-secondary-fixed selection:text-primary">
    <!-- Ambient glowing backdrop blobs -->

    <!-- Top Header -->
    <header class="w-full max-w-lg flex items-center justify-between py-2 relative z-10">
      <div class="flex items-center gap-2.5">
        <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0">
          <AngkasaLogo :size="20" />
        </span>
        <div class="flex flex-col">
          <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Angkasa</span>
          <span class="font-xs text-xs text-secondary leading-tight">Photobooth Cloud</span>
        </div>
      </div>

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
          <a
            :href="boothUrl"
            class="w-full inline-flex items-center justify-center gap-2xs min-h-11 px-md rounded-full bg-primary-container text-on-primary-container font-xs text-xs font-semibold hover:bg-primary transition-colors"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke Booth</span>
          </a>
          <button
            @click="testActiveMode"
            class="block w-full text-center py-2 text-[11px] font-medium text-on-surface-variant hover:underline transition-colors"
          >
            Mode Uji Coba
          </button>
        </div>
      </div>

      <!-- ACTIVE PHOTO STATE (ALWAYS RENDERS PHOTOSTRIP & POSES) -->
      <div v-else class="space-y-6">
        
        <!-- Expire Warning Banner -->
        <div class="bg-warning-container border border-warning-container/80 rounded-md px-sm py-2.5 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-warning text-[18px]" aria-hidden="true">timer</span>
            <span v-if="loadError" class="text-on-warning-container">{{ loadError }} Coba muat ulang halaman.</span>
            <span v-else-if="isInProgress" class="text-on-warning-container">Sesi masih berlangsung. Foto di bawah pratinjau sementara.</span>
            <span v-else class="text-on-warning-container">Foto akan disimpan aman selama <strong class="font-bold">{{ timeRemaining || '24 jam' }}</strong></span>
          </div>
          <span class="text-[11px] bg-warning text-on-warning font-bold px-2 py-0.5 rounded-full">{{ isInProgress ? 'Proses' : 'Cloud 24 Jam' }}</span>
        </div>

        <!-- Photostrip Display Card -->
        <div class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_8px_30px_rgba(21,16,47,0.08)] flex flex-col items-center">
          <div class="flex items-center justify-between gap-2 w-full mb-5">
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <h2 class="font-sm text-sm text-on-surface font-semibold">Photostrip Digital</h2>
                <span class="px-sm py-2xs rounded-full bg-success-container text-on-success-container font-xs text-xs font-semibold">{{ statusBadge }}</span>
              </div>
              <p class="font-xs text-xs text-on-surface-variant mt-0.5">Format Cetak 4R & Photostrip Ultra HD</p>
            </div>
            <span class="max-w-[45%] sm:max-w-none truncate px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed font-xs text-xs font-semibold">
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
              <span>Full</span>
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

          <!-- Pratinjau: bingkai (frame) terpilih + foto pada slotnya -->
          <div class="w-full mb-6">
            <div class="w-full max-w-[320px] mx-auto">
              <ShareFramePreview :photos="sessionPhotos" :geometry="shareGeometry" :mode="activeViewMode" :sheet="sheet" />
            </div>
            <p class="text-center font-xs text-xs text-on-surface-variant mt-2">
              {{ activeViewMode === 'twin4r'
                ? 'Lembar 4R (4x6"), 2 strip identik siap potong'
                : '1 strip photostrip digital' }}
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
            <span class="px-sm py-2xs rounded-full bg-surface border border-rule font-xs text-xs text-on-surface-variant">{{ hasFrame ? 'Bingkai Dipilih' : 'Tanpa Bingkai' }}</span>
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

            <p v-if="!sessionPhotos.length" class="col-span-3 text-center text-xs text-on-surface-variant py-md">
              {{ isLoading ? 'Memuat foto sesi…' : 'Belum ada foto pada sesi ini.' }}
            </p>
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
import { resolveFrameSheet } from '@shared/composables/useFrameSheet'
import { useShareFrameSheet } from '@/composables/useShareFrameSheet'
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'
import ShareFramePreview from '@/components/ShareFramePreview.vue'

const route = useRoute()
const token = computed(() => route.params.token || '')
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const activeViewMode = ref('twin4r') // 'twin4r' | 'single'
const isLoading = ref(false)
const isInProgress = ref(false)
const isExpired = ref(false)
const loadError = ref('')
const timeRemaining = ref('')
const expiredAt = ref('')
const copied = ref(false)
const shareGeometry = ref(null)

const hasFrame = computed(() => Boolean(shareGeometry.value?.url) && Array.isArray(shareGeometry.value?.slots) && shareGeometry.value.slots.length > 0)

const slotAspect = computed(() => photoSlotAspect(sessionPhotos.value.length || 4, shareGeometry.value))

// Lembar cetak (ukuran + slot foto) — sumber kebenaran untuk pratinjau & unduhan.
const { sheet } = useShareFrameSheet(shareGeometry, activeViewMode)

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
  if (isExpired.value || loadError.value) return 'bg-error-container border-error-container text-on-error-container'
  return 'bg-success-container border-success-container text-success'
})

const badgeDotClass = computed(() => {
  if (isExpired.value || loadError.value) return 'bg-error'
  return 'bg-success '
})

const badgeText = computed(() => {
  if (isExpired.value) return 'Tautan Kedaluwarsa'
  if (loadError.value) return 'Gagal Dimuat'
  if (isInProgress.value) return 'Sedang Berlangsung'
  return timeRemaining.value ? `Aktif, ${timeRemaining.value}` : 'Aktif'
})

const statusBadge = computed(() => {
  if (loadError.value) return 'Gagal Dimuat'
  if (isInProgress.value) return 'Sedang Berlangsung'
  return sessionPhotos.value.length ? 'Siap Unduh' : 'Belum Ada Foto'
})

function formatRemaining(expiresAt) {
  const diff = new Date(expiresAt).getTime() - Date.now()
  if (!Number.isFinite(diff)) return ''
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

  isLoading.value = true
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
    // 404/410 → tautan tidak ada / kedaluwarsa. Gagal lain → masalah jaringan.
    const status = e?.status
    if (status === 404 || status === 410) {
      isExpired.value = true
      expiredAt.value = e?.payload?.error?.expired_at
        ? new Date(e.payload.error.expired_at).toLocaleString('id-ID')
        : ''
    } else {
      loadError.value = e?.message || 'Gagal memuat data sesi.'
    }
  } finally {
    isLoading.value = false
  }
}

function testActiveMode() {
  isExpired.value = false
  loadError.value = ''
  timeRemaining.value = '23 Jam 45 Menit'
  sessionPhotos.value = [...DEFAULT_SAMPLE_PHOTOS]
}

onMounted(async () => {
  await loadShareData()
})

// Render lembar 4R sesuai bingkai terpilih: gambar frame + foto pada slotnya.
async function downloadFramedSheet(images) {
  const geometry = shareGeometry.value
  const twin = activeViewMode.value === 'twin4r'
  const scale = 2 // Ultra HD: 2x dari ukuran berkas bingkai

  const frame = await new Promise((resolve, reject) => {
    const img = new Image()
    img.crossOrigin = 'anonymous'
    img.onload = () => resolve(img)
    img.onerror = () => reject(new Error('Gagal memuat frame'))
    img.src = geometry.url
  })

  // Lembar dihitung dari ukuran berkas bingkai, bukan dari geometry.canvas.
  const sheet = resolveFrameSheet({
    frameWidth: frame.naturalWidth,
    frameHeight: frame.naturalHeight,
    geometry,
    mode: twin ? 'twin4r' : 'single'
  })

  if (!sheet) throw new Error('Ukuran bingkai tidak valid')

  const canvas = document.createElement('canvas')
  canvas.width = Math.round(sheet.width * scale)
  canvas.height = Math.round(sheet.height * scale)
  const ctx = canvas.getContext('2d')

  // Bingkai digambar per salinan lembar (mode single = kolom kiri saja).
  sheet.copies.forEach(copy => {
    ctx.drawImage(
      frame,
      copy.srcX, copy.srcY, copy.srcWidth, copy.srcHeight,
      copy.x * scale, copy.y * scale, copy.width * scale, copy.height * scale
    )
  })

  sheet.slots.forEach(slot => {
    const img = images[slot.photoIndex]
    if (!img) return
    const crop = photoCropRect(img.naturalWidth, img.naturalHeight, images.length, geometry, sheet.slotAspect)
    ctx.drawImage(
      img,
      crop.x, crop.y, crop.width, crop.height,
      slot.x * scale, slot.top * scale, slot.width * scale, slot.height * scale
    )
  })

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
}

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

    // Ada bingkai terpilih: render lembar 4R asli (frame + foto pada slotnya).
    if (shareGeometry.value?.url && Array.isArray(shareGeometry.value?.slots)) {
      await downloadFramedSheet(images)
      return
    }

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
  // Ekstensi ikut format berkas (foto sesi bisa PNG, bukan selalu JPEG).
  const isPng = url.startsWith('data:image/png') || /\.png(\?|$)/i.test(url)
  link.download = `angkasa-pose-${index + 1}-${token.value || 'download'}.${isPng ? 'png' : 'jpg'}`
  link.click()
  showToast(`Mengunduh Foto Pose ${index + 1}...`)
}

// Bagikan tautan: pakai Web Share API bila ada (bisa langsung ke IG/WhatsApp),
// fallback ke clipboard. Toast hanya muncul kalau benar-benar berhasil.
async function copyShareLink() {
  const url = window.location.href

  if (navigator.share) {
    try {
      await navigator.share({ title: 'Angkasa Photobooth', url })
      return
    } catch (error) {
      // Pengguna membatalkan sheet → jangan tampilkan error.
      if (error?.name === 'AbortError') return
    }
  }

  try {
    await navigator.clipboard.writeText(url)
    copied.value = true
    showToast('Tautan telah disalin ke clipboard!')
    setTimeout(() => {
      copied.value = false
    }, 2500)
  } catch {
    showToast('Gagal menyalin tautan. Salin manual dari address bar.', 'error')
  }
}
</script>
