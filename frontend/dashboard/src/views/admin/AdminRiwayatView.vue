<template>
  <AdminLayout title="Riwayat Sesi Photobooth">
    <div class="flex flex-col gap-lg">
      <RiwayatSummaryStrip
        :sessions="todaySummary.sessions"
        :revenue="todaySummary.revenue"
        :prints="todaySummary.prints"
      />

      <RiwayatToolbar
        :search-query="searchQuery"
        :selected-status="selectedStatus"
        :status-filters="statusFilters"
        :total-records="pagination.totalRecords"
        @search="handleSearch"
        @status-change="handleStatusChange"
        @export="exportCsv"
      />

      <RiwayatTable
        :sessions="sessions"
        :is-loading="isLoading"
        :error-message="errorMessage"
        :status-variant="statusVariant"
        @open="openDetail"
      />

      <!-- Pagination -->
      <div v-if="pagination.totalRecords > pagination.perPage" class="flex items-center justify-between gap-md">
        <button
          type="button"
          @click="goToPage(pagination.currentPage - 1)"
          :disabled="!pagination.hasPrev"
          class="adm-btn bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Sebelumnya
        </button>
        <span class="adm-meta">
          Halaman {{ pagination.currentPage }} dari {{ pagination.totalPages }} · {{ pagination.totalRecords }} sesi
        </span>
        <button
          type="button"
          @click="goToPage(pagination.currentPage + 1)"
          :disabled="!pagination.hasNext"
          class="adm-btn bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Berikutnya
        </button>
      </div>

      <RiwayatDetailModal
        :session="selectedSession"
        :share-link="shareLink"
        :qr-mode="qrMode"
        :qr-value="qrValue"
        :qr-image-src="qrImageSrc"
        :copied-label="copiedLabel"
        :is-cancelling="isCancelling"
        :is-marking-paid="isMarkingPaid"
        :is-releasing-booth="isReleasingBooth"
        :status-variant="statusVariant"
        :is-terminal-status="isTerminalStatus"
        @close="selectedSession = null"
        @cancel="cancelSelectedSession"
        @mark-paid="markPaid(selectedSession)"
        @release-booth="releaseBooth(selectedSession)"
        @copy="copyQrValue"
        @update:qr-mode="qrMode = $event"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import RiwayatSummaryStrip from '@/components/admin/riwayat/RiwayatSummaryStrip.vue'
import RiwayatToolbar from '@/components/admin/riwayat/RiwayatToolbar.vue'
import RiwayatTable from '@/components/admin/riwayat/RiwayatTable.vue'
import RiwayatDetailModal from '@/components/admin/riwayat/RiwayatDetailModal.vue'
import { useRiwayat } from '@/composables/useRiwayat'
import { formatRupiah, showToast } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import { shareUrl } from '@/config/urls'
import { qrDataUrl } from '@shared/composables/qrImage'
import { exportSessionsCsv } from '@/composables/useSessionExport'

const {
  sessions,
  pagination,
  searchQuery,
  selectedStatus,
  isLoading,
  isCancelling,
  isMarkingPaid,
  errorMessage,
  fetchSessions,
  handleSearch,
  handleStatusChange,
  goToPage,
  cancelSession,
  markInvoicePaid,
} = useRiwayat()

const selectedSession = ref(null)
const shareLink = ref('')
const paymentQrValue = ref('')
const qrImageSrc = ref('')
const qrMode = ref('bayar')
const copiedLabel = ref('Salin')
const isReleasingBooth = ref(false)

// QR Bayar memakai data Midtrans (link QRIS / string QRIS) — sama dengan
// yang ditampilkan di layar booth.
const qrValue = computed(() => {
  if (!selectedSession.value) return ''
  if (qrMode.value === 'sesi') return shareLink.value || ''
  return paymentQrValue.value || ''
})

watch(qrValue, async (value) => {
  qrImageSrc.value = value ? await qrDataUrl(value, 160) : ''
})

const statusFilters = [
  { value: 'Semua', label: 'Semua' },
  { value: 'Lunas', label: 'Lunas' },
  { value: 'Proses', label: 'Proses' },
  { value: 'Kedaluwarsa', label: 'Kedaluwarsa' },
  { value: 'Dibatalkan', label: 'Dibatalkan' },
]

// Ringkasan hari ini (jumlah sesi, omzet, dan cetak) dari endpoint summary dashboard.
const todaySummary = ref({ sessions: 0, revenue: formatRupiah(0), prints: 0 })

async function loadTodaySummary() {
  try {
    const res = await dashboardApi.getDashboardSummary({ range: 'Harian' })
    const today = res?.data?.summary?.today
    if (today) {
      todaySummary.value = {
        sessions: today.sessions ?? 0,
        revenue: today.revenue_formatted || formatRupiah(today.revenue || 0),
        prints: today.prints ?? 0,
      }
    }
  } catch {
    // Ringkasan bersifat informatif; kegagalan tidak boleh mengganggu tabel.
  }
}

function isTerminalStatus(status) {
  return ['DONE', 'COMPLETED', 'PAID', 'EXPIRED', 'CANCELLED'].includes(status)
}

function statusVariant(status) {
  return { Lunas: 'success', Proses: 'secondary', Kedaluwarsa: 'neutral', Dibatalkan: 'error' }[status] || 'neutral'
}

async function cancelSelectedSession() {
  if (!selectedSession.value) return

  const cancelled = selectedSession.value
  try {
    await cancelSession(cancelled)
    selectedSession.value = null
    shareLink.value = ''
    showToast(`Sesi ${cancelled.id} berhasil dibatalkan.`, 'success')
  } catch (err) {
    showToast(err.message || 'Gagal membatalkan sesi.', 'error')
  }
}

async function releaseBooth(item) {
  if (!item) return

  const reason = window.prompt('Alasan melepas bilik (opsional):', 'Sesi macet, dibersihkan dari dashboard')
  if (reason === null) return

  isReleasingBooth.value = true
  try {
    await dashboardApi.forceRelease(item.rawId || item.id, reason)
    selectedSession.value = null
    showToast(`Bilik untuk sesi ${item.id} berhasil dilepas.`, 'success')
    await fetchSessions(pagination.value.currentPage)
  } catch (err) {
    showToast(err.message || 'Gagal melepas bilik.', 'error')
  } finally {
    isReleasingBooth.value = false
  }
}

async function markPaid(item) {
  if (!item) return
  if (!window.confirm(`Tandai invoice sesi ${item.id} sebagai lunas?`)) return
  try {
    await markInvoicePaid(item)
    showToast(`Invoice sesi ${item.id} berhasil ditandai lunas.`, 'success')
  } catch (err) {
    showToast(err.message || 'Gagal menandai invoice lunas.', 'error')
  }
}

async function openDetail(item) {
  selectedSession.value = item
  shareLink.value = ''
  paymentQrValue.value = ''
  qrImageSrc.value = ''
  qrMode.value = 'bayar'
  copiedLabel.value = 'Salin'
  try {
    const res = await dashboardApi.getSessionDetail(item.rawId || item.id)
    const token = res?.data?.tokens?.share_token
    shareLink.value = token ? shareUrl(token) : ''

    const payment = res?.data?.payment
    paymentQrValue.value = payment?.qr_url || payment?.qr_url_v2 || payment?.qr_string || ''
  } catch (err) {
    showToast(err.message || 'Gagal memuat tautan unduh.', 'error')
  }
}

async function copyQrValue() {
  const value = qrValue.value
  if (!value) {
    showToast('Data QR belum tersedia.', 'error')
    return
  }

  try {
    await navigator.clipboard.writeText(value)
    copiedLabel.value = 'Tersalin'
    showToast('Tautan berhasil disalin ke papan klip!')
    setTimeout(() => { copiedLabel.value = 'Salin' }, 1600)
  } catch {
    showToast('Gagal menyalin tautan.', 'error')
  }
}

async function exportCsv() {
  await exportSessionsCsv({
    limit: 100,
    search: searchQuery.value.trim(),
    status: selectedStatus.value === 'Semua' ? '' : selectedStatus.value,
  })
}

onMounted(() => {
  fetchSessions(1)
  loadTodaySummary()
})
</script>
