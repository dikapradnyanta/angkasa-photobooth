
<template>
  <div class="min-h-screen bg-surface flex flex-col select-none relative overflow-hidden">
    <!-- Ethereal Ambient Gradient Background Blobs -->

    <!-- Top Terminal Kiosk Bar -->
    <header class="w-full px-8 py-5 flex items-center justify-between z-20 bg-surface-container-lowest/60 backdrop-blur-md border-b border-surface-container-high/50 shadow-soft-sm">
      <div class="flex items-center gap-3">
        <router-link to="/" class="flex items-center gap-2.5 group">
          <div class="w-10 h-10 rounded-full bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm transition-transform shrink-0 flex items-center justify-center text-primary">
            <AngkasaLogo :size="28" />
          </div>
          <div>
            <span class="text-base font-bold text-primary tracking-tight block">Angkasa</span>
            <span class="text-[11px] font-bold text-secondary block -mt-0.5">Photostudio Kiosk</span>
          </div>
        </router-link>
      </div>

      <!-- Kiosk Status Indicators -->
      <div class="flex items-center gap-3">
        <div class="hidden sm:flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface-container-lowest/80 border border-surface-container-high/60 shadow-xs text-xs">
          <span class="material-symbols-outlined text-[16px] text-on-surface-variant">storefront</span>
          <span class="text-on-surface-variant font-medium">{{ boothLabel }}</span>
        </div>

        <div class="flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface-container-lowest/80 border border-surface-container-high/60 shadow-xs text-xs">
          <span class="w-2 h-2 rounded-full" :class="kioskStatus?.isOnline ? 'bg-success ' : 'bg-warning'"></span>
          <span class="text-primary font-bold">{{ kioskStatus?.isOnline ? 'Booth Online' : 'Booth Offline' }}</span>
        </div>

        <!-- Exit to Landing -->
        <a
          :href="dashboardUrl"
          class="inline-flex min-h-11 items-center rounded-full bg-surface-container-low px-4 text-xs font-semibold text-primary transition-colors hover:bg-surface-container border border-surface-container-high/60"
        >
          Keluar Kiosk
        </a>
      </div>
    </header>

    <div
      v-if="authRequired"
      class="mx-8 mt-4 z-20 flex flex-col items-center gap-3 rounded-2xl border border-warning-container bg-warning-container px-6 py-4 text-center"
    >
      <p class="text-xs font-semibold text-on-warning-container">
        Sesi kiosk belum terhubung. Buka kiosk dari dashboard agar kredensial booth tersedia.
      </p>
      <a :href="dashboardUrl" class="px-4 py-2 rounded-full bg-warning text-on-primary text-xs font-bold">
        Buka Dashboard
      </a>
    </div>

    <!-- Main Kiosk Body -->
    <main class="flex-1 w-full max-w-6xl mx-auto px-6 py-8 flex flex-col justify-center items-center relative z-10">

      <!-- ================= 1. STAGE: IDLE ================= -->
      <div
        v-if="stage === 'idle'"
        class="w-full flex flex-col items-center justify-between text-center py-6 cursor-pointer"
        @click="stage = 'select-preset'"
      >
        <div class="mb-6">
          <h1 class="text-4xl lg:text-6xl font-light text-primary tracking-tight max-w-3xl leading-tight">
            Abadikan Momen Manismu <br />
            <span class="text-secondary font-normal">di Angkasa Photobooth</span>
          </h1>
        </div>

        <!-- Floating Photostrip Display -->
        <div class="relative w-full max-w-xl h-72 flex items-center justify-center my-6">
          <div class="absolute -left-4 sm:left-12 top-2 w-44 bg-surface-container-lowest p-3 rounded-2xl shadow-soft-xl -rotate-6 transform transition-transform duration-500 border border-surface-container-high">
            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-14 h-5 bg-secondary-fixed/80 -rotate-2 rounded-xs shadow-xs"></div>
            <div class="space-y-1.5">
              <div class="w-full h-24 rounded-xl overflow-hidden bg-surface-container flex items-center justify-center">
                <span class="material-symbols-outlined text-on-surface-variant/40 text-3xl">photo_camera</span>
              </div>
              <div class="w-full h-24 rounded-xl overflow-hidden bg-surface-container flex items-center justify-center">
                <span class="material-symbols-outlined text-on-surface-variant/40 text-3xl">photo_camera</span>
              </div>
            </div>
          </div>

          <div class="absolute right-0 sm:right-16 top-6 w-44 bg-surface-container-lowest p-3 rounded-2xl shadow-soft-xl rotate-6 transform transition-transform duration-500 border border-secondary/30 z-10">
            <div class="absolute -top-3 left-1/2 -translate-x-1/2 w-14 h-5 bg-primary-fixed/80 rotate-2 rounded-xs shadow-xs"></div>
            <div class="space-y-1.5">
              <div class="w-full h-24 rounded-xl overflow-hidden bg-surface-container flex items-center justify-center">
                <span class="material-symbols-outlined text-on-surface-variant/40 text-3xl">photo_camera</span>
              </div>
              <div class="w-full h-24 rounded-xl overflow-hidden bg-surface-container flex items-center justify-center">
                <span class="material-symbols-outlined text-on-surface-variant/40 text-3xl">photo_camera</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Big Pulsing Touch CTA -->
        <button
          type="button"
          @click.stop="stage = 'select-preset'"
          class="group/slide relative mt-6 min-h-11 rounded-full border border-surface-container-high bg-surface-container-lowest p-2 text-base font-semibold text-primary shadow-soft-xl"
        >
          <span class="absolute left-0 top-0 flex h-full w-12 items-center justify-end rounded-full bg-primary-container transition-[width] duration-200 ease-out group-hover/slide:w-full group-active/slide:w-full group-focus-visible/slide:w-full">
            <span class="material-symbols-outlined mr-3 text-[20px] text-on-primary">arrow_forward</span>
          </span>
          <span class="relative left-4 z-10 flex items-center gap-2 whitespace-nowrap px-8 transition-[left,color] duration-200 ease-out group-hover/slide:-left-3 group-hover/slide:text-on-primary group-active/slide:-left-3 group-active/slide:text-on-primary group-focus-visible/slide:-left-3 group-focus-visible/slide:text-on-primary">
            <span class="material-symbols-outlined text-[20px]">touch_app</span>
            <span>Sentuh Layar untuk Mulai Foto</span>
          </span>
        </button>
      </div>

      <!-- ================= 2. STAGE: SELECT PRESET & FRAME ================= -->
      <div v-else-if="stage === 'select-preset'" class="w-full max-w-5xl">
        <div class="text-center mb-6">
          <h2 class="text-3xl font-light text-primary">Pilih Paket & Desain Frame</h2>
          <p class="text-xs text-on-surface-variant mt-1">Tentukan paket foto, durasi timer shutter, dan frame sebelum kamera dimulai</p>
        </div>

        <!-- Pilihan Bentuk & Paket Format Foto -->
        <div class="mb-6">
          <div v-if="presets.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
              v-for="item in presets"
              :key="item.id"
              @click="selectPreset(item)"
              class="p-4 rounded-2xl bg-surface-container-lowest border transition-colors cursor-pointer flex flex-col justify-between group"
              :class="selectedPreset?.id === item.id ? 'ring-2 ring-secondary border-secondary bg-secondary-fixed/15 shadow-soft-md' : 'border-surface-container-high/60 shadow-soft-sm hover:border-secondary/60'"
            >
              <div>
                <div class="w-full h-28 rounded-2xl overflow-hidden mb-3 bg-surface-container flex items-center justify-center">
                  <img v-if="item.previewImage" :src="item.previewImage" :alt="item.name" class="w-full h-full object-cover transition-transform duration-300" />
                  <span v-else class="material-symbols-outlined text-on-surface-variant/40 text-4xl">photo_camera</span>
                </div>
                <div class="flex items-center justify-between gap-1 mb-1.5">
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-secondary-fixed text-on-secondary-fixed">
                    {{ item.category }}
                  </span>
                  <span class="text-[11px] font-bold text-secondary">{{ item.poses }} Pose</span>
                </div>
                <h4 class="text-sm font-bold text-primary mb-1">{{ item.name }}</h4>
                <p class="text-[11px] text-on-surface-variant leading-relaxed line-clamp-2 mb-3">{{ item.description }}</p>
              </div>

              <div class="pt-2.5 border-t border-surface-container-high/60 flex items-center justify-between">
                <div>
                  <span class="text-[11px] text-on-surface-variant block font-bold">Biaya</span>
                  <span class="text-sm font-bold text-primary">{{ formatRupiah(item.price) }}</span>
                </div>
                <div
                  class="w-6 h-6 rounded-full flex items-center justify-center transition-colors"
                  :class="selectedPreset?.id === item.id ? 'bg-secondary text-on-primary' : 'bg-surface-container text-on-surface-variant'"
                >
                  <span class="material-symbols-outlined text-[14px]">check</span>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="p-8 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 text-center text-xs text-on-surface-variant">
            <span class="material-symbols-outlined text-3xl text-secondary block mb-2">inventory_2</span>
            <p class="font-semibold text-primary mb-1">Belum ada preset dari server</p>
            <p class="mb-3">Muat ulang setelah koneksi ke API tersedia.</p>
            <button @click="loadKioskData" class="inline-flex min-h-11 items-center rounded-full bg-surface-container px-5 text-primary font-semibold transition-colors hover:bg-surface-container-high cursor-pointer">Muat Ulang</button>
          </div>
        </div>

        <!-- Pilihan Durasi Shutter Timer -->
        <div class="p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-secondary text-[20px]">timer</span>
            <div>
              <h3 class="text-xs font-bold text-primary">Durasi Timer Shutter</h3>
              <p class="text-xs text-on-surface-variant">Pilih jeda hitung mundur sebelum kamera menjepret</p>
            </div>
          </div>
          <div class="flex items-center gap-2 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60">
            <button
              v-for="opt in shutterDurationOptions"
              :key="opt.value"
              type="button"
              @click="selectedShutterDuration = opt.value"
              class="min-h-11 px-4 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
              :class="selectedShutterDuration === opt.value ? 'bg-secondary text-on-primary shadow-soft-xs' : 'text-primary hover:bg-surface-container'"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>

        <!-- Pilihan Mode Pengambilan Foto -->
        <div class="p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-secondary text-[20px]">photo_camera</span>
            <div>
              <h3 class="text-xs font-bold text-primary">Mode Pengambilan Foto</h3>
              <p class="text-xs text-on-surface-variant">Review tiap pose, atau langsung lanjut otomatis</p>
              <p v-if="captureMode === 'auto'" class="mt-1 text-xs font-semibold text-warning">Mode otomatis tidak bisa mengulang pose.</p>
            </div>
          </div>
          <div class="flex items-center gap-2 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60">
            <button
              v-for="opt in captureModeOptions"
              :key="opt.value"
              type="button"
              @click="captureMode = opt.value"
              class="min-h-11 px-4 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
              :class="captureMode === opt.value ? 'bg-secondary text-on-primary shadow-soft-xs' : 'text-primary hover:bg-surface-container'"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>

        <!-- Pilihan Frame Aktif -->
        <div class="p-5 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6">
          <div class="flex items-center justify-between gap-4 mb-3">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]">palette</span>
              <div>
                <h3 class="text-xs font-bold text-primary">Pilih Desain Frame</h3>
                <p class="text-xs text-on-surface-variant">Pilih template frame yang ingin digunakan</p>
              </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-secondary-fixed text-primary">
              {{ activeFrameName }}
            </span>
          </div>

          <div v-if="frameOptions.length > 1" class="flex gap-2 overflow-x-auto pb-2 mb-3">
            <button
              v-for="option in frameOptions"
              :key="option.asset_id"
              type="button"
              @click="selectedFrameId = option.asset_id"
              class="flex shrink-0 items-center gap-2.5 rounded-xl border px-3 py-2 text-left transition-colors cursor-pointer"
              :class="selectedFrameId === option.asset_id ? 'border-secondary bg-secondary-fixed/20 shadow-soft-xs' : 'border-surface-container-high/60 bg-surface-container-lowest hover:border-secondary/60'"
            >
              <img :src="option.url" :alt="option.name" class="h-10 w-8 rounded-none object-cover" />
              <span class="text-xs font-bold text-primary">{{ option.name }}</span>
            </button>
          </div>

          <div class="rounded-2xl border border-surface-container-high/60 bg-surface-container-low p-3 flex justify-center">
            <FramePreview
              v-if="frameGeometry?.url"
              :image-url="frameGeometry.url"
              :geometry="frameGeometry"
            />
            <p v-else class="py-8 text-center text-xs text-on-surface-variant">Belum ada frame aktif pada preset ini.</p>
          </div>
        </div>

        <div class="flex items-center justify-between">
          <button
            @click="stage = 'idle'"
            class="min-h-11 px-6 rounded-full bg-surface-container-low text-xs font-semibold text-primary transition-colors hover:bg-surface-container cursor-pointer"
          >
            Kembali
          </button>

          <button
            @click="startCameraStage"
            :disabled="!selectedPreset"
            class="box-border flex h-11 items-center justify-center gap-2 rounded-xl border-b-4 border-solid border-primary bg-primary-container px-5 text-xs font-bold text-on-primary shadow-soft-md transition-[border-color,background-color] duration-200 hover:bg-primary active:border-b-0 active:border-t-4 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <span>Mulai Foto Studio</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </div>
      </div>

      <!-- ================= 3. STAGE: CAMERA REAL-TIME COUNTDOWN & REVIEW ================= -->
      <div v-else-if="stage === 'camera'" class="w-full max-w-5xl flex flex-col items-center">
        <!-- Flash Effect Overlay -->
        <div
          v-if="isFlashing"
          class="fixed inset-0 bg-surface-container-lowest z-[999] pointer-events-none transition-opacity duration-150"
        ></div>

        <!-- Camera Header Info -->
        <div class="w-full flex items-center justify-between mb-3 px-2">
          <div class="flex items-center gap-3">
            <span class="relative flex h-3 w-3">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-error opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-error"></span>
            </span>
            <span class="text-xs font-bold text-primary">
              {{ isWebcamActive ? 'LIVE WEBCAM REAL-TIME' : 'KAMERA BELUM AKTIF' }}
            </span>
            <span v-if="isWebcamActive" class="px-2 py-0.5 rounded-full bg-success-container text-on-success-container text-[11px] font-bold">
              Mirror HD
            </span>
          </div>

          <div class="flex items-center gap-4">
            <span class="text-sm font-bold text-secondary">Pose {{ currentPose }} dari {{ selectedPreset.poses }}</span>
            <button
              v-if="!isReviewingPose"
              @click="toggleCameraSource"
              class="px-3 py-1 rounded-full bg-surface-container text-[11px] font-semibold text-primary hover:bg-surface-container-high transition-colors flex items-center gap-1.5 cursor-pointer"
              title="Nyalakan atau matikan kamera"
            >
              <span class="material-symbols-outlined text-[14px]">videocam</span>
              <span>{{ isWebcamActive ? 'Matikan Kamera' : 'Buka Webcam' }}</span>
            </button>
          </div>
        </div>

        <!-- Side-by-Side: Big Camera Preview on Left, 1-Strip Preview on Right -->
        <div class="w-full flex flex-col lg:flex-row items-center lg:items-start justify-center gap-5">
          <!-- Camera Viewfinder Box -->
          <div
            class="relative flex-1 w-full max-w-[720px] rounded-2xl overflow-hidden bg-ink shadow-soft-xl border-4 border-surface-container-lowest flex items-center justify-center"
            :style="{ aspectRatio: captureAspect }"
          >

            <!-- Real-Time Video Element (Mirrored horizontally like a selfie mirror) -->
            <video
              v-show="isWebcamActive && !isReviewingPose"
              ref="videoElement"
              autoplay
              playsinline
              muted
              class="w-full h-full object-cover transform -scale-x-100"
              :style="{ objectPosition: captureObjectPosition }"
            ></video>

            <!-- Review Mode Frozen Frame -->
            <div v-if="isReviewingPose && currentCapturedPosePhoto" class="relative w-full h-full flex items-center justify-center bg-black">
              <img :src="currentCapturedPosePhoto" alt="Hasil Foto Pose" class="w-full h-full object-contain" />
              <div class="absolute top-4 left-4 px-3.5 py-1.5 rounded-full bg-secondary text-on-primary text-xs font-bold shadow-soft-md flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                <span>Pose {{ currentPose }} Berhasil Diambil</span>
              </div>
            </div>

            <div v-if="!isWebcamActive && !isReviewingPose" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-center px-6">
              <span class="material-symbols-outlined text-on-surface-variant/50 text-5xl">videocam_off</span>
              <p class="text-xs text-on-surface-variant">Kamera belum tersedia. Tekan <strong class="text-primary">Buka Webcam</strong> untuk mulai mengambil pose.</p>
            </div>

            <!-- Viewfinder Rule of Thirds Grid Overlay -->
            <div v-if="!isReviewingPose" class="absolute inset-0 pointer-events-none grid grid-cols-3 grid-rows-3 opacity-25 border border-surface-container-lowest/20">
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div class="border-b border-surface-container-lowest/30"></div>
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div class="border-b border-surface-container-lowest/30"></div>
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div class="border-r border-b border-surface-container-lowest/30"></div>
              <div></div>
            </div>

            <!-- Camera Status Badge -->
            <div v-if="!isReviewingPose" class="absolute top-4 left-4 px-3 py-1 rounded-full bg-black/50 backdrop-blur-md text-on-primary text-[11px] flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-error"></span>
              <span>REC 60FPS</span>
            </div>

            <!-- Gentle Countdown Breathing Pulse (> 3 seconds) -->
            <div
              v-if="countdown > 3 && !isReviewingPose"
              class="absolute inset-0 flex items-center justify-center bg-black/25 backdrop-blur-xs z-30"
            >
              <div class="px-6 py-3 rounded-full bg-surface-container-lowest/90 backdrop-blur-md border border-secondary shadow-soft-xl flex items-center gap-3">
                <span class="material-symbols-outlined text-secondary text-[22px]">photo_camera</span>
                <span class="text-sm font-bold text-primary">Siap-siap berpose... ({{ countdown }}s)</span>
              </div>
            </div>

            <!-- Big Bold Bouncy Countdown (<= 3 seconds) -->
            <div
              v-if="countdown > 0 && countdown <= 3 && !isReviewingPose"
              class="absolute inset-0 flex items-center justify-center bg-black/35 backdrop-blur-xs z-30"
            >
              <div class="w-32 h-32 rounded-full bg-primary-container/95 text-on-primary flex items-center justify-center text-6xl font-bold shadow-soft-xl border-4 border-secondary">
                {{ countdown }}
              </div>
            </div>

            <div
              v-if="countdown === 0 && !isFlashing && !isReviewingPose"
              class="absolute bottom-6 px-6 py-2 rounded-full bg-black/60 text-on-primary text-xs font-semibold backdrop-blur-md"
            >
              Bersiap untuk jepretan... Senyum ke arah lensa!
            </div>
          </div>

          <!-- Pratinjau 1 Strip Card (Right) -->
          <div
            class="w-full sm:w-[180px] shrink-0 rounded-2xl bg-surface-container-lowest p-3 shadow-soft-xl border border-surface-container-high/60 flex flex-col items-center"
          >
            <div class="w-full text-center mb-1.5 pb-1.5 border-b border-surface-container-high/60">
              <p class="text-[11px] font-bold text-secondary">Preview</p>
            </div>
            <div class="overflow-hidden rounded-xl border border-surface-container-high/80 bg-surface [&>div]:justify-start">
              <Print4RCanvas
                :photos="displayPhotos"
                :frame-color="frameBg"
                :filter-css="decorFilterCss"
                :layout="frameLayout"
                :frame-geometry="frameGeometry"
                :display-width="stripPreviewWidth"
                :single-strip="true"
                :strip-index="0"
                :show-crop-guide="false"
              />
            </div>
          </div>
        </div>

        <!-- Controls below camera -->
        <div class="mt-5 flex items-center justify-center gap-4">
          <!-- In Review Mode: Retake or Confirm -->
          <template v-if="isReviewingPose && captureMode === 'review'">
            <button
              @click="retakeCurrentPose"
              class="px-6 py-3.5 rounded-full bg-surface-container hover:bg-surface-container-high text-primary text-xs font-bold border border-surface-container-high/60 transition-colors flex items-center gap-2 cursor-pointer shadow-soft-sm hover:scale-102"
            >
              <span class="material-symbols-outlined text-[18px]">replay</span>
              <span>Foto Ulang Pose {{ currentPose }}</span>
            </button>

            <button
              @click="confirmCurrentPose"
              class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-105 transition-colors flex items-center gap-2 cursor-pointer"
            >
              <span>{{ currentPose < selectedPreset.poses ? `Lanjut ke Pose ${currentPose + 1}` : 'Lihat Hasil Foto' }}</span>
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
          </template>

          <div v-else-if="isReviewingPose" class="flex items-center gap-2 rounded-full bg-surface-container-low px-5 py-3 text-xs font-bold text-primary">
            <span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span>
            <span>Menyimpan Pose {{ currentPose }}...</span>
          </div>

          <!-- In Live Mode: Snap Now button -->
          <template v-else>
            <button
              @click="takeManualPhoto"
              class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-105 transition-colors flex items-center gap-2 cursor-pointer"
            >
              <span class="material-symbols-outlined text-[20px]">shutter_speed</span>
              <span>Ambil Pose {{ currentPose }} Sekarang</span>
            </button>
          </template>
        </div>
      </div>

      <!-- ================= 4. STAGE: FOTO SELESAI, BELUM ADA SESSI ================= -->
      <div v-else-if="stage === 'photos-ready'" class="w-full max-w-4xl text-center">
        <span class="text-xs font-bold text-secondary block mb-1">Semua pose tersimpan</span>
        <h2 class="text-3xl font-light text-primary mb-2">Foto siap diproses</h2>
        <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-6">Periksa hasil foto. Lanjutkan untuk membuat sesi, QR dekorasi, dan tagihan pembayaran.</p>

        <div class="flex justify-center mb-6">
          <Print4RCanvas
            class="photos-ready-preview"
            :photos="displayPhotos"
            :frame-color="frameBg"
            :filter-css="decorFilterCss"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :layout="frameLayout"
            :frame-geometry="frameGeometry"
            :display-width="320"
            :show-crop-guide="false"
            :is-interactive="false"
          />
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3">
          <button
            @click="continueAfterPhotos"
            :disabled="isContinuing"
            class="box-border flex h-11 items-center justify-center gap-2 rounded-xl border-b-4 border-solid border-primary bg-primary-container px-5 text-xs font-bold text-on-primary shadow-soft-md transition-[border-color,background-color] duration-200 hover:bg-primary active:border-b-0 active:border-t-4 disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <span>Lanjutkan</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>

          <button
            @click="retakePhotos"
            :disabled="isContinuing || !!sessionToken"
            class="px-5 py-3 rounded-full bg-surface-container hover:bg-surface-container-high text-primary text-xs font-semibold border border-surface-container-high/60 transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
          >
            <span class="material-symbols-outlined text-[16px]">replay</span>
            <span>Foto Ulang Semua</span>
          </button>
        </div>
      </div>

      <!-- ================= 5. STAGE: QR CONNECT / PILIH JALUR ================= -->
      <div v-else-if="stage === 'qr-connect'" class="w-full max-w-3xl text-center">
        <span class="text-xs font-bold text-secondary block mb-1">Foto Berhasil Diambil</span>
        <h2 class="text-3xl font-light text-primary mb-2">Pilih Jalur Cetak & Dekorasi</h2>
        <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-6">Scan QR di bawah ini dengan HP kamu atau lanjutkan dekorasi langsung di layar kiosk.</p>

        <!-- QR dengan URL dinamis ke IP lokal & QR bayar QRIS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-3xl mx-auto mb-6">
          <div class="p-6 sm:p-8 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-md flex flex-col items-center">
            <div class="mb-3 px-4 py-2 rounded-full bg-success-container text-on-success-container text-xs font-bold flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-success"></span>
              <span>Scan dari HP (WiFi yang Sama)</span>
            </div>
            <div class="p-4 bg-surface-container-lowest rounded-2xl shadow-soft-sm border border-surface-container-high mb-3">
              <img :src="mobileEditorQR" alt="QR Code Editor Mobile" class="w-44 h-44" />
            </div>
            <span class="text-[11px] font-bold text-secondary">Kode Sesi: {{ sessionCode }}</span>
            <span class="text-[11px] text-on-surface-variant mt-1">Buka di HP → dekorasi → bayar di HP / kasir</span>
          </div>

          <div class="p-6 sm:p-8 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-md flex flex-col items-center">
            <div class="mb-3 px-4 py-2 rounded-full bg-secondary-fixed text-primary text-xs font-bold flex items-center gap-2">
              <span class="material-symbols-outlined text-[16px]">qr_code_2</span>
              <span>Scan untuk Bayar QRIS</span>
            </div>
            <div class="p-4 bg-surface-container-lowest rounded-2xl shadow-soft-sm border border-surface-container-high mb-3">
              <img v-if="paymentQrUrl" :src="paymentQrUrl" alt="QRIS Angkasa" class="w-44 h-44" />
              <span v-else class="text-xs text-on-surface-variant block w-44 h-44">Menyiapkan tagihan…</span>
            </div>
            <span class="text-lg font-bold text-primary">{{ formatRupiah(selectedPreset.price) }}</span>
            <span
              class="text-[11px] font-bold mt-1"
              :class="paymentStatusLabel === 'Lunas' ? 'text-success' : 'text-secondary'"
            >
              {{ paymentStatusLabel === 'Lunas' ? 'Lunas' : 'Menunggu pembayaran' }}
            </span>
            <div v-if="paymentQrUrls.length || isSimulatedQris" class="w-full max-w-xs mt-2 text-left">
              <span class="block text-[11px] font-bold" :class="isSimulatedQris ? 'text-on-warning-container' : 'text-on-surface-variant'">
                {{ isSimulatedQris ? 'Payload QRIS simulasi (lokal)' : 'URL QR Midtrans' }}
              </span>
              <template v-if="paymentQrUrls.length">
                <div v-for="item in paymentQrUrls" :key="item.name" class="mt-1">
                  <span class="block text-[10px] font-bold text-secondary">{{ item.name }}</span>
                  <code class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ item.url }}</code>
                </div>
              </template>
              <code v-else class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ paymentQrPayload }}</code>
              <button @click="copyQrisPayload" class="mt-1 rounded-lg bg-secondary px-2 py-1 text-[11px] font-bold text-on-primary">{{ isSimulatedQris ? 'Salin Kode QRIS' : 'Salin URL QR' }}</button>
            </div>
            <span v-if="!paymentData" class="text-[11px] text-on-surface-variant mt-1">Bayar juga bisa lewat HP</span>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3">
          <!-- Tombol Hias di Layar Kiosk Ini -->
          <button
            @click="openKioskDecorator"
            class="px-6 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-102 transition-colors flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[18px]">brush</span>
            <span>Hias di Layar Kiosk Ini</span>
          </button>

          <!-- Tombol Prioritas: Bebaskan bilik, kembali ke antrean baru -->
          <button
            @click="finishAndFreeBooth"
            :disabled="isReleasing"
            class="px-6 py-3.5 rounded-full bg-secondary hover:bg-secondary/90 text-on-secondary text-xs font-bold shadow-soft-md hover:scale-102 transition-colors flex items-center gap-2 cursor-pointer disabled:opacity-50 disabled:hover:scale-100"
          >
            <span class="material-symbols-outlined text-[18px]">person_add</span>
            <span>{{ isReleasing ? 'Memvalidasi...' : 'Lanjut ke Kasir & Antrean Baru' }}</span>
          </button>

        </div>
      </div>

      <!-- ================= 6. STAGE: LIVE DECORATION WITH REAL PHOTOS ================= -->
      <div v-else-if="stage === 'live-decor'" class="w-full max-w-4xl">
        <div class="text-center mb-6">
          <span class="text-xs font-bold text-secondary block mb-1">Langkah 3 dari 4</span>
          <h2 class="text-2xl font-light text-primary">Hias Hasil Jepretan di Kiosk</h2>
          <p class="text-xs text-on-surface-variant mt-1">Stiker, teks, dan filter di sini langsung tersimpan ke sesi dan ikut tercetak.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start mb-6">
          <div class="md:col-span-1 flex flex-col items-center">
            <div class="rounded-2xl bg-surface-container-lowest p-3 shadow-soft-xl border border-surface-container-high/60">
              <Print4RCanvas
                :photos="displayPhotos"
                :frame-color="frameBg"
                :filter-css="decorFilterCss"
                :decor-elements="decorElements"
                :strip-text="stripText"
                :layout="frameLayout"
                :frame-geometry="frameGeometry"
                :display-width="220"
                :show-crop-guide="true"
                :is-interactive="true"
                :is-place-mode="isDecorPlaceMode"
                :selected-element-id="selectedDecorId"
                @canvas-click="handleDecorCanvasClick"
                @select-element="selectedDecorId = $event"
                @update-element="updateDecorElement"
                @drag-start="handleDecorDragStart"
                @decor-move="handleDecorMove"
                @drag-end="handleDecorDragEnd"
                @remove-sticker="removeDecorElement"
              />
            </div>
            <p class="mt-2 text-center text-[11px] text-on-surface-variant">Ketuk kanvas untuk menempel, geser untuk memindahkan, tekan dua kali untuk menghapus.</p>
          </div>

          <div class="md:col-span-2 space-y-4">
            <div class="p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
              <div class="grid grid-cols-3 gap-2 mb-4">
                <button
                  v-for="tab in [
                    { key: 'stiker', label: 'Stiker', icon: 'sentiment_very_satisfied' },
                    { key: 'teks', label: 'Teks', icon: 'title' },
                    { key: 'filter', label: 'Filter', icon: 'auto_fix_high' }
                  ]"
                  :key="tab.key"
                  @click="decorTab = tab.key"
                  class="flex flex-col items-center gap-1 rounded-xl border py-2.5 text-[11px] font-bold transition-colors"
                  :class="decorTab === tab.key ? 'border-secondary bg-secondary-fixed/40 text-primary' : 'border-surface-container-high text-on-surface-variant'"
                >
                  <span class="material-symbols-outlined text-[18px]">{{ tab.icon }}</span>
                  <span>{{ tab.label }}</span>
                </button>
              </div>

              <div v-if="isDecorPlaceMode" class="mb-3 flex items-center justify-between rounded-xl bg-secondary px-3 py-2 text-[11px] font-bold text-on-secondary">
                <span>Ketuk kanvas untuk menempel ornamen.</span>
                <button @click="clearPendingDecoration" class="underline">Batal</button>
              </div>

              <!-- Ghost teks saat ditarik dari panel -->
              <div
                v-if="stickerDrag?.moved"
                class="pointer-events-none fixed z-[9999] flex min-w-12 items-center justify-center rounded-xl border border-secondary bg-surface-container-lowest/80 px-2 py-1 shadow-soft-md"
                :style="{ left: stickerDrag.x + 'px', top: stickerDrag.y + 'px', transform: 'translate(-50%, -50%)' }"
              >
                <span :style="stickerDrag.item.style">{{ stickerDrag.item.content }}</span>
              </div>

              <div v-if="frameOptions.length > 1" class="mb-4 flex gap-2 overflow-x-auto pb-1">
                <button
                  v-for="option in frameOptions"
                  :key="option.asset_id"
                  @click="selectedFrameId = option.asset_id"
                  class="flex shrink-0 items-center gap-2 rounded-xl border px-3 py-2 text-left transition-colors"
                  :class="selectedFrameId === option.asset_id ? 'border-secondary bg-secondary-fixed/30' : 'border-surface-container-high'"
                >
                  <img :src="option.url" :alt="option.name" class="h-8 w-6 rounded-md object-cover" />
                  <span class="text-[11px] font-bold text-primary">{{ option.name }}</span>
                </button>
              </div>

              <div v-if="decorTab === 'stiker'" class="space-y-3">
                <div class="grid grid-cols-3 gap-2">
                  <button
                    v-for="category in stickerCategories"
                    :key="category.id"
                    @click="activeStickerCatId = category.id"
                    class="rounded-xl border px-2 py-2 text-[11px] font-bold transition-colors"
                    :class="activeStickerCatId === category.id ? 'border-secondary bg-secondary-fixed/40 text-primary' : 'border-surface-container-high text-on-surface-variant'"
                  >
                    {{ category.name }}
                  </button>
                </div>
                <div class="grid max-h-44 grid-cols-4 gap-2 overflow-y-auto rounded-xl bg-surface-container-low p-2">
                  <button
                    v-for="sticker in currentStickerCategory?.stickers"
                    :key="sticker.id"
                    @click="selectStickerToPlace(sticker)"
                    class="aspect-square rounded-lg bg-surface-container-lowest p-2 transition-transform hover:scale-105"
                    :class="selectedStickerToPlace?.id === sticker.id ? 'ring-2 ring-secondary' : ''"
                    :title="sticker.name"
                  >
                    <img :src="sticker.src" class="h-full w-full object-contain" />
                  </button>
                </div>
                <div v-if="placedStickersList.length" class="flex flex-wrap items-center gap-2">
                  <span class="text-[11px] font-bold text-on-surface-variant">Terpasang: {{ placedStickersList.length }}</span>
                  <button @click="clearAllStickers" class="text-[11px] font-bold text-error underline">Hapus semua</button>
                </div>
              </div>

              <div v-else-if="decorTab === 'teks'" class="space-y-3">
                <label class="block">
                  <span class="mb-1 block text-[11px] font-bold text-on-surface-variant">Teks footer strip</span>
                  <input v-model="stripText" type="text" maxlength="26" placeholder="Teks di bawah foto" class="w-full rounded-xl border border-surface-container-high bg-surface-container-low px-3 py-2 text-xs text-primary outline-none" />
                </label>
                <div class="space-y-2">
                  <span class="block text-[11px] font-bold text-on-surface-variant">Teks di atas foto</span>
                  <div class="flex gap-2">
                    <input v-model="customTextInput" type="text" maxlength="20" placeholder="Tulis caption" class="min-w-0 flex-1 rounded-xl border border-surface-container-high bg-surface-container-low px-3 py-2 text-xs text-primary outline-none" />
                    <button @click="addCapCutText" :disabled="!customTextInput.trim()" class="rounded-xl bg-primary-container px-4 text-xs font-bold text-on-primary disabled:opacity-40">Tempel</button>
                  </div>
                  <div class="grid grid-cols-2 gap-2">
                    <button
                      v-for="preset in textPresets"
                      :key="preset.id"
                      @click="selectedTextPresetId = preset.id"
                      @pointerdown="startStickerDrag(textDragItem(preset), $event)"
                      @pointermove.prevent="moveStickerDrag($event)"
                      @pointerup="finishStickerDrag($event)"
                      @pointercancel="stickerDrag = null"
                      class="flex touch-none flex-col items-center gap-1 rounded-lg border bg-[#15102f] px-2 py-2 text-[11px] font-bold"
                      :class="selectedTextPresetId === preset.id ? 'border-secondary ring-2 ring-secondary/50' : 'border-surface-container-high'"
                    >
                      <span :style="preset.style">{{ preset.previewText }}</span>
                      <span class="text-[11px] text-on-surface-variant">{{ preset.name }}</span>
                    </button>
                  </div>
                  <div v-if="selectedTextDecor" class="space-y-2 rounded-xl bg-surface-container p-3">
                    <span class="block text-[11px] font-bold text-on-surface-variant">Edit Teks Terpilih</span>
                    <input
                      :value="selectedTextDecor.content"
                      @input="patchSelectedText({ content: $event.target.value })"
                      type="text"
                      maxlength="20"
                      class="w-full rounded-xl border border-surface-container-high bg-surface-container-lowest px-3 py-2 text-xs text-primary outline-none"
                    />
                    <div class="grid grid-cols-2 gap-2">
                      <button
                        v-for="preset in textPresets"
                        :key="'edit-' + preset.id"
                        @click="patchSelectedText({ style: { ...preset.style } })"
                        class="flex flex-col items-center gap-1 rounded-lg border bg-[#15102f] px-2 py-2 text-[11px] font-bold"
                        :class="selectedTextDecor.style?.color === preset.style.color ? 'border-secondary ring-2 ring-secondary/50' : 'border-surface-container-high'"
                      >
                        <span :style="preset.style">{{ preset.previewText }}</span>
                        <span class="text-[11px] text-on-surface-variant">{{ preset.name }}</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div v-else class="grid grid-cols-3 gap-2">
                <button
                  v-for="filter in filters"
                  :key="filter.name"
                  @click="selectedFilter = filter.value"
                  class="rounded-xl border px-2 py-2 text-[11px] font-bold transition-colors"
                  :class="selectedFilter === filter.value ? 'border-secondary bg-secondary-fixed/40 text-primary' : 'border-surface-container-high text-on-surface-variant'"
                >
                  {{ filter.name }}
                </button>
              </div>

              <div v-if="selectedDecor" class="mt-4 flex flex-wrap items-center gap-2 rounded-xl bg-surface-container-low p-2">
                <span class="mr-auto truncate text-[11px] font-bold text-primary">{{ selectedDecor.type === 'sticker' ? selectedDecor.name : selectedDecor.content }}</span>
                <button v-if="selectedDecor.type === 'text'" @click="decorTab = 'teks'" class="rounded-lg bg-secondary px-2 py-1 text-[11px] font-bold text-on-primary">Edit Teks</button>
                <button @click="removeDecorElement(selectedDecor.id)" class="rounded-lg bg-error-container px-2 py-1 text-[11px] font-bold text-error">Hapus</button>
              </div>
            </div>

            <div class="flex flex-wrap gap-3">
              <button
                @click="persistKioskDecoration"
                class="rounded-full border border-surface-container-high px-6 py-3 text-xs font-bold text-primary transition-colors hover:bg-surface-container"
              >
                Simpan Dekorasi
              </button>
              <button
                @click="startPayment"
                class="flex-1 rounded-full bg-primary-container py-3 text-xs font-bold text-on-primary shadow-soft-md transition-colors hover:scale-101"
              >
                Lanjut ke Pembayaran QRIS
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= 7. STAGE: PAYMENT ================= -->
      <div v-else-if="stage === 'payment'" class="w-full max-w-xl text-center">
        <span class="text-xs font-bold text-secondary block mb-1">Langkah 4 dari 4</span>
        <h2 class="text-3xl font-light text-primary mb-2">Pembayaran Digital QRIS</h2>
        <p class="text-xs text-on-surface-variant mb-6">Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking apa saja.</p>

        <div class="p-8 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-xl mb-6">
          <div class="flex items-center justify-between pb-4 border-b border-surface-container-high/60 mb-6 text-xs">
            <div>
              <span class="text-on-surface-variant block">Paket:</span>
              <span class="font-bold text-primary">{{ selectedPreset.name }}</span>
            </div>
            <div class="text-right">
              <span class="text-on-surface-variant block">Total Tagihan:</span>
              <span class="text-lg font-bold text-primary">{{ formatRupiah(selectedPreset.price) }}</span>
            </div>
          </div>

          <!-- Dynamic QRIS code -->
          <div class="p-4 bg-surface-container-lowest rounded-2xl border border-surface-container-high shadow-soft-sm inline-block mb-4">
            <img v-if="paymentQrUrl" :src="paymentQrUrl" alt="QRIS Angkasa" class="w-52 h-52 mx-auto" />
            <span v-else class="text-xs text-on-surface-variant">Menyiapkan tagihan…</span>
          </div>

          <div class="flex items-center justify-center gap-2 text-xs font-semibold" :class="paymentStatusLabel === 'Lunas' ? 'text-success' : 'text-secondary'">
            <span class="material-symbols-outlined text-[18px]">{{ paymentStatusLabel === 'Lunas' ? 'verified' : 'timer' }}</span>
            <span>{{ paymentStatusLabel === 'Lunas' ? 'Lunas' : `Menunggu pembayaran... (${paymentCountdown})` }}</span>
          </div>
          <div v-if="paymentQrUrls.length || isSimulatedQris" class="mt-4 text-left">
            <span class="block text-[11px] font-bold" :class="isSimulatedQris ? 'text-on-warning-container' : 'text-on-surface-variant'">
              {{ isSimulatedQris ? 'Payload QRIS simulasi (lokal)' : 'URL QR Midtrans' }}
            </span>
            <template v-if="paymentQrUrls.length">
              <div v-for="item in paymentQrUrls" :key="item.name" class="mt-1">
                <span class="block text-[10px] font-bold text-secondary">{{ item.name }}</span>
                <code class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ item.url }}</code>
              </div>
            </template>
            <code v-else class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ paymentQrPayload }}</code>
            <button @click="copyQrisPayload" class="mt-1 rounded-lg bg-secondary px-2 py-1 text-[11px] font-bold text-on-primary">{{ isSimulatedQris ? 'Salin Kode QRIS' : 'Salin URL QR' }}</button>
          </div>
        </div>
      </div>

      <!-- ================= 8. STAGE: PRINTING SUCCESS ================= -->
      <div v-else-if="stage === 'print-success'" class="w-full max-w-xl text-center">
        <div class="w-16 h-16 rounded-full bg-success-container text-success flex items-center justify-center mx-auto mb-4 shadow-soft-md">
          <span class="material-symbols-outlined text-[36px]">check_circle</span>
        </div>
        <h2 class="text-3xl font-light text-primary mb-2">Pembayaran Lunas!</h2>
        <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-6">Printer DNP DS-RX1 sedang mencetak lembar fotomu. Silakan ambil hasil cetakan pada baki keluar di bawah monitor.</p>

        <!-- Photostrip Physical Preview & Printable Container -->
        <div class="flex justify-center mb-6">
          <div
            id="printable-photostrip"
            class="w-48 overflow-hidden rounded-2xl shadow-soft-lg border relative transition-colors print:fixed print:left-0 print:top-0 print:w-[4in] print:m-0 print:p-0 print:border-none print:shadow-none print:rounded-none"
            :class="printAspectClass"
            :style="{ backgroundColor: frameBg }"
          >
            <template v-if="frameGeometry?.url && printFrameLayer === 'background'">
              <img
                v-for="layer in printFrameLayers(0)"
                :key="'print-bg-' + layer.key"
                :src="frameGeometry.url"
                alt=""
                class="absolute pointer-events-none object-cover"
                :style="layer.style"
                @load="onPrintFrameImageLoad"
              />
            </template>

            <div
              v-if="!printHasGeometry"
              class="grid h-full gap-1 p-3 pb-5 print:gap-[0.06in] print:p-[0.08in] relative z-10"
              :class="frameLayout === 'single' ? 'grid-cols-2' : 'grid-cols-1'"
            >
              <div
                v-for="strip in printStrips"
                :key="'print-strip-' + strip"
                class="flex h-full min-h-0 flex-col justify-between overflow-hidden"
                :class="strip > 0 ? 'border-l border-dashed border-surface-container-lowest/30' : ''"
              >
                <div class="space-y-1.5">
                  <div
                    v-for="(photo, pIdx) in displayPhotos"
                    :key="pIdx"
                    class="w-full rounded-lg overflow-hidden bg-surface-container relative shadow-xs border border-surface-container-lowest/20"
                    :style="{ aspectRatio: photoSlotAspect(displayPhotos.length, frameGeometry) }"
                  >
                    <img :src="photo" class="w-full h-full object-cover" :style="{ filter: decorFilterCss }" />
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="absolute inset-0 z-10">
              <div
                v-for="rect in printGeometrySlots"
                :key="'print-slot-' + rect.stripIndex + '-' + rect.slotIndex"
                class="absolute overflow-hidden border border-surface-container-lowest/20 shadow-xs"
                :style="[
                  printSlotStyle(rect),
                  { backgroundColor: photoFitStyle(rect.slot, frameBg).backgroundColor }
                ]"
              >
                <img
                  :src="displayPhotos[rect.photoIndex] || ''"
                  class="w-full h-full"
                  :style="[printPhotoStyle(rect.slot), { filter: decorFilterCss }]"
                />
              </div>
            </div>

            <template v-if="frameGeometry?.url && printFrameLayer === 'foreground'">
              <img
                v-for="layer in printFrameLayers(20)"
                :key="'print-fg-' + layer.key"
                :src="frameGeometry.url"
                alt=""
                class="absolute pointer-events-none object-cover"
                :style="layer.style"
                @load="onPrintFrameImageLoad"
              />
            </template>

            <div v-if="stripText" class="absolute inset-x-0 bottom-2 z-30 text-center select-none pointer-events-none print:bottom-[0.08in]">
              <p class="text-[11px] font-bold truncate px-1 text-primary/90 print:text-[7px]">{{ stripText }}</p>
              <div class="mt-0.5 flex items-center justify-between text-[7px] font-bold px-1 text-primary/40 print:text-[5px]">
                <span>ANGKASA PHOTOBOOTH</span>
                <span>4R CUT</span>
              </div>
            </div>

            <div
              v-for="el in decorElements"
              :key="'print-decor-' + el.id"
              class="absolute select-none"
              :style="printDecorStyle(el)"
            >
              <img v-if="el.type === 'sticker'" :src="el.src" class="w-full h-auto object-contain drop-shadow-sm" />
              <span v-else class="block whitespace-nowrap" :style="el.style">{{ el.content }}</span>
            </div>
          </div>
        </div>

        <!-- Print Progress Box -->
        <div class="p-6 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6 space-y-4">
          <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-primary flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[18px] animate-spin">sync</span>
              <span>Sedang Mencetak ({{ printProgress }}%)</span>
            </span>
            <span class="text-on-surface-variant font-medium">Kertas DNP Glossy Premium (2x6")</span>
          </div>

          <!-- Progress Bar -->
          <div class="w-full h-3 rounded-full bg-surface-container overflow-hidden">
            <div
              class="h-full bg-gradient-to-r from-secondary to-primary-container transition-colors duration-300"
              :style="{ width: `${printProgress}%` }"
            ></div>
          </div>

          <p v-if="printProgress >= 100" class="text-xs text-success font-bold">
            Foto selesai dicetak! Lembar fisik sudah keluar di baki printer.
          </p>
          <p v-if="printRequestedAt" class="text-[11px] text-outline">
            Waktu Permintaan Cetak (print_requested_at): {{ printRequestedAt }}
          </p>
        </div>

        <!-- Download & Browser Print Actions (Card B3) -->
        <div class="flex flex-wrap items-center justify-center gap-3 mb-4">
          <button
            @click="triggerBrowserPrint"
            class="px-6 py-2.5 rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-bold text-primary transition-colors shadow-soft-sm flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[16px]">print</span>
            <span>Cetak Ulang Fisik (Ctrl+P)</span>
          </button>

          <a
            :href="shareUrl"
            target="_blank"
            rel="noopener"
            class="px-6 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-xs font-semibold text-primary transition-colors flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[16px]">cloud_download</span>
            <span>Buka Cloud Download</span>
          </a>
        </div>

        <button
          @click="finishSession"
          class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:shadow-soft-lg hover:scale-102 transition-colors mx-auto cursor-pointer"
        >
          Selesai & Kembali ke Layar Siaga
        </button>
      </div>

    </main>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { presets, kioskStatus, fetchPresets, fetchBoothStatus, formatRupiah, showToast } from '@/composables/usePhotobooth'
import { boothApi } from '@/api/boothApi'
import { clientApi } from '@/api/clientApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import { STICKER_CATEGORIES } from '@/composables/stickerAssets'
import { TEXT_PRESETS } from '@/composables/textPresets'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import AngkasaLogo from '@/components/AngkasaLogo.vue'
import FramePreview from '@shared/components/FramePreview.vue'
import { qrDataUrl, simulatedQrisPayload } from '@shared/composables/qrImage'
import {
  migrateDecorationElements,
  photoCropRect,
  photoFitStyle,
  photoSlotAspect,
  resolveGeometrySlots,
  shapeStyle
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
  { name: 'generate-qr-code', url: paymentData.value?.qr_url },
  { name: 'generate-qr-code-v2', url: paymentData.value?.qr_url_v2 }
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
  return `${decorationOrigin.value}/editor?share_token=${encodeURIComponent(sessionToken.value)}&package=${encodeURIComponent(selectedPreset.value?.name || 'Standard')}&frameLayout=${encodeURIComponent(frameLayout.value)}`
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
const selectedFrameId = ref('')
const selectedShutterDuration = ref(3)
const shutterDurationOptions = [
  { label: '3 Detik', value: 3 },
  { label: '5 Detik', value: 5 },
  { label: '10 Detik', value: 10 }
]
const captureMode = ref('review')
const captureModeOptions = [
  { label: 'Review Tiap Pose', value: 'review' },
  { label: 'Otomatis', value: 'auto' }
]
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

// Decoration State
const frameBg = '#f9f9fb'
const decorElements = ref([])
const decorTab = ref('stiker')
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
const customTextInput = ref('')
const selectedTextPresetId = ref('bold_outline')
const stripText = ref('')
const selectedFilter = ref('none')
const filters = [
  { name: 'Normal', value: 'none' },
  { name: 'Vivid', value: 'saturate(1.8) contrast(1.1)' },
  { name: 'Vintage', value: 'sepia(0.5) contrast(1.1) brightness(0.95)' },
  { name: 'B&W', value: 'grayscale(1) contrast(1.2)' },
  { name: 'Dreamy', value: 'brightness(1.08) saturate(1.3) contrast(0.9)' },
  { name: 'Moody', value: 'brightness(0.85) contrast(1.3) saturate(0.8)' },
]

const frameOptions = computed(() => selectedPreset.value?.frames || [])
const frameGeometry = computed(() => frameOptions.value.find(option => option.asset_id === selectedFrameId.value) || selectedPreset.value?.frameGeometry || null)
const activeFrameName = computed(() => frameGeometry.value?.name || selectedPreset.value?.frameName || 'Frame bawaan preset')

const displayPhotos = computed(() => {
  if (!selectedPreset.value) return []
  return capturedPhotos.value.slice(0, selectedPreset.value.poses)
})

const captureAspect = computed(() => photoSlotAspect(selectedPreset.value?.poses || 4, frameGeometry.value))
const captureObjectPosition = computed(() => {
  const focus = resolveGeometrySlots(frameGeometry.value, 100, 150)[0]?.slot?.focal_point || { x: 0.5, y: 0.5 }
  return `${focus.x * 100}% ${focus.y * 100}%`
})

const frameLayout = computed(() => selectedPreset.value?.frameLayout || 'single')
const printStrips = computed(() => frameLayout.value === 'single' ? [0, 1] : [0])

const printHasGeometry = computed(() => Array.isArray(frameGeometry.value?.slots) && frameGeometry.value.slots.length > 0)
const printOrientation = computed(() => frameGeometry.value?.canvas?.orientation || 'portrait')
const printDuplicate = computed(() => Boolean(frameGeometry.value?.canvas?.duplicate ?? frameLayout.value === 'single'))
const printFrameLayer = computed(() => frameGeometry.value?.canvas?.frame_layer === 'foreground' ? 'foreground' : 'background')
const printBaseHeight = computed(() => printOrientation.value === 'landscape' ? 66.6667 : 150)
const printAspectClass = computed(() => printOrientation.value === 'landscape'
  ? 'aspect-[3/2] print:h-[2.667in]'
  : 'aspect-[2/3] print:h-[6in]')
const printGeometrySlots = computed(() => printHasGeometry.value
  ? resolveGeometrySlots(frameGeometry.value, 100, printBaseHeight.value)
  : [])

function printSlotStyle(rect) {
  return {
    left: `${rect.left}%`,
    top: `${(rect.top / printBaseHeight.value) * 100}%`,
    width: `${rect.width}%`,
    height: `${(rect.height / printBaseHeight.value) * 100}%`,
    transform: `rotate(${rect.rotation}deg)`,
    ...shapeStyle(rect.slot)
  }
}

const printArtworkAspect = ref(0)

function onPrintFrameImageLoad(event) {
  const img = event?.target
  const naturalWidth = Number(img?.naturalWidth)
  const naturalHeight = Number(img?.naturalHeight)
  if (naturalWidth && naturalHeight) printArtworkAspect.value = naturalWidth / naturalHeight
}

const printDeclaredAspect = computed(() => {
  const cWidth = Number(frameGeometry.value?.canvas?.width)
  const cHeight = Number(frameGeometry.value?.canvas?.height)
  if (cWidth && cHeight) return cWidth / cHeight
  return frameLayout.value === 'single' ? 1 / 3 : 2 / 3
})

const printIsSingleStripFrame = computed(() => (printArtworkAspect.value || printDeclaredAspect.value) < 0.5)

function printFrameLayers(zIndex) {
  if (printIsSingleStripFrame.value && printStrips.value.length > 1) {
    return [
      { key: 'strip-0', style: { zIndex, top: 0, left: 0, width: '50%', height: '100%' } },
      { key: 'strip-1', style: { zIndex, top: 0, left: '50%', width: '50%', height: '100%' } }
    ]
  }
  return [
    { key: 'full', style: { zIndex, top: 0, left: 0, width: '100%', height: '100%' } }
  ]
}

function printPhotoStyle(slot) {
  const { objectFit, objectPosition } = photoFitStyle(slot, frameBg)
  return { objectFit, objectPosition }
}

function printDecorStyle(el) {
  const rawZ = Number(el.zIndex) || 0
  // Stiker dan teks wajib di layer paling atas mutlak (di atas frame foreground zIndex 20)
  const zIndex = rawZ >= 50 ? rawZ : (50 + rawZ)

  const base = {
    left: `${el.x}%`,
    top: `${el.y}%`,
    transform: `translate(-50%, -50%) rotate(${el.rotation || 0}deg)`,
    zIndex
  }

  if (el.type === 'sticker') {
    return { ...base, width: `${(el.scale || 1) * 8}%` }
  }

  const fontSize = Math.round((Number(el.fontSize) || 12) * (Number(el.scale) || 1))
  return { ...base, fontSize: fontSize + 'px', ...el.style }
}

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
    style: { ...preset.style }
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

async function persistKioskDecoration() {
  if (!sessionToken.value) {
    showToast('Sesi belum dibuat. Ambil foto terlebih dahulu.', 'error')
    return
  }

  try {
    const current = await clientApi.getDecoration(sessionToken.value)
    await clientApi.saveDecoration(sessionToken.value, {
      ...(current?.data?.decoration_data || {}),
      decor_elements: decorElements.value,
      strip_text: stripText.value,
      filter: selectedFilter.value,
      frame_asset_id: selectedFrameId.value || undefined,
      photos: capturedPhotos.value
    })
    showToast('Dekorasi tersimpan ke sesi.', 'success')
  } catch (e) {
    console.warn('Gagal menyimpan dekorasi kiosk:', e)
    showToast('Dekorasi gagal disimpan. Coba lagi.', 'error')
  }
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

watch([() => paymentData.value?.qr_url, paymentQrPayload], async ([url, payload]) => {
  paymentQrUrl.value = url || (payload ? await qrDataUrl(payload) : '')
}, { immediate: true })

async function copyQrisPayload() {
  const text = paymentQrUrls.value.length
    ? paymentQrUrls.value.map((item) => item.url).join('\n')
    : paymentQrPayload.value
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    showToast(isSimulatedQris.value ? 'Kode QRIS disalin.' : 'URL QR Midtrans disalin.', 'success')
  } catch (e) {
    showToast('Gagal menyalin QRIS.', 'error')
  }
}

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
.photos-ready-preview,
.photos-ready-preview * {
  border-radius: 0 !important;
}

.photos-ready-preview {
  padding: 0 !important;
}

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
