<template>
  <AdminLayout title="Riwayat Sesi Photobooth" subtitle="Log lengkap transaksi pelanggan, status pencetakan fisik, dan unduhan file digital">
    <!-- Filters & Search Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
      <div class="flex items-center gap-3 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-72">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari ID sesi atau nama..."
            class="w-full pl-11 pr-4 py-2.5 rounded-full bg-surface-container-lowest border border-surface-container-high text-xs text-on-surface placeholder:text-outline focus:outline-none focus:border-secondary shadow-soft-sm"
            @input="handleSearch(searchQuery)"
          />
        </div>

        <!-- Status Filter Pills -->
        <div class="hidden md:flex items-center gap-1 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60">
          <button
            v-for="st in ['Semua', 'Lunas', 'Proses', 'Kedaluwarsa', 'Dibatalkan']"
            :key="st"
            @click="handleStatusChange(st)"
            class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors"
            :class="selectedStatus === st ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
          >
            {{ st }}
          </button>
        </div>

        <select
          :value="selectedStatus"
          @change="handleStatusChange($event.target.value)"
          aria-label="Filter status pembayaran"
          class="md:hidden w-full rounded-full bg-surface-container-lowest border border-surface-container-high px-4 py-2.5 text-xs text-on-surface"
        >
          <option v-for="st in ['Semua', 'Lunas', 'Proses', 'Kedaluwarsa', 'Dibatalkan']" :key="st" :value="st">{{ st }}</option>
        </select>
      </div>

      <button
        @click="exportCsv"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-primary text-xs font-semibold border border-surface-container-high/60 transition-colors shadow-soft-sm"
      >
        <span class="material-symbols-outlined text-[18px]">download</span>
        <span>Ekspor Laporan (CSV)</span>
      </button>
    </div>

    <!-- Table Container -->
    <div class="rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="bg-surface-container-low/60 border-b border-surface-container-high/60 text-on-surface-variant text-[11px] font-bold">
              <th class="py-3.5 px-6">ID Sesi</th>
              <th class="py-3.5 px-6">Pelanggan</th>
              <th class="py-3.5 px-6">Paket Preset</th>
              <th class="py-3.5 px-6">Waktu Transaksi</th>
              <th class="py-3.5 px-6">Pembayaran</th>
              <th class="py-3.5 px-6 text-right">Total Biaya</th>
              <th class="py-3.5 px-6">Status Bayar</th>
              <th class="py-3.5 px-6">Cetak DNP</th>
              <th class="py-3.5 px-6 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-surface-container-high/40">
            <tr
              v-for="item in sessions"
              :key="item.id"
              tabindex="0"
              class="hover:bg-surface-container-low/50 focus-visible:bg-surface-container-low/50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-secondary transition-colors cursor-pointer group"
              @click="openDetail(item)"
              @keydown.enter="openDetail(item)"
            >
              <td class="py-4 px-6 font-bold text-primary">{{ item.id }}</td>
              <td class="py-4 px-6 font-semibold text-primary">{{ item.customer }}</td>
              <td class="py-4 px-6 text-on-surface-variant">{{ item.preset }}</td>
              <td class="py-4 px-6 text-on-surface-variant whitespace-nowrap" :title="item.timestamp">{{ item.timestamp }}</td>
              <td class="py-4 px-6 text-on-surface-variant font-medium">{{ item.paymentMethod }}</td>
              <td class="py-4 px-6 text-right font-bold text-primary tabular-nums">{{ formatRupiah(item.amount) }}</td>
              <td class="py-4 px-6">
                <Badge :variant="statusVariant(item.status)" size="sm" dot>{{ item.status }}</Badge>
              </td>
              <td class="py-4 px-6 text-on-surface-variant">{{ item.printStatus }}</td>
              <td class="py-4 px-6 text-right">
                <button
                  class="px-3 py-1.5 rounded-full bg-surface-container group-hover:bg-primary-container group-hover:text-on-primary text-[11px] font-semibold text-primary transition-colors"
                >
                  Lihat Detail
                </button>
              </td>
            </tr>
            <tr v-if="isLoading">
              <td colspan="9" class="py-10 text-center text-xs text-on-surface-variant">Memuat riwayat sesi...</td>
            </tr>
            <tr v-else-if="errorMessage">
              <td colspan="9" class="py-10 text-center text-xs text-on-error-container">{{ errorMessage }}</td>
            </tr>
            <tr v-else-if="!sessions.length">
              <td colspan="9" class="py-10 text-center text-xs text-on-surface-variant">
                <span class="material-symbols-outlined text-[28px] block mb-1 opacity-40">inbox</span>
                Belum ada sesi yang cocok.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="pagination.totalRecords > pagination.perPage" class="flex items-center justify-between gap-3 mt-4 px-1">
      <button
        @click="goToPage(pagination.currentPage - 1)"
        :disabled="!pagination.hasPrev"
        class="px-4 py-2 rounded-full border border-surface-container-high bg-surface-container-lowest text-xs font-semibold text-primary disabled:opacity-40"
      >
        Sebelumnya
      </button>
      <span class="text-[11px] text-on-surface-variant">
        Halaman {{ pagination.currentPage }} dari {{ pagination.totalPages }} · {{ pagination.totalRecords }} sesi
      </span>
      <button
        @click="goToPage(pagination.currentPage + 1)"
        :disabled="!pagination.hasNext"
        class="px-4 py-2 rounded-full border border-surface-container-high bg-surface-container-lowest text-xs font-semibold text-primary disabled:opacity-40"
      >
        Berikutnya
      </button>
    </div>

    <!-- Right-Side Detail Drawer -->
    <div
      v-if="selectedSession"
      class="fixed inset-0 z-50 flex justify-end bg-primary/30 backdrop-blur-xs transition-opacity"
      @click.self="selectedSession = null"
      @keydown.esc.window="selectedSession = null"
    >
      <div class="w-full max-w-md bg-surface-container-lowest h-full shadow-soft-xl flex flex-col justify-between border-l border-surface-container-high/80 overflow-y-auto animate-in slide-in-from-right duration-300">
        <!-- Drawer Header -->
        <div class="p-6 border-b border-surface-container-high/60 flex items-center justify-between">
          <div>
            <span class="text-[11px] font-bold text-secondary">Rincian Sesi</span>
            <h3 class="text-base font-bold text-primary">{{ selectedSession.id }}</h3>
          </div>
          <button @click="selectedSession = null" class="p-2 rounded-full hover:bg-surface-container text-on-surface-variant">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>

        <!-- Drawer Content -->
        <div class="p-6 space-y-6 flex-1">
          <!-- Photostrip Preview -->
          <div class="p-4 rounded-3xl bg-surface-container-low border border-surface-container-high/60 flex flex-col items-center">
            <span class="text-xs font-bold text-on-surface-variant mb-3">Pratinjau Hasil Cetak Sesi</span>
            <div class="w-36 rounded-2xl overflow-hidden shadow-soft-md bg-surface-container-lowest p-2 border border-surface-container-high">
              <img
                v-if="selectedSession.preview"
                :src="selectedSession.preview"
                :alt="selectedSession.id"
                width="400"
                height="300"
                loading="lazy"
                decoding="async"
                class="w-full aspect-[4/3] rounded-lg object-cover"
              />
              <div v-else class="w-full aspect-[4/3] rounded-lg flex items-center justify-center text-center text-[11px] text-on-surface-variant">
                Pratinjau tidak tersedia
              </div>
              <div class="text-[8px] text-center text-outline font-bold mt-2">ANGKASA • PRATINJAU SESI</div>
            </div>
            <div class="mt-3 flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-success"></span>
              <span class="text-xs text-on-surface-variant">{{ selectedSession.status === 'Lunas' ? 'Cetak fisik terverifikasi' : selectedSession.printStatus }}</span>
            </div>
          </div>

          <!-- Transaction Info Card -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-primary">Informasi Transaksi</h4>
            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60 space-y-2 text-xs">
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Pelanggan:</span>
                <span class="font-bold text-primary">{{ selectedSession.customer }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Paket Terpilih:</span>
                <span class="font-semibold text-primary">{{ selectedSession.preset }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Waktu:</span>
                <span class="text-on-surface-variant">{{ selectedSession.timestamp }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Metode Bayar:</span>
                <span class="font-semibold text-secondary">{{ selectedSession.paymentMethod }}</span>
              </div>
              <div class="flex justify-between border-t border-surface-container-high/60 pt-2 font-bold text-sm">
                <span class="text-primary">Total Bayar:</span>
                <span class="text-primary">{{ formatRupiah(selectedSession.amount) }}</span>
              </div>
            </div>
          </div>

          <!-- Print & Cloud Logs -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold text-primary">Log Cetak & Unduhan</h4>
            <div class="p-4 rounded-2xl bg-surface-container-low border border-surface-container-high/60 space-y-2 text-xs">
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Printer:</span>
                <span class="text-success font-semibold">{{ selectedSession.printStatus }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Unduhan Cloud:</span>
                <span class="text-primary font-medium">{{ selectedSession.downloadCount }} kali diunduh</span>
              </div>
              <div class="flex justify-between">
                <span class="text-on-surface-variant">Retensi File:</span>
                <span class="text-on-surface-variant">Sesuai kebijakan server</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Drawer Footer Actions -->
        <div class="p-6 border-t border-surface-container-high/60 space-y-2 bg-surface-container-lowest">
          <button
            v-if="!isTerminalStatus(selectedSession.statusCode)"
            @click="cancelSelectedSession"
            :disabled="isCancelling"
            class="w-full py-2.5 rounded-full bg-error-container hover:bg-error-container text-on-error-container text-xs font-semibold transition-colors disabled:opacity-50 flex items-center justify-center gap-1.5"
          >
            <span class="material-symbols-outlined text-[16px]">cancel</span>
            <span>{{ isCancelling ? 'Membatalkan...' : 'Batalkan Sesi' }}</span>
          </button>

          <button
            v-if="selectedSession.invoiceId && selectedSession.paymentStatus !== 'PAID'"
            @click="markPaid(selectedSession)"
            :disabled="isMarkingPaid"
            class="w-full py-2.5 rounded-full bg-warning-container text-on-warning-container text-xs font-semibold transition-colors disabled:opacity-50"
          >
            {{ isMarkingPaid ? 'Menandai...' : 'Tandai Invoice Lunas' }}
          </button>

          <a
            v-if="shareLink"
            :href="shareLink"
            target="_blank"
            rel="noopener"
            class="w-full py-2.5 rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-semibold text-primary transition-colors flex items-center justify-center gap-1.5"
          >
            <span class="material-symbols-outlined text-[16px]">open_in_new</span>
            <span>Buka Halaman Unduh Foto</span>
          </a>

          <button
            @click="copyShareLink"
            :disabled="!shareLink"
            :title="!shareLink ? 'Tautan belum tersedia untuk sesi ini' : 'Salin tautan unduh foto'"
            class="w-full py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-xs font-semibold text-primary transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Salin Tautan Unduh Foto
          </button>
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

function isTerminalStatus(status) {
  return ['DONE', 'COMPLETED', 'PAID', 'EXPIRED', 'CANCELLED'].includes(status)
}

function statusVariant(status) {
  return { Lunas: 'success', Proses: 'warning', Kedaluwarsa: 'neutral', Dibatalkan: 'error' }[status] || 'neutral'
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

onMounted(() => fetchSessions(1))
</script>
