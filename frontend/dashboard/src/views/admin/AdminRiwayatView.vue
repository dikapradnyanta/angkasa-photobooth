<template>
  <AdminLayout title="Riwayat Sesi Photobooth" subtitle="Log lengkap transaksi pelanggan, status pencetakan fisik, dan unduhan file digital">
    <div class="flex flex-col gap-lg">
      <!-- Summary Strip -->
      <section class="grid grid-cols-1 sm:grid-cols-3 gap-md" aria-label="Ringkasan Sesi Hari Ini">
        <div class="bg-surface-container-lowest border border-rule rounded-md p-md flex items-center justify-between gap-md">
          <div>
            <span class="block text-xs text-on-surface-variant">Sesi Hari Ini</span>
            <span class="block text-title text-on-surface tabular-nums mt-2xs">{{ todaySummary.sessions }} Sesi</span>
          </div>
          <span class="w-10 h-10 rounded-full bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">photo_camera</span>
          </span>
        </div>
        <div class="bg-surface-container-lowest border border-rule rounded-md p-md flex items-center justify-between gap-md">
          <div>
            <span class="block text-xs text-on-surface-variant">Omzet Sesi Lunas</span>
            <span class="block text-title text-on-surface tabular-nums mt-2xs">{{ todaySummary.revenue }}</span>
          </div>
          <span class="w-10 h-10 rounded-full bg-success-container text-on-success-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
          </span>
        </div>
        <div class="bg-surface-container-lowest border border-rule rounded-md p-md flex items-center justify-between gap-md">
          <div>
            <span class="block text-xs text-on-surface-variant">Total Cetak DNP</span>
            <span class="block text-title text-on-surface tabular-nums mt-2xs">{{ todaySummary.prints }} Sesi</span>
          </div>
          <span class="w-10 h-10 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
          </span>
        </div>
      </section>

      <!-- Toolbar -->
      <div class="flex flex-wrap items-center justify-between gap-md">
        <div class="flex flex-wrap items-center gap-md">
          <div class="relative flex items-center w-full sm:w-72">
            <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-md pointer-events-none" aria-hidden="true">search</span>
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Cari ID sesi atau nama..."
              aria-label="Cari ID sesi atau nama"
              class="min-h-11 w-full rounded-full border border-rule bg-surface-container-lowest pl-xl pr-md py-xs text-sm text-on-surface placeholder:text-on-surface-variant focus:border-focus focus:ring-2 focus:ring-focus/20 focus:outline-none"
              @input="handleSearch(searchQuery)"
            />
          </div>

          <!-- Status Filter Pills -->
          <div role="tablist" aria-label="Filter status transaksi" class="hidden md:inline-flex flex-wrap items-center gap-2xs p-2xs rounded-full bg-surface-container-lowest border border-rule">
            <button
              v-for="st in statusFilters"
              :key="st.value"
              type="button"
              role="tab"
              :aria-selected="selectedStatus === st.value"
              @click="handleStatusChange(st.value)"
              class="min-h-10 px-md py-xs rounded-full text-xs transition-colors"
              :class="selectedStatus === st.value
                ? 'bg-primary-container text-on-primary font-medium'
                : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
            >
              {{ st.label }}
            </button>
          </div>

          <select
            :value="selectedStatus"
            @change="handleStatusChange($event.target.value)"
            aria-label="Filter status pembayaran"
            class="md:hidden w-full rounded-full bg-surface-container-lowest border border-rule px-md py-xs text-sm text-on-surface"
          >
            <option v-for="st in statusFilters" :key="st.value" :value="st.value">{{ st.label }}</option>
          </select>
        </div>

        <button
          type="button"
          @click="exportCsv"
          class="inline-flex items-center gap-xs min-h-11 px-lg py-sm rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
          <span>Ekspor CSV</span>
        </button>
      </div>

      <!-- Table Container -->
      <div class="bg-surface-container-lowest border border-rule rounded-md shadow-[0_4px_16px_rgba(42,37,69,0.04)] overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-surface-container-low border-b border-rule">
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium">ID &amp; Waktu</th>
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium">Paket &amp; Frame</th>
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium">Pembayaran</th>
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium">Total</th>
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium">Status &amp; Cetak</th>
              <th class="px-md py-sm text-xs text-on-surface-variant font-medium text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-rule">
            <tr
              v-for="item in sessions"
              :key="item.id"
              tabindex="0"
              class="hover:bg-surface-container-low/60 focus-visible:bg-surface-container-low/60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-secondary transition-colors cursor-pointer"
              @click="openDetail(item)"
              @keydown.enter="openDetail(item)"
            >
              <td class="px-md py-sm">
                <span class="block text-sm font-semibold text-on-surface tabular-nums">{{ item.id }}</span>
                <span class="block text-xs text-on-surface-variant tabular-nums">{{ item.timestamp }}</span>
              </td>
              <td class="px-md py-sm">
                <span class="block text-sm text-on-surface">{{ item.preset }}</span>
                <span class="flex items-center gap-2xs text-xs text-on-surface-variant">
                  <span class="material-symbols-outlined text-[14px]" aria-hidden="true">person</span>
                  <span class="truncate max-w-[180px]">{{ item.customer }}</span>
                </span>
              </td>
              <td class="px-md py-sm text-sm text-on-surface-variant">{{ item.paymentMethod }}</td>
              <td class="px-md py-sm text-sm font-semibold text-on-surface tabular-nums">{{ formatRupiah(item.amount) }}</td>
              <td class="px-md py-sm">
                <div class="flex flex-wrap items-center gap-xs">
                  <Badge :variant="statusVariant(item.status)" size="sm">{{ item.status }}</Badge>
                  <span class="text-xs text-on-surface-variant">{{ item.printStatus }}</span>
                </div>
              </td>
              <td class="px-md py-sm text-right">
                <button
                  type="button"
                  class="min-h-10 px-md py-xs rounded-full bg-surface-container-low text-on-surface hover:bg-paper-2 text-xs font-medium transition-colors"
                >
                  Detail
                </button>
              </td>
            </tr>
            <tr v-if="isLoading">
              <td colspan="6" class="py-xl text-center text-sm text-on-surface-variant">Memuat riwayat sesi...</td>
            </tr>
            <tr v-else-if="errorMessage">
              <td colspan="6" class="py-xl text-center text-sm text-on-error-container">{{ errorMessage }}</td>
            </tr>
            <tr v-else-if="!sessions.length">
              <td colspan="6" class="py-xl text-center text-sm text-on-surface-variant">
                <span class="material-symbols-outlined text-[28px] block mb-xs opacity-40" aria-hidden="true">inbox</span>
                Belum ada sesi yang cocok.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="pagination.totalRecords > pagination.perPage" class="flex items-center justify-between gap-md">
        <button
          type="button"
          @click="goToPage(pagination.currentPage - 1)"
          :disabled="!pagination.hasPrev"
          class="min-h-10 px-md py-xs rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Sebelumnya
        </button>
        <span class="text-xs text-on-surface-variant">
          Halaman {{ pagination.currentPage }} dari {{ pagination.totalPages }} · {{ pagination.totalRecords }} sesi
        </span>
        <button
          type="button"
          @click="goToPage(pagination.currentPage + 1)"
          :disabled="!pagination.hasNext"
          class="min-h-10 px-md py-xs rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Berikutnya
        </button>
      </div>

      <!-- Right-Side Detail Drawer -->
      <div
        v-if="selectedSession"
        class="fixed inset-0 z-50 flex justify-end bg-ink/40 backdrop-blur-sm transition-opacity"
        @click.self="selectedSession = null"
        @keydown.esc.window="selectedSession = null"
      >
        <div class="w-full max-w-md h-full bg-surface-container-lowest border-l border-rule shadow-[0_24px_64px_rgba(21,16,47,0.12)] flex flex-col justify-between overflow-y-auto">
          <!-- Drawer Header -->
          <div class="p-xl border-b border-rule flex items-start justify-between gap-md">
            <div class="flex flex-col gap-2xs">
              <span class="text-xs text-on-surface-variant">Rincian Sesi</span>
              <div class="flex items-center gap-sm">
                <h3 class="text-title text-on-surface tabular-nums">{{ selectedSession.id }}</h3>
                <Badge :variant="statusVariant(selectedSession.status)" size="sm">{{ selectedSession.status }}</Badge>
              </div>
            </div>
            <button
              type="button"
              @click="selectedSession = null"
              aria-label="Tutup detail sesi"
              class="w-10 h-10 rounded-full bg-surface-container-low hover:bg-paper-2 text-on-surface flex items-center justify-center shrink-0 transition-colors"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
          </div>

          <!-- Drawer Content -->
          <div class="p-xl flex flex-col gap-lg flex-1">
            <!-- Photostrip Preview -->
            <div class="p-md rounded-md bg-surface border border-rule flex flex-col items-center">
              <span class="text-xs text-on-surface-variant mb-sm">Pratinjau Hasil Cetak Sesi</span>
              <div class="w-36 rounded-sm overflow-hidden bg-surface-container-lowest p-xs border border-rule">
                <img
                  v-if="selectedSession.preview"
                  :src="selectedSession.preview"
                  :alt="selectedSession.id"
                  width="400"
                  height="300"
                  loading="lazy"
                  decoding="async"
                  class="w-full aspect-[4/3] rounded-2xs object-cover"
                />
                <div v-else class="w-full aspect-[4/3] rounded-2xs flex items-center justify-center text-center text-xs text-on-surface-variant">
                  Pratinjau tidak tersedia
                </div>
                <div class="text-[8px] text-center text-muted font-semibold mt-2xs">ANGKASA • PRATINJAU SESI</div>
              </div>
              <div class="mt-sm flex items-center gap-xs">
                <span class="w-2 h-2 rounded-full bg-success shrink-0" aria-hidden="true"></span>
                <span class="text-xs text-on-surface-variant">{{ selectedSession.status === 'Lunas' ? 'Cetak fisik terverifikasi' : selectedSession.printStatus }}</span>
              </div>
            </div>

            <!-- Transaction Info Card -->
            <div class="flex flex-col gap-sm">
              <h4 class="text-sm font-semibold text-on-surface">Informasi Transaksi</h4>
              <div class="p-md rounded-md bg-surface border border-rule flex flex-col gap-xs text-sm">
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Pelanggan:</span>
                  <span class="font-semibold text-on-surface text-right">{{ selectedSession.customer }}</span>
                </div>
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Paket Terpilih:</span>
                  <span class="font-semibold text-on-surface text-right">{{ selectedSession.preset }}</span>
                </div>
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Waktu:</span>
                  <span class="text-on-surface-variant text-right">{{ selectedSession.timestamp }}</span>
                </div>
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Metode Bayar:</span>
                  <span class="font-semibold text-secondary text-right">{{ selectedSession.paymentMethod }}</span>
                </div>
                <div class="flex justify-between gap-md border-t border-rule pt-sm text-title">
                  <span class="text-on-surface">Total Bayar:</span>
                  <span class="text-on-surface tabular-nums">{{ formatRupiah(selectedSession.amount) }}</span>
                </div>
              </div>
            </div>

            <!-- Print & Cloud Logs -->
            <div class="flex flex-col gap-sm">
              <h4 class="text-sm font-semibold text-on-surface">Log Cetak &amp; Unduhan</h4>
              <div class="p-md rounded-md bg-surface border border-rule flex flex-col gap-xs text-sm">
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Printer:</span>
                  <span class="font-semibold text-success text-right">{{ selectedSession.printStatus }}</span>
                </div>
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Unduhan Cloud:</span>
                  <span class="font-medium text-on-surface text-right">{{ selectedSession.downloadCount }} kali diunduh</span>
                </div>
                <div class="flex justify-between gap-md">
                  <span class="text-on-surface-variant">Retensi File:</span>
                  <span class="text-on-surface-variant text-right">Sesuai kebijakan server</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Drawer Footer Actions -->
          <div class="p-xl border-t border-rule flex flex-col gap-xs bg-surface-container-lowest">
            <button
              v-if="!isTerminalStatus(selectedSession.statusCode)"
              type="button"
              @click="cancelSelectedSession"
              :disabled="isCancelling"
              class="w-full min-h-10 px-md py-xs rounded-full bg-error-container hover:bg-error-container text-on-error-container text-xs font-medium transition-colors disabled:opacity-50 flex items-center justify-center gap-xs"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">cancel</span>
              <span>{{ isCancelling ? 'Membatalkan...' : 'Batalkan Sesi' }}</span>
            </button>

            <button
              v-if="selectedSession.invoiceId && selectedSession.paymentStatus !== 'PAID'"
              type="button"
              @click="markPaid(selectedSession)"
              :disabled="isMarkingPaid"
              class="w-full min-h-10 px-md py-xs rounded-full bg-warning-container text-on-warning-container text-xs font-medium transition-colors disabled:opacity-50"
            >
              {{ isMarkingPaid ? 'Menandai...' : 'Tandai Invoice Lunas' }}
            </button>

            <a
              v-if="shareLink"
              :href="shareLink"
              target="_blank"
              rel="noopener"
              class="w-full min-h-10 px-md py-xs rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-medium text-on-surface transition-colors flex items-center justify-center gap-xs"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
              <span>Buka Halaman Unduh Foto</span>
            </a>

            <button
              type="button"
              @click="copyShareLink"
              :disabled="!shareLink"
              :title="!shareLink ? 'Tautan belum tersedia untuk sesi ini' : 'Salin tautan unduh foto'"
              class="w-full min-h-10 px-md py-xs rounded-full bg-surface-container hover:bg-surface-container-high text-xs font-medium text-on-surface transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              Salin Tautan Unduh Foto
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import Badge from '@/components/ui/Badge.vue'
import { useRiwayat } from '@/composables/useRiwayat'
import { formatRupiah, showToast } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import { shareUrl } from '@/config/urls'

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

async function markPaid(item) {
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
  try {
    const res = await dashboardApi.getSessionDetail(item.rawId || item.id)
    const token = res?.data?.tokens?.share_token
    shareLink.value = token ? shareUrl(token) : ''
  } catch (err) {
    showToast(err.message || 'Gagal memuat tautan unduh.', 'error')
  }
}

async function copyShareLink() {
  if (!shareLink.value) {
    showToast('Tautan unduh belum tersedia.', 'error')
    return
  }

  try {
    await navigator.clipboard.writeText(shareLink.value)
    showToast('Tautan unduh disalin ke papan klip!')
  } catch {
    showToast('Gagal menyalin tautan unduh.', 'error')
  }
}

function csvCell(value) {
  const text = String(value ?? '')
  return `"${text.replace(/"/g, '""')}"`
}

async function exportCsv() {
  try {
    const params = {
      limit: 100,
      search: searchQuery.value.trim(),
      status: selectedStatus.value === 'Semua' ? '' : selectedStatus.value,
    }
    const sessions = []
    let page = 1
    let isTruncated = false
    while (true) {
      const res = await dashboardApi.getSessions({ ...params, page })
      const data = res?.data || []
      sessions.push(...data)

      const meta = res?.meta || {}
      const currentPage = Number(meta.current_page ?? page)
      const totalPages = Number(meta.total_pages)
      const hasTotalPages = meta.total_pages !== undefined && Number.isFinite(totalPages)
      const nextPage = currentPage + 1
      const hasNext = typeof meta.has_next_page === 'boolean'
        ? meta.has_next_page
        : hasTotalPages && nextPage <= totalPages
      if (!hasNext) {
        isTruncated = data.length === 100 && typeof meta.has_next_page !== 'boolean' && !hasTotalPages
        break
      }
      // Stop instead of looping forever if the server ignores `page` or reports stale metadata.
      if (!Number.isFinite(nextPage) || currentPage !== page || data.length === 0 || (hasTotalPages && nextPage > totalPages)) {
        isTruncated = true
        break
      }
      page = nextPage
    }

    const rows = sessions.map((item) => [
      item.id,
      item.customer_name,
      item.preset?.name || '-',
      item.created_at_formatted,
      item.amount,
      item.status_label,
    ].map(csvCell).join(','))
    const csv = ['ID Sesi,Pelanggan,Paket,Waktu,Nominal,Status', ...rows].join('\n')
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = `laporan-angkasa-photobooth-${Date.now()}.csv`
    link.click()
    setTimeout(() => URL.revokeObjectURL(link.href), 0)
    const message = `Laporan ${rows.length} sesi berhasil diunduh!`
    showToast(isTruncated ? `${message} Hanya 100 sesi pertama yang tersedia.` : message, isTruncated ? 'warning' : 'success')
  } catch (err) {
    showToast(err.message || 'Gagal mengunduh laporan sesi.', 'error')
  }
}

onMounted(() => {
  fetchSessions(1)
  loadTodaySummary()
})
</script>
