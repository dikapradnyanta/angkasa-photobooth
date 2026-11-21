<template>
  <AdminLayout title="Pengaturan Kiosk & Sistem" subtitle="Konfigurasi identitas bilik booth, integrasi hardware kamera & printer, serta payment gateway">
    <div class="flex items-center gap-1.5 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60 max-w-md mb-8">
      <button
        @click="activeTab = 'booth'"
        class="flex-1 py-2 rounded-full text-xs font-semibold transition-all"
        :class="activeTab === 'booth' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
      >
        Konfigurasi Booth
      </button>
      <button
        @click="activeTab = 'pembayaran'"
        class="flex-1 py-2 rounded-full text-xs font-semibold transition-all"
        :class="activeTab === 'pembayaran' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
      >
        Payment Gateway
      </button>
      <button
        @click="activeTab = 'akun'"
        class="flex-1 py-2 rounded-full text-xs font-semibold transition-all"
        :class="activeTab === 'akun' ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
      >
        Akun & Keamanan
      </button>
    </div>

    <div v-if="boothState === 'loading'" class="max-w-4xl space-y-6">
      <div class="h-72 rounded-3xl bg-surface-container-low animate-pulse"></div>
      <div class="h-56 rounded-3xl bg-surface-container-low animate-pulse"></div>
    </div>

    <div v-else-if="boothState === 'error'" class="max-w-4xl p-12 rounded-3xl bg-surface-container-lowest border border-error/30 text-center">
      <span class="material-symbols-outlined text-4xl text-error mb-2">cloud_off</span>
      <h3 class="text-base font-bold text-primary mb-2">Gagal Memuat Konfigurasi</h3>
      <p class="text-xs text-on-surface-variant mb-6">{{ boothError }}</p>
      <button
        @click="loadBoothStatus"
        class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold"
      >
        Coba Muat Ulang
      </button>
    </div>

    <template v-else-if="kioskStatus">
      <div v-if="activeTab === 'booth'" class="max-w-4xl space-y-6">
        <div class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm space-y-6">
          <h3 class="text-base font-bold text-primary border-b border-surface-container-high/60 pb-3">Identitas & Lokasi Booth</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">ID Booth</label>
              <input
                :value="kioskStatus.boothId"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface font-mono"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Nama Booth</label>
              <input
                :value="kioskStatus.boothName"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Lokasi Penempatan</label>
              <input
                :value="kioskStatus.location"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Batas Waktu Idle (Detik)</label>
              <input
                :value="kioskStatus.screenTimeout"
                readonly
                type="number"
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
              <span class="text-[10px] text-on-surface-variant mt-1 block">Data berasal dari perangkat booth terhubung.</span>
            </div>
          </div>
        </div>

        <div class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm space-y-6">
          <h3 class="text-base font-bold text-primary border-b border-surface-container-high/60 pb-3">Uji Diagnostik Hardware</h3>
          <p class="text-xs text-on-surface-variant">Status periferal diambil langsung dari telemetri booth.</p>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60 flex items-center justify-between">
              <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-secondary text-[24px]">photo_camera</span>
                <div>
                  <h4 class="text-xs font-bold text-primary">{{ kioskStatus.camera.name }}</h4>
                  <p class="text-[10px] text-on-surface-variant">{{ kioskStatus.camera.status }} · {{ kioskStatus.camera.resolution }} {{ kioskStatus.camera.fps }} FPS</p>
                </div>
              </div>
              <button
                @click="testCamera"
                class="px-4 py-2 rounded-full bg-surface-container-lowest hover:bg-surface-container text-xs font-bold text-primary border border-surface-container-high/60 shadow-soft-sm transition-all"
              >
                Tes Shutter
              </button>
            </div>

            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60 flex items-center justify-between">
              <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-primary text-[24px]">print</span>
                <div>
                  <h4 class="text-xs font-bold text-primary">{{ kioskStatus.printer.name }}</h4>
                  <p class="text-[10px] text-on-surface-variant">{{ kioskStatus.printer.status }} · Sisa {{ kioskStatus.printer.paperRemaining }} lembar</p>
                </div>
              </div>
              <button
                @click="testPrinter"
                class="px-4 py-2 rounded-full bg-surface-container-lowest hover:bg-surface-container text-xs font-bold text-primary border border-surface-container-high/60 shadow-soft-sm transition-all"
              >
                Tes Cetak
              </button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="activeTab === 'pembayaran'" class="max-w-4xl space-y-6">
        <div class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm space-y-6">
          <h3 class="text-base font-bold text-primary border-b border-surface-container-high/60 pb-3">Integrasi QRIS & E-Wallet</h3>

          <div>
            <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Penyedia Gateway</label>
            <input
              :value="kioskStatus.payment.gateway"
              readonly
              class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60">
              <span class="text-[10px] uppercase font-bold text-on-surface-variant block mb-1">Status Koneksi</span>
              <span class="text-xs font-bold text-primary">{{ kioskStatus.payment.status }}</span>
            </div>
            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60">
              <span class="text-[10px] uppercase font-bold text-on-surface-variant block mb-1">Latensi & QRIS</span>
              <span class="text-xs font-bold text-primary">{{ kioskStatus.payment.pingMs }} ms · {{ kioskStatus.payment.qrisActive ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
          </div>

          <button
            @click="testPaymentPing"
            class="px-5 py-2.5 rounded-full bg-secondary text-on-secondary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-all flex items-center gap-2"
          >
            <span class="material-symbols-outlined text-[18px]">wifi</span>
            <span>Uji Latensi Gateway</span>
          </button>
        </div>
      </div>

      <div v-if="activeTab === 'akun'" class="max-w-4xl space-y-6">
        <div class="p-8 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm space-y-6">
          <h3 class="text-base font-bold text-primary border-b border-surface-container-high/60 pb-3">Profil Pengelola</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Nama Akun</label>
              <input
                :value="adminAuth.user?.name || '-'"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Email Operasional</label>
              <input
                :value="adminAuth.user?.email || '-'"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Peran</label>
              <input
                :value="adminAuth.user?.role || '-'"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-primary uppercase tracking-wider mb-2">Status Akun</label>
              <input
                :value="adminAuth.user?.isActive ? 'Aktif' : 'Nonaktif'"
                readonly
                class="w-full px-4 py-2.5 rounded-2xl bg-surface-container-low border border-surface-container-high text-xs text-on-surface"
              />
            </div>
          </div>

          <div class="border-t border-surface-container-high/60 pt-6">
            <h4 class="text-xs font-bold text-primary uppercase tracking-wider mb-4">Ganti Kata Sandi</h4>
            <button
              @click="showFeatureUnavailable"
              class="px-5 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-xs font-semibold text-primary"
            >
              Ubah Kata Sandi
            </button>
          </div>
        </div>
      </div>
    </template>

    <div class="mt-8 pt-6 border-t border-surface-container-high/60 flex items-center justify-end gap-3 max-w-4xl">
      <button
        @click="showFeatureUnavailable"
        class="px-8 py-3 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:shadow-soft-lg hover:scale-[1.02] transition-all"
      >
        Simpan Pengaturan
      </button>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import {
  kioskStatus,
  boothState,
  boothError,
  loadBoothStatus,
  adminAuth,
  showToast,
  showFeatureUnavailable
} from '@/composables/usePhotobooth'

const activeTab = ref('booth')

onMounted(() => {
  loadBoothStatus()
})

function testCamera() {
  showToast(`Status kamera ${kioskStatus.value.camera.name}: ${kioskStatus.value.camera.status}`)
}

function testPrinter() {
  showToast(`Status printer ${kioskStatus.value.printer.name}: ${kioskStatus.value.printer.status}`)
}

function testPaymentPing() {
  showToast(`${kioskStatus.value.payment.gateway}: ${kioskStatus.value.payment.status} (${kioskStatus.value.payment.pingMs} ms)`)
}
</script>
