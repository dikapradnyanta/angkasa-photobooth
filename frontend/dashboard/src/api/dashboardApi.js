import axios from 'axios'

/**
 * Dashboard API Client Adapter
 * ----------------------------------------------------
 * Mendukung mode Mock Data penuh (VITE_USE_MOCK=true)
 * dan fallback otomatis ke data mock jika server backend offline.
 */

const BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1'
const USE_MOCK = import.meta.env.VITE_USE_MOCK === 'true'

export const apiClient = axios.create({
  baseURL: BASE_URL,
  timeout: 6000,
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
})

// Attach Bearer Token automatically
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('angkasa_token') || sessionStorage.getItem('angkasa_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

/**
 * Helper to fetch static mock JSON file
 */
async function fetchMock(filename) {
  try {
    const res = await fetch(`/mock/${filename}`)
    if (!res.ok) throw new Error(`Failed to load /mock/${filename}`)
    return await res.json()
  } catch (err) {
    console.warn(`[Mock Adapter] Error loading /mock/${filename}:`, err)
    throw err
  }
}

export const dashboardApi = {
  /**
   * 1. GET /api/v1/dashboard - Ringkasan Omzet, Tren, & Telemetri
   * @param {Object} params { range: 'Harian'|'Mingguan'|'Bulanan', empty: boolean }
   */
  async getDashboardSummary(params = {}) {
    if (USE_MOCK || params.empty) {
      const mockFile = params.empty ? 'dashboard-summary-empty.json' : 'dashboard-summary.json'
      return fetchMock(mockFile)
    }

    try {
      const response = await apiClient.get('/dashboard', { params })
      return response.data
    } catch (error) {
      console.warn('[dashboardApi] Fallback to mock data for getDashboardSummary')
      return fetchMock('dashboard-summary.json')
    }
  },

  /**
   * 2. GET /api/v1/sessions - Riwayat Sesi Photobooth
   * @param {Object} params { page: number, limit: number, status: string, search: string, empty: boolean }
   */
  async getSessions(params = {}) {
    if (USE_MOCK || params.empty) {
      const mockFile = params.empty ? 'sessions-empty.json' : 'sessions-list.json'
      return fetchMock(mockFile)
    }

    try {
      const response = await apiClient.get('/sessions', { params })
      return response.data
    } catch (error) {
      console.warn('[dashboardApi] Fallback to mock data for getSessions')
      return fetchMock('sessions-list.json')
    }
  },

  /**
   * 3. GET /api/v1/sessions/:id - Detail Sesi
   */
  async getSessionDetail(id) {
    if (USE_MOCK) {
      return fetchMock('session-detail.json')
    }

    try {
      const response = await apiClient.get(`/sessions/${id}`)
      return response.data
    } catch (error) {
      console.warn(`[dashboardApi] Fallback to mock data for getSessionDetail(${id})`)
      return fetchMock('session-detail.json')
    }
  },

  /**
   * 4. GET /api/v1/presets - Katalog Paket Foto
   */
  async getPresets() {
    if (USE_MOCK) {
      return fetchMock('presets-list.json')
    }

    try {
      const response = await apiClient.get('/presets')
      return response.data
    } catch (error) {
      console.warn('[dashboardApi] Fallback to mock data for getPresets')
      return fetchMock('presets-list.json')
    }
  },

  /**
   * 5. GET /api/v1/assets - Katalog Frame & Stiker
   */
  async getAssets() {
    if (USE_MOCK) {
      return fetchMock('assets-list.json')
    }

    try {
      const response = await apiClient.get('/assets')
      return response.data
    } catch (error) {
      console.warn('[dashboardApi] Fallback to mock data for getAssets')
      return fetchMock('assets-list.json')
    }
  },

  /**
   * 6. GET /api/v1/booths/me - Status Hardware & Telemetri Kiosk
   */
  async getBoothTelemetry() {
    if (USE_MOCK) {
      return fetchMock('booth-telemetry.json')
    }

    try {
      const response = await apiClient.get('/booths/me')
      return response.data
    } catch (error) {
      console.warn('[dashboardApi] Fallback to mock data for getBoothTelemetry')
      return fetchMock('booth-telemetry.json')
    }
  },

  /**
   * 7. POST /api/v1/auth/google - Login Admin Google
   */
  async loginGoogle(idToken) {
    try {
      const response = await apiClient.post('/auth/google', { idToken })
      if (response.data?.token) {
        localStorage.setItem('angkasa_token', response.data.token)
      }
      return response.data
    } catch (error) {
      if (USE_MOCK) {
        const mockAuth = {
          token: 'mock-jwt-token-admin-angkasabooth-2026',
          user: {
            name: 'Admin Angkasa',
            email: 'admin@angkasabooth.com',
            role: 'Super Admin'
          }
        }
        localStorage.setItem('angkasa_token', mockAuth.token)
        return mockAuth
      }
      throw error
    }
  },

  /**
   * 8. POST /api/v1/auth/logout - Logout Admin
   */
  async logout() {
    try {
      await apiClient.post('/auth/logout')
    } catch (err) {
      console.warn('[dashboardApi] Logout request completed with fallback')
    } finally {
      localStorage.removeItem('angkasa_token')
      sessionStorage.removeItem('angkasa_token')
    }
  }
}

export default dashboardApi
