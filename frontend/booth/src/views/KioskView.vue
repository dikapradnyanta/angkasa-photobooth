
<template>
  <div class="min-h-screen bg-surface flex flex-col select-none relative overflow-hidden">
    <!-- Ethereal Ambient Gradient Background Blobs -->
    <div class="absolute -top-32 -left-32 w-[520px] h-[520px] bg-secondary-fixed/35 rounded-full blur-[120px] pointer-events-none -z-0"></div>
    <div class="absolute top-1/3 -right-40 w-[600px] h-[600px] bg-primary-fixed/25 rounded-full blur-[140px] pointer-events-none -z-0"></div>
    <div class="absolute -bottom-24 left-1/4 w-[480px] h-[480px] bg-secondary-container/20 rounded-full blur-[120px] pointer-events-none -z-0"></div>

    <!-- Top Terminal Kiosk Bar -->
    <header class="w-full px-8 py-5 flex items-center justify-between z-20 bg-surface-container-lowest/60 backdrop-blur-md border-b border-surface-container-high/50 shadow-soft-sm">
      <div class="flex items-center gap-3">
        <router-link to="/" class="flex items-center gap-2.5 group">
          <div class="w-10 h-10 rounded-full bg-white border border-surface-container-high/60 shadow-soft-sm group-hover:scale-105 transition-transform shrink-0"></div>
          <div>
            <span class="text-base font-bold text-primary tracking-tight block">Angkasa</span>
            <span class="text-[10px] uppercase font-bold text-secondary tracking-widest block -mt-0.5">Photostudio Kiosk</span>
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
          <span class="w-2 h-2 rounded-full" :class="kioskStatus?.isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500'"></span>
          <span class="text-primary font-bold">{{ kioskStatus?.isOnline ? 'Booth Online' : 'Booth Offline' }}</span>
        </div>

        <!-- Exit to Landing -->
        <a
          :href="dashboardUrl"
          class="px-4 py-1.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors border border-surface-container-high/60"
        >
          Keluar Kiosk
        </a>
      </div>
    </header>

    <div
      v-if="authRequired"
      class="mx-8 mt-4 z-20 flex flex-col items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-6 py-4 text-center"
    >
      <p class="text-xs font-semibold text-amber-800">
        Sesi kiosk belum terhubung. Buka kiosk dari dashboard agar kredensial booth tersedia.
      </p>
      <a :href="dashboardUrl" class="px-4 py-2 rounded-full bg-amber-600 text-white text-xs font-bold">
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
          <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-surface-container-lowest/80 backdrop-blur-md text-xs font-bold text-secondary shadow-soft-sm border border-secondary-fixed mb-4">
            <span class="material-symbols-outlined text-[16px]">stars</span>
            <span>Sentuh Layar Mana Saja untuk Memulai</span>
          </span>
          <h1 class="text-4xl lg:text-6xl font-light text-primary tracking-tight max-w-3xl leading-tight">
            Abadikan Momen Manismu <br />
            <span class="text-secondary font-normal">di Angkasa Photobooth</span>
          </h1>
        </div>

        <!-- Floating Photostrip Display -->
        <div class="relative w-full max-w-xl h-72 flex items-center justify-center my-6">
          <div class="absolute -left-4 sm:left-12 top-2 w-44 bg-white p-3 rounded-2xl shadow-soft-xl -rotate-6 transform transition-transform duration-500 border border-surface-container-high">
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

          <div class="absolute right-0 sm:right-16 top-6 w-44 bg-white p-3 rounded-2xl shadow-soft-xl rotate-6 transform transition-transform duration-500 border border-secondary/30 z-10">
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
          class="mt-6 px-10 py-5 rounded-full bg-primary-container text-on-primary font-bold text-base shadow-soft-xl hover:scale-105 transition-all flex items-center gap-3 animate-pulse"
        >
          <span class="material-symbols-outlined text-[24px]">touch_app</span>
          <span>Sentuh Layar untuk Mulai Foto</span>
        </button>
      </div>

      <!-- ================= 2. STAGE: SELECT PRESET & FRAME ================= -->
      <div v-else-if="stage === 'select-preset'" class="w-full max-w-5xl">
        <div class="text-center mb-6">
          <span class="text-xs uppercase font-bold tracking-widest text-secondary block mb-1">Langkah 1 dari 4</span>
          <h2 class="text-3xl font-light text-primary">Pilih Bentuk, Paket & Warna Frame</h2>
          <p class="text-xs text-on-surface-variant mt-1">Tentukan format strip, bentuk layout, dan warna tema sebelum kamera dimulai</p>
        </div>

        <!-- 1. Pilihan Bentuk & Paket Format Foto -->
        <div class="mb-6">
          <div class="flex items-center gap-2 mb-3">
            <span class="material-symbols-outlined text-secondary text-[18px]">aspect_ratio</span>
            <h3 class="text-xs uppercase font-bold tracking-wider text-primary">1. Bentuk & Format Cetak</h3>
          </div>
          <div v-if="presets.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
              v-for="item in presets"
              :key="item.id"
              @click="selectedPreset = item"
              class="p-4 rounded-3xl bg-surface-container-lowest border transition-all cursor-pointer flex flex-col justify-between group"
              :class="selectedPreset?.id === item.id ? 'ring-2 ring-secondary border-secondary bg-secondary-fixed/15 shadow-soft-md' : 'border-surface-container-high/60 shadow-soft-sm hover:border-secondary/60'"
            >
              <div>
                <div class="w-full h-28 rounded-2xl overflow-hidden mb-3 bg-surface-container flex items-center justify-center">
                  <img v-if="item.previewImage" :src="item.previewImage" :alt="item.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                  <span v-else class="material-symbols-outlined text-on-surface-variant/40 text-4xl">photo_camera</span>
                </div>
                <div class="flex items-center justify-between gap-1 mb-1.5">
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-secondary-fixed text-on-secondary-fixed">
                    {{ item.category }}
                  </span>
                  <span class="text-[10px] font-bold text-secondary">{{ item.poses }} Pose</span>
                </div>
                <h4 class="text-sm font-bold text-primary mb-1">{{ item.name }}</h4>
                <p class="text-[11px] text-on-surface-variant leading-relaxed line-clamp-2 mb-3">{{ item.description }}</p>
              </div>

              <div class="pt-2.5 border-t border-surface-container-high/60 flex items-center justify-between">
                <div>
                  <span class="text-[9px] text-on-surface-variant block uppercase font-bold">Biaya</span>
                  <span class="text-sm font-bold text-primary">{{ formatRupiah(item.price) }}</span>
                </div>
                <div
                  class="w-6 h-6 rounded-full flex items-center justify-center transition-colors"
                  :class="selectedPreset?.id === item.id ? 'bg-secondary text-white' : 'bg-surface-container text-on-surface-variant'"
                >
                  <span class="material-symbols-outlined text-[14px]">check</span>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 text-center text-xs text-on-surface-variant">
            <span class="material-symbols-outlined text-3xl text-secondary block mb-2">inventory_2</span>
            <p class="font-semibold text-primary mb-1">Belum ada preset dari server</p>
            <p class="mb-3">Muat ulang setelah koneksi ke API tersedia.</p>
            <button @click="loadKioskData" class="px-5 py-2 rounded-full bg-surface-container hover:bg-surface-container-high text-primary font-semibold cursor-pointer">Muat Ulang</button>
          </div>
        </div>

        <!-- 2. Pilihan Desain & Karakter Frame (Template Khusus Booth) -->
        <div class="p-5 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6">
          <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-[20px]">auto_fix_high</span>
              <div>
                <h3 class="text-xs uppercase font-bold tracking-wider text-primary">2. Pilihan Desain Frame & Karakter</h3>
                <p class="text-[11px] text-on-surface-variant">Pilih tema karakter lucu, Y2K glitter, atau warna solid favoritmu</p>
              </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-secondary-fixed text-primary">
              {{ selectedThemeTemplate.name }}
            </span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
            <div
              v-for="tpl in themeTemplates"
              :key="tpl.id"
              @click="selectTheme(tpl)"
              class="p-2.5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between group"
              :class="selectedThemeTemplate.id === tpl.id ? 'border-secondary ring-2 ring-secondary bg-secondary-fixed/20 shadow-soft-md scale-102' : 'border-surface-container-high hover:border-secondary/50 bg-surface-container-lowest'"
            >
              <!-- Mini Strip Preview with Character Ornaments -->
              <div
                class="w-full aspect-[9/14] rounded-xl p-1.5 pb-2.5 flex flex-col justify-between relative overflow-hidden shadow-inner mb-2"
                :style="{ backgroundColor: tpl.bg, borderColor: tpl.borderColor || 'transparent' }"
              >
                <!-- Ornaments Top -->
                <div class="flex justify-between items-center text-xs px-0.5 z-10">
                  <span>{{ tpl.stickers[0] || '✨' }}</span>
                  <span>{{ tpl.stickers[1] || '🎀' }}</span>
                </div>

                <!-- Simulated Mini Photo Boxes -->
                <div class="space-y-1 my-auto">
                  <div class="w-full h-7 rounded bg-black/60 border border-white/20 flex items-center justify-center text-[8px] text-white/70">
                    Foto 1
                  </div>
                  <div class="w-full h-7 rounded bg-black/60 border border-white/20 flex items-center justify-center text-[8px] text-white/70">
                    Foto 2
                  </div>
                  <div class="w-full h-7 rounded bg-black/60 border border-white/20 flex items-center justify-center text-[8px] text-white/70">
                    Foto 3
                  </div>
                </div>

                <!-- Ornaments Bottom & Character Tag -->
                <div class="z-10 mt-1">
                  <div class="flex justify-between items-center text-xs px-0.5">
                    <span>{{ tpl.stickers[2] || '🐾' }}</span>
                    <span>{{ tpl.stickers[3] || '💖' }}</span>
                  </div>
                  <div
                    class="text-center text-[8px] font-bold tracking-tight mt-0.5 truncate font-mono"
                    :style="{ color: tpl.dark ? '#ffffff' : '#1e1040' }"
                  >
                    {{ tpl.tag }}
                  </div>
                </div>
              </div>

              <div>
                <div class="flex items-center justify-between mb-0.5">
                  <span class="text-xs font-bold text-primary truncate">{{ tpl.name }}</span>
                  <span v-if="selectedThemeTemplate.id === tpl.id" class="material-symbols-outlined text-secondary text-[16px]">check_circle</span>
                </div>
                <span class="text-[9px] text-on-surface-variant block">{{ tpl.category }}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-between">
          <button
            @click="stage = 'idle'"
            class="px-6 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors cursor-pointer"
          >
            Kembali
          </button>

          <button
            @click="startCameraStage"
            :disabled="!selectedPreset"
            class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary font-bold text-xs shadow-soft-md hover:scale-105 transition-all flex items-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <span>Mulai Foto Studio</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </div>
      </div>

      <!-- ================= 3. STAGE: CAMERA REAL-TIME COUNTDOWN ================= -->
      <div v-else-if="stage === 'camera'" class="w-full max-w-4xl flex flex-col items-center">
        <!-- Flash Effect Overlay -->
        <div
          v-if="isFlashing"
          class="fixed inset-0 bg-white z-[999] pointer-events-none transition-opacity duration-150"
        ></div>

        <!-- Camera Header Info -->
        <div class="w-full flex items-center justify-between mb-3 px-4">
          <div class="flex items-center gap-3">
            <span class="relative flex h-3 w-3">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500"></span>
            </span>
            <span class="text-xs font-bold text-primary tracking-wide">
              {{ isWebcamActive ? 'LIVE WEBCAM REAL-TIME' : 'KAMERA BELUM AKTIF' }}
            </span>
            <span v-if="isWebcamActive" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
              Mirror HD
            </span>
          </div>

          <div class="flex items-center gap-4">
            <span class="text-sm font-bold text-secondary">Pose {{ currentPose }} dari {{ selectedPreset.poses }}</span>
            <button
              @click="toggleCameraSource"
              class="px-3 py-1 rounded-full bg-surface-container text-[11px] font-semibold text-primary hover:bg-surface-container-high transition-colors flex items-center gap-1.5 cursor-pointer"
              title="Nyalakan atau matikan kamera"
            >
              <span class="material-symbols-outlined text-[14px]">videocam</span>
              <span>{{ isWebcamActive ? 'Matikan Kamera' : 'Buka Webcam' }}</span>
            </button>
          </div>
        </div>

        <!-- Camera Viewfinder Box -->
        <div class="relative w-full aspect-[16/9] max-h-[500px] rounded-3xl overflow-hidden bg-slate-950 shadow-soft-xl border-4 border-surface-container-lowest flex items-center justify-center">

          <!-- Real-Time Video Element (Mirrored horizontally like a selfie mirror) -->
          <video
            v-show="isWebcamActive"
            ref="videoElement"
            autoplay
            playsinline
            muted
            class="w-full h-full object-cover transform -scale-x-100"
          ></video>

          <div v-if="!isWebcamActive" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-center px-6">
            <span class="material-symbols-outlined text-on-surface-variant/50 text-5xl">videocam_off</span>
            <p class="text-xs text-on-surface-variant">Kamera belum tersedia. Tekan <strong class="text-primary">Buka Webcam</strong> untuk mulai mengambil pose.</p>
          </div>

          <!-- Viewfinder Rule of Thirds Grid Overlay -->
          <div class="absolute inset-0 pointer-events-none grid grid-cols-3 grid-rows-3 opacity-25 border border-white/20">
            <div class="border-r border-b border-white/30"></div>
            <div class="border-r border-b border-white/30"></div>
            <div class="border-b border-white/30"></div>
            <div class="border-r border-b border-white/30"></div>
            <div class="border-r border-b border-white/30"></div>
            <div class="border-b border-white/30"></div>
            <div class="border-r border-b border-white/30"></div>
            <div class="border-r border-b border-white/30"></div>
            <div></div>
          </div>

          <!-- Camera Status Badge -->
          <div class="absolute top-4 left-4 px-3 py-1 rounded-full bg-black/50 backdrop-blur-md text-white text-[10px] font-mono flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
            <span>REC 60FPS</span>
          </div>

          <!-- Big Animated Countdown Number -->
          <div
            v-if="countdown > 0"
            class="absolute inset-0 flex items-center justify-center bg-black/35 backdrop-blur-xs z-30"
          >
            <div class="w-32 h-32 rounded-full bg-primary-container/95 text-on-primary flex items-center justify-center text-6xl font-bold shadow-soft-xl border-4 border-secondary animate-bounce">
              {{ countdown }}
            </div>
          </div>

          <div
            v-if="countdown === 0 && !isFlashing"
            class="absolute bottom-6 px-6 py-2 rounded-full bg-black/60 text-white text-xs font-semibold backdrop-blur-md"
          >
            Bersiap untuk jepretan... Senyum ke arah lensa! ✨
          </div>
        </div>

        <!-- Controls below camera -->
        <div class="mt-6 flex items-center gap-4">
          <button
            @click="takeManualPhoto"
            class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-105 transition-all flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[20px]">shutter_speed</span>
            <span>Ambil Pose {{ currentPose }} Sekarang</span>
          </button>
        </div>
      </div>

      <!-- ================= 4. STAGE: QR CONNECT / PILIH JALUR ================= -->
      <div v-else-if="stage === 'qr-connect'" class="w-full max-w-3xl text-center">
        <span class="text-xs uppercase font-bold tracking-widest text-secondary block mb-1">Langkah 2 dari 4</span>
        <h2 class="text-3xl font-light text-primary mb-2">Seluruh Pose Berhasil Diambil!</h2>
        <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-6">Scan QR dengan HP kamu untuk mendekorasi foto di luar bilik, atau langsung hias di layar booth ini.</p>

        <!-- QR dengan URL dinamis ke IP lokal -->
        <div class="p-6 sm:p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-md max-w-sm mx-auto flex flex-col items-center mb-6">
          <div class="mb-3 px-4 py-2 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Scan dari HP — Jaringan WiFi yang Sama</span>
          </div>
          <!-- QR Mockup -->
          <div class="p-4 bg-white rounded-2xl shadow-soft-sm border border-surface-container-high mb-3">
            <img :src="mobileEditorQR" alt="QR Code Editor Mobile" class="w-44 h-44" />
          </div>
          <span class="text-[10px] font-mono bg-surface-container px-3 py-1.5 rounded-full text-primary break-all mb-1">{{ mobileEditorUrl }}</span>
          <span class="text-[11px] font-bold text-secondary">Kode Sesi: {{ sessionCode }}</span>
          <span class="text-[10px] text-on-surface-variant mt-1">Buka di browser HP → dekorasi → bayar di HP / kasir</span>
        </div>

        <!-- Info Card: Bebaskan Bilik untuk Antrean -->
        <div class="p-4 rounded-2xl bg-secondary-fixed/20 border border-secondary-fixed/60 max-w-md mx-auto mb-6 flex items-start gap-3 text-left">
          <span class="material-symbols-outlined text-secondary text-[22px] shrink-0 mt-0.5">storefront</span>
          <div class="text-xs text-on-surface-variant">
            <p class="font-bold text-primary mb-0.5">Bebaskan Bilik untuk Antrean Berikutnya</p>
            <p class="text-[11px] leading-relaxed">Sudah scan QR di HP? Tekan tombol <strong>"Lanjut ke Kasir & Antrean Baru"</strong> agar pengunjung berikutnya bisa langsung masuk foto, sementara kamu bisa santai menghias di HP atau meja kasir.</p>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3">
          <!-- Tombol Prioritas: Bebaskan Bilik & Kembali ke Layar Awal/Kamera untuk Antrean Baru -->
          <button
            @click="finishAndFreeBooth"
            class="px-6 py-3.5 rounded-full bg-secondary hover:bg-secondary/90 text-on-secondary text-xs font-bold shadow-soft-md hover:scale-102 transition-all flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[18px]">person_add</span>
            <span>Lanjut ke Kasir & Antrean Baru</span>
          </button>

          <!-- Tombol Hias di Layar Kiosk Ini -->
          <button
            @click="stage = 'live-decor'"
            class="px-6 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:scale-102 transition-all flex items-center gap-2 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[18px]">brush</span>
            <span>Hias di Layar Kiosk Ini</span>
          </button>

          <!-- Tombol Foto Ulang / Retake -->
          <button
            @click="retakePhotos"
            class="px-5 py-3 rounded-full bg-surface-container hover:bg-surface-container-high text-primary text-xs font-semibold border border-surface-container-high/60 transition-all flex items-center gap-1.5 cursor-pointer"
          >
            <span class="material-symbols-outlined text-[16px]">replay</span>
            <span>Foto Ulang</span>
          </button>
        </div>
      </div>

      <!-- ================= 5. STAGE: LIVE DECORATION WITH REAL PHOTOS ================= -->
      <div v-else-if="stage === 'live-decor'" class="w-full max-w-4xl">
        <div class="text-center mb-6">
          <span class="text-xs uppercase font-bold tracking-widest text-secondary block mb-1">Langkah 3 dari 4</span>
          <h2 class="text-2xl font-light text-primary">Pratinjau Hasil Jepretan Nyata</h2>
          <p class="text-xs text-on-surface-variant mt-1">Pilih frame warna dan dekorasi stiker favoritmu</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-center mb-8">
          <!-- Photostrip Workspace (renders actual captured photos!) -->
          <div class="md:col-span-1 flex justify-center">
            <div
              class="w-56 p-3.5 pb-6 rounded-3xl shadow-soft-xl border border-secondary/40 relative transition-all duration-300"
              :style="{ backgroundColor: selectedThemeTemplate.bg, borderColor: selectedThemeTemplate.borderColor }"
            >
              <!-- Top Ornaments -->
              <div class="flex justify-between items-center px-1 mb-1.5 text-base z-10 relative">
                <span>{{ selectedThemeTemplate.stickers[0] }}</span>
                <span>{{ selectedThemeTemplate.stickers[1] }}</span>
              </div>

              <div v-if="displayPhotos.length" class="space-y-2">
                <div
                  v-for="(photo, pIdx) in displayPhotos"
                  :key="pIdx"
                  class="w-full aspect-[4/3] rounded-xl overflow-hidden bg-surface-container relative shadow-xs border border-white/20"
                >
                  <img :src="photo" class="w-full h-full object-cover" />
                  <div v-if="appliedStickers.includes(pIdx)" class="absolute top-2 right-2 text-xl drop-shadow-md animate-pulse">
                    {{ selectedStickerEmoji }}
                  </div>
                </div>
              </div>
              <div v-else class="aspect-[9/14] flex flex-col items-center justify-center gap-2 text-center px-2">
                <span class="material-symbols-outlined text-on-surface-variant/50 text-3xl">photo_camera</span>
                <p class="text-[10px] text-on-surface-variant">Belum ada hasil jepretan.</p>
              </div>

              <!-- Bottom Ornaments & Character Brand Tag -->
              <div class="mt-3 px-1">
                <div class="flex justify-between items-center text-base mb-1">
                  <span>{{ selectedThemeTemplate.stickers[2] }}</span>
                  <span>{{ selectedThemeTemplate.stickers[3] }}</span>
                </div>
                <div
                  class="flex items-center justify-between text-[10px] font-mono tracking-wider font-bold"
                  :class="selectedThemeTemplate.dark ? 'text-white/80' : 'text-primary/80'"
                >
                  <span>{{ selectedThemeTemplate.tag }}</span>
                  <span>2026</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Decoration Controls -->
          <div class="md:col-span-2 space-y-6">
            <div class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm space-y-5">
              <div>
                <h4 class="text-xs font-bold text-primary uppercase tracking-wider mb-2">Ganti Tema Frame & Karakter</h4>
                <div class="flex items-center gap-2.5 flex-wrap">
                  <button
                    v-for="tpl in themeTemplates"
                    :key="tpl.id"
                    @click="selectTheme(tpl)"
                    class="px-3 py-1.5 rounded-full border text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5"
                    :class="selectedThemeTemplate.id === tpl.id ? 'border-secondary bg-secondary-fixed text-primary ring-2 ring-secondary/30 scale-102' : 'border-surface-container-high bg-surface-container-lowest text-on-surface-variant'"
                  >
                    <span class="w-2.5 h-2.5 rounded-full border border-black/20" :style="{ backgroundColor: tpl.bg }"></span>
                    <span>{{ tpl.name }}</span>
                  </button>
                </div>
              </div>

              <div>
                <h4 class="text-xs font-bold text-primary uppercase tracking-wider mb-2">Pilih Stiker Dekorasi</h4>
                <div class="flex items-center gap-2.5 flex-wrap">
                  <button
                    v-for="stk in stickerOptions"
                    :key="stk.emoji"
                    @click="applySticker(stk.emoji)"
                    class="px-3.5 py-2 rounded-2xl bg-surface-container-low hover:bg-secondary-fixed text-lg flex items-center gap-1.5 transition-colors cursor-pointer"
                    :class="selectedStickerEmoji === stk.emoji ? 'bg-secondary-fixed ring-2 ring-secondary' : ''"
                  >
                    <span>{{ stk.emoji }}</span>
                    <span class="text-[11px] font-semibold text-primary">{{ stk.label }}</span>
                  </button>
                </div>
                <p class="text-[11px] text-on-surface-variant mt-2">Sentuh stiker untuk menempelkan ke photostrip.</p>
              </div>
            </div>

            <button
              @click="startPayment"
              class="w-full py-4 rounded-full bg-primary-container text-on-primary font-bold text-xs shadow-soft-md hover:shadow-soft-lg hover:scale-101 transition-all flex items-center justify-center gap-2 cursor-pointer"
            >
              <span>Lanjut ke Pembayaran QRIS</span>
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
          </div>
        </div>
      </div>

      <!-- ================= 6. STAGE: PAYMENT ================= -->
      <div v-else-if="stage === 'payment'" class="w-full max-w-xl text-center">
        <span class="text-xs uppercase font-bold tracking-widest text-secondary block mb-1">Langkah 4 dari 4</span>
        <h2 class="text-3xl font-light text-primary mb-2">Pembayaran Digital QRIS</h2>
        <p class="text-xs text-on-surface-variant mb-6">Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking apa saja.</p>

        <div class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-xl mb-6">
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
          <div class="p-4 bg-white rounded-2xl border border-surface-container-high shadow-soft-sm inline-block mb-4">
            <img v-if="paymentQrUrl" :src="paymentQrUrl" alt="QRIS Angkasa" class="w-52 h-52 mx-auto" />
            <span v-else class="text-xs text-on-surface-variant">Menyiapkan tagihan…</span>
          </div>

          <div class="flex items-center justify-center gap-2 text-xs font-semibold text-secondary">
            <span class="material-symbols-outlined text-[18px]">timer</span>
            <span>Menunggu pembayaran... (04:48)</span>
          </div>
        </div>

        <button
          @click="simulatePaymentSuccess"
          class="px-8 py-3.5 rounded-full bg-emerald-600 text-white text-xs font-bold shadow-soft-md hover:bg-emerald-700 transition-all flex items-center justify-center gap-2 mx-auto cursor-pointer"
        >
          <span class="material-symbols-outlined text-[18px]">verified</span>
          <span>Simulasikan Pembayaran Berhasil</span>
        </button>
      </div>

      <!-- ================= 7. STAGE: PRINTING SUCCESS ================= -->
      <div v-else-if="stage === 'print-success'" class="w-full max-w-xl text-center">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4 shadow-soft-md">
          <span class="material-symbols-outlined text-[36px]">check_circle</span>
        </div>
        <h2 class="text-3xl font-light text-primary mb-2">Pembayaran Lunas!</h2>
        <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-6">Printer DNP DS-RX1 sedang mencetak lembar fotomu. Silakan ambil hasil cetakan pada baki keluar di bawah monitor.</p>

        <!-- Photostrip Physical Preview & Printable Container -->
        <div class="flex justify-center mb-6">
          <div
            id="printable-photostrip"
            class="w-48 overflow-hidden rounded-2xl shadow-soft-lg border relative transition-all print:fixed print:left-0 print:top-0 print:w-[4in] print:m-0 print:p-0 print:border-none print:shadow-none print:rounded-none"
            :class="printAspectClass"
            :style="{ backgroundColor: selectedThemeTemplate.bg, borderColor: selectedThemeTemplate.borderColor }"
          >
            <img
              v-if="frameGeometry?.url && printFrameLayer === 'background'"
              :src="frameGeometry.url"
              alt=""
              class="absolute inset-0 h-full w-full object-fill pointer-events-none"
              :style="{ zIndex: 0 }"
            />

            <div
              v-if="!printHasGeometry"
              class="grid h-full gap-1 p-3 pb-5 print:gap-[0.06in] print:p-[0.08in] relative z-10"
              :class="frameLayout === 'single' ? 'grid-cols-2' : 'grid-cols-1'"
            >
              <div
                v-for="strip in printStrips"
                :key="'print-strip-' + strip"
                class="flex h-full min-h-0 flex-col justify-between overflow-hidden"
                :class="strip > 0 ? 'border-l border-dashed border-white/30' : ''"
              >
                <div class="flex justify-between items-center px-1 mb-1 text-sm z-10 relative">
                  <span>{{ selectedThemeTemplate.stickers[0] }}</span>
                  <span>{{ selectedThemeTemplate.stickers[1] }}</span>
                </div>

                <div class="space-y-1.5">
                  <div
                    v-for="(photo, pIdx) in displayPhotos"
                    :key="pIdx"
                    class="w-full aspect-[4/3] rounded-lg overflow-hidden bg-surface-container relative shadow-xs border border-white/20"
                  >
                    <img :src="photo" class="w-full h-full object-cover" />
                    <div v-if="appliedStickers.includes(pIdx)" class="absolute top-1.5 right-1.5 text-base drop-shadow-md">
                      {{ selectedStickerEmoji }}
                    </div>
                  </div>
                </div>

                <div class="mt-2 px-1">
                  <div class="flex justify-between items-center text-sm mb-0.5">
                    <span>{{ selectedThemeTemplate.stickers[2] }}</span>
                    <span>{{ selectedThemeTemplate.stickers[3] }}</span>
                  </div>
                  <div
                    class="flex items-center justify-between text-[8px] font-mono tracking-wider font-bold"
                    :class="selectedThemeTemplate.dark ? 'text-white/80' : 'text-primary/80'"
                  >
                    <span>{{ selectedThemeTemplate.tag }}</span>
                    <span>ANGKASA 2026</span>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="absolute inset-0 z-10">
              <div
                v-for="rect in printGeometrySlots"
                :key="'print-slot-' + rect.stripIndex + '-' + rect.slotIndex"
                class="absolute overflow-hidden border border-white/20 shadow-xs"
                :style="[
                  printSlotStyle(rect),
                  { backgroundColor: photoFitStyle(rect.slot, selectedThemeTemplate.bg).backgroundColor }
                ]"
              >
                <img
                  :src="displayPhotos[rect.photoIndex] || ''"
                  class="w-full h-full"
                  :style="printPhotoStyle(rect.slot)"
                />
                <div v-if="appliedStickers.includes(rect.photoIndex)" class="absolute top-1.5 right-1.5 text-base drop-shadow-md">
                  {{ selectedStickerEmoji }}
                </div>
              </div>

              <div class="absolute bottom-1 left-1 right-1">
                <div class="flex justify-between items-center text-xs">
                  <span>{{ selectedThemeTemplate.stickers[2] }}</span>
                  <span>{{ selectedThemeTemplate.stickers[3] }}</span>
                </div>
                <div
                  class="flex items-center justify-between text-[7px] font-mono tracking-wider font-bold"
                  :class="selectedThemeTemplate.dark ? 'text-white/80' : 'text-primary/80'"
                >
                  <span>{{ selectedThemeTemplate.tag }}</span>
                  <span>{{ printDuplicate ? '4R CUT' : (printOrientation === 'landscape' ? '4R LANDSCAPE' : '4R SHEET') }}</span>
                </div>
              </div>
            </div>

            <img
              v-if="frameGeometry?.url && printFrameLayer === 'foreground'"
              :src="frameGeometry.url"
              alt=""
              class="absolute inset-0 h-full w-full object-fill pointer-events-none"
              :style="{ zIndex: 20 }"
            />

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
        <div class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm mb-6 space-y-4">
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
              class="h-full bg-gradient-to-r from-secondary to-primary-container transition-all duration-300"
              :style="{ width: `${printProgress}%` }"
            ></div>
          </div>

          <p v-if="printProgress >= 100" class="text-xs text-emerald-700 font-bold">
            ✨ Foto selesai dicetak! Lembar fisik sudah keluar di baki printer.
          </p>
          <p v-if="printRequestedAt" class="text-[10px] text-outline font-mono">
            Waktu Permintaan Cetak (print_requested_at): {{ printRequestedAt }}
          </p>
        </div>

        <!-- Download & Browser Print Actions (Card B3) -->
        <div class="flex flex-wrap items-center justify-center gap-3 mb-4">
          <button
            @click="triggerBrowserPrint"
            class="px-6 py-2.5 rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-bold text-primary transition-all shadow-soft-sm flex items-center gap-2 cursor-pointer"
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
          class="px-8 py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:shadow-soft-lg hover:scale-102 transition-all mx-auto cursor-pointer"
        >
          Selesai & Kembali ke Layar Siaga
        </button>
      </div>

    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { presets, kioskStatus, fetchPresets, fetchBoothStatus, formatRupiah, showToast } from '@/composables/usePhotobooth'
import { boothApi } from '@/api/boothApi'
import { clientApi } from '@/api/clientApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import {
  migrateDecorationElements,
  photoFitStyle,
  resolveGeometrySlots,
  shapeStyle
} from '@/composables/useFrameSlots'

const stage = ref('idle') // idle, select-preset, camera, qr-connect, live-decor, payment, print-success

const boothLabel = computed(() => {
  const name = kioskStatus.value?.boothName
  const location = kioskStatus.value?.location
  if (!name && !location) return 'Booth belum terhubung'
  return [name, location].filter(Boolean).join(' • ')
})

// Sesi dibuat oleh backend; QR memakai share_token yang dikembalikan API.
const sessionToken = ref('')
const sessionNumber = ref(null)
const sessionCode = computed(() => sessionNumber.value ? `ANGKASA-${String(sessionNumber.value).padStart(4, '0')}` : 'ANGKASA--')
const paymentData = ref(null)
const authRequired = ref(false)
const paymentQrUrl = computed(() => {
  const value = paymentData.value?.qr_string || paymentData.value?.qr_url || paymentData.value?.invoice_ref
  if (!value) return ''
  return `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(value)}`
})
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
  return `${decorationOrigin.value}/editor?share_token=${encodeURIComponent(sessionToken.value)}&package=${encodeURIComponent(selectedPreset.value?.name || 'Standard')}&themeId=${encodeURIComponent(selectedThemeTemplate.value?.id || 'T01')}&frameColor=${encodeURIComponent(selectedFrameColor.value)}&frameLayout=${encodeURIComponent(frameLayout.value)}`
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
const mobileEditorQR = computed(() => {
  if (!mobileEditorUrl.value) return ''
  return `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(mobileEditorUrl.value)}`
})
const selectedPreset = ref(null)
const currentPose = ref(1)
const countdown = ref(0)
const isFlashing = ref(false)
const capturedPhotos = ref([])
const printProgress = ref(0)

// Real-Time Camera State
const videoElement = ref(null)
const mediaStream = ref(null)
const isWebcamActive = ref(false)

// Decoration State
const selectedFrameColor = ref('#ffffff')
const selectedStickerEmoji = ref('✨')
const appliedStickers = ref([0, 1])
const decorElements = ref([])

// Karakter & Desain Frame Templates (Seperti Hachiware, Y2K, Sanrio, Minimalis)
const themeTemplates = [
  {
    id: 'T01',
    name: 'Hachiware Cat',
    category: 'Cute Character',
    bg: '#6ba3be',
    dark: false,
    borderColor: '#4d839e',
    tag: 'hachiware 🐾',
    stickers: ['🐱', '🎀', '✨', '🐾', '⭐', '🤍'],
    caption: 'Hachiware Blue Dream'
  },
  {
    id: 'T02',
    name: 'Sweet Ribbon Pink',
    category: 'Coquette Floral',
    bg: '#fce7f3',
    dark: false,
    borderColor: '#f472b6',
    tag: 'sweet ribbon 🎀',
    stickers: ['🎀', '🌸', '💖', '🩰', '🍰', '✨'],
    caption: 'Lovely Memories'
  },
  {
    id: 'T03',
    name: 'Y2K Cyber Chrome',
    category: 'Trendy Y2K',
    bg: '#1a102f',
    dark: true,
    borderColor: '#aba7ff',
    tag: 'CYBER★STAR',
    stickers: ['⭐', '💫', '🔥', '💿', '🛸', '✨'],
    caption: 'ANGKASA Y2K CLUB'
  },
  {
    id: 'T04',
    name: 'Daisy Meadow Mint',
    category: 'Pastel Garden',
    bg: '#d1fae5',
    dark: false,
    borderColor: '#34d399',
    tag: 'daisy spring 🌼',
    stickers: ['🌼', '🍀', '🌈', '🦋', '🌷', '✨'],
    caption: 'Sunny Sunshine'
  },
  {
    id: 'T05',
    name: 'Midnight Ethereal',
    category: 'Modern Dark',
    bg: '#0a0714',
    dark: true,
    borderColor: '#7c3aed',
    tag: 'ANGKASA STUDIO',
    stickers: ['✨', '🌙', '🌌', '💫', '💎', '🤍'],
    caption: 'Midnight Classic'
  },
  {
    id: 'T06',
    name: 'Classic White Clean',
    category: 'Minimal Clean',
    bg: '#ffffff',
    dark: false,
    borderColor: '#e2e2e4',
    tag: 'ANGKASA 2026',
    stickers: ['✨', '📸', '🎞️', '🖤', '⭐', '🤍'],
    caption: 'Timeless Monocle'
  }
]

const selectedThemeTemplate = ref(themeTemplates[0])

function selectTheme(tpl) {
  selectedThemeTemplate.value = tpl
  selectedFrameColor.value = tpl.bg
}

const currentFrameName = computed(() => {
  return frameColors.find(f => f.hex === selectedFrameColor.value)?.name || 'Custom'
})

const stickerOptions = [
  { emoji: '✨', label: 'Glitter' },
  { emoji: '💖', label: 'Heart' },
  { emoji: '⭐', label: 'Bintang' },
  { emoji: '🔥', label: 'Flame' },
  { emoji: '🐱', label: 'Kitty' }
]

const displayPhotos = computed(() => {
  if (!selectedPreset.value) return []
  return capturedPhotos.value.slice(0, selectedPreset.value.poses)
})

const frameLayout = computed(() => selectedPreset.value?.frameLayout || 'single')
const printStrips = computed(() => frameLayout.value === 'single' ? [0, 1] : [0])

const frameGeometry = computed(() => selectedPreset.value?.frameGeometry || null)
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

function printPhotoStyle(slot) {
  const { objectFit, objectPosition } = photoFitStyle(slot, selectedThemeTemplate.value.bg)
  return { objectFit, objectPosition }
}

function printDecorStyle(el) {
  const base = {
    left: `${el.x}%`,
    top: `${el.y}%`,
    transform: `translate(-50%, -50%) rotate(${el.rotation || 0}deg)`,
    zIndex: Number(el.zIndex) || (el.type === 'text' ? 31 : 30)
  }

  if (el.type === 'sticker') {
    return { ...base, width: `${(el.scale || 1) * 8}%` }
  }

  return { ...base, fontSize: (el.fontSize || 12) + 'px', ...el.style }
}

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

async function startCameraStage() {
  if (!selectedPreset.value) return
  capturedPhotos.value = []
  currentPose.value = 1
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

function selectPreset(item) {
  selectedPreset.value = item
}

function startPoseCountdown() {
  countdown.value = 3
  const interval = setInterval(() => {
    countdown.value--
    if (countdown.value === 0) {
      clearInterval(interval)
      triggerShutterFlash()
    }
  }, 1000)
}

function captureFrameFromWebcam() {
  if (isWebcamActive.value && videoElement.value && videoElement.value.videoWidth) {
    const canvas = document.createElement('canvas')
    canvas.width = videoElement.value.videoWidth
    canvas.height = videoElement.value.videoHeight
    const ctx = canvas.getContext('2d')
    // Mirror horizontally to match what the user sees on screen
    ctx.translate(canvas.width, 0)
    ctx.scale(-1, 1)
    ctx.drawImage(videoElement.value, 0, 0, canvas.width, canvas.height)
    return canvas.toDataURL('image/jpeg', 0.95)
  }
  return null
}

function triggerShutterFlash() {
  const photo = captureFrameFromWebcam()
  if (!photo) {
    showToast('Tidak ada hasil kamera. Buka webcam terlebih dahulu.', 'error')
    return
  }

  isFlashing.value = true

  setTimeout(() => {
    isFlashing.value = false
    capturedPhotos.value.push(photo)

    if (currentPose.value < selectedPreset.value.poses) {
      currentPose.value++
      setTimeout(() => {
        startPoseCountdown()
      }, 1500)
    } else {
      setTimeout(async () => {
        stopWebcam()
        stage.value = 'qr-connect'
        showToast('Semua pose berhasil diambil!')

        try {
          const response = await boothApi.createSession(selectedPreset.value.id)
          sessionToken.value = response?.data?.share_token || ''
          sessionNumber.value = response?.data?.session_number ?? null

          if (sessionToken.value) {
            await clientApi.savePhotos(sessionToken.value, {
              preset: selectedPreset.value?.name,
              themeId: selectedThemeTemplate.value?.id,
              frameColor: selectedFrameColor.value,
              photos: capturedPhotos.value
            })
          }
        } catch (e) {
          console.warn('Failed to create/sync session:', e)
          showToast('Sesi tersimpan lokal, tapi gagal sinkron ke server.', 'error')
        }
      }, 1200)
    }
  }, 200)
}

function takeManualPhoto() {
  if (countdown.value > 0) {
    countdown.value = 0
  }
  triggerShutterFlash()
}

function applySticker(emoji) {
  selectedStickerEmoji.value = emoji
  appliedStickers.value = [0, 1, 2]
  showToast(`Stiker ${emoji} ditempelkan ke strip foto!`)
}

const printRequestedAt = ref(null)

async function startPayment() {
  if (!sessionToken.value) {
    showToast('Sesi belum dibuat di server. Ulangi pengambilan foto.', 'error')
    return
  }

  try {
    const current = await clientApi.getDecoration(sessionToken.value)
    const currentData = current?.data?.decoration_data || {}

    await clientApi.saveDecoration(sessionToken.value, {
      ...currentData,
      themeId: selectedThemeTemplate.value?.id,
      frameColor: selectedFrameColor.value,
      stickers: appliedStickers.value,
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

async function simulatePaymentSuccess() {
  if (!sessionToken.value) {
    showToast('Sesi tidak ditemukan. Ulangi dari awal.', 'error')
    return
  }

  try {
    await clientApi.confirmPayment(sessionToken.value)
  } catch (e) {
    console.warn('Failed to confirm payment:', e)
    showToast(e?.message || 'Gagal mengonfirmasi pembayaran.', 'error')
    return
  }

  try {
    const current = await clientApi.getDecoration(sessionToken.value)
    const elements = current?.data?.decoration_data?.decor_elements || []
    decorElements.value = migrateDecorationElements(elements, displayPhotos.value.length)
  } catch (e) {
    console.warn('Failed to load decoration for print:', e)
    decorElements.value = []
  }

  stage.value = 'print-success'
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
  stopWebcam()
  stage.value = 'idle'
  printProgress.value = 0
  printRequestedAt.value = null
  capturedPhotos.value = []
  decorElements.value = []
  currentPose.value = 1
  sessionToken.value = ''
  sessionNumber.value = null
  paymentData.value = null
}

function finishSession() {
  resetSession()
}

function finishAndFreeBooth() {
  const currentCode = sessionCode.value
  resetSession()
  showToast(`Sesi ${currentCode} tersimpan! Bilik kamera siap untuk antrean berikutnya. Silakan lanjutkan menghias di HP atau ke kasir.`, 'success', 6000)
}

function retakePhotos() {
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

onMounted(() => {
  window.addEventListener('beforeprint', onBeforePrint)
  window.addEventListener('afterprint', onAfterPrint)
  loadKioskData()

  // If directly opened at camera stage
  if (stage.value === 'camera') {
    startWebcam()
  }
})

onUnmounted(() => {
  window.removeEventListener('beforeprint', onBeforePrint)
  window.removeEventListener('afterprint', onAfterPrint)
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
