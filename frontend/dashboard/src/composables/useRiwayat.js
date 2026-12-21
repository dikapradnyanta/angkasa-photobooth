import { ref, onUnmounted } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { formatRupiah } from '@/composables/usePhotobooth'

const CACHE_TTL_MS = 30_000
const SUMMARY_TTL_MS = 60_000
const STATUS_TABS = ['Lunas', 'Proses', 'Kedaluwarsa', 'Dibatalkan', 'Semua']

// Cache modul-level: data riwayat tetap ada saat user pindah halaman/tab admin,
// lalu di-refresh di belakang layar tanpa mengosongkan tabel.
const sessionCache = new Map()
const inflightSessions = new Map()
const todaySummary = ref({ sessions: 0, revenue: formatRupiah(0), prints: 0 })
let cacheVersion = 0
let fetchSeq = 0
let summaryFetchedAt = 0
let summaryVersion = 0
let summaryInflight = null

function sessionKey({ status, search, page, limit }) {
  return `${status}|${search}|${page}|${limit}`
}

function mapSession(item) {
  return {
    id: item.id || item._id,
    rawId: item._id,
    customer: item.customer_name || '-',
    preset: item.preset?.name || '-',
    frame: item.preset?.category || '',
    timestamp: item.created_at_formatted || '-',
    paymentMethod: item.payment?.method || '-',
    invoiceId: item.payment?.id || null,
    paymentStatus: item.payment?.status || null,
    amount: item.amount || 0,
    // Fallback mengikuti aturan backend: "Lunas" hanya bila payment PAID.
    status: item.status_label || (item.payment?.status === 'PAID' ? 'Lunas' : item.status === 'EXPIRED' ? 'Kedaluwarsa' : item.status === 'CANCELLED' ? 'Dibatalkan' : 'Proses'),
    statusCode: item.status,
    boothHeld: !!item.booth_held,
    printStatus: item.print_status || '-',
    downloadCount: item.download_count ?? 0,
    preview: item.preview_image_url || '',
  }
}

function mapPagination(meta, page, fallbackTotal) {
  return {
    currentPage: meta.current_page || page,
    perPage: meta.per_page || 10,
    totalRecords: meta.total ?? fallbackTotal,
    totalPages: meta.total_pages || 1,
    hasNext: !!meta.has_next_page,
    hasPrev: !!meta.has_prev_page,
  }
}

function requestSessions({ key, page, limit, search, status }) {
  if (inflightSessions.has(key)) return inflightSessions.get(key)

  const version = cacheVersion
  const promise = dashboardApi.getSessions({
    page,
    limit,
    search,
    // "Semua" = tanpa filter status di kontrak API.
    status: status === 'Semua' ? '' : status,
  }).then((res) => {
    if (res == null) return null // 304: pakai cache yang sudah ada
    const data = res.data || []
    const entry = {
      sessions: data.map(mapSession),
      pagination: mapPagination(res.meta || {}, page, data.length),
      fetchedAt: Date.now(),
    }
    if (version === cacheVersion) sessionCache.set(key, entry)
    return entry
  }).finally(() => {
    if (inflightSessions.get(key) === promise) inflightSessions.delete(key)
  })

  inflightSessions.set(key, promise)
  return promise
}

export function clearRiwayatCache() {
  cacheVersion++
  sessionCache.clear()
  inflightSessions.clear()
  summaryVersion++
  summaryInflight = null
  summaryFetchedAt = 0
  todaySummary.value = { sessions: 0, revenue: formatRupiah(0), prints: 0 }
}

export function useRiwayat() {
  const initial = sessionCache.get(sessionKey({ status: 'Semua', search: '', page: 1, limit: 10 }))
  const sessions = ref(initial ? initial.sessions : [])
  const pagination = ref(initial ? initial.pagination : {
    currentPage: 1,
    perPage: 10,
    totalRecords: 0,
    totalPages: 1,
    hasNext: false,
    hasPrev: false,
  })
  const searchQuery = ref('')
  const selectedStatus = ref('Semua')
  const isLoading = ref(false)
  const isCancelling = ref(false)
  const isMarkingPaid = ref(false)
  const errorMessage = ref(null)

  let searchTimeout = null

  function invalidate() {
    cacheVersion++
    sessionCache.clear()
    inflightSessions.clear()
    summaryVersion++
    summaryFetchedAt = 0
  }

  function prefetchStatusTabs() {
    if (searchQuery.value.trim() !== '' || pagination.value.currentPage !== 1) return
    const limit = pagination.value.perPage
    for (const status of STATUS_TABS) {
      if (status === selectedStatus.value) continue
      const key = sessionKey({ status, search: '', page: 1, limit })
      if (sessionCache.has(key) || inflightSessions.has(key)) continue
      requestSessions({ key, page: 1, limit, search: '', status }).catch(() => {
        // Prefetch best-effort; tab yang gagal diambil ulang saat diklik.
      })
    }
  }

  async function fetchSessions(page = 1, { force = false } = {}) {
    const seq = ++fetchSeq
    errorMessage.value = null
    if (force) {
      invalidate()
      summaryInflight = null
    }

    const status = selectedStatus.value
    const search = searchQuery.value.trim()
    const limit = pagination.value.perPage
    const key = sessionKey({ status, search, page, limit })
    const cached = sessionCache.get(key)

    if (cached) {
      sessions.value = cached.sessions
      pagination.value = cached.pagination
    }

    if (cached && !force && Date.now() - cached.fetchedAt < CACHE_TTL_MS) {
      isLoading.value = false
      prefetchStatusTabs()
      return
    }

    isLoading.value = !cached
    let loaded = false
    try {
      const entry = await requestSessions({ key, page, limit, search, status })
      if (seq !== fetchSeq) return
      if (entry) {
        sessions.value = entry.sessions
        pagination.value = entry.pagination
        loaded = true
      }
    } catch (err) {
      if (seq === fetchSeq) {
        console.error('[useRiwayat] Error fetching sessions:', err)
        errorMessage.value = 'Gagal memuat riwayat transaksi dari server'
        // Jangan kosongkan baris yang masih tampil — error saat refresh tidak
        // boleh menghapus hasil yang sudah terlihat user.
      }
    } finally {
      if (seq === fetchSeq) {
        isLoading.value = false
        if (loaded) prefetchStatusTabs()
        if (force) loadTodaySummary()
      }
    }
  }

  function loadTodaySummary({ force = false } = {}) {
    if (force) {
      summaryVersion++
      summaryInflight = null
      summaryFetchedAt = 0
    }
    if (summaryFetchedAt && Date.now() - summaryFetchedAt < SUMMARY_TTL_MS) {
      return Promise.resolve(todaySummary.value)
    }
    if (summaryInflight) return summaryInflight

    const version = summaryVersion
    const promise = dashboardApi.getDashboardSummary({ range: 'Harian' })
      .then((res) => {
        const today = res?.data?.summary?.today
        if (version === summaryVersion && today) {
          todaySummary.value = {
            sessions: today.sessions ?? 0,
            revenue: today.revenue_formatted || formatRupiah(today.revenue || 0),
            prints: today.prints ?? 0,
          }
          summaryFetchedAt = Date.now()
        }
        return todaySummary.value
      })
      .catch(() => todaySummary.value)
      .finally(() => {
        if (summaryInflight === promise) summaryInflight = null
      })

    summaryInflight = promise
    return promise
  }

  function handleSearch(query) {
    searchQuery.value = query
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
      fetchSessions(1)
    }, 350)
  }

  onUnmounted(() => clearTimeout(searchTimeout))

  function handleStatusChange(status) {
    selectedStatus.value = status
    return fetchSessions(1)
  }

  function goToPage(page) {
    if (page < 1 || page > pagination.value.totalPages) return
    return fetchSessions(page)
  }

  async function cancelSession(item) {
    if (['DONE', 'COMPLETED', 'PAID', 'EXPIRED', 'CANCELLED'].includes(item.statusCode)) return

    isCancelling.value = true
    try {
      await dashboardApi.cancelSession(item.rawId || item.id)
      await fetchSessions(pagination.value.currentPage, { force: true })
    } finally {
      isCancelling.value = false
    }
  }

  async function markInvoicePaid(item) {
    if (!item.invoiceId || item.paymentStatus === 'PAID') return

    isMarkingPaid.value = true
    try {
      await dashboardApi.markInvoicePaid(item.invoiceId)
      await fetchSessions(pagination.value.currentPage, { force: true })
    } finally {
      isMarkingPaid.value = false
    }
  }

  return {
    sessions,
    pagination,
    searchQuery,
    selectedStatus,
    isLoading,
    isCancelling,
    isMarkingPaid,
    errorMessage,
    todaySummary,
    loadTodaySummary,
    fetchSessions,
    handleSearch,
    handleStatusChange,
    goToPage,
    cancelSession,
    markInvoicePaid,
  }
}
