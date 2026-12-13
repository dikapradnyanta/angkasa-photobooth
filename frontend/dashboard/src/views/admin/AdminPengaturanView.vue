<template>
  <AdminLayout title="Pengaturan Kiosk & Sistem">
    <div class="flex flex-col gap-lg w-full max-w-[1040px]">
      <!-- Segmented Tabs -->
      <div role="tablist" aria-label="Tab Pengaturan" class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface-container-lowest border border-rule w-fit">
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'booth'"
          @click="activeTab = 'booth'"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full text-sm transition-colors"
          :class="activeTab === 'booth' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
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
          :class="activeTab === 'akun' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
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
        <h2 class="adm-title">Gagal Memuat Konfigurasi</h2>
        <p class="text-sm text-on-surface-variant">{{ boothError }}</p>
        <button
          type="button"
          @click="loadBoothStatus"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full bg-primary-container text-on-primary-container text-sm transition-colors"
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
          <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-lg">
            <div class="flex flex-wrap items-center justify-between gap-md">
              <div class="flex flex-col gap-3xs">
                <h2 class="adm-title">Identitas &amp; Lokasi Booth</h2>
                <p class="text-sm text-on-surface-variant">Informasi unit bilik dan konfigurasi penempatan yang tampil di layar kiosk.</p>
              </div>

              <button
                type="button"
                @click="isEditingBooth ? saveEditBooth() : startEditBooth()"
                class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full text-sm transition-colors"
                :class="isEditingBooth ? 'bg-primary-container text-on-primary-container hover:bg-primary' : 'bg-surface border border-rule text-on-surface hover:bg-paper-2'"
              >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ isEditingBooth ? 'check' : 'edit' }}</span>
                <span>{{ isEditingBooth ? 'Simpan Perubahan' : 'Ubah Informasi' }}</span>
              </button>
            </div>

            <!-- Tiles: tampilan display, edit inline -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
              <!-- Tile 1: ID Booth Unit -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start justify-between gap-md">
                <div class="flex items-start gap-md min-w-0">
                  <span class="w-10 h-10 rounded-md bg-surface-container text-on-surface-variant flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_2</span>
                  </span>
                  <div class="min-w-0">
                    <span class="block adm-meta">ID Booth Unit</span>
                    <span class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">{{ kioskStatus.boothId }}</span>
                    <span class="block adm-meta mt-3xs">Pengenal unik terminal di sistem</span>
                  </div>
                </div>
                <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule adm-meta shrink-0">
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
                  <span class="block adm-meta">Nama Booth</span>
                  <span v-if="!isEditingBooth" class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.boothName }}</span>
                  <input
                    v-else
                    id="edit-booth-name"
                    v-model="editForm.boothName"
                    type="text"
                    placeholder="Contoh: AngkasaBooth Grand Atrium"
                    class="mt-2xs w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                  />
                  <span class="block adm-meta mt-3xs">Label nama bilik yang tampil di layar kiosk</span>
                </div>
              </div>

              <!-- Tile 3: Lokasi Penempatan -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
                <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">location_on</span>
                </span>
                <div class="flex-1 min-w-0">
                  <span class="block adm-meta">Lokasi Penempatan</span>
                  <span v-if="!isEditingBooth" class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.location }}</span>
                  <input
                    v-else
                    id="edit-booth-location"
                    v-model="editForm.location"
                    type="text"
                    placeholder="Contoh: Grand Atrium, Lantai GF"
                    class="mt-2xs w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                  />
                  <span class="block adm-meta mt-3xs">Lokasi fisik instalasi unit photobooth</span>
                </div>
              </div>

              <!-- Tile 4: Batas Waktu Idle Kiosk -->
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
                <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">timer</span>
                </span>
                <div class="flex-1 min-w-0">
                  <span class="block adm-meta">Batas Waktu Idle Kiosk</span>
                  <span v-if="!isEditingBooth" class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">
                    {{ idleLabel(idleMinutes(kioskStatus.screenTimeout)) }}
                  </span>
                  <select
                    v-else
                    id="edit-booth-timeout"
                    v-model.number="editForm.idleMinutes"
                    aria-label="Batas Waktu Idle Kiosk"
                    class="mt-2xs w-full min-h-10 rounded-full border border-rule bg-surface-container-low px-md py-xs text-xs font-medium text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
                  >
                    <option v-for="opt in idleOptions" :key="opt" :value="opt">{{ idleLabel(opt) }}</option>
                  </select>
                  <span class="block adm-meta mt-3xs">Kembali ke layar awal jika tidak ada interaksi</span>
                </div>
              </div>
            </div>
          </section>

          <!-- ===== Section 2: Perangkat Keras ===== -->
          <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-md">
            <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
              <div class="flex flex-col gap-3xs">
                <h2 class="adm-title">Perangkat Keras</h2>
                <p class="text-sm text-on-surface-variant">Status koneksi kamera dan sisa kertas printer termal 4R.</p>
              </div>
              <button
                type="button"
                @click="loadBoothStatus"
                class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
                title="Perbarui telemetri"
              >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
                <span>Uji Koneksi</span>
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
                    <span class="adm-meta tabular-nums">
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
                    <span class="adm-meta">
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
                </div>
              </div>
            </div>
          </section>
        </div>

        <!-- ============ TAB 2: AKUN & KEAMANAN ============ -->
        <div v-else class="flex flex-col gap-lg">
          <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-lg">
            <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
              <div class="flex flex-col gap-3xs">
                <h2 class="adm-title">Akun Operator &amp; Langganan</h2>
                <p class="text-sm text-on-surface-variant">Detail akun pengelola studio dan status paket aktif di angkasa.digital.</p>
              </div>
              <span class="px-sm py-2xs rounded-full bg-success-container text-on-success-container text-xs font-medium">Aktif &amp; Terverifikasi</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block adm-meta">Email Operator</span>
                <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ adminAuth.user?.email || '-' }}</span>
                <span class="block adm-meta mt-3xs">Role: {{ adminAuth.user?.role || '-' }}</span>
              </div>

              <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
                <span class="block adm-meta">Paket Aktif</span>
                <span class="block text-sm font-semibold text-on-surface mt-3xs">Belum tersedia</span>
                <span class="block adm-meta mt-3xs">Status langganan belum dikirim oleh server</span>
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
  idleMinutes: 2
})

function startEditBooth() {
  if (!kioskStatus.value) return
  editForm.value = {
    boothId: kioskStatus.value.boothId,
    boothName: kioskStatus.value.boothName,
    location: kioskStatus.value.location,
    idleMinutes: idleMinutes(kioskStatus.value.screenTimeout)
  }
  isEditingBooth.value = true
}

function idleMinutes(seconds) {
  return Math.round((Number(seconds) || 0) / 60)
}

function idleLabel(minutes) {
  return `${minutes} Menit`
}

const idleOptions = computed(() => {
  const base = [1, 2, 3, 5, 10]
  const current = idleMinutes(kioskStatus.value?.screenTimeout ?? 0)
  return base.includes(current) ? base : [...base, current].sort((a, b) => a - b)
})

async function saveEditBooth() {
  if (!editForm.value.boothName.trim()) {
    showToast('Nama booth tidak boleh kosong.', 'error')
    return
  }
  if (!editForm.value.location.trim()) {
    showToast('Lokasi booth tidak boleh kosong.', 'error')
    return
  }
  if (Number(editForm.value.idleMinutes) < 1) {
    showToast('Batas waktu idle minimal 1 menit.', 'error')
    return
  }

  try {
    const { data } = await dashboardApi.updateBooth({
      name: editForm.value.boothName.trim(),
      location: editForm.value.location.trim(),
      screen_timeout_seconds: Number(editForm.value.idleMinutes) * 60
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
</script>

