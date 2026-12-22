import { ref, computed } from 'vue'
import { showToast } from '@/composables/usePhotobooth'
import { photoCropRect, photoSlotAspect, resolveGeometrySlots } from '@/composables/useFrameSlots'
import { useFrameArtwork } from '@/composables/useFrameArtwork'
import {
  CAPTURE_FAILURE_TOAST_COOLDOWN_MS,
  canTriggerCapture,
  planCaptureFailure,
  resolveCaptureSource,
  runCaptureSequence,
  shouldFallbackToDemo
} from '@/utils/captureFlow'

// Jeda sebelum hitung mundur otomatis hidup lagi setelah pengguna menekan Batal.
const CANCEL_RESTART_DELAY_MS = 3000

export function useKioskCamera({
  stage,
  selectedPreset,
  frameGeometry,
  captureMode,
  selectedShutterDuration,
  shutterDurationOptions,
  capturedPhotos,
  firstSessionPhotos,
  retakeSessionPhotos,
  selectedPhotos
}) {
  const currentPose = ref(1)
  const countdown = ref(0)
  const isFlashing = ref(false)
  // Tahap "mengunci fokus": viewfinder zoom + blur, reticle fokus muncul (desain Booth 06).
  const isFocusLocking = ref(false)
  const focusZoom = ref(1)
  const isReviewingPose = ref(false)
  const currentCapturedPosePhoto = ref(null)

  let poseCountdownInterval = null
  let poseCountdownTimer = null
  let autoConfirmTimer = null
  let captureBusy = false
  let captureFailures = 0
  // null = belum pernah toast; throttle harus monotonik supaya tidak reset tiap jepretan sukses.
  let lastCaptureFailureToastAt = null

  // Real-Time Camera State
  const videoElement = ref(null)
  const mediaStream = ref(null)
  const isWebcamActive = ref(false)
  // Fallback untuk komputer tanpa webcam: frame placeholder supaya alur tetap bisa diuji.
  const isDemoMode = ref(false)
  let webcamStartPromise = null

  const captureObjectPosition = computed(() => {
    const focus = resolveGeometrySlots(frameGeometry.value, 100, 150)[0]?.slot?.focal_point || { x: 0.5, y: 0.5 }
    return `${focus.x * 100}% ${focus.y * 100}%`
  })

  // Rasio slot foto dihitung dari berkas bingkai asli, bukan dari metadata canvas.
  // Viewfinder dan hasil jepretan memakai rasio yang sama supaya tidak ada potongan
  // diam-diam antara yang dilihat pengguna dan foto yang tersimpan.
  const { artworkSize } = useFrameArtwork(() => frameGeometry.value?.url || '')
  const slotAspect = computed(() => {
    const size = artworkSize.value
    // Sebelum artwork selesai dimuat, pakai rasio template (3:2 landscape) — metadata
    // canvas bisa tidak sama dengan berkas aslinya dan bikin viewfinder sesaat tegak.
    if (size.width > 0 && size.height > 0) {
      return photoSlotAspect(selectedPreset.value?.poses || 4, frameGeometry.value, size)
    }
    return photoSlotAspect(selectedPreset.value?.poses || 4, null)
  })

  function setVideoElement(el) {
    videoElement.value = el
    const stream = mediaStream.value
    // Assign srcObject hanya kalau stream-nya beda: assignment ulang mereset decoding
    // video (readyState kembali 0) dan callback ref ini dipanggil ulang tiap render.
    if (el && stream && el.srcObject !== stream) {
      el.srcObject = stream
      el.play?.().catch(() => {})
    }
  }

  function startWebcam(options = {}) {
    // Satu getUserMedia saja: pemanggil kedua menunggu promise yang sama.
    if (webcamStartPromise) return webcamStartPromise
    webcamStartPromise = runStartWebcam(options).finally(() => {
      webcamStartPromise = null
    })
    return webcamStartPromise
  }

  async function runStartWebcam({ silent = false } = {}) {
    // Track lama selalu dilepas, tapi status aktif tidak dimatikan selama getUserMedia
    // pending: overlay "kamera belum tersedia" tidak boleh berkedip saat restart/recovery.
    stopWebcamTracks()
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
        // Webcam hidup → mode demo tidak dipakai lagi.
        isDemoMode.value = false

        if (videoElement.value) {
          videoElement.value.srcObject = stream
          videoElement.value.play?.().catch(() => {})
        }
        if (!silent) showToast('Kamera webcam real-time aktif!')
        return true
      }
    } catch (err) {
      console.warn('Webcam permission not granted or device not available:', err)
      isWebcamActive.value = false
      if (!silent) showToast('Kamera tidak tersedia. Izinkan akses webcam untuk mengambil pose.', 'warning')
    }
    return false
  }

  function stopWebcamTracks() {
    if (mediaStream.value) {
      mediaStream.value.getTracks().forEach(track => track.stop())
      mediaStream.value = null
    }
  }

  function stopWebcam() {
    stopWebcamTracks()
    // Lepas srcObject supaya video tidak menampilkan frame beku setelah dimatikan.
    if (videoElement.value) videoElement.value.srcObject = null
    isWebcamActive.value = false
  }

  function toggleCameraSource() {
    if (isWebcamActive.value) {
      stopWebcam()
      showToast('Kamera dimatikan.', 'info')
      return
    }
    startWebcam().then((started) => {
      // Webcam gagal dibuka: jangan dead-end, pakai Mode Demo supaya alur jalan.
      if (!started) {
        enableDemoMode({ notify: false })
        showToast('Kamera tidak tersedia — memakai Mode Demo (foto contoh).', 'warning', 3000)
      }
    })
  }

  // Aktifkan mode demo: pakai frame placeholder, tidak butuh webcam.
  function enableDemoMode({ notify = true } = {}) {
    isDemoMode.value = true
    // Kamera yang tidak mengirim frame tidak ada gunanya: matikan stream-nya.
    if (isWebcamActive.value) stopWebcam()
    if (notify) showToast('Mode demo aktif: memakai foto contoh (tanpa kamera).', 'info', 2500)
    if (stage.value === 'camera' && !isReviewingPose.value) {
      schedulePoseCountdown(800)
    }
  }

  function disableDemoMode() {
    isDemoMode.value = false
  }

  async function startCameraStage() {
    if (!selectedPreset.value) return
    stopPoseCountdown()
    clearAutoConfirm()
    capturedPhotos.value = []
    currentPose.value = 1
    isReviewingPose.value = false
    currentCapturedPosePhoto.value = null
    countdown.value = 0
    resetCaptureFailures()
    stage.value = 'camera'

    await startWebcam()
    if (!isWebcamActive.value) {
      // Tidak ada webcam / izin ditolak: jangan kunci alur, pakai Mode Demo.
      enableDemoMode({ notify: false })
      showToast('Kamera tidak tersedia — memakai Mode Demo (foto contoh).', 'warning', 3000)
    }
    const source = resolveCaptureSource({ isWebcamActive: isWebcamActive.value, isDemoMode: isDemoMode.value })
    if (!source) {
      showToast('Kamera belum tersedia. Buka webcam atau pilih Mode Demo untuk lanjut.', 'warning')
      return
    }

    // Jangan mulai hitung mundur sebelum frame pertama benar-benar tampil.
    if (source === 'webcam') {
      const ready = await waitForVideoReady(5000)
      if (!ready && stage.value === 'camera' && !isReviewingPose.value) {
        // Device dibuka tapi tidak mengirim frame (kamera virtual/dummy, atau dipakai app lain):
        // beralih ke mode demo supaya alur tetap bisa diuji, jangan macet.
        enableDemoMode({ notify: false })
        showToast('Kamera tidak mengirim gambar — beralih ke Mode Demo.', 'warning', 3000)
      }
    }
    // shortcut: jangan hidupkan countdown bila sesi sudah keluar dari stage kamera.
    if (stage.value !== 'camera' || isReviewingPose.value) return
    schedulePoseCountdown(800)
  }

  function stopPoseCountdown() {
    if (poseCountdownInterval) {
      clearInterval(poseCountdownInterval)
      poseCountdownInterval = null
    }
    clearPoseCountdownTimer()
  }

  function clearPoseCountdownTimer() {
    if (poseCountdownTimer) {
      clearTimeout(poseCountdownTimer)
      poseCountdownTimer = null
    }
  }

  function schedulePoseCountdown(delayMs) {
    clearPoseCountdownTimer()
    poseCountdownTimer = setTimeout(() => {
      poseCountdownTimer = null
      if (stage.value !== 'camera' || isReviewingPose.value) return
      startPoseCountdown()
    }, delayMs)
  }

  // Batalkan hitung mundur jepretan, tapi mode auto tidak boleh mati senyap:
  // hitung mundur hidup lagi setelah jeda pendek (tombol Jepret tetap tersedia).
  function cancelPoseCountdown() {
    stopPoseCountdown()
    clearAutoConfirm()
    countdown.value = 0
    schedulePoseCountdown(CANCEL_RESTART_DELAY_MS)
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

  // Restart hitung mundur hanya bila view masih di stage kamera dan tidak sedang review.
  function restartCountdownIfCameraStage() {
    if (stage.value === 'camera' && !isReviewingPose.value) startPoseCountdown()
  }

  function resetCaptureFailures() {
    captureFailures = 0
    lastCaptureFailureToastAt = null
  }

  // Tunggu frame kamera siap (videoWidth + readyState) agar jepretan cepat tidak gagal.
  async function waitForVideoReady(timeoutMs = 3000) {
    const deadline = Date.now() + timeoutMs
    while (Date.now() < deadline) {
      const video = videoElement.value
      if (video && video.videoWidth > 0 && video.readyState >= 2) return true
      await new Promise(resolve => setTimeout(resolve, 100))
    }
    const video = videoElement.value
    return Boolean(video && video.videoWidth > 0 && video.readyState >= 2)
  }

  function captureFrameFromWebcam() {
    const video = videoElement.value
    // readyState < 2 berarti belum ada frame yang bisa digambar (hanya metadata).
    if (isWebcamActive.value && video && video.videoWidth && video.readyState >= 2) {
      // Potong sumber kamera memakai rasio slot 4R yang sama dengan preview besar & kanvas cetak.
      const crop = photoCropRect(video.videoWidth, video.videoHeight, selectedPreset.value?.poses || 4, frameGeometry.value, slotAspect.value)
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

  // Frame placeholder untuk mode demo (komputer tanpa webcam).
  function renderDemoFrame() {
    const source = document.createElement('canvas')
    source.width = 1200
    source.height = 800
    const ctx = source.getContext('2d')
    if (!ctx) return null

    const gradient = ctx.createLinearGradient(0, 0, source.width, source.height)
    gradient.addColorStop(0, '#15102f')
    gradient.addColorStop(1, '#5854a6')
    ctx.fillStyle = gradient
    ctx.fillRect(0, 0, source.width, source.height)

    ctx.fillStyle = 'rgba(255,255,255,0.92)'
    ctx.textAlign = 'center'
    ctx.textBaseline = 'middle'
    ctx.font = 'bold 220px "Plus Jakarta Sans", sans-serif'
    ctx.fillText(String(currentPose.value), source.width / 2, source.height / 2 - 70)
    ctx.font = 'bold 40px "Plus Jakarta Sans", sans-serif'
    ctx.fillText('MODE DEMO — TANPA KAMERA', source.width / 2, source.height / 2 + 120)

    // Potong dengan rasio slot yang sama seperti jepretan webcam.
    const crop = photoCropRect(source.width, source.height, selectedPreset.value?.poses || 4, frameGeometry.value, slotAspect.value)
    const cropWidth = crop.width > 0 ? crop.width : source.width
    const cropHeight = crop.height > 0 ? crop.height : source.height
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(cropWidth)
    canvas.height = Math.round(cropHeight)
    const out = canvas.getContext('2d')
    if (!out) return null
    out.drawImage(
      source, crop.x, crop.y, cropWidth, cropHeight, 0, 0, canvas.width, canvas.height
    )
    return canvas.toDataURL('image/jpeg', 0.95)
  }

  function captureFrame() {
    return isDemoMode.value ? renderDemoFrame() : captureFrameFromWebcam()
  }

  // Efek jepretan sesuai desain Booth 06: zoom + blur saat mengunci fokus,
  // lalu fokus tajam + kilat, lalu foto masuk ke strip.
  async function playCaptureSequence(photo) {
    await runCaptureSequence({
      onFocusLock: () => {
        isFocusLocking.value = true
        focusZoom.value = 1.13
      },
      onFocusSnap: () => {
        focusZoom.value = 1.08
        isFocusLocking.value = false
      },
      onFlash: () => {
        isFlashing.value = true
      },
      onCaptured: () => {
        currentCapturedPosePhoto.value = photo
        isFlashing.value = false
        focusZoom.value = 1
        isReviewingPose.value = true
      }
    })
  }

  async function triggerShutterFlash() {
    if (captureBusy || isReviewingPose.value) return
    captureBusy = true
    stopPoseCountdown()
    countdown.value = 0

    try {
      const source = resolveCaptureSource({ isWebcamActive: isWebcamActive.value, isDemoMode: isDemoMode.value })
      if (!source) {
        const now = Date.now()
        if (lastCaptureFailureToastAt == null || now - lastCaptureFailureToastAt >= CAPTURE_FAILURE_TOAST_COOLDOWN_MS) {
          lastCaptureFailureToastAt = now
          showToast('Kamera belum aktif. Buka webcam atau pilih Mode Demo.', 'error')
        }
        restartCountdownIfCameraStage()
        return
      }

      // Kamera bisa belum siap saat pengguna menjepret dengan cepat: tunggu frame
      // pertama supaya hasil tidak kosong dan mode otomatis tetap jalan.
      const ready = source === 'webcam' ? await waitForVideoReady(1000) : true
      if (shouldFallbackToDemo({ source, ready })) {
        // Device terbuka tapi tidak mengirim frame sama sekali (kamera virtual/dummy):
        // jepret via Mode Demo sekarang, jangan tunggu 3× gagal.
        enableDemoMode({ notify: false })
        showToast('Kamera tidak mengirim gambar — memakai Mode Demo.', 'warning', 2500)
        const demoPhoto = captureFrame()
        if (demoPhoto) {
          captureFailures = 0
          await playCaptureSequence(demoPhoto)
          if (captureMode.value === 'auto') {
            clearAutoConfirm()
            autoConfirmTimer = setTimeout(() => confirmCurrentPose(), 1200)
          }
          return
        }
      }
      const photo = ready ? captureFrame() : null
      if (!photo) {
        const failure = planCaptureFailure({
          captureFailures,
          isWebcamActive: Boolean(source),
          lastFailureToastAt: lastCaptureFailureToastAt
        })
        captureFailures = failure.captureFailures
        const video = videoElement.value
        console.warn('Kamera belum siap untuk jepret:', JSON.stringify({
          sumber: source,
          ready,
          demo: isDemoMode.value,
          adaVideo: Boolean(video),
          lebar: video?.videoWidth || 0,
          tinggi: video?.videoHeight || 0,
          readyState: video?.readyState ?? -1,
          paused: video?.paused ?? null,
          currentTime: video?.currentTime ?? null,
          webcamAktif: isWebcamActive.value,
          adaStream: Boolean(mediaStream.value),
          percobaan: captureFailures
        }))

        // 1-2 kegagalan pertama: cukup diam-diam restart, toast baru setelah batas.
        if (failure.shouldToast) {
          lastCaptureFailureToastAt = failure.nextToastAt
          showToast(
            source === 'demo' ? 'Foto contoh gagal dibuat, mencoba lagi...' : 'Kamera belum menghasilkan gambar, mencoba lagi...',
            'warning', 1800
          )
        }

        if (failure.canRetry) {
          restartCountdownIfCameraStage()
          return
        }

        if (failure.shouldRecoverStream) {
          // shortcut: setelah N kegagalan beruntun, coba pulihkan stream sekali lalu mulai siklus hitung baru.
          const recovered = await startWebcam({ silent: true })
          const recoveredReady = recovered ? await waitForVideoReady(2000) : false
          captureFailures = 0
          if (!recoveredReady) {
            // Timestamp toast tidak di-reset di sini: cooldown harus monotonik supaya
            // satu siklus kegagalan tidak memunculkan toast berulang.
            lastCaptureFailureToastAt = Date.now()
            // Kamera tetap tidak merespons → jangan biarkan pengguna terkunci di sini.
            enableDemoMode({ notify: false })
            showToast('Kamera tidak merespons — beralih ke Mode Demo.', 'error', 2500)
          }
          restartCountdownIfCameraStage()
          return
        }

        // Kamera bisa jadi nonaktif saat await (reset/dispose); jangan lanjut ke jalur sukses.
        restartCountdownIfCameraStage()
        return
      }

      captureFailures = 0
      await playCaptureSequence(photo)
      if (captureMode.value === 'auto') {
        clearAutoConfirm()
        autoConfirmTimer = setTimeout(() => confirmCurrentPose(), 1200)
      }
    } catch (err) {
      console.warn('Gagal mengambil frame kamera:', err)
      resetCaptureFailures()
      showToast('Gagal mengambil foto. Coba jepret lagi.', 'error')
      restartCountdownIfCameraStage()
    } finally {
      captureBusy = false
      // Efek fokus tidak boleh menggantung kalau urutan jepretan terputus.
      isFocusLocking.value = false
      focusZoom.value = 1
    }
  }

  function takeManualPhoto() {
    // Jangan bunuh countdown saat capture masih sibuk/review; biarkan state saat ini tetap valid.
    if (!canTriggerCapture({ captureBusy, isReviewingPose: isReviewingPose.value })) return
    stopPoseCountdown()
    countdown.value = 0
    triggerShutterFlash()
  }

  function retakeCurrentPose() {
    clearAutoConfirm()
    currentCapturedPosePhoto.value = null
    isReviewingPose.value = false
    resetCaptureFailures()
    showToast(`Mengulang pose ${currentPose.value}. Bersiap!`, 'info', 1500)
    schedulePoseCountdown(600)
  }

  async function confirmCurrentPose() {
    if (!currentCapturedPosePhoto.value) return
    clearAutoConfirm()

    const poseIndex = currentPose.value - 1
    capturedPhotos.value[poseIndex] = currentCapturedPosePhoto.value
    currentCapturedPosePhoto.value = null
    isReviewingPose.value = false
    resetCaptureFailures()

    if (currentPose.value < selectedPreset.value.poses) {
      currentPose.value++
      showToast(`Pose ${currentPose.value - 1} tersimpan! Bersiap pose ${currentPose.value}...`, 'success', 1500)
      schedulePoseCountdown(1000)
    } else {
      // Selesai semua pose — sesi dibuat hanya setelah tombol Lanjutkan.
      stopWebcam()
      const shot = capturedPhotos.value.slice()
      if (firstSessionPhotos.value.length) {
        retakeSessionPhotos.value = shot
      } else {
        firstSessionPhotos.value = shot
      }
      selectedPhotos.value = []
      stage.value = 'photos-ready'
      showToast('Semua pose berhasil diambil!')
    }
  }

  function retakePhotos() {
    if (poseCountdownInterval) {
      clearInterval(poseCountdownInterval)
      poseCountdownInterval = null
    }
    clearPoseCountdownTimer()
    countdown.value = 0
    capturedPhotos.value = []
    // Pilihan lama dibuang supaya preview strip mengikuti foto yang sedang diambil.
    selectedPhotos.value = []
    currentPose.value = 1
    currentCapturedPosePhoto.value = null
    isReviewingPose.value = false
    resetCaptureFailures()
    startCameraStage()
    showToast('Mengulang sesi foto. Bersiap untuk pose 1!', 'info', 2500)
  }

  // Reset milik alur sesi (dipanggil resetSession di useKioskPayment).
  function resetPoseState() {
    stopPoseCountdown()
    clearAutoConfirm()
    stopWebcam()
    isReviewingPose.value = false
    currentCapturedPosePhoto.value = null
    currentPose.value = 1
    countdown.value = 0
    capturedPhotos.value = []
    firstSessionPhotos.value = []
    retakeSessionPhotos.value = []
    selectedPhotos.value = []
    resetCaptureFailures()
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

  function disposeCamera() {
    stopPoseCountdown()
    clearAutoConfirm()
    stopWebcam()
  }

  return {
    // state
    currentPose,
    countdown,
    isFlashing,
    isFocusLocking,
    focusZoom,
    isReviewingPose,
    currentCapturedPosePhoto,
    videoElement,
    mediaStream,
    isWebcamActive,
    isDemoMode,
    captureObjectPosition,
    slotAspect,
    // action
    setVideoElement,
    startWebcam,
    stopWebcam,
    toggleCameraSource,
    enableDemoMode,
    disableDemoMode,
    startCameraStage,
    schedulePoseCountdown,
    cancelPoseCountdown,
    takeManualPhoto,
    retakeCurrentPose,
    confirmCurrentPose,
    retakePhotos,
    resetPoseState,
    downloadCapturedStrip,
    disposeCamera
  }
}
