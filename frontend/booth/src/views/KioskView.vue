<template>

  <div class="min-h-screen bg-surface text-on-surface font-md antialiased flex flex-col">
    <BoothHeader
      :idle="stage === 'idle'"
      :booth-label="boothLabel"
      :is-online="Boolean(kioskStatus?.isOnline)"
      :dashboard-url="dashboardUrl"
      :remaining-seconds="sessionCountdown.remaining.value"
    />

    <div
      v-if="authRequired"
      class="mx-xl mt-md z-20 flex flex-col items-center gap-sm rounded-md border border-warning-container bg-warning-container px-lg py-md text-center"
    >
      <p class="text-xs font-semibold text-on-warning-container">
        Sesi kiosk belum terhubung. Buka kiosk dari dashboard agar kredensial booth tersedia.
      </p>
      <a
        :href="dashboardUrl"
        class="kiosk-btn kiosk-btn--sm bg-warning text-on-warning"
      >
        Buka Dashboard
      </a>
    </div>

    <main class="flex-1 w-full flex flex-col">
      <IdleStage v-if="stage === 'idle'" @start="stage = 'select-preset'" />

      <PresetStage
        v-else-if="stage === 'select-preset'"
        :presets="presets"
        :selected-preset="selectedPreset"
        :selected-frame-id="selectedFrameId"
        :shutter-duration="selectedShutterDuration"
        :shutter-options="shutterDurationOptions"
        :capture-mode="captureMode"
        :capture-mode-options="captureModeOptions"
        :frame-options="frameOptions"
        :frame-geometry="frameGeometry"
        :tabs="configTabs"
        :summary="configSummary"
        @select="selectPreset"
        @start="startCameraStage"
        @back="stage = 'idle'"
        @reload="loadKioskData"
        @update:tab="configTab = $event"
        @update:selected-frame-id="selectedFrameId = $event"
        @update:shutter-duration="selectedShutterDuration = $event"
        @update:capture-mode="captureMode = $event"
      />

      <CameraStage
        v-else-if="stage === 'camera'"
        :active="isWebcamActive"
        :reviewing="isReviewingPose"
        :captured-photo="currentCapturedPosePhoto || ''"
        :current-pose="currentPose"
        :poses="selectedPreset?.poses || 0"
        :countdown="countdown"
        :flashing="isFlashing"
        :capture-mode="captureMode"
        :photos="displayPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :preview-width="stripPreviewWidth"
        :object-position="captureObjectPosition"
        :set-video-ref="setVideoElement"
        @toggle-camera="toggleCameraSource"
        @retake="retakeCurrentPose"
        @confirm="confirmCurrentPose"
        @snap="takeManualPhoto"
        @cancel-countdown="cancelPoseCountdown"
      />

      <PhotosReadyStage
        v-else-if="stage === 'photos-ready'"
        :photos="displayPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :decor-elements="decorElements"
        :strip-text="stripText"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :pose-count="selectedPreset?.poses || 4"
        :continuing="isContinuing"
        :locked="Boolean(sessionToken)"
        @continue="continueAfterPhotos"
        @retake="retakePhotos"
      />

      <QrConnectStage
        v-else-if="stage === 'qr-connect'"
        :editor-qr="mobileEditorQR"
        :payment-qr="paymentQrUrl"
        :session-code="sessionCode"
        :price="selectedPreset?.price || 0"
        :paid="paymentStatusLabel === 'Lunas'"
        :qr-links="paymentQrUrls"
        :simulated="isSimulatedQris"
        :simulated-payload="paymentQrPayload"
        :releasing="isReleasing"
        @decorate="openKioskDecorator"
        @finish="finishAndFreeBooth"
      />

      <DecorStage
        v-else-if="stage === 'live-decor'"
        :photos="displayPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :decor-elements="decorElements"
        :strip-text="stripText"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :session-code="sessionCode"
        :tabs="decorTabs"
        :active-tab="decorTab"
        :sticker-categories="stickerCategories"
        :active-sticker-cat-id="activeStickerCatId"
        :current-sticker-category="currentStickerCategory"
        :selected-sticker-to-place="selectedStickerToPlace"
        :placed-count="placedStickersList.length"
        :selected-decor="selectedDecor"
        :selected-text-decor="selectedTextDecor"
        :text-presets="textPresets"
        :selected-text-preset-id="selectedTextPresetId"
        :custom-text-input="customTextInput"
        :text-colors="textColors"
        :text-color="textColor"
        :caption-presets="captionPresets"
        :filters="filters"
        :selected-filter="selectedFilter"
        :frame-options="frameOptions"
        :selected-frame-id="selectedFrameId"
        :place-mode="isDecorPlaceMode"
        :show-cut-line="showCutLine"
        :selected-element-id="selectedDecorId"
        :dragging="stickerDrag"
        @update:tab="decorTab = $event"
        @update:sticker-category="activeStickerCatId = $event"
        @update:strip-text="stripText = $event"
        @update:custom-text-input="customTextInput = $event"
        @update:text-preset="selectedTextPresetId = $event"
        @update:text-color="setTextColor"
        @update:filter="selectedFilter = $event"
        @update:frame-id="selectedFrameId = $event"
        @update:show-cut-line="showCutLine = $event"
        @select-sticker="selectStickerToPlace"
        @clear-all="clearAllStickers"
        @add-text="addCapCutText"
        @patch-text="patchSelectedText"
        @remove-element="removeDecorElement"
        @canvas-click="handleDecorCanvasClick"
        @select-element="selectedDecorId = $event"
        @update-element="updateDecorElement"
        @drag-start="handleDecorDragStart"
        @decor-move="handleDecorMove"
        @drag-end="handleDecorDragEnd"
        @remove-sticker="removeDecorElement"
        @text-pointerdown="(preset, event) => startStickerDrag(textDragItem(preset), event)"
        @text-pointermove="moveStickerDrag"
        @text-pointerup="finishStickerDrag"
        @text-pointercancel="stickerDrag = null"
        @back="stage = 'qr-connect'"
        @pay="startPayment"
      />

      <PaymentStage
        v-else-if="stage === 'payment'"
        :preset-name="selectedPreset?.name || '-'"
        :price="selectedPreset?.price || 0"
        :qr-url="paymentQrUrl"
        :paid="paymentStatusLabel === 'Lunas'"
        :countdown="paymentCountdown"
        :qr-links="paymentQrUrls"
        :simulated="isSimulatedQris"
        :simulated-payload="paymentQrPayload"
      />

      <PrintStage
        v-else-if="stage === 'print-success'"
        :photos="displayPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :decor-elements="decorElements"
        :strip-text="stripText"
        :progress="printProgress"
        :requested-at="printRequestedAt || ''"
        :share-url="shareUrl"
        @print="triggerBrowserPrint"
        @finish="finishSession"
      />
    </main>

    <footer
      v-if="stage === 'idle'"
      class="py-md text-center text-xs text-on-surface-variant border-t border-rule/40 bg-surface-container-lowest/60"
    >
      AngkasaBooth Kiosk • Sentuh layar kapan saja untuk memulai sesi
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { presets, kioskStatus, fetchPresets, fetchBoothStatus, formatRupiah, showToast } from '@/composables/usePhotobooth'
import { useSessionCountdown } from '@/composables/useSessionCountdown'
import { boothApi } from '@/api/boothApi'
import { clientApi } from '@/api/clientApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import { STICKER_CATEGORIES } from '@/composables/stickerAssets'
import { TEXT_PRESETS } from '@/composables/textPresets'
import BoothHeader from '@/components/booth/BoothHeader.vue'
import IdleStage from '@/components/booth/IdleStage.vue'
import PresetStage from '@/components/booth/PresetStage.vue'
import CameraStage from '@/components/booth/CameraStage.vue'
import PhotosReadyStage from '@/components/booth/PhotosReadyStage.vue'
import QrConnectStage from '@/components/booth/QrConnectStage.vue'
import DecorStage from '@/components/booth/DecorStage.vue'
import PaymentStage from '@/components/booth/PaymentStage.vue'
import PrintStage from '@/components/booth/PrintStage.vue'
import { qrDataUrl, simulatedQrisPayload } from '@shared/composables/qrImage'
import {
  migrateDecorationElements,
  photoCropRect,
  resolveGeometrySlots
} from '@/composables/useFrameSlots'

const stage = ref('idle') // idle, select-preset, camera, photos-ready, qr-connect, live-decor, payment, print-success

const boothLabel = computed(() => {
  const name = kioskStatus.value?.boothName
  const location = kioskStatus.value?.location
  if (!name && !location) return 'Booth belum terhubung'
  return [name, location].filter(Boolean).join(', ')
})

// Sesi dibuat oleh backend; QR memakai share_token yang dikembalikan API.
const sessionToken = ref('')
const handoffToken = ref('')
const sessionId = ref('')
const sessionNumber = ref(null)
const isReleasing = ref(false)
const isContinuing = ref(false)
const sessionCode = computed(() => sessionNumber.value ? `ANGKASA-${String(sessionNumber.value).padStart(4, '0')}` : 'ANGKASA--')
const paymentData = ref(null)
const authRequired = ref(false)
const paymentQrUrl = ref('')
const paymentQrPayload = computed(() => {
  const data = paymentData.value
  if (!data) return ''
  return data.qr_string || simulatedQrisPayload(data.order_id || data.invoice_ref, data.amount_idr)
})
const paymentQrUrls = computed(() => [
  { name: 'generate-qr-code', label: 'Tautan QRIS', url: paymentData.value?.qr_url },
  { name: 'generate-qr-code-v2', label: 'Tautan QRIS (v2)', url: paymentData.value?.qr_url_v2 }
].filter((item) => item.url))
const isSimulatedQris = computed(() => Boolean(paymentData.value && !paymentData.value.qr_url && !paymentData.value.qr_url_v2))
const paymentStatusLabel = ref('Menunggu')
const paymentCountdown = computed(() => {
  if (!paymentData.value?.expired_at) return '--:--'
  const seconds = Math.max(0, Math.floor((new Date(paymentData.value.expired_at).getTime() - paymentNow.value) / 1000))
  return `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`
})
const paymentNow = ref(Date.now())
const isLocalNetwork = computed(() => {
  const hostnameValue = window.location.hostname
  return hostnameValue === 'localhost' || hostnameValue === '127.0.0.1' || /^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.)/.test(hostnameValue)
})
const networkHost = computed(() => {
  if (!isLocalNetwork.value) {
    return window.location.host
  }
  const hostnameValue = window.location.hostname
  return `${hostnameValue === 'localhost' ? '192.168.1.12' : hostnameValue}:5173`
})
const mobileEditorUrl = computed(() => {
  if (!sessionToken.value) return ''
  const handoff = handoffToken.value ? `&handoff_token=${encodeURIComponent(handoffToken.value)}` : ''
  return `${decorationOrigin.value}/editor?share_token=${encodeURIComponent(sessionToken.value)}${handoff}&package=${encodeURIComponent(selectedPreset.value?.name || 'Standard')}&frameLayout=${encodeURIComponent(frameLayout.value)}`
})
const decorationOrigin = computed(() => {
  const configured = import.meta.env.VITE_DECORATION_URL
  if (configured) {
    return stripTrailingSlash(configured)
  }
  if (isLocalNetwork.value) {
    return `http://${networkHost.value.replace(/:\d+$/, ':5175')}`
  }
  return appUrl('decoration')
})
const shareUrl = computed(() => sessionToken.value ? `${decorationOrigin.value}/share/${sessionToken.value}` : '#')
const dashboardOrigin = computed(() => {
  const configured = import.meta.env.VITE_DASHBOARD_URL
  if (configured) {
    return stripTrailingSlash(configured)
  }
  if (isLocalNetwork.value) {
    return `http://${networkHost.value.replace(/:\d+$/, ':5174')}`
  }
  return appUrl('dashboard')
})
const dashboardUrl = computed(() => `${dashboardOrigin.value}/`)
const mobileEditorQR = ref('')
const selectedPreset = ref(null)
const sessionCountdown = useSessionCountdown()
const selectedFrameId = ref('')
const selectedShutterDuration = ref(3)
const shutterDurationOptions = [
  { label: '3 Detik', value: 3, hint: 'Cepat & spontan' },
  { label: '5 Detik', value: 5, hint: 'Pas untuk bergaya' },
  { label: '10 Detik', value: 10, hint: 'Waktu atur posisi' }
]
const captureMode = ref('review')
const captureModeOptions = [
  { label: 'Review Tiap Pose', value: 'review', hint: 'Lihat hasil jepretan dan bisa foto ulang jika belum pas' },
  { label: 'Otomatis', value: 'auto', hint: 'Langsung lanjut ke hitung mundur pose berikutnya tanpa jeda' }
]
const configTab = ref('frame')
const configTabs = computed(() => [
  {
    key: 'timer',
    label: 'Durasi Timer',
    icon: 'timer',
    value: shutterDurationOptions.find(item => item.value === selectedShutterDuration.value)?.label || '-',
    active: configTab.value === 'timer'
  },
  {
    key: 'mode',
    label: 'Mode Foto',
    icon: 'burst_mode',
    value: captureModeOptions.find(item => item.value === captureMode.value)?.label || '-',
    active: configTab.value === 'mode'
  },
  {
    key: 'frame',
    label: 'Pilih Desain',
    icon: 'filter_frames',
    value: activeFrameName.value,
    active: configTab.value === 'frame'
  }
])
const configSummary = computed(() => {
  const timer = shutterDurationOptions.find(item => item.value === selectedShutterDuration.value)?.label || '-'
  const mode = captureModeOptions.find(item => item.value === captureMode.value)?.label || '-'
  return [selectedPreset.value?.name, timer, mode, activeFrameName.value].filter(Boolean).join(' · ')
})
const currentPose = ref(1)
const countdown = ref(0)
const isFlashing = ref(false)
const isReviewingPose = ref(false)
const currentCapturedPosePhoto = ref(null)
const capturedPhotos = ref([])
const printProgress = ref(0)
let poseCountdownInterval = null
let autoConfirmTimer = null

// Real-Time Camera State
const videoElement = ref(null)
const mediaStream = ref(null)
const isWebcamActive = ref(false)

function setVideoElement(el) {
  videoElement.value = el
  if (el && mediaStream.value) {
    el.srcObject = mediaStream.value
  }
}

// Decoration State
const frameBg = '#f9f9fb'
const decorElements = ref([])
const decorTab = ref('stiker')
const decorTabs = [
  { key: 'stiker', label: 'Stiker', icon: 'sentiment_satisfied' },
  { key: 'teks', label: 'Teks', icon: 'title' },
  { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
  { key: 'frame', label: 'Frame', icon: 'filter_frames' }
]
const exclusiveStickers = computed(() => {
  return (selectedPreset.value?.stickers || []).map((sticker) => ({
    id: sticker.id,
    name: sticker.name,
    src: sticker.src,
  }))
})
const stickerCategories = computed(() => {
  const categories = []
  if (exclusiveStickers.value.length > 0) {
    categories.push({
      id: 'exclusive',
      name: 'Stiker Eksklusif',
      icon: 'auto_awesome',
      stickers: exclusiveStickers.value,
    })
  }
  return [...categories, ...STICKER_CATEGORIES]
})
const textPresets = TEXT_PRESETS
const activeStickerCatId = ref('exclusive')

watch(exclusiveStickers, (newStickers) => {
  if (newStickers.length > 0) {
    activeStickerCatId.value = 'exclusive'
  } else if (activeStickerCatId.value === 'exclusive') {
    activeStickerCatId.value = 'expressions'
  }
}, { immediate: true })
const selectedStickerToPlace = ref(null)
const selectedTextToPlace = ref(null)
const selectedDecorId = ref('')
const draggedDecorId = ref('')
const showCutLine = ref(true)
const customTextInput = ref('')
const selectedTextPresetId = ref('bold_outline')
const stripText = ref('')
const selectedFilter = ref('none')
const filters = [
  { name: 'Normal', value: 'none', desc: 'Warna asli kamera' },
  { name: 'Vivid', value: 'contrast(1.12) saturate(1.28)', desc: 'Cerah & kontras tajam' },
  { name: 'Warm', value: 'sepia(0.35) saturate(1.1) brightness(1.04)', desc: 'Nuansa hangat klasik' },
  { name: 'B&W', value: 'grayscale(1) contrast(1.12)', desc: 'Monokrom abadi' },
]
const captionPresets = [
  { label: 'Tanpa Judul', value: '' },
  { label: 'ANGKASA', value: 'ANGKASA' },
  { label: 'OPEN CAMPUS ’26', value: 'OPEN CAMPUS ’26' },
  { label: 'BESTIES DAY', value: 'BESTIES DAY' }
]
const textColors = [
  { name: 'Gelap', value: '#15102f', swatch: 'bg-on-surface' },
  { name: 'Ungu', value: '#5854a6', swatch: 'bg-secondary' },
  { name: 'Putih', value: '#ffffff', swatch: 'bg-surface-container-lowest' }
]
const textColor = ref('#15102f')

// Deskripsi frame mengikuti desain; frame tanpa padanan memakai teks bawaan.
const FRAME_DESCRIPTIONS = {
  'Open Campus ’26': 'Edisi Resmi',
  'Angkasa Classic': 'Putih Bersih',
  'Pastel Lavender': 'Lembut & Ceria',
  'Midnight Ink': 'Gelap Elegan'
}
const frameOptions = computed(() => (selectedPreset.value?.frames || []).map(option => ({
  ...option,
  description: option.description || FRAME_DESCRIPTIONS[option.name] || 'Desain Frame'
})))
const frameGeometry = computed(() => frameOptions.value.find(option => option.asset_id === selectedFrameId.value) || selectedPreset.value?.frameGeometry || null)
const activeFrameName = computed(() => frameGeometry.value?.name || selectedPreset.value?.frameName || 'Frame bawaan preset')

const displayPhotos = computed(() => {
  if (!selectedPreset.value) return []
  return capturedPhotos.value.slice(0, selectedPreset.value.poses)
})

const captureObjectPosition = computed(() => {
  const focus = resolveGeometrySlots(frameGeometry.value, 100, 150)[0]?.slot?.focal_point || { x: 0.5, y: 0.5 }
  return `${focus.x * 100}% ${focus.y * 100}%`
})

const frameLayout = computed(() => selectedPreset.value?.frameLayout || 'single')
const decorFilterCss = computed(() => selectedFilter.value === 'none' ? 'none' : selectedFilter.value)
const currentStickerCategory = computed(() =>
  stickerCategories.value.find(category => category.id === activeStickerCatId.value) || stickerCategories.value[0]
)
const placedStickersList = computed(() => decorElements.value.filter(element => element.type === 'sticker'))
const selectedDecor = computed(() => decorElements.value.find(element => element.id === selectedDecorId.value) || null)
const selectedTextDecor = computed(() => selectedDecor.value?.type === 'text' ? selectedDecor.value : null)
const stickerDrag = ref(null)
const isDecorPlaceMode = computed(() => Boolean(selectedStickerToPlace.value || selectedTextToPlace.value))
const stripPreviewWidth = 150

async function startWebcam() {
  try {
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: {
          width: { ideal: 1920 },
          height: { ideal: 1080 },
          facingMode: 'user'
        },
        audio: false
      })
      mediaStream.value = stream
      isWebcamActive.value = true

      if (videoElement.value) {
        videoElement.value.srcObject = stream
      }
      showToast('Kamera webcam real-time aktif!')
    }
  } catch (err) {
    console.warn('Webcam permission not granted or device not available:', err)
    isWebcamActive.value = false
    showToast('Kamera tidak tersedia. Izinkan akses webcam untuk mengambil pose.', 'warning')
  }
}

function stopWebcam() {
  if (mediaStream.value) {
    mediaStream.value.getTracks().forEach(track => track.stop())
    mediaStream.value = null
  }
  isWebcamActive.value = false
}

function toggleCameraSource() {
  if (isWebcamActive.value) {
    stopWebcam()
    showToast('Kamera dimatikan.', 'info')
  } else {
    startWebcam()
  }
}

function selectPreset(item) {
  selectedPreset.value = item
  selectedFrameId.value = item.frames?.[0]?.asset_id || ''
}

async function startCameraStage() {
  if (!selectedPreset.value) return
  stopPoseCountdown()
  clearAutoConfirm()
  capturedPhotos.value = []
  currentPose.value = 1
  isReviewingPose.value = false
  currentCapturedPosePhoto.value = null
  stage.value = 'camera'

  await startWebcam()
  if (!isWebcamActive.value) {
    showToast('Kamera belum tersedia. Buka webcam sebelum mengambil pose.', 'warning')
    return
  }

  setTimeout(() => {
    startPoseCountdown()
  }, 800)
}

function stopPoseCountdown() {
  if (poseCountdownInterval) {
    clearInterval(poseCountdownInterval)
    poseCountdownInterval = null
  }
}

// Batalkan hitung mundur jepretan: kembali ke mode siap tanpa memotret.
function cancelPoseCountdown() {
  stopPoseCountdown()
  clearAutoConfirm()
  countdown.value = 0
}

function clearAutoConfirm() {
  if (autoConfirmTimer) {
    clearTimeout(autoConfirmTimer)
    autoConfirmTimer = null
  }
}

function startPoseCountdown() {
  stopPoseCountdown()
  const configured = Number(selectedShutterDuration.value)
  countdown.value = shutterDurationOptions.some(opt => opt.value === configured) ? configured : 3
  poseCountdownInterval = setInterval(() => {
    countdown.value--
    if (countdown.value <= 0) {
      stopPoseCountdown()
      triggerShutterFlash()
    }
  }, 1000)
}

function captureFrameFromWebcam() {
  if (isWebcamActive.value && videoElement.value && videoElement.value.videoWidth) {
    const video = videoElement.value
    // Potong sumber kamera memakai rasio slot 4R yang sama dengan preview besar & kanvas cetak.
    const crop = photoCropRect(video.videoWidth, video.videoHeight, selectedPreset.value?.poses || 4, frameGeometry.value)
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(crop.width)
    canvas.height = Math.round(crop.height)
    const ctx = canvas.getContext('2d')
    // Mirror horizontally to match what the user sees on screen
    ctx.translate(canvas.width, 0)
    ctx.scale(-1, 1)
    ctx.drawImage(video, crop.x, crop.y, crop.width, crop.height, 0, 0, canvas.width, canvas.height)
    return canvas.toDataURL('image/jpeg', 0.95)
  }
  return null
}

function triggerShutterFlash() {
  if (poseCountdownInterval) {
    clearInterval(poseCountdownInterval)
    poseCountdownInterval = null
  }
  countdown.value = 0

  const photo = captureFrameFromWebcam()
  if (!photo) {
    showToast('Tidak ada hasil kamera. Buka webcam terlebih dahulu.', 'error')
    return
  }

  isFlashing.value = true

  setTimeout(() => {
    isFlashing.value = false
    currentCapturedPosePhoto.value = photo
    isReviewingPose.value = true
    if (captureMode.value === 'auto') {
      clearAutoConfirm()
      autoConfirmTimer = setTimeout(() => confirmCurrentPose(), 1200)
    }
  }, 200)
}

function retakeCurrentPose() {
  clearAutoConfirm()
  currentCapturedPosePhoto.value = null
  isReviewingPose.value = false
  showToast(`Mengulang pose ${currentPose.value}. Bersiap!`, 'info', 1500)
  setTimeout(() => {
    startPoseCountdown()
  }, 600)
}

async function confirmCurrentPose() {
  if (!currentCapturedPosePhoto.value) return
  clearAutoConfirm()

  const poseIndex = currentPose.value - 1
  capturedPhotos.value[poseIndex] = currentCapturedPosePhoto.value
  currentCapturedPosePhoto.value = null
  isReviewingPose.value = false

  if (currentPose.value < selectedPreset.value.poses) {
    currentPose.value++
    showToast(`Pose ${currentPose.value - 1} tersimpan! Bersiap pose ${currentPose.value}...`, 'success', 1500)
    setTimeout(() => {
      startPoseCountdown()
    }, 1000)
  } else {
    // Selesai semua pose — sesi dibuat hanya setelah tombol Lanjutkan.
    stopWebcam()
    stage.value = 'photos-ready'
    showToast('Semua pose berhasil diambil!')
  }
}

async function continueAfterPhotos() {
  if (isContinuing.value) return
  isContinuing.value = true

  try {
    if (! sessionToken.value) {
      const response = await boothApi.createSession(selectedPreset.value.id, selectedFrameId.value || null)
      sessionToken.value = response?.data?.share_token || ''
      handoffToken.value = response?.data?.handoff_token || ''
      sessionId.value = response?.data?.id || ''
      sessionNumber.value = response?.data?.session_number ?? null
    }

    if (sessionToken.value) {
      await clientApi.savePhotos(sessionToken.value, {
        preset: selectedPreset.value?.name,
        photos: capturedPhotos.value
      })
    }

    stage.value = 'qr-connect'
  } catch (e) {
    console.warn('Failed to create/sync session:', e)
    showToast('Gagal membuat sesi. Foto masih tersimpan, coba lagi.', 'error')
  } finally {
    isContinuing.value = false
  }
}

function takeManualPhoto() {
  if (poseCountdownInterval) {
    clearInterval(poseCountdownInterval)
    poseCountdownInterval = null
  }
  countdown.value = 0
  triggerShutterFlash()
}

function selectStickerToPlace(sticker) {
  selectedStickerToPlace.value = sticker
  selectedTextToPlace.value = null
}

function clearPendingDecoration() {
  selectedStickerToPlace.value = null
  selectedTextToPlace.value = null
}

function decorCanvasPoint(event) {
  const rect = event.currentTarget.getBoundingClientRect()
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY

  return {
    x: Math.max(5, Math.min(95, ((clientX - rect.left) / rect.width) * 100)),
    y: Math.max(5, Math.min(95, ((clientY - rect.top) / rect.height) * 100))
  }
}

function handleDecorCanvasClick({ event }) {
  const point = decorCanvasPoint(event)
  const stamp = Date.now()

  if (selectedStickerToPlace.value) {
    const id = `stk_${stamp}`
    decorElements.value.push({
      id,
      type: 'sticker',
      src: selectedStickerToPlace.value.src,
      name: selectedStickerToPlace.value.name,
      ...point,
      scale: 1,
      rotation: 0,
      zIndex: 50 + decorElements.value.length
    })
    selectedDecorId.value = id
    clearPendingDecoration()
    return
  }

  if (selectedTextToPlace.value) {
    addTextElement(selectedTextToPlace.value, point)
    clearPendingDecoration()
  }
}

function addTextElement(item, point) {
  const id = `txt_${Date.now()}`
  decorElements.value.push({
    id,
    type: 'text',
    content: item.content,
    ...point,
    rotation: 0,
    scale: 1,
    fontSize: 13,
    style: { ...item.style },
    zIndex: 50 + decorElements.value.length
  })
  selectedDecorId.value = id
}

function textDragItem(preset) {
  return {
    type: 'text',
    content: customTextInput.value.trim() || preset.previewText,
    style: { ...preset.style }
  }
}

function startStickerDrag(item, event) {
  if (event.button > 0) return
  stickerDrag.value = {
    item,
    x: event.clientX,
    y: event.clientY,
    startX: event.clientX,
    startY: event.clientY,
    moved: false
  }
  event.currentTarget?.setPointerCapture?.(event.pointerId)
  event.preventDefault()
}

function moveStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  drag.x = event.clientX
  drag.y = event.clientY
  if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 8) drag.moved = true
}

function finishStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  stickerDrag.value = null
  if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId)
  }
  // Ketuk preset hanya memilih gaya; teks ditempatkan saat benar-benar ditarik ke kanvas.
  if (!drag.moved) return

  const canvas = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-print-canvas]')
  if (!canvas) return
  const rect = canvas.getBoundingClientRect()
  addTextElement(drag.item, {
    x: Math.max(5, Math.min(95, ((event.clientX - rect.left) / rect.width) * 100)),
    y: Math.max(5, Math.min(95, ((event.clientY - rect.top) / rect.height) * 100))
  })
}

function handleDecorDragStart({ id }) {
  selectedDecorId.value = id
  draggedDecorId.value = id
}

function handleDecorMove({ id, event }) {
  if (draggedDecorId.value !== id) return

  const element = decorElements.value.find(item => item.id === id)
  const parent = event.currentTarget.parentElement
  if (!element || !parent) return

  const rect = parent.getBoundingClientRect()
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  element.x = Math.max(5, Math.min(95, ((clientX - rect.left) / rect.width) * 100))
  element.y = Math.max(5, Math.min(95, ((clientY - rect.top) / rect.height) * 100))
}

function handleDecorDragEnd() {
  draggedDecorId.value = ''
}

function removeDecorElement(id) {
  decorElements.value = decorElements.value.filter(element => element.id !== id)
  if (selectedDecorId.value === id) selectedDecorId.value = ''
}

function clearAllStickers() {
  decorElements.value = decorElements.value.filter(element => element.type !== 'sticker')
  selectedDecorId.value = ''
}

function addCapCutText() {
  if (!customTextInput.value.trim()) return
  const preset = textPresets.find(item => item.id === selectedTextPresetId.value) || textPresets[0]
  selectedTextToPlace.value = {
    content: customTextInput.value.trim(),
    style: { ...preset.style, ...(textColor.value ? { color: textColor.value } : {}) }
  }
  selectedStickerToPlace.value = null
  customTextInput.value = ''
}

function updateDecorElement({ id, patch }) {
  const element = decorElements.value.find(item => item.id === id)
  if (element) Object.assign(element, patch)
}

function patchSelectedText(patch) {
  if (!selectedTextDecor.value) return
  updateDecorElement({ id: selectedTextDecor.value.id, patch })
}

// Warna teks chosen di panel: dipakai untuk teks baru dan langsung diterapkan ke teks terpilih.
function setTextColor(color) {
  textColor.value = color
  if (selectedTextDecor.value) {
    patchSelectedText({ style: { ...selectedTextDecor.value.style, color } })
  }
}

async function loadKioskDecoration() {
  if (!sessionToken.value) return
  try {
    const response = await clientApi.getDecoration(sessionToken.value)
    const decorationData = response?.data?.decoration_data || {}
    decorElements.value = migrateDecorationElements(decorationData.decor_elements || [], displayPhotos.value.length, frameGeometry.value)
    stripText.value = decorationData.strip_text || ''
    if (decorationData.filter) selectedFilter.value = decorationData.filter
    if (frameOptions.value.some(option => option.asset_id === decorationData.frame_asset_id)) {
      selectedFrameId.value = decorationData.frame_asset_id
    }
  } catch (e) {
    console.warn('Gagal memuat dekorasi kiosk:', e)
  }
}

async function openKioskDecorator() {
  stage.value = 'live-decor'
  await loadKioskDecoration()
}

const printRequestedAt = ref(null)

async function startPayment() {
  if (!sessionToken.value) {
    showToast('Sesi belum dibuat di server. Ulangi pengambilan foto.', 'error')
    return
  }

  if (paymentData.value) {
    stage.value = 'payment'
    return
  }

  try {
    const current = await clientApi.getDecoration(sessionToken.value)
    const currentData = current?.data?.decoration_data || {}

    await clientApi.saveDecoration(sessionToken.value, {
      ...currentData,
      decor_elements: decorElements.value,
      strip_text: stripText.value,
      filter: selectedFilter.value,
      frame_asset_id: selectedFrameId.value || currentData.frame_asset_id,
      photos: capturedPhotos.value
    })

    const response = await clientApi.charge(sessionToken.value, 'QRIS')
    paymentData.value = response?.data || null
    stage.value = 'payment'
  } catch (e) {
    console.warn('Failed to start payment:', e)
    showToast(e?.message || 'Gagal membuat tagihan. Coba lagi.', 'error')
  }
}

let isCompletingPayment = false

async function completePaidSession() {
  if (isCompletingPayment || stage.value !== 'payment') return
  isCompletingPayment = true

  try {
    const current = await clientApi.getDecoration(sessionToken.value)
    const decorationData = current?.data?.decoration_data || {}
    const editorFrameId = decorationData.frame_asset_id

    if (editorFrameId && frameOptions.value.some(option => option.asset_id === editorFrameId)) {
      selectedFrameId.value = editorFrameId
    }

    const elements = decorationData.decor_elements || []
    decorElements.value = migrateDecorationElements(elements, displayPhotos.value.length, frameGeometry.value)
    stripText.value = decorationData.strip_text || ''
    if (decorationData.filter) selectedFilter.value = decorationData.filter
  } catch (e) {
    console.warn('Failed to load decoration for print:', e)
    decorElements.value = []
  }

  stage.value = 'print-success'
  isCompletingPayment = false
  printProgress.value = 10
  showToast('Pembayaran berhasil diverifikasi!')

  // Catat print_requested_at dan otomatis trigger print dialog/kiosk printing
  printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
  setTimeout(() => {
    triggerBrowserPrint()
  }, 600)

  const timer = setInterval(() => {
    if (printProgress.value < 100) {
      printProgress.value += 20
    } else {
      clearInterval(timer)
      showToast('Cetak foto selesai!')
    }
  }, 400)
}

function triggerBrowserPrint() {
  printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
  window.print()
  showToast('Mencetak lembar photostrip fisik (print_requested_at tercatat)...', 'info')
}

function onBeforePrint() {
  if (!printRequestedAt.value) {
    printRequestedAt.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
  }
}

function onAfterPrint() {
  showToast('Sinyal cetak terkirim ke printer hardware!', 'success')
}

function downloadCapturedStrip() {
  if (capturedPhotos.value.length > 0) {
    const link = document.createElement('a')
    link.href = capturedPhotos.value[0]
    link.download = `angkasa-photobooth-${Date.now()}.jpg`
    link.click()
    showToast('Foto digital berhasil diunduh!')
  }
}

function resetSession() {
  if (poseCountdownInterval) {
    clearInterval(poseCountdownInterval)
    poseCountdownInterval = null
  }
  clearAutoConfirm()
  stopWebcam()
  isReviewingPose.value = false
  currentCapturedPosePhoto.value = null
  stage.value = 'idle'
  printProgress.value = 0
  printRequestedAt.value = null
  capturedPhotos.value = []
  decorElements.value = []
  selectedDecorId.value = ''
  draggedDecorId.value = ''
  selectedStickerToPlace.value = null
  selectedTextToPlace.value = null
  stripText.value = ''
  selectedFilter.value = 'none'
  currentPose.value = 1
  sessionToken.value = ''
  handoffToken.value = ''
  sessionId.value = ''
  sessionNumber.value = null
  paymentData.value = null
  paymentStatusLabel.value = 'Menunggu'
}

function finishSession() {
  resetSession()
}

async function finishAndFreeBooth() {
  if (!sessionId.value) {
    showToast('Sesi belum tersinkron ke server. Tunggu sebentar lalu coba lagi.', 'error')
    return
  }

  isReleasing.value = true
  const currentCode = sessionCode.value

  try {
    await boothApi.releaseSession(sessionId.value)
    resetSession()
    showToast(`Sesi ${currentCode} tervalidasi. Bilik kamera siap untuk antrean berikutnya.`, 'success', 6000)
  } catch (e) {
    showToast(e?.message || 'Validasi kasir gagal. Coba lagi.', 'error')
  } finally {
    isReleasing.value = false
  }
}

function retakePhotos() {
  if (poseCountdownInterval) {
    clearInterval(poseCountdownInterval)
    poseCountdownInterval = null
  }
  capturedPhotos.value = []
  currentPose.value = 1
  currentCapturedPosePhoto.value = null
  isReviewingPose.value = false
  startCameraStage()
  showToast('Mengulang sesi foto. Bersiap untuk pose 1!', 'info', 2500)
}

async function loadKioskData() {
  const hasBoothToken = Boolean(localStorage.getItem('angkasa_booth_token'))
  if (!hasBoothToken) {
    authRequired.value = true
    return
  }

  try {
    const list = await fetchPresets()
    if (!selectedPreset.value && list.length) {
      selectedPreset.value = list[0]
    }
  } catch (e) {
    console.warn('Gagal memuat preset dari API:', e)
  }

  try {
    await fetchBoothStatus()
  } catch (e) {
    console.warn('Gagal memuat status booth dari API:', e)
  }
}

watch(mobileEditorUrl, async (url) => {
  mobileEditorQR.value = await qrDataUrl(url)
}, { immediate: true })

// Hitung mundur sesi berjalan sejak pengguna masuk tahap pilih paket,
// dan kembali ke layar siaga saat waktu habis.
watch(stage, (current) => {
  if (current === 'idle') {
    sessionCountdown.reset()
    return
  }
  if (!sessionCountdown.isRunning.value) {
    sessionCountdown.start(kioskStatus.value?.screenTimeout || 0)
  }
})

// Pengaturan timeout baru diketahui setelah status booth dimuat; mulai hitung
// mundur saat itu juga kalau sesi sedang berjalan.
watch(() => kioskStatus.value?.screenTimeout, (timeout) => {
  if (!timeout || sessionCountdown.isRunning.value || stage.value === 'idle') return
  sessionCountdown.start(timeout)
})

watch(sessionCountdown.remaining, (value) => {
  if (value === 0 && stage.value !== 'idle') {
    resetSession()
    showToast('Waktu sesi habis. Kembali ke layar awal.', 'info')
  }
})

watch([() => paymentData.value?.qr_url, paymentQrPayload], async ([url, payload]) => {
  paymentQrUrl.value = url || (payload ? await qrDataUrl(payload) : '')
}, { immediate: true })

watch([stage, sessionToken], async ([currentStage, token]) => {
  if (currentStage !== 'qr-connect' || !token || paymentData.value) return
  try {
    const response = await clientApi.charge(token, 'QRIS')
    paymentData.value = response?.data || null
    paymentStatusLabel.value = 'Menunggu'
  } catch (e) {
    console.warn('Gagal membuat tagihan QRIS:', e)
    showToast('Bayar juga bisa lewat HP', 'info')
  }
})

let paymentTimer = null
let paymentTick = 0
let heartbeatTimer = null

async function sendHeartbeat() {
  if (!localStorage.getItem('angkasa_booth_token')) return
  try {
    await boothApi.heartbeat()
  } catch (e) {
    console.warn('Gagal mengirim heartbeat kiosk:', e)
  }
}

async function pollPaymentStatus() {
  if (!sessionToken.value) return
  try {
    const response = await clientApi.paymentStatus(sessionToken.value)
    const paid = response?.data?.is_paid === true || response?.data?.status === 'PAID'
    paymentStatusLabel.value = paid ? 'Lunas' : 'Menunggu'
    if (paid) await completePaidSession()
  } catch (e) {
    console.warn('Gagal memeriksa status pembayaran:', e)
  }
}

watch(stage, (value) => {
  if (paymentTimer) {
    clearInterval(paymentTimer)
    paymentTimer = null
  }
  paymentTick = 0
  if (value !== 'payment') return

  paymentNow.value = Date.now()
  pollPaymentStatus()
  paymentTimer = setInterval(() => {
    paymentNow.value = Date.now()
    paymentTick += 1
    if (paymentTick % 10 === 0) pollPaymentStatus()
  }, 1000)
})

onMounted(() => {
  window.addEventListener('beforeprint', onBeforePrint)
  window.addEventListener('afterprint', onAfterPrint)
  loadKioskData()
  sendHeartbeat()
  heartbeatTimer = setInterval(sendHeartbeat, 30000)

  // If directly opened at camera stage
  if (stage.value === 'camera') {
    startWebcam()
  }
})

onUnmounted(() => {
  window.removeEventListener('beforeprint', onBeforePrint)
  window.removeEventListener('afterprint', onAfterPrint)
  if (paymentTimer) clearInterval(paymentTimer)
  if (heartbeatTimer) clearInterval(heartbeatTimer)
  if (poseCountdownInterval) clearInterval(poseCountdownInterval)
  clearAutoConfirm()
  stopWebcam()
})
</script>

<style>
@media print {
  @page {
    size: 4in 6in;
    margin: 0;
  }

  html,
  body {
    width: 4in !important;
    height: 6in !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    background: transparent !important;
  }

  body {
    visibility: hidden !important;
  }

  #printable-photostrip,
  #printable-photostrip * {
    visibility: visible !important;
  }

  #printable-photostrip {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    width: 4in !important;
    height: 6in !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
    box-shadow: none !important;
    border: none !important;
    border-radius: 0 !important;
    break-inside: avoid !important;
    page-break-inside: avoid !important;
    break-after: avoid !important;
    page-break-after: avoid !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}
</style>
