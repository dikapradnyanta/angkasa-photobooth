<template>
  <AdminLayout title="Ringkasan Operasional">

    <div class="flex flex-col gap-lg">
      <!-- Top Action Row -->
      <div class="flex flex-wrap items-center justify-between gap-md">
        <span class="adm-meta tabular-nums">
          {{ isRefreshing ? 'Menyinkronkan data...' : loadedAtLabel ? `Tersinkron Live · ${loadedAtLabel}` : '' }}
        </span>
        <button
          type="button"
          @click="showExportModal = true"
          class="shrink-0 adm-btn bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
          <span class="text-sm">Unduh Laporan Sesi</span>
        </button>
      </div>

      <!-- ==================== STATE 1: SKELETON LOADING ==================== -->
      <div v-if="uiState === 'loading'" class="flex flex-col gap-lg animate-fade">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
          <div v-for="i in 4" :key="i" class="adm-card p-lg flex flex-col gap-sm">
            <Skeleton height="12px" width="50%" />
            <Skeleton height="28px" width="80%" />
            <Skeleton height="12px" width="60%" />
          </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <div class="lg:col-span-8 adm-card p-lg flex flex-col gap-md">
            <Skeleton height="20px" width="30%" />
            <Skeleton height="160px" width="100%" />
          </div>
          <div class="lg:col-span-4 adm-card p-lg flex flex-col gap-md">
            <Skeleton height="20px" width="40%" />
            <Skeleton height="50px" width="100%" />
            <Skeleton height="50px" width="100%" />
          </div>
        </div>
      </div>

      <!-- ==================== STATE 2: ERROR STATE ==================== -->
      <div
        v-else-if="uiState === 'error'"
        class="adm-card p-2xl flex flex-col items-center gap-md text-center max-w-lg mx-auto shadow-soft-sm animate-fade"
      >
        <span class="w-12 h-12 rounded-sm bg-error-container text-on-error-container flex items-center justify-center">
          <span class="material-symbols-outlined text-[24px]" aria-hidden="true">cloud_off</span>
        </span>
        <h3 class="adm-title">Gagal Menghubungkan ke Server</h3>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          {{ errorMsg || 'Terjadi kendala saat membaca data dashboard. Periksa koneksi atau coba muat ulang.' }}
        </p>
        <button
          type="button"
          @click="reload"
          class="adm-btn bg-primary-container text-on-primary-container"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          <span class="text-sm">Coba Muat Ulang</span>
        </button>
      </div>

      <!-- ==================== STATE 3: EMPTY DATA STATE ==================== -->
      <div
        v-else-if="uiState === 'empty'"
        class="adm-card p-2xl flex flex-col items-center gap-md text-center max-w-lg mx-auto shadow-soft-sm animate-fade"
      >
        <span class="w-12 h-12 rounded-sm bg-paper-2 text-secondary flex items-center justify-center">
          <span class="material-symbols-outlined text-[24px]" aria-hidden="true">inbox</span>
        </span>
        <h3 class="adm-title">Belum Ada Sesi Foto Hari Ini</h3>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          Bilik photobooth sedang dalam posisi standby dan siap melayani pengunjung baru. Sesi yang selesai akan langsung muncul di sini secara realtime.
        </p>
        <button
          type="button"
          @click="openBooth({ newTab: true })"
          class="adm-btn bg-primary-container text-on-primary-container"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
          <span class="text-sm">Mulai Sesi Pertama di Kiosk</span>
        </button>
      </div>

      <!-- ==================== STATE 4: NORMAL DASHBOARD DATA ==================== -->
      <template v-else>
        <DashboardKpiCards
          :today-revenue-fmt="todayRevenueFmt"
          :today-sessions="todaySessions"
          :completion-rate="completionRate"
          :yesterday-delta-pct="yesterdayDeltaPct"
          :peak-range-label="peakRangeLabel"
          :peak-hour="peakHour"
          :peak-sessions="peakSessions"
          :booth-state="boothState"
          :kiosk-status="kioskStatus"
          :booth-error="boothError"
        />

        <!-- Middle Row: Aktivitas Sesi (8 cols) + Kesehatan Perangkat (4 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <DashboardActivityChart
            v-model:selected-range="selectedRange"
            :chart-data="chartData"
            :max-chart-value="maxChartValue"
            :peak-hour="peakHour"
          />

          <DashboardDeviceHealth
            :kiosk-status="kioskStatus"
            :booth-state="boothState"
            :booth-error="boothError"
            @reload="loadBoothStatus"
          />
        </section>

        <!-- Bottom Row: Preset Terpopuler (4 cols) + Sesi Foto Terkini (8 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <DashboardTopPresets :top-presets="topPresets" />

          <DashboardRecentSessions
            :sessions="sessions"
            :is-unlocking-decoration="isUnlockingDecoration"
            @price-override="openPriceOverride"
            @unlock-decoration="unlockDecoration"
          />
        </section>
      </template>

      <DashboardExportModal
        :show="showExportModal"
        :is-exporting="isExporting"
        :progress="exportProgress"
        :range="exportForm.range"
        @close="showExportModal = false"
        @update:range="exportForm.range = $event"
        @export="processExportReport"
      />

      <DashboardPriceOverrideModal
        :show="showPriceOverrideModal"
        :session="selectedSessionForOverride"
        :price="newPriceInput"
        :is-saving="isSavingPrice"
        @close="showPriceOverrideModal = false"
        @update:price="newPriceInput = $event"
        @discount="applyQuickDiscount"
        @confirm="confirmPriceOverride"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import Skeleton from '@shared/components/ui/Skeleton.vue'
import DashboardKpiCards from '@/components/admin/dashboard/DashboardKpiCards.vue'
import DashboardActivityChart from '@/components/admin/dashboard/DashboardActivityChart.vue'
import DashboardDeviceHealth from '@/components/admin/dashboard/DashboardDeviceHealth.vue'
import DashboardTopPresets from '@/components/admin/dashboard/DashboardTopPresets.vue'
import DashboardRecentSessions from '@/components/admin/dashboard/DashboardRecentSessions.vue'
import DashboardExportModal from '@/components/admin/dashboard/DashboardExportModal.vue'
import DashboardPriceOverrideModal from '@/components/admin/dashboard/DashboardPriceOverrideModal.vue'
import {
  kioskStatus,
  boothState,
  boothError,
  loadBoothStatus,
  formatRupiah,
  showToast
} from '@/composables/usePhotobooth'
import { useDashboard } from '@/composables/useDashboard'
import { dashboardApi } from '@/api/dashboardApi'
import { openBooth } from '@/api/authHandoff'
import { exportSessionsCsv, jakartaDate } from '@/composables/useSessionExport'

// ── Dashboard API Integration (AB-49) ────────────────────────────────────────
const {
  uiState,
  errorMsg,
  topPresets,
  sessions,
  todayRevenueFmt,
  todaySessions,
  yesterdayDeltaPct,
  completionRate,
  chartData,
  maxChartValue,
  peakHour,
  selectedRange,
  loadedAt,
  isRefreshing,
  reload,
} = useDashboard()

const loadedAtLabel = computed(() => {
  if (!loadedAt.value) return ''
  const d = loadedAt.value
  return `${d.getHours().toString().padStart(2,'0')}:${d.getMinutes().toString().padStart(2,'0')} WIB`
})

const peakRangeLabel = computed(() => ({
  Harian: 'Jam Puncak Hari Ini',
  Mingguan: 'Jam Puncak 7 Hari',
  Bulanan: 'Jam Puncak 30 Hari'
}[selectedRange.value] || 'Jam Puncak'))

const peakSessions = computed(() => Math.max(0, ...chartData.value.map(d => d.value)))

// ── Export Report Modal ───────────────────────────────────────────────────────
const showExportModal = ref(false)
const isExporting = ref(false)
const exportProgress = ref(0)
const exportForm = ref({ range: 'today' })

async function processExportReport() {
  isExporting.value = true
  exportProgress.value = 15

  try {
    const params = { limit: 100 }
    const daysAgo = { today: 0, '7days': 6, '30days': 29 }[exportForm.value.range]
    if (daysAgo !== undefined) params.from = jakartaDate(daysAgo)

    await exportSessionsCsv(params)
    exportProgress.value = 100
  } finally {
    setTimeout(() => {
      isExporting.value = false
      showExportModal.value = false
      exportProgress.value = 0
    }, 300)
  }
}

// ── Decoration Lock ───────────────────────────────────────────────────────────
const isUnlockingDecoration = ref(false)

async function unlockDecoration(session) {
  isUnlockingDecoration.value = true
  try {
    await dashboardApi.setDecorationLock(session.rawId || session.id, false)
    showToast(`Kunci dekorasi sesi ${session.id} dibuka.`, 'success')
    reload()
  } catch (err) {
    showToast(err.message || 'Gagal membuka kunci dekorasi.', 'error')
  } finally {
    isUnlockingDecoration.value = false
  }
}

// ── Price Override Modal ──────────────────────────────────────────────────────
const showPriceOverrideModal = ref(false)
const selectedSessionForOverride = ref(null)
const newPriceInput = ref(0)
const isSavingPrice = ref(false)

function openPriceOverride(session) {
  selectedSessionForOverride.value = session
  newPriceInput.value = session.amount
  showPriceOverrideModal.value = true
}

function applyQuickDiscount(multiplier) {
  if (selectedSessionForOverride.value) {
    const original = selectedSessionForOverride.value.originalPrice || selectedSessionForOverride.value.amount
    newPriceInput.value = Math.round(original * multiplier)
  }
}

async function confirmPriceOverride() {
  const session = selectedSessionForOverride.value
  if (!session) return
  const previousAmount = session.amount
  const newAmount = Number(newPriceInput.value)
  // Optimistic: baris langsung berubah, rollback kalau API gagal.
  session.amount = newAmount
  showPriceOverrideModal.value = false

  isSavingPrice.value = true
  try {
    await dashboardApi.updateSessionPrice(session.rawId || session._id || session.id, newAmount)
    showToast(`Harga sesi ${session.id} berhasil diubah menjadi ${formatRupiah(newAmount)}.`)
    reload()
  } catch (err) {
    session.amount = previousAmount
    showToast(err.message || 'Gagal mengubah harga sesi.', 'error')
  } finally {
    isSavingPrice.value = false
  }
}
</script>
