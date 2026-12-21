import { ref, onUnmounted } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'

export function useRiwayat() {
  const sessions = ref([])
  const pagination = ref({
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

  async function fetchSessions(page = 1) {
    isLoading.value = true
    errorMessage.value = null

    try {
      const statusParam = selectedStatus.value === 'Semua' ? '' : selectedStatus.value
      const res = await dashboardApi.getSessions({
        page,
        limit: pagination.value.perPage,
        search: searchQuery.value.trim(),
        status: statusParam,
      })

      sessions.value = (res.data || []).map((item) => ({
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
      }))

      const meta = res.meta || {}
      pagination.value = {
        currentPage: meta.current_page || page,
        perPage: meta.per_page || 10,
        totalRecords: meta.total ?? sessions.value.length,
        totalPages: meta.total_pages || 1,
        hasNext: !!meta.has_next_page,
        hasPrev: !!meta.has_prev_page,
      }
    } catch (err) {
      console.error('[useRiwayat] Error fetching sessions:', err)
      errorMessage.value = 'Gagal memuat riwayat transaksi dari server'
      // Jangan kosongkan baris yang masih tampil — error saat refresh tidak
      // boleh menghapus hasil yang sudah terlihat user.
      if (!sessions.value.length) {
        sessions.value = []
      }
    } finally {
      isLoading.value = false
    }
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
    fetchSessions(1)
  }

  function goToPage(page) {
    if (page < 1 || page > pagination.value.totalPages) return
    fetchSessions(page)
  }

  async function cancelSession(item) {
    if (['DONE', 'COMPLETED', 'PAID', 'EXPIRED', 'CANCELLED'].includes(item.statusCode)) return

    isCancelling.value = true
    try {
      await dashboardApi.cancelSession(item.rawId || item.id)
      await fetchSessions(pagination.value.currentPage)
    } finally {
      isCancelling.value = false
    }
  }

  async function markInvoicePaid(item) {
    if (!item.invoiceId || item.paymentStatus === 'PAID') return

    isMarkingPaid.value = true
    try {
      await dashboardApi.markInvoicePaid(item.invoiceId)
      await fetchSessions(pagination.value.currentPage)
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
    fetchSessions,
    handleSearch,
    handleStatusChange,
    goToPage,
    cancelSession,
    markInvoicePaid,
  }
}
