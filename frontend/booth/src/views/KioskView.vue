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
        :tabs="configTabs"
        @select="selectPreset"
        @start="startCameraStage"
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
        :focus-locking="isFocusLocking"
        :focus-zoom="focusZoom"
        :capture-mode="captureMode"
        :photos="displayPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :preview-width="stripPreviewWidth"
        :object-position="captureObjectPosition"
        :slot-aspect="slotAspect"
        :demo-mode="isDemoMode"
        :set-video-ref="setVideoElement"
        @toggle-camera="toggleCameraSource"
        @toggle-demo="enableDemoMode"
        @retake="retakeCurrentPose"
        @confirm="confirmCurrentPose"
        @snap="takeManualPhoto"
        @cancel-countdown="cancelPoseCountdown"
      />

      <PhotosReadyStage
        v-else-if="stage === 'photos-ready'"
        :first-photos="firstSessionPhotos"
        :retake-photos="retakeSessionPhotos"
        :frame-color="frameBg"
        :filter-css="decorFilterCss"
        :decor-elements="decorElements"
        :strip-text="stripText"
        :layout="frameLayout"
        :frame-geometry="frameGeometry"
        :pose-count="selectedPreset?.poses || 4"
        :continuing="isContinuing"
        :locked="Boolean(sessionToken)"
        @update:selection="selectedPhotos = $event"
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
        :text-presets="textPresets"
        :selected-text-preset-id="selectedTextPresetId"
        :text-input-value="textInputValue"
        :text-colors="textColors"
        :text-color="textColor"
        :caption-presets="captionPresets"
        :filters="filters"
        :selected-filter="selectedFilter"
        :frame-options="frameOptions"
        :selected-frame-id="selectedFrameId"
        :show-cut-line="showCutLine"
        :selected-element-id="selectedDecorId"
        @update:tab="decorTab = $event"
        @update:sticker-category="activeStickerCatId = $event"
        @update:strip-text="stripText = $event"
        @update:text-input="updateTextInput"
        @update:text-preset="applyTextPreset"
        @update:text-color="setTextColor"
        @update:filter="selectedFilter = $event"
        @update:frame-id="selectedFrameId = $event"
        @update:show-cut-line="showCutLine = $event"
        @select-sticker="placeSticker"
        @place-sticker="placeStickerAt"
        @add-text="addKioskText"
        @remove-element="removeDecorElement"
        @select-element="selectedDecorId = $event"
        @update-element="updateDecorElement"
        @remove-sticker="removeDecorElement"
        @edit-text="editTextElement"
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
import { presets, kioskStatus, showToast } from '@/composables/usePhotobooth'
import { useSessionCountdown } from '@/composables/useSessionCountdown'
import { boothApi } from '@/api/boothApi'
import { useKioskCamera } from '@/composables/useKioskCamera'
import { useKioskDecoration } from '@/composables/useKioskDecoration'
import { useKioskPayment } from '@/composables/useKioskPayment'
import BoothHeader from '@/components/booth/BoothHeader.vue'
import IdleStage from '@/components/booth/IdleStage.vue'
import PresetStage from '@/components/booth/PresetStage.vue'
import CameraStage from '@/components/booth/CameraStage.vue'
import PhotosReadyStage from '@/components/booth/PhotosReadyStage.vue'
import QrConnectStage from '@/components/booth/QrConnectStage.vue'
import DecorStage from '@/components/booth/DecorStage.vue'
import PaymentStage from '@/components/booth/PaymentStage.vue'
import PrintStage from '@/components/booth/PrintStage.vue'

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
const authRequired = ref(false)

const selectedPreset = ref(null)
const selectedShutterDuration = ref(3)
const shutterDurationOptions = [
  { label: '3 Detik', value: 3 }, { label: '5 Detik', value: 5 }, { label: '10 Detik', value: 10 }
]
const captureMode = ref('review')
const captureModeOptions = [
  { label: 'Review Tiap Pose', value: 'review' }, { label: 'Otomatis', value: 'auto' }
]
const configTab = ref('frame')
const sessionCountdown = useSessionCountdown()

// Sesi foto pertama & sesi foto ulang (dipakai di layar hasil foto, Booth 07).
const capturedPhotos = ref([])
const firstSessionPhotos = ref([])
const retakeSessionPhotos = ref([])
const selectedPhotos = ref([])
const displayPhotos = computed(() => {
  if (selectedPhotos.value.length) return selectedPhotos.value
  if (!selectedPreset.value) return []
  return capturedPhotos.value.slice(0, selectedPreset.value.poses)
})

const {
  frameBg, decorElements, decorTab, decorTabs, stickerCategories, textPresets,
  activeStickerCatId, currentStickerCategory, selectedDecorId, showCutLine, textInputValue,
  selectedTextPresetId, stripText, selectedFilter, filters, captionPresets, textColors,
  textColor, selectedFrameId, frameOptions, frameGeometry, activeFrameName, frameLayout,
  decorFilterCss, stripPreviewWidth, selectPreset, placeSticker, placeStickerAt, addKioskText,
  applyTextPreset, editTextElement, updateTextInput, updateDecorElement, removeDecorElement,
  setTextColor, openKioskDecorator, resetDecoration
} = useKioskDecoration({ selectedPreset, sessionToken, stage, displayPhotos })

const configTabs = computed(() => [
  { key: 'timer', label: 'Timer', icon: 'timer',
    value: shutterDurationOptions.find(item => item.value === selectedShutterDuration.value)?.label || '-',
    active: configTab.value === 'timer' },
  { key: 'mode', label: 'Mode', icon: 'burst_mode',
    value: captureModeOptions.find(item => item.value === captureMode.value)?.label || '-',
    active: configTab.value === 'mode' },
  { key: 'frame', label: 'Frame', icon: 'filter_frames',
    value: activeFrameName.value,
    active: configTab.value === 'frame' }
])

const {
  currentPose, countdown, isFlashing, isFocusLocking, focusZoom, isReviewingPose, currentCapturedPosePhoto,
  isWebcamActive,
  isDemoMode, captureObjectPosition, slotAspect, setVideoElement, startWebcam, toggleCameraSource, enableDemoMode,
  startCameraStage, cancelPoseCountdown, takeManualPhoto, retakeCurrentPose, confirmCurrentPose, retakePhotos,
  resetPoseState, disposeCamera
} = useKioskCamera({
  stage, selectedPreset, frameGeometry, captureMode, selectedShutterDuration,
  shutterDurationOptions, capturedPhotos, firstSessionPhotos, retakeSessionPhotos, selectedPhotos
})

const {
  sessionCode, paymentQrUrl, paymentQrPayload, paymentQrUrls, isSimulatedQris,
  paymentStatusLabel, paymentCountdown, mobileEditorQR, shareUrl, dashboardUrl,
  printProgress, printRequestedAt, continueAfterPhotos, startPayment, triggerBrowserPrint,
  onBeforePrint, onAfterPrint, loadKioskData, resetSession, finishSession, finishAndFreeBooth,
  resumeSession
} = useKioskPayment({
  stage, selectedPreset, selectedFrameId, frameOptions, frameGeometry, frameLayout,
  displayPhotos, capturedPhotos, decorElements, stripText, selectedFilter,
  sessionToken, handoffToken, sessionId, sessionNumber, isContinuing, isReleasing,
  authRequired, resetPose: resetPoseState, resetDecoration
})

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

let heartbeatTimer = null

async function sendHeartbeat() {
  if (!localStorage.getItem('angkasa_booth_token')) return
  try {
    await boothApi.heartbeat()
  } catch (e) {
    console.warn('Gagal mengirim heartbeat kiosk:', e)
  }
}

onMounted(async () => {
  window.addEventListener('beforeprint', onBeforePrint)
  window.addEventListener('afterprint', onAfterPrint)
  await loadKioskData()
  // Sesi yang tertinggal (refresh / timeout) dilanjutkan, bukan digagalkan.
  if (!authRequired.value) {
    await resumeSession()
  }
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
  if (heartbeatTimer) clearInterval(heartbeatTimer)
  disposeCamera()
})
</script>

<style src="../styles/kiosk-print.css"></style>