/**
 * AngkasaBooth Dashboard API Client & Mock Adapter
 *
 * Sesuai kontrak API task AB-3.
 * Mengizinkan frontend developer menjalankan dashboard secara independen
 * menggunakan mock data lokal atau terkoneksi langsung ke Laravel REST API.
 */

const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'
const USE_MOCK = import.meta.env.VITE_USE_MOCK === 'true' || false

function getAuthHeader() {
  const token = localStorage.getItem('angkasa_admin_token') || 'mock-admin-jwt-token'
  return {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
}

export const dashboardApi = {
  /**
   * Mengambil data statistik dashboard (summary, trend chart, top presets, telemetri)
   * @param {Object} params - { range: 'Harian' | 'Mingguan' | 'Bulanan', empty: boolean }
   */
  async getDashboardSummary({ range = 'Harian', empty = false } = {}) {
    if (USE_MOCK || empty) {
      const file = empty ? '/mock/dashboard-summary-empty.json' : '/mock/dashboard-summary.json'
      const res = await fetch(file)
      return await res.json()
    }

    try {
      const res = await fetch(`${API_BASE_URL}/dashboard?range=${encodeURIComponent(range)}`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/dashboard-summary.json')
      return await res.json()
    }
  },

  /**
   * Mengambil riwayat sesi photobooth dengan filter dan pagination
   */
  async getSessions({ page = 1, limit = 10, search = '', status = 'Semua', empty = false } = {}) {
    if (USE_MOCK || empty) {
      const file = empty ? '/mock/sessions-empty.json' : '/mock/sessions-list.json'
      const res = await fetch(file)
      return await res.json()
    }

    try {
      const query = new URLSearchParams({ page, limit, search, status }).toString()
      const res = await fetch(`${API_BASE_URL}/sessions?${query}`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/sessions-list.json')
      return await res.json()
    }
  },

  /**
   * Mengambil detail sesi lengkap (invoice, foto pose, preset snapshot, status cetak)
   */
  async getSessionDetail(sessionId) {
    if (USE_MOCK) {
      const res = await fetch('/mock/session-detail.json')
      return await res.json()
    }

    try {
      const res = await fetch(`${API_BASE_URL}/sessions/${sessionId}`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/session-detail.json')
      return await res.json()
    }
  },

  /**
   * Mengambil daftar preset yang tersedia
   */
  async getPresets() {
    if (USE_MOCK) {
      const res = await fetch('/mock/presets-list.json')
      return await res.json()
    }

    try {
      const res = await fetch(`${API_BASE_URL}/presets`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/presets-list.json')
      return await res.json()
    }
  },

  /**
   * Mengambil aset visual (frame dan stiker)
   */
  async getAssets(type = '') {
    if (USE_MOCK) {
      const res = await fetch('/mock/assets-list.json')
      return await res.json()
    }

    try {
      const query = type ? `?type=${type}` : ''
      const res = await fetch(`${API_BASE_URL}/assets${query}`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/assets-list.json')
      return await res.json()
    }
  },

  /**
   * Mengambil status booth & telemetri hardware
   */
  async getBoothStatus() {
    if (USE_MOCK) {
      const res = await fetch('/mock/booth-telemetry.json')
      return await res.json()
    }

    try {
      const res = await fetch(`${API_BASE_URL}/booths/me`, {
        headers: getAuthHeader()
      })
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`)
      return await res.json()
    } catch (err) {
      console.warn('[DashboardAPI] Fallback to local mock data:', err)
      const res = await fetch('/mock/booth-telemetry.json')
      return await res.json()
    }
  }
}

export default dashboardApi
