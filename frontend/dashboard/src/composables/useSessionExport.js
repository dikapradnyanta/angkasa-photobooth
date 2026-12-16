/**
 * useSessionExport —logic bersama untuk ekspor CSV sesi.
 *
 * Dashboard (laporan operasional) dan Riwayat (ekspor tabel) memakai logika
 * paginasi + pemformatan CSV yang sama, jadi dipusatkan di sini.
 *
 * @module useSessionExport
 */
import { dashboardApi } from '@/api/dashboardApi'
import { showToast } from '@/composables/usePhotobooth'

/** Tanggal YYYY-MM-DD di zona waktu Jakarta, `daysAgo` hari ke belakang. */
export function jakartaDate(daysAgo = 0) {
  const date = new Date(Date.now() - daysAgo * 24 * 60 * 60 * 1000)
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(date)
}

/** Escape satu sel CSV (ganti " dengan ""). */
export function csvCell(value) {
  const text = String(value ?? '')
  return `"${text.replace(/"/g, '""')}"`
}

/**
 * Ambil seluruh halaman sesi sesuai params.
 * @returns {Promise<{sessions: object[], isTruncated: boolean}>}
 */
export async function fetchAllSessions(params = {}) {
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
    // Berhenti agar tidak looping tanpa henti bila server mengabaikan `page`
    // atau mengirim metadata basi.
    if (!Number.isFinite(nextPage) || currentPage !== page || data.length === 0 || (hasTotalPages && nextPage > totalPages)) {
      isTruncated = true
      break
    }
    page = nextPage
  }

  return { sessions, isTruncated }
}

/** Susun isi CSV sesi (header + baris). */
export function sessionsToCsv(sessions = []) {
  const rows = sessions.map((item) => [
    item.id,
    item.customer_name,
    item.preset?.name || '-',
    item.created_at_formatted,
    item.amount,
    item.status_label,
  ].map(csvCell).join(','))

  return ['ID Sesi,Pelanggan,Paket,Waktu,Nominal,Status', ...rows].join('\n')
}

/** Trigger unduhan file teks di browser. */
export function downloadTextFile(text, filename, mime = 'text/csv;charset=utf-8') {
  const blob = new Blob([text], { type: mime })
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = filename
  link.click()
  setTimeout(() => URL.revokeObjectURL(link.href), 0)
}

/**
 * Ekspor sesi ke CSV lengkap dengan toast ringkasan.
 * @returns {Promise<number>} jumlah sesi yang diekspor
 */
export async function exportSessionsCsv(params = {}) {
  try {
    const { sessions, isTruncated } = await fetchAllSessions(params)
    downloadTextFile(sessionsToCsv(sessions), `laporan-angkasa-photobooth-${Date.now()}.csv`)

    const message = `Laporan ${sessions.length} sesi berhasil diunduh!`
    showToast(
      isTruncated ? `${message} Hanya 100 sesi pertama yang tersedia.` : message,
      isTruncated ? 'warning' : 'success'
    )
    return sessions.length
  } catch (err) {
    showToast(err.message || 'Gagal mengunduh laporan sesi.', 'error')
    return 0
  }
}
