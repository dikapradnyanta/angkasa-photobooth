<template>
  <AdminLayout title="Riwayat Sesi Photobooth">
    <div class="flex flex-col gap-lg">
      <!-- Summary Strip -->
      <section class="grid grid-cols-1 sm:grid-cols-3 gap-md" aria-label="Ringkasan Sesi Hari Ini">
        <div class="adm-card p-md flex items-center justify-between gap-md">
          <div>
            <span class="block adm-meta">Sesi Hari Ini</span>
            <span class="block adm-title tabular-nums mt-2xs">{{ todaySummary.sessions }} Sesi</span>
          </div>
          <span class="w-10 h-10 rounded-full bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">photo_camera</span>
          </span>
        </div>
        <div class="adm-card p-md flex items-center justify-between gap-md">
          <div>
            <span class="block adm-meta">Omzet Sesi Lunas</span>
            <span class="block adm-title tabular-nums mt-2xs">{{ todaySummary.revenue }}</span>
          </div>
          <span class="w-10 h-10 rounded-full bg-success-container text-on-success-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
          </span>
        </div>
        <div class="adm-card p-md flex items-center justify-between gap-md">
          <div>
            <span class="block adm-meta">Total Cetak DNP</span>
            <span class="block adm-title tabular-nums mt-2xs">{{ todaySummary.prints }} Lembar</span>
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
              placeholder="Cari ID sesi, paket, atau frame..."
              aria-label="Cari ID sesi, paket, atau frame"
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
                ? 'bg-primary-container text-on-primary-container font-medium'
                : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
            >
              {{ st.value === 'Semua' ? `Semua (${pagination.totalRecords})` : st.label }}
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
      <div class="adm-card shadow-soft-sm overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-surface-container-low border-b border-rule">
              <th class="px-md py-sm adm-meta font-medium">ID &amp; Waktu</th>
              <th class="px-md py-sm adm-meta font-medium">Paket &amp; Frame</th>
              <th class="px-md py-sm adm-meta font-medium">Pembayaran</th>
              <th class="px-md py-sm adm-meta font-medium">Total</th>
              <th class="px-md py-sm adm-meta font-medium">Status &amp; Cetak</th>
              <th class="px-md py-sm adm-meta font-medium text-right">Aksi</th>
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
                <span class="block adm-meta tabular-nums">{{ item.timestamp }}</span>
              </td>
              <td class="px-md py-sm">
                <span class="block text-sm text-on-surface">{{ item.preset }}</span>
                <span class="block adm-meta truncate max-w-[180px]">
                  {{ item.customer !== '-' ? item.customer : (item.frame || '-') }}
                </span>
              </td>
              <td class="px-md py-sm text-sm text-on-surface-variant">{{ item.paymentMethod }}</td>
              <td class="px-md py-sm text-sm font-semibold text-on-surface tabular-nums">{{ formatRupiah(item.amount) }}</td>
              <td class="px-md py-sm">
                <div class="flex flex-wrap items-center gap-xs">
                  <Badge :variant="statusVariant(item.status)" size="sm">{{ item.status }}</Badge>
                  <span class="adm-meta">{{ item.printStatus }}</span>
                </div>
              </td>
              <td class="px-md py-sm text-right">
                <button
                  type="button"
                  class="adm-btn bg-surface-container-low text-on-surface hover:bg-paper-2 text-xs font-medium"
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
                Belum ada sesi yang cocok dengan pencarian atau filter ini.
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

      <!-- Detail Modal -->
      <div
        v-if="selectedSession"
        class="fixed inset-0 z-50 bg-on-surface/40 flex items-center justify-center p-md"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detail-session-id"
        @click.self="selectedSession = null"
        @keydown.esc.window="selectedSession = null"
      >
        <div class="w-full max-w-[480px] bg-surface-container-lowest border border-rule rounded-lg p-xl shadow-[0_20px_50px_rgba(21,16,47,0.18)] flex flex-col gap-lg">
          <!-- Header -->
          <div class="flex items-start justify-between gap-md">
            <div class="flex flex-col gap-2xs">
              <span class="adm-meta">Detail Transaksi Sesi</span>
              <div class="flex items-center gap-sm">
                <h2 id="detail-session-id" class="adm-title tabular-nums">{{ selectedSession.id }}</h2>
                <Badge :variant="statusVariant(selectedSession.status)" size="sm">{{ selectedSession.status }}</Badge>
              </div>
            </div>
            <button
              type="button"
              @click="selectedSession = null"
              aria-label="Tutup detail"
              class="w-10 h-10 rounded-full bg-surface-container-low hover:bg-paper-2 text-on-surface flex items-center justify-center shrink-0 transition-colors"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
          </div>

          <!-- Total & Metode -->
          <div class="rounded-md bg-surface border border-rule px-md py-sm flex items-center justify-between gap-md">
            <div class="flex flex-col">
              <span class="adm-meta">Total Pembayaran</span>
              <span class="text-xl font-semibold text-on-surface tabular-nums">{{ formatRupiah(selectedSession.amount) }}</span>
            </div>
            <div class="text-right flex flex-col">
              <span class="adm-meta">Metode</span>
              <span class="text-sm font-semibold text-on-surface">{{ selectedSession.paymentMethod }}</span>
            </div>
          </div>

          <!-- Metadata Sesi -->
          <dl class="grid grid-cols-2 gap-md text-sm">
            <div class="flex flex-col gap-2xs">
              <dt class="adm-meta">Paket &amp; Frame</dt>
              <dd class="text-sm font-semibold text-on-surface">{{ selectedSession.preset }}</dd>
            </div>
            <div class="flex flex-col gap-2xs">
              <dt class="adm-meta">Cetak DNP</dt>
              <dd class="text-sm font-semibold text-on-surface">{{ selectedSession.printStatus }}</dd>
            </div>
          </dl>

          <!-- QR Session -->
          <div class="border-t border-rule pt-md flex flex-col gap-sm">
            <div class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface border border-rule self-start" role="tablist" aria-label="Pilih jenis QR">
              <button
                type="button"
                role="tab"
                :aria-selected="qrMode === 'bayar'"
                @click="qrMode = 'bayar'"
                class="min-h-9 px-md py-2xs rounded-full text-xs font-medium transition-colors"
                :class="qrMode === 'bayar' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface'"
              >
                QR Bayar
              </button>
              <button
                type="button"
                role="tab"
                :aria-selected="qrMode === 'sesi'"
                @click="qrMode = 'sesi'"
                class="min-h-9 px-md py-2xs rounded-full text-xs font-medium transition-colors"
                :class="qrMode === 'sesi' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface'"
              >
                QR Sesi
              </button>
            </div>

            <div class="rounded-md bg-surface border border-rule p-md flex items-center gap-md">
              <div class="w-20 h-20 rounded-sm bg-surface-container-lowest border border-rule p-xs flex items-center justify-center shrink-0">
                <img
                  v-if="qrImageSrc"
                  :src="qrImageSrc"
                  :alt="qrMode === 'bayar' ? 'QR pembayaran QRIS' : 'QR sesi tamu'"
                  class="w-full h-full object-contain"
                />
                <span v-else class="material-symbols-outlined text-[40px] text-on-surface" aria-hidden="true">qr_code_2</span>
              </div>
              <div class="min-w-0 flex-1 flex flex-col gap-xs">
                <div>
                  <span class="block text-sm font-semibold text-on-surface">
                    {{ qrMode === 'bayar' ? 'QR Pembayaran QRIS' : 'QR Sesi Tamu' }}
                  </span>
                  <span class="block adm-meta">
                    {{ qrMode === 'bayar' ? 'Invoice pembayaran untuk sesi ini' : 'Pindai untuk buka editor & unduh foto' }}
                  </span>
                </div>
                <div class="flex items-center gap-xs">
                  <span class="min-w-0 flex-1 truncate text-xs text-secondary font-medium tabular-nums">{{ qrValue }}</span>
                  <button
                    type="button"
                    @click="copyQrValue"
                    :disabled="!qrValue"
                    class="inline-flex items-center gap-2xs h-8 px-sm rounded-full bg-surface-container-lowest border border-rule hover:bg-paper-2 text-xs font-medium text-on-surface shrink-0 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">content_copy</span>
                    <span>{{ copiedLabel }}</span>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Aksi Operator -->
          <div
            v-if="selectedSession.boothHeld"
            class="rounded-md border border-error-container bg-error-container/10 p-md flex flex-wrap items-center gap-xs"
          >
            <span class="text-xs text-on-error-container">
              Sesi ini masih menahan bilik. Lepas paksa agar kiosk bisa dipakai antrean berikutnya.
            </span>
            <button
              type="button"
              @click="releaseBooth(selectedSession)"
              :disabled="isReleasingBooth"
              class="min-h-10 px-md py-xs rounded-full bg-error-container text-on-error-container text-xs font-medium transition-colors disabled:opacity-50"
            >
              {{ isReleasingBooth ? 'Melepas...' : 'Lepas Bilik' }}
            </button>
          </div>

          <div
            v-if="!isTerminalStatus(selectedSession.statusCode) || (selectedSession.invoiceId && selectedSession.paymentStatus !== 'PAID')"
            class="flex flex-wrap items-center gap-xs"
          >
            <button
              v-if="!isTerminalStatus(selectedSession.statusCode)"
              type="button"
              @click="cancelSelectedSession"
              :disabled="isCancelling"
              class="min-h-10 px-md py-xs rounded-full bg-error-container text-on-error-container text-xs font-medium transition-colors disabled:opacity-50"
            >
              {{ isCancelling ? 'Membatalkan...' : 'Batalkan Sesi' }}
            </button>
            <button
              v-if="selectedSession.invoiceId && selectedSession.paymentStatus !== 'PAID'"
              type="button"
              @click="markPaid(selectedSession)"
              :disabled="isMarkingPaid"
              class="min-h-10 px-md py-xs rounded-full bg-warning-container text-on-warning-container text-xs font-medium transition-colors disabled:opacity-50"
            >
              {{ isMarkingPaid ? 'Menandai...' : 'Tandai Invoice Lunas' }}
            </button>
            <a
              v-if="shareLink"
              :href="shareLink"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-2xs min-h-10 px-md py-xs rounded-full bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-medium transition-colors"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
              <span>Buka Halaman Unduh</span>
            </a>
          </div>

          <div class="flex justify-end">
            <button
              type="button"
              @click="selectedSession = null"
              class="min-h-10 px-lg py-xs rounded-full bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium transition-colors"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import Badge from '@/components/ui/Badge.vue'
import { useRiwayat } from '@/composables/useRiwayat'
import { formatRupiah, showToast } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import { shareUrl } from '@/config/urls'
import { qrDataUrl } from '@shared/composables/qrImage'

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

