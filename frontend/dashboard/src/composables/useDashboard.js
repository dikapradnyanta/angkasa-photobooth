/**
 * useDashboard — Composable untuk Integrasi API Dashboard AngkasaBooth
 *
 * Menyediakan data reaktif untuk 4 widget utama:
 *   1. Summary cards (revenue, sessions, avg session, kiosk status)
 *   2. Trend chart (Harian / Mingguan / Bulanan)
 *   3. Top presets (widget Preset Terpopuler)
 *   4. Recent sessions (Tabel Sesi Terkini)
 *
 * Mendukung auto-refresh setiap 60 detik (ETag-aware, sesuai AB-22).
 *
 * @module useDashboard
 * @see AB-49 — Integrasi dashboard FE ↔ API
 * @see AB-22 — Cache endpoint dashboard + ETag polling 60 detik
 */
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { formatRupiah } from '@/composables/usePhotobooth'

// ─── Shared State (singleton per app) ────────────────────────────────────────
// State ini di-share antar semua pemanggil useDashboard() dalam satu app.
const _uiState    = ref('loading')   // 'loading' | 'normal' | 'empty' | 'error'
const _errorMsg   = ref('')
const _summary    = ref(null)        // { today, this_week, this_month }
const _chart      = ref(null)        // { series, trend_summary }
const _topPresets = ref([])          // array preset terpopuler
const _sessions   = ref([])          // array sesi terkini (5 teratas)
const _loadedAt   = ref(null)        // timestamp load terakhir
const _isRefreshing = ref(false)

let _pollingTimer = null

// ─── Helpers ─────────────────────────────────────────────────────────────────
function _mapApiSessionsToLocal(apiSessions) {
  return apiSessions.map(s => ({
    id:            s.id,
    rawId:         s._id,
    booth:         s.booth_id,
    customer:      s.customer_name,
    preset:        s.preset?.name || '-',
    timestamp:     s.created_at_formatted || s.created_at,
    amount:        s.amount,
    originalPrice: s.discount_amount > 0 ? s.original_amount : null,
    paymentMethod: s.payment?.method || '-',
    status:        s.status_label || s.status,
    printStatus:   s.print_status || '-',
    posesCount:    s.photos_count || 0,
    downloadCount: s.download_count || 0,
    preview:       s.preview_image_url || ''
  }))
}

// ─── Load & Refresh ───────────────────────────────────────────────────────────
async function loadDashboard(range = 'Harian') {
  const firstLoad = !_loadedAt.value
  if (firstLoad) {
    _uiState.value = 'loading'
  }
  _errorMsg.value = ''
  _isRefreshing.value = true

  try {
    // Fetch summary + chart + top_presets secara paralel dengan sessions
    const [summaryRes, sessionsRes] = await Promise.all([
      dashboardApi.getDashboardSummary({ range }),
      dashboardApi.getSessions({ limit: 5 })
    ])

    // 304: server mengatakan data tidak berubah, biarkan state apa adanya.
    if (summaryRes == null || sessionsRes == null) return

    // ── Summary, Chart, Top Presets ──
    const d = summaryRes?.data
    if (!d) throw new Error('Data summary kosong dari API')

    _summary.value    = d.summary    || null
    _chart.value      = d.chart      || null
    _topPresets.value = (d.top_presets || []).map(p => ({
      id:         p.id,
      name:       p.name,
      count:      p.count,
      percentage: Math.round(p.percentage),
      revenue:    p.revenue
    }))

    // ── Sessions ──
    const rawSessions = sessionsRes?.data || []
    _sessions.value = _mapApiSessionsToLocal(rawSessions).slice(0, 5)

    // ── Tentukan UI State ──
    const hasData = _summary.value?.today?.sessions > 0 || rawSessions.length > 0
    _uiState.value = hasData ? 'normal' : 'empty'
    _loadedAt.value = new Date()
  } catch (err) {
    console.error('[useDashboard] Gagal memuat data dashboard:', err)
    _errorMsg.value = err.message || 'Terjadi kesalahan saat menghubungi server.'
    if (firstLoad) {
      _uiState.value = 'error'
    }
  } finally {
    _isRefreshing.value = false
  }
}

function startPolling(rangeRef) {
  stopPolling()
  _pollingTimer = setInterval(() => {
    if (document.hidden) return
    loadDashboard(rangeRef.value)
  }, 60_000)
}

function stopPolling() {
  if (_pollingTimer) {
    clearInterval(_pollingTimer)
    _pollingTimer = null
  }
}

// ─── Composable Export ────────────────────────────────────────────────────────
export function useDashboard() {
  const selectedRange = ref('Harian')

  // Reload saat range berubah
  watch(selectedRange, (val) => {
    loadDashboard(val)
    startPolling(selectedRange)
  })

  onMounted(() => {
    // Hanya load ulang jika belum pernah load atau data sudah > 60 detik
    const stale = !_loadedAt.value || (Date.now() - _loadedAt.value) > 60_000
    if (stale) loadDashboard(selectedRange.value)
    startPolling(selectedRange)
  })

  onUnmounted(() => {
    stopPolling()
  })

  // ── Computed dari Summary ────────────────────────────────────────────────────
  const todayRevenue = computed(() => _summary.value?.today?.revenue ?? 0)
  const todayRevenueFmt = computed(() => _summary.value?.today?.revenue_formatted ?? formatRupiah(0))
  const todaySessions = computed(() => _summary.value?.today?.sessions ?? 0)
  const yesterdayDeltaPct = computed(() => _summary.value?.today?.comparison_yesterday_pct ?? 0)
  const completionRate = computed(() => {
    // Sesi lunas dibagi seluruh sesi yang dibuat (termasuk yang belum dibayar).
    const total = _summary.value?.today?.total_sessions ?? 0
    const paid = _summary.value?.today?.sessions ?? 0
    if (!total) return 0
    return Math.min(100, Math.round((paid / total) * 100))
  })

  // ── Computed dari Chart ──────────────────────────────────────────────────────
  const chartData = computed(() => {
    const series = _chart.value?.series || []
    return series.map(s => ({ label: s.label, value: s.sessions ?? 0 }))
  })

  const maxChartValue = computed(() =>
    Math.max(1, ...chartData.value.map(d => d.value))
  )

  const peakHour = computed(() => _chart.value?.trend_summary?.peak_hour || '-')

  return {
    // State
    uiState:          _uiState,
    errorMsg:         _errorMsg,
    loadedAt:         _loadedAt,
    isRefreshing:     _isRefreshing,
    isLoading:        computed(() => _uiState.value === 'loading'),

    // Data widgets
    summary:          _summary,
    topPresets:       _topPresets,
    sessions:         _sessions,

    // Computed convenience
    todayRevenue,
    todayRevenueFmt,
    todaySessions,
    yesterdayDeltaPct,
    completionRate,
    chartData,
    maxChartValue,
    peakHour,

    // Range selector
    selectedRange,

    // Actions
    reload: () => loadDashboard(selectedRange.value),
  }
}

