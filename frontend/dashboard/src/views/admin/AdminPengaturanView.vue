<template>
  <AdminLayout title="Pengaturan Kiosk & Sistem" subtitle="Identitas bilik booth dan status telemetri hardware kamera & printer">
    <!-- Sub-navigation Tabs -->
    <div class="flex items-center gap-1.5 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60 max-w-md mb-8">
      <button
        @click="activeTab = 'booth'"
        class="flex-1 py-2 rounded-full text-xs font-semibold transition-colors flex items-center justify-center gap-2"
        :class="activeTab === 'booth' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
      >
        <span class="material-symbols-outlined text-[16px]">tune</span>
        <span>Konfigurasi Booth</span>
      </button>
      <button
        @click="activeTab = 'akun'"
        class="flex-1 py-2 rounded-full text-xs font-semibold transition-colors flex items-center justify-center gap-2"
        :class="activeTab === 'akun' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
      >
        <span class="material-symbols-outlined text-[16px]">shield_person</span>
        <span>Akun & Keamanan</span>
      </button>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="boothState === 'loading'" class="max-w-4xl space-y-6">
      <div class="h-64 rounded-[20px] bg-surface-container-low"></div>
      <div class="h-64 rounded-[20px] bg-surface-container-low"></div>
    </div>

    <!-- Error State -->
    <div v-else-if="boothState === 'error'" class="max-w-4xl p-12 rounded-[20px] bg-surface-container-lowest border border-error/30 text-center shadow-soft-sm">
      <span class="material-symbols-outlined text-4xl text-error mb-2">cloud_off</span>
      <h3 class="text-base font-bold text-primary mb-2">Gagal Memuat Konfigurasi</h3>
      <p class="text-xs text-on-surface-variant mb-6">{{ boothError }}</p>
      <button
        @click="loadBoothStatus"
        class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-colors"
      >
        Coba Muat Ulang
      </button>
    </div>

    <!-- Loaded Content -->
    <template v-else-if="kioskStatus">
      <div v-if="activeTab === 'booth'" class="max-w-4xl space-y-6">
        
        <!-- ================= CARD 1: IDENTITAS & LOKASI BOOTH ================= -->
        <div class="p-6 sm:p-8 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-sm space-y-6">
          <div class="flex items-center justify-between pb-4 border-b border-surface-container-high/60">
            <div>
              <div class="flex items-center gap-2">
                <h3 class="text-base font-bold text-primary">Identitas & Lokasi Booth</h3>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" :class="isEditingBooth ? 'bg-warning-container text-on-warning-container border border-warning' : 'bg-surface-container text-on-surface-variant'">
                  {{ isEditingBooth ? 'Mode Edit' : 'Tersinkronisasi' }}
                </span>
              </div>
              <p class="text-xs text-on-surface-variant mt-0.5">Informasi unit bilik dan konfigurasi penempatan operasional.</p>
            </div>

            <!-- Edit Button Actions (Pinterest / Settings Style) -->
            <div>
              <button
                v-if="!isEditingBooth"
                @click="startEditBooth"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-surface-container-low hover:bg-secondary-fixed text-primary text-xs font-bold border border-surface-container-high/80 transition-colors shadow-xs hover:scale-[1.02]"
              >
                <span class="material-symbols-outlined text-[16px] text-secondary">edit</span>
                <span>Ubah Informasi</span>
              </button>

              <div v-else class="flex items-center gap-2">
                <button
                  @click="cancelEditBooth"
                  class="px-3.5 py-1.5 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary transition-colors"
                >
                  Batal
                </button>
                <button
                  @click="saveEditBooth"
                  class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-colors"
                >
                  <span class="material-symbols-outlined text-[16px]">check</span>
                  <span>Simpan</span>
                </button>
              </div>
            </div>
          </div>

          <!-- VIEW MODE: Informative Display Tiles -->
          <div v-if="!isEditingBooth" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- ID Booth Tile -->
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60 flex items-start justify-between">
              <div>
                <span class="text-[11px] font-bold text-on-surface-variant block mb-1">ID Booth Unit</span>
                <p class="text-sm font-bold text-primary">{{ kioskStatus.boothId }}</p>
                <span class="text-[11px] text-on-surface-variant/80 mt-1 block font-medium">Pengenal unik terminal di sistem</span>
              </div>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface-container text-on-surface-variant text-[11px]">
                <span class="material-symbols-outlined text-[12px]">lock</span>
                <span>Terkunci</span>
              </span>
            </div>

            <!-- Nama Booth Tile -->
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60 flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-secondary-fixed text-secondary flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
              </div>
              <div>
                <span class="text-[11px] font-bold text-on-surface-variant block mb-0.5">Nama Booth</span>
                <p class="text-sm font-bold text-primary">{{ kioskStatus.boothName }}</p>
                <span class="text-[11px] text-on-surface-variant/80 mt-0.5 block">Label nama bilik yang tampil di layar kiosk</span>
              </div>
            </div>

            <!-- Lokasi Penempatan Tile -->
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60 flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-primary-fixed text-primary flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[20px]">location_on</span>
              </div>
              <div>
                <span class="text-[11px] font-bold text-on-surface-variant block mb-0.5">Lokasi Penempatan</span>
                <p class="text-sm font-bold text-primary">{{ kioskStatus.location }}</p>
                <span class="text-[11px] text-on-surface-variant/80 mt-0.5 block">Lokasi fisik instalasi unit photobooth</span>
              </div>
            </div>

            <!-- Batas Waktu Idle Tile -->
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60 flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-secondary-fixed text-secondary flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[20px]">timer</span>
              </div>
              <div>
                <span class="text-[11px] font-bold text-on-surface-variant block mb-0.5">Batas Waktu Idle Kiosk</span>
                <p class="text-sm font-bold text-primary">{{ kioskStatus.screenTimeout }} Detik <span class="text-xs text-on-surface-variant font-normal">({{ Math.round(kioskStatus.screenTimeout / 60) }} menit)</span></p>
                <span class="text-[11px] text-on-surface-variant/80 mt-0.5 block">Kembali ke layar awal jika tidak ada interaksi</span>
              </div>
            </div>
          </div>

          <!-- EDIT MODE: Interactive Form Inputs -->
          <div v-else class="space-y-5 animate-fade">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
              <div>
                <label class="block text-xs font-bold text-primary mb-2">
                  ID Booth <span class="text-[11px] font-normal text-on-surface-variant">(Sistem)</span>
                </label>
                <div class="relative">
                  <input
                    :value="editForm.boothId"
                    readonly
                    class="w-full px-4 py-2.5 rounded-xl bg-surface-container border border-surface-container-high text-xs text-on-surface-variant cursor-not-allowed"
                  />
                  <span class="material-symbols-outlined text-[16px] text-on-surface-variant absolute right-3 top-1/2 -translate-y-1/2">lock</span>
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold text-primary mb-2">Nama Booth</label>
                <input
                  v-model="editForm.boothName"
                  placeholder="Contoh: AngkasaBooth Grand Atrium"
                  class="w-full px-4 py-2.5 rounded-xl bg-surface border border-secondary text-xs text-primary font-bold focus:outline-none focus:ring-2 focus:ring-secondary/20 shadow-xs"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
              <div>
                <label class="block text-xs font-bold text-primary mb-2">Lokasi Penempatan</label>
                <input
                  v-model="editForm.location"
                  placeholder="Contoh: Grand Atrium, Lantai GF"
                  class="w-full px-4 py-2.5 rounded-xl bg-surface border border-secondary text-xs text-primary font-bold focus:outline-none focus:ring-2 focus:ring-secondary/20 shadow-xs"
                />
              </div>

              <div>
                <label class="block text-xs font-bold text-primary mb-2">Batas Waktu Idle (Detik)</label>
                <input
                  v-model.number="editForm.screenTimeout"
                  type="number"
                  min="30"
                  max="600"
                  class="w-full px-4 py-2.5 rounded-xl bg-surface border border-secondary text-xs text-primary font-bold focus:outline-none focus:ring-2 focus:ring-secondary/20 shadow-xs"
                />
                <span class="text-[11px] text-on-surface-variant mt-1 block">Waktu hitung mundur kembali ke mode siaga (30 - 600 detik).</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ================= CARD 2: UJI DIAGNOSTIK HARDWARE (ON/OFF VISUAL) ================= -->
        <div class="p-6 sm:p-8 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-sm space-y-6">
          <div class="flex items-center justify-between pb-3 border-b border-surface-container-high/60">
            <div>
              <div class="flex items-center gap-2">
                <h3 class="text-base font-bold text-primary">Status Telemetri &amp; Uji Diagnostik Hardware</h3>
                <span class="w-2 h-2 rounded-full bg-success"></span>
              </div>
              <p class="text-xs text-on-surface-variant mt-0.5">Kondisi waktu-nyata periferal kamera dan printer di bilik booth.</p>
            </div>
            
            <button
              @click="loadBoothStatus"
              class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary border border-surface-container-high/60 transition-colors"
              title="Perbarui telemetri"
            >
              <span class="material-symbols-outlined text-[16px] text-secondary">sync</span>
              <span>Refresh</span>
            </button>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            
            <!-- ====== PERIFERAL 1: KAMERA BOOTH ====== -->
            <div 
              class="p-5 rounded-2xl border transition-colors relative overflow-hidden flex flex-col justify-between"
              :class="isCameraOnline ? 'bg-success-container/50 border-success-container/90 shadow-soft-sm' : 'bg-error-container/30 border-error-container shadow-soft-sm'"
            >
              <div>
                <!-- Top Status Banner -->
                <div class="flex items-center justify-between mb-4">
                  <div class="flex items-center gap-3">
                    <div 
                      class="w-12 h-12 rounded-2xl flex items-center justify-center relative shadow-xs"
                      :class="isCameraOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                    >
                      <span class="material-symbols-outlined text-[26px]">
                        {{ isCameraOnline ? 'photo_camera' : 'videocam_off' }}
                      </span>
                      <!-- Status dot ring indicator -->
                      <span 
                        class="absolute -top-1 -right-1 w-3 h-3 rounded-full ring-2 ring-white"
                        :class="isCameraOnline ? 'bg-success ' : 'bg-error'"
                      ></span>
                    </div>

                    <div>
                      <h4 class="text-xs font-bold text-primary">{{ kioskStatus.camera.name }}</h4>
                      <p class="text-[11px] text-on-surface-variant font-medium mt-0.5">Kamera Pengambil Pose</p>
                    </div>
                  </div>

                  <!-- DEVICE ON / OFF BADGE -->
                  <span 
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold border flex items-center gap-1.5 shadow-xs"
                    :class="isCameraOnline ? 'bg-success-container/90 text-on-success-container border-success' : 'bg-error-container/90 text-on-error-container border-error'"
                  >
                    <span 
                      class="w-2 h-2 rounded-full" 
                      :class="isCameraOnline ? 'bg-success ' : 'bg-error'"
                    ></span>
                    <span>{{ isCameraOnline ? 'DEVICE ON' : 'DEVICE OFF' }}</span>
                  </span>
                </div>

                <!-- Spec Chips -->
                <div class="grid grid-cols-3 gap-2 my-3 text-center">
                  <div class="p-2 rounded-xl bg-surface-container-low/80 border border-surface-container-high/40">
                    <span class="text-[11px] font-bold text-on-surface-variant block">Status</span>
                    <span class="text-[11px] font-bold text-primary">{{ kioskStatus.camera.status }}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-surface-container-low/80 border border-surface-container-high/40">
                    <span class="text-[11px] font-bold text-on-surface-variant block">Resolusi</span>
                    <span class="text-[11px] font-bold text-primary">{{ kioskStatus.camera.resolution || '1080p' }}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-surface-container-low/80 border border-surface-container-high/40">
                    <span class="text-[11px] font-bold text-on-surface-variant block">Frame Rate</span>
                    <span class="text-[11px] font-bold text-primary">{{ kioskStatus.camera.fps || 30 }} FPS</span>
                  </div>
                </div>
              </div>

              <!-- Action & Simulation -->
              <div class="pt-3 border-t border-surface-container-high/60 flex items-center justify-between gap-2 mt-2">
                <button
                  @click="testCamera"
                  :disabled="!isCameraOnline"
                  class="flex-1 py-2 rounded-xl bg-surface-container hover:bg-secondary-fixed text-primary text-xs font-bold border border-surface-container-high/60 transition-colors flex items-center justify-center gap-1.5 shadow-xs disabled:opacity-50"
                >
                  <span class="material-symbols-outlined text-[16px] text-secondary">shutter_speed</span>
                  <span>Simulasi Shutter</span>
                </button>
                <button
                  @click="toggleCameraSim"
                  class="px-3 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-[11px] font-semibold text-on-surface-variant transition-colors"
                  title="Uji coba toggle On/Off status kamera"
                >
                  Simulasi
                </button>
              </div>
            </div>

            <!-- ====== PERIFERAL 2: PRINTER DNP DS-RX1HS ====== -->
            <div 
              class="p-5 rounded-2xl border transition-colors relative overflow-hidden flex flex-col justify-between"
              :class="isPrinterOnline ? 'bg-success-container/50 border-success-container/90 shadow-soft-sm' : 'bg-error-container/30 border-error-container shadow-soft-sm'"
            >
              <div>
                <!-- Top Status Banner -->
                <div class="flex items-center justify-between mb-4">
                  <div class="flex items-center gap-3">
                    <div 
                      class="w-12 h-12 rounded-2xl flex items-center justify-center relative shadow-xs"
                      :class="isPrinterOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                    >
                      <span class="material-symbols-outlined text-[26px]">print</span>
                      <!-- Status dot ring indicator -->
                      <span 
                        class="absolute -top-1 -right-1 w-3 h-3 rounded-full ring-2 ring-white"
                        :class="isPrinterOnline ? 'bg-success ' : 'bg-error'"
                      ></span>
                    </div>

                    <div>
                      <h4 class="text-xs font-bold text-primary">{{ kioskStatus.printer.name }}</h4>
                      <p class="text-[11px] text-on-surface-variant font-medium mt-0.5">Printer Termal 4R (Sublimasi)</p>
                    </div>
                  </div>

                  <!-- DEVICE ON / OFF BADGE -->
                  <span 
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold border flex items-center gap-1.5 shadow-xs"
                    :class="isPrinterOnline ? 'bg-success-container/90 text-on-success-container border-success' : 'bg-error-container/90 text-on-error-container border-error'"
                  >
                    <span 
                      class="w-2 h-2 rounded-full" 
                      :class="isPrinterOnline ? 'bg-success ' : 'bg-error'"
                    ></span>
                    <span>{{ isPrinterOnline ? 'DEVICE ON' : 'DEVICE OFF' }}</span>
                  </span>
                </div>

                <!-- Paper Capacity & Meter Progress Bar -->
                <div class="my-3 p-3 rounded-xl bg-surface-container-low/80 border border-surface-container-high/40 space-y-1.5">
                  <div class="flex items-center justify-between text-xs font-bold">
                    <span class="text-[11px] text-on-surface-variant font-bold">Sisa Kertas Cetak</span>
                    <span :class="kioskStatus.printer.paperRemaining > 50 ? 'text-success' : 'text-error'">
                      {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity || 700 }} Lembar
                    </span>
                  </div>
                  <!-- Visual Paper Progress Bar -->
                  <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
                    <div 
                      class="h-full rounded-full transition-colors duration-500"
                      :class="kioskStatus.printer.paperRemaining > 50 ? 'bg-success' : 'bg-error'"
                      :style="{ width: Math.min(100, Math.max(5, (kioskStatus.printer.paperRemaining / (kioskStatus.printer.totalCapacity || 700)) * 100)) + '%' }"
                    ></div>
                  </div>
                  <div class="flex justify-between items-center text-[11px] text-on-surface-variant pt-0.5">
                    <span>Status: <strong>{{ kioskStatus.printer.status }}</strong></span>
                    <span>Ribbon: <strong>{{ kioskStatus.printer.ribbonStatus || 'Normal' }}</strong></span>
                  </div>
                </div>
              </div>

              <!-- Action & Simulation -->
              <div class="pt-3 border-t border-surface-container-high/60 flex items-center justify-between gap-2 mt-2">
                <button
                  @click="testPrinter"
                  :disabled="!isPrinterOnline"
                  class="flex-1 py-2 rounded-xl bg-surface-container hover:bg-secondary-fixed text-primary text-xs font-bold border border-surface-container-high/60 transition-colors flex items-center justify-center gap-1.5 shadow-xs disabled:opacity-50"
                >
                  <span class="material-symbols-outlined text-[16px] text-secondary">receipt_long</span>
                  <span>Simulasi Cetak</span>
                </button>
                <button
                  @click="togglePrinterSim"
                  class="px-3 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-[11px] font-semibold text-on-surface-variant transition-colors"
                  title="Uji coba toggle On/Off status printer"
                >
                  Simulasi
                </button>
              </div>
            </div>

          </div>
        </div>

      </div>

      <!-- ================= TAB 2: AKUN & KEAMANAN ================= -->
      <div v-if="activeTab === 'akun'" class="max-w-4xl space-y-6">
        <div class="p-6 sm:p-8 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-sm space-y-6">
          <h3 class="text-base font-bold text-primary border-b border-surface-container-high/60 pb-3">Profil Pengelola</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60">
              <span class="text-[11px] font-bold text-on-surface-variant block mb-1">Nama Akun</span>
              <p class="text-sm font-bold text-primary">{{ adminAuth.user?.name || '-' }}</p>
            </div>

            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60">
              <span class="text-[11px] font-bold text-on-surface-variant block mb-1">Email Operasional</span>
              <p class="text-sm font-bold text-primary">{{ adminAuth.user?.email || '-' }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60">
              <span class="text-[11px] font-bold text-on-surface-variant block mb-1">Peran Akun</span>
              <p class="text-sm font-bold text-secondary">{{ adminAuth.user?.role || 'Super Admin' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-surface-container-low/70 border border-surface-container-high/60">
              <span class="text-[11px] font-bold text-on-surface-variant block mb-1">Status Keamanan</span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-success-container text-on-success-container">
                <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                <span>Aktif &amp; Terverifikasi</span>
              </span>
            </div>
          </div>
        </div>
      </div>
    </template>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import { dashboardApi } from '@/api/dashboardApi'
import {
  kioskStatus,
  boothState,
  boothError,
  loadBoothStatus,
  adminAuth,
  showToast
} from '@/composables/usePhotobooth'

const activeTab = ref('booth')
const isEditingBooth = ref(false)

const editForm = ref({
  boothId: '',
  boothName: '',
  location: '',
  screenTimeout: 120
})

function startEditBooth() {
  if (!kioskStatus.value) return
  editForm.value = {
    boothId: kioskStatus.value.boothId,
    boothName: kioskStatus.value.boothName,
    location: kioskStatus.value.location,
    screenTimeout: kioskStatus.value.screenTimeout
  }
  isEditingBooth.value = true
}

function cancelEditBooth() {
  isEditingBooth.value = false
}

async function saveEditBooth() {
  if (!editForm.value.boothName.trim()) {
    showToast('Nama booth tidak boleh kosong.', 'error')
    return
  }
  if (!editForm.value.location.trim()) {
    showToast('Lokasi booth tidak boleh kosong.', 'error')
    return
  }

  try {
    const { data } = await dashboardApi.updateBooth({
      name: editForm.value.boothName.trim(),
      location: editForm.value.location.trim(),
      screen_timeout_seconds: Number(editForm.value.screenTimeout)
    })
    if (!data) {
      throw new Error('Data booth kosong dari server.')
    }

    kioskStatus.value.boothName = data.booth_name ?? kioskStatus.value.boothName
    kioskStatus.value.location = data.location ?? kioskStatus.value.location
    kioskStatus.value.screenTimeout = data.screen_timeout_seconds ?? kioskStatus.value.screenTimeout

    isEditingBooth.value = false
    showToast('Konfigurasi booth berhasil diperbarui!')
  } catch (err) {
    showToast(err?.message || 'Gagal memperbarui konfigurasi booth.', 'error')
  }
}

// Visual Online/Offline computed status
const isCameraOnline = computed(() => {
  const s = kioskStatus.value?.camera?.status?.toLowerCase() || ''
  return s.includes('optimal') || s.includes('standby') || s.includes('ready') || s.includes('online') || s.includes('siap')
})

const isPrinterOnline = computed(() => {
  const s = kioskStatus.value?.printer?.status?.toLowerCase() || ''
  return !s.includes('offline') && !s.includes('error') && !s.includes('mati') && (s.includes('ready') || s.includes('siap') || s.includes('online'))
})

function toggleCameraSim() {
  if (!kioskStatus.value?.camera) return
  if (isCameraOnline.value) {
    kioskStatus.value.camera.status = 'Offline'
    showToast('Simulasi: Kamera Offline')
  } else {
    kioskStatus.value.camera.status = 'Standby'
    showToast('Simulasi: Kamera Online (Standby 1080p)')
  }
}

function togglePrinterSim() {
  if (!kioskStatus.value?.printer) return
  if (isPrinterOnline.value) {
    kioskStatus.value.printer.status = 'Offline'
    kioskStatus.value.printer.paperRemaining = 0
    showToast('Simulasi: Printer Offline')
  } else {
    kioskStatus.value.printer.status = 'Siap Cetak'
    kioskStatus.value.printer.paperRemaining = 412
    showToast('Simulasi: Printer Online (Siap Cetak - 412 Lembar)')
  }
}

function testCamera() {
  showToast(`Simulasi: shutter ${kioskStatus.value.camera.name} (${kioskStatus.value.camera.status})`)
}

function testPrinter() {
  showToast(`Simulasi: cetak ${kioskStatus.value.printer.name} (${kioskStatus.value.printer.status})`)
}
</script>
