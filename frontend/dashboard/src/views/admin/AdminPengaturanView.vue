<template>
  <AdminLayout title="Pengaturan Kiosk & Sistem" subtitle="Identitas bilik booth dan status telemetri hardware kamera & printer">
    <div class="flex flex-col gap-lg w-full max-w-[1040px]">
      <!-- Segmented Tabs -->
      <div role="tablist" aria-label="Tab Pengaturan" class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface-container-lowest border border-rule w-fit">
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'booth'"
          @click="activeTab = 'booth'"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full text-sm transition-colors"
          :class="activeTab === 'booth' ? 'bg-primary-container text-on-primary font-semibold' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span>
          <span>Konfigurasi Booth</span>
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'akun'"
          @click="activeTab = 'akun'"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full text-sm transition-colors"
          :class="activeTab === 'akun' ? 'bg-primary-container text-on-primary font-semibold' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">shield_person</span>
          <span>Akun &amp; Keamanan</span>
        </button>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="boothState === 'loading'" class="flex flex-col gap-lg">
        <div class="h-64 rounded-md bg-surface-container-lowest border border-rule"></div>
        <div class="h-48 rounded-md bg-surface-container-lowest border border-rule"></div>
      </div>

      <!-- Error State -->
      <div v-else-if="boothState === 'error'" class="p-xl rounded-md bg-surface-container-lowest border border-error/30 shadow-soft-sm flex flex-col items-center gap-md text-center">
        <span class="material-symbols-outlined text-[40px] text-error" aria-hidden="true">cloud_off</span>
        <h2 class="text-title text-on-surface">Gagal Memuat Konfigurasi</h2>
        <p class="text-sm text-on-surface-variant">{{ boothError }}</p>
        <button
          type="button"
          @click="loadBoothStatus"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full bg-primary-container text-on-primary text-sm transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          <span>Coba Muat Ulang</span>
        </button>
      </div>

      <!-- Loaded Content -->
      <template v-else-if="kioskStatus">
        <!-- ============ TAB 1: KONFIGURASI BOOTH ============ -->
        <div v-if="activeTab === 'booth'" class="flex flex-col gap-lg">
          <!-- ===== Section 1: Identitas & Lokasi Booth ===== -->
          <section class="bg-surface-container-lowest border border-rule rounded-md p-xl shadow-soft-sm flex flex-col gap-lg">
            <div class="flex flex-wrap items-center justify-between gap-md">
              <div class="flex flex-col gap-3xs">
                <div class="flex items-center gap-sm flex-wrap">
                  <h2 class="text-title text-on-surface">Identitas &amp; Lokasi Booth</h2>
                  <span
                    class="px-sm py-2xs rounded-full text-xs font-medium"
                    :class="isEditingBooth ? 'bg-warning-container text-on-warning-container' : 'bg-surface-container text-on-surface-variant'"
                  >
                    {{ isEditingBooth ? 'Mode Edit' : 'Tersinkronisasi' }}
                  </span>
                </div>
                <p class="text-sm text-on-surface-variant">Informasi unit bilik dan konfigurasi penempatan yang tampil di layar kiosk.</p>
              </div>

              <div class="flex items-center gap-sm">
                <button
                  v-if="!isEditingBooth"
                  type="button"
                  @click="startEditBooth"
                  class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
                >
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                  <span>Ubah Informasi</span>
                </button>
                <template v-else>
                  <button
                    type="button"
                    @click="cancelEditBooth"
                    class="inline-flex items-center min-h-10 px-md py-xs rounded-full text-on-surface-variant hover:text-on-surface text-sm transition-colors"
                  >
                    Batal
                  </button>
                  <button
                    type="button"
                    @click="saveEditBooth"
                    class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary text-sm transition-colors"
                  >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                    <span>Simpan Perubahan</span>
                  </button>
                </template>
              </div>
            </div>

            <!-- VIEW MODE: Informative Display Tiles -->
            <div v-if="!isEditingBooth" class="grid grid-cols-1 md:grid-cols-2 gap-md">
              <!-- Tile 1: ID Booth Unit -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start justify-between gap-md">
                <div class="flex items-start gap-md min-w-0">
                  <span class="w-10 h-10 rounded-md bg-surface-container text-on-surface-variant flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_2</span>
                  </span>
                  <div class="min-w-0">
                    <span class="block text-xs text-on-surface-variant">ID Booth Unit</span>
                    <span class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">{{ kioskStatus.boothId }}</span>
                    <span class="block text-xs text-on-surface-variant mt-3xs">Pengenal unik terminal di sistem</span>
                  </div>
                </div>
                <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule text-xs text-on-surface-variant shrink-0">
                  <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span>
                  <span>Terkunci</span>
                </span>
              </div>

              <!-- Tile 2: Nama Booth -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
                <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">storefront</span>
                </span>
                <div class="flex-1 min-w-0">
                  <span class="block text-xs text-on-surface-variant">Nama Booth</span>
                  <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.boothName }}</span>
                  <span class="block text-xs text-on-surface-variant mt-3xs">Label nama bilik yang tampil di layar kiosk</span>
                </div>
              </div>

              <!-- Tile 3: Lokasi Penempatan -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
                <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">location_on</span>
                </span>
                <div class="flex-1 min-w-0">
                  <span class="block text-xs text-on-surface-variant">Lokasi Penempatan</span>
                  <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.location }}</span>
                  <span class="block text-xs text-on-surface-variant mt-3xs">Lokasi fisik instalasi unit photobooth</span>
                </div>
              </div>

              <!-- Tile 4: Batas Waktu Idle Kiosk -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
                <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">timer</span>
                </span>
                <div class="flex-1 min-w-0">
                  <span class="block text-xs text-on-surface-variant">Batas Waktu Idle Kiosk</span>
                  <span class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">
                    {{ kioskStatus.screenTimeout }} Detik ({{ Math.round(kioskStatus.screenTimeout / 60) }} menit)
                  </span>
                  <span class="block text-xs text-on-surface-variant mt-3xs">Kembali ke layar awal jika tidak ada interaksi</span>
                </div>
              </div>
            </div>

            <!-- EDIT MODE: Interactive Form Inputs -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-md">
              <div class="flex flex-col gap-xs">
                <label for="edit-booth-id" class="block text-xs text-on-surface">
                  ID Booth <span class="text-on-surface-variant">(Sistem)</span>
                </label>
                <div class="relative">
                  <input
                    id="edit-booth-id"
                    :value="editForm.boothId"
                    readonly
                    aria-label="ID Booth"
                    class="w-full min-h-10 rounded-sm border border-rule bg-surface-container px-sm py-2xs pr-md text-sm text-on-surface-variant cursor-not-allowed"
                  />
                  <span class="material-symbols-outlined text-[16px] text-on-surface-variant absolute right-sm top-1/2 -translate-y-1/2" aria-hidden="true">lock</span>
                </div>
              </div>

              <div class="flex flex-col gap-xs">
                <label for="edit-booth-name" class="block text-xs text-on-surface">Nama Booth</label>
                <input
                  id="edit-booth-name"
                  v-model="editForm.boothName"
                  placeholder="Contoh: AngkasaBooth Grand Atrium"
                  class="w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                />
              </div>

              <div class="flex flex-col gap-xs">
                <label for="edit-booth-location" class="block text-xs text-on-surface">Lokasi Penempatan</label>
                <input
                  id="edit-booth-location"
                  v-model="editForm.location"
                  placeholder="Contoh: Grand Atrium, Lantai GF"
                  class="w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                />
              </div>

              <div class="flex flex-col gap-xs">
                <label for="edit-booth-timeout" class="block text-xs text-on-surface">Batas Waktu Idle (Detik)</label>
                <input
                  id="edit-booth-timeout"
                  v-model.number="editForm.screenTimeout"
                  type="number"
                  min="30"
                  max="600"
                  class="w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                />
                <span class="block text-xs text-on-surface-variant">Waktu hitung mundur kembali ke mode siaga (30 - 600 detik).</span>
              </div>
            </div>
          </section>

          <!-- ===== Section 2: Perangkat Keras ===== -->
          <section class="bg-surface-container-lowest border border-rule rounded-md p-xl shadow-soft-sm flex flex-col gap-md">
            <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
              <div class="flex flex-col gap-3xs">
                <h2 class="text-title text-on-surface">Perangkat Keras</h2>
                <p class="text-sm text-on-surface-variant">Status koneksi kamera dan sisa kertas printer termal 4R.</p>
              </div>
              <button
                type="button"
                @click="loadBoothStatus"
                class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
                title="Perbarui telemetri"
              >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
                <span>Perbarui Status</span>
              </button>
            </div>

            <div class="divide-y divide-rule">
              <!-- Kamera -->
              <div class="py-md flex flex-col sm:flex-row sm:items-center justify-between gap-md">
                <div class="flex items-center gap-md">
                  <span class="w-10 h-10 rounded-full bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">photo_camera</span>
                  </span>
                  <div class="flex flex-col">
                    <span class="text-sm text-on-surface font-semibold">{{ kioskStatus.camera.name }}</span>
                    <span class="text-xs text-on-surface-variant tabular-nums">
                      {{ kioskStatus.camera.resolution || '1080p' }} · {{ kioskStatus.camera.fps || 30 }} FPS
                    </span>
                  </div>
                </div>

                <div class="flex flex-wrap items-center gap-sm">
                  <span
                    class="inline-flex w-fit items-center gap-2xs px-sm py-2xs rounded-full text-xs font-medium"
                    :class="isCameraOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                  >
                    <span class="w-2 h-2 rounded-full" :class="isCameraOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
                    {{ isCameraOnline ? 'Terhubung' : 'Terputus' }}
                  </span>
                  <button
                    type="button"
                    @click="testCamera"
                    :disabled="!isCameraOnline"
                    class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors disabled:opacity-50"
                  >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">shutter_speed</span>
                    <span>Simulasi Shutter</span>
                  </button>
                  <button
                    type="button"
                    @click="toggleCameraSim"
                    class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface-container-low border border-rule text-on-surface-variant hover:bg-paper-2 text-xs transition-colors"
                    title="Uji coba toggle On/Off status kamera"
                  >
                    Simulasi
                  </button>
                </div>
              </div>

              <!-- Printer -->
              <div class="pt-md flex flex-col sm:flex-row sm:items-center justify-between gap-md">
                <div class="flex items-center gap-md">
                  <span class="w-10 h-10 rounded-full bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
                  </span>
                  <div class="flex flex-col">
                    <span class="text-sm text-on-surface font-semibold">{{ kioskStatus.printer.name }}</span>
                    <span class="text-xs text-on-surface-variant">
                      {{ kioskStatus.printer.status }} · Ribbon: {{ kioskStatus.printer.ribbonStatus || 'Normal' }}
                    </span>
                  </div>
                </div>

                <div class="flex flex-wrap items-center gap-md">
                  <div class="w-36 flex flex-col gap-2xs">
                    <div class="flex items-center justify-between text-xs">
                      <span class="text-on-surface-variant">Kertas</span>
                      <span class="text-on-surface font-semibold tabular-nums">
                        {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity || 700 }}
                      </span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-paper-2 overflow-hidden">
                      <div
                        class="h-full rounded-full transition-colors duration-500"
                        :class="kioskStatus.printer.paperRemaining > 50 ? 'bg-secondary' : 'bg-error'"
                        :style="{ width: Math.min(100, Math.max(5, (kioskStatus.printer.paperRemaining / (kioskStatus.printer.totalCapacity || 700)) * 100)) + '%' }"
                      ></div>
                    </div>
                  </div>
                  <span
                    class="inline-flex w-fit items-center gap-2xs px-sm py-2xs rounded-full text-xs font-medium"
                    :class="isPrinterOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                  >
                    <span class="w-2 h-2 rounded-full" :class="isPrinterOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
                    {{ isPrinterOnline ? 'Siap Cetak' : 'Terputus' }}
                  </span>
                  <button
                    type="button"
                    @click="testPrinter"
                    :disabled="!isPrinterOnline"
                    class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors disabled:opacity-50"
                  >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">receipt_long</span>
                    <span>Simulasi Cetak</span>
                  </button>
                  <button
                    type="button"
                    @click="togglePrinterSim"
                    class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface-container-low border border-rule text-on-surface-variant hover:bg-paper-2 text-xs transition-colors"
                    title="Uji coba toggle On/Off status printer"
                  >
                    Simulasi
                  </button>
                </div>
              </div>
            </div>
          </section>
        </div>

        <!-- ============ TAB 2: AKUN & KEAMANAN ============ -->
        <div v-else class="flex flex-col gap-lg">
          <section class="bg-surface-container-lowest border border-rule rounded-md p-xl shadow-soft-sm flex flex-col gap-lg">
            <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
              <div class="flex flex-col gap-3xs">
                <h2 class="text-title text-on-surface">Akun Operator &amp; Keamanan</h2>
                <p class="text-sm text-on-surface-variant">Detail akun pengelola studio dan status keamanan di angkasa.digital.</p>
              </div>
              <span class="px-sm py-2xs rounded-full bg-success-container text-on-success-container text-xs font-medium">Aktif &amp; Terverifikasi</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block text-xs text-on-surface-variant">Nama Akun</span>
                <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ adminAuth.user?.name || '-' }}</span>
                <span class="block text-xs text-on-surface-variant mt-3xs">Pemilik operasional studio</span>
              </div>

              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block text-xs text-on-surface-variant">Email Operasional</span>
                <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ adminAuth.user?.email || '-' }}</span>
                <span class="block text-xs text-on-surface-variant mt-3xs">Akun login untuk panel admin</span>
              </div>

              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block text-xs text-on-surface-variant">Peran Akun</span>
                <span class="block text-sm font-semibold text-secondary mt-3xs">{{ adminAuth.user?.role || 'Super Admin' }}</span>
                <span class="block text-xs text-on-surface-variant mt-3xs">Hak akses modul operasional</span>
              </div>

              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block text-xs text-on-surface-variant">Status Keamanan</span>
                <span class="inline-flex items-center gap-2xs px-sm py-2xs mt-3xs rounded-full bg-success-container text-on-success-container text-xs font-medium">
                  <span class="w-2 h-2 rounded-full bg-success" aria-hidden="true"></span>
                  <span>Aktif &amp; Terverifikasi</span>
                </span>
                <span class="block text-xs text-on-surface-variant mt-3xs">Sesi admin terlindungi</span>
              </div>
            </div>
          </section>
        </div>
      </template>
    </div>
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
