import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_BASE_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl())
const API_ROOT_URL = API_BASE_URL.replace(/\/v1\/?$/, '')
const TOKEN_KEY = 'angkasa_admin_token'

function apiError(message, status) {
  const err = new Error(message)
  err.status = status
  return err
}

function getAuthHeader() {
  const token = localStorage.getItem(TOKEN_KEY)
  if (!token) {
    throw new Error('Token admin tidak ditemukan. Silakan login ulang.')
  }
  return {
    Authorization: `Bearer ${token}`,
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
}

async function request(path, options = {}, baseUrl = API_BASE_URL) {
  const res = await fetch(`${baseUrl}${path}`, {
    ...options,
    headers: { ...getAuthHeader(), ...(options.headers || {}) }
  })

  if (res.status === 401) {
    localStorage.removeItem(TOKEN_KEY)
    throw apiError('Sesi admin berakhir. Silakan login ulang.', 401)
  }

  if (!res.ok) {
    let body = null
    try {
      body = await res.json()
    } catch {
      body = null
    }
    throw apiError(body?.error?.message || body?.message || `HTTP error! status: ${res.status}`, res.status)
  }

  return await res.json()
}

export const dashboardApi = {
  getGoogleLoginUrl() {
    return `${API_ROOT_URL}/auth/google/redirect`
  },

  async register({ name, email, password }) {
    const res = await fetch(`${API_ROOT_URL}/auth/register`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ name, email, password })
    })

    let body = null
    try {
      body = await res.json()
    } catch {
      body = null
    }

    if (!res.ok) {
      throw apiError(body?.error?.message || body?.message || `HTTP error! status: ${res.status}`, res.status)
    }

    const token = body?.data?.token
    if (!token) {
      throw new Error('Token registrasi tidak diterima dari server.')
    }

    localStorage.setItem(TOKEN_KEY, token)
    return body.data
  },

  async login({ email, password }) {
    const res = await fetch(`${API_ROOT_URL}/auth/login`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ email, password })
    })

    let body = null
    try {
      body = await res.json()
    } catch {
      body = null
    }

    if (!res.ok) {
      throw apiError(body?.error?.message || body?.message || `HTTP error! status: ${res.status}`, res.status)
    }

    const token = body?.data?.token
    if (!token) {
      throw new Error('Token login tidak diterima dari server.')
    }

    localStorage.setItem(TOKEN_KEY, token)
    return body.data
  },

  async logout() {
    const token = localStorage.getItem(TOKEN_KEY)
    localStorage.removeItem(TOKEN_KEY)
    if (!token) {
      return
    }
    const res = await fetch(`${API_ROOT_URL}/auth/logout`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      }
    })
    if (!res.ok && res.status !== 401) {
      throw apiError(`HTTP error! status: ${res.status}`, res.status)
    }
  },

  getDashboardSummary({ range = 'Harian' } = {}) {
    return request(`/dashboard?range=${encodeURIComponent(range)}`)
  },

  getSessions({ page = 1, limit = 10, search = '', status = 'Semua', from = '', to = '' } = {}) {
    const params = { page, limit, search, status }
    if (from) params.from = from
    if (to) params.to = to
    const query = new URLSearchParams(params).toString()
    return request(`/sessions?${query}`)
  },

  getSessionDetail(sessionId) {
    return request(`/sessions/${sessionId}`)
  },

  getPresets() {
    return request('/presets')
  },

  getAssets(type = '') {
    const query = type ? `?type=${type}` : ''
    return request(`/assets${query}`)
  },

  getBoothStatus() {
    return request('/booths/me')
  },

  getAdminMe() {
    return request('/auth/me', {}, API_ROOT_URL)
  },

  createHandoff(audience, state) {
    return request('/admin/auth/handoff', {
      method: 'POST',
      body: JSON.stringify({ audience, state })
    }, API_ROOT_URL)
  },

  async exchangeHandoff({ code, state, audience = 'dashboard' }) {
    const res = await fetch(`${API_ROOT_URL}/auth/handoff/exchange`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ code, state, audience })
    })

    let body = null
    try {
      body = await res.json()
    } catch {
      body = null
    }

    if (!res.ok) {
      throw apiError(body?.error?.message || body?.message || `HTTP error! status: ${res.status}`, res.status)
    }

    const token = body?.data?.token
    if (!token) {
      throw new Error('Token handoff tidak diterima dari server.')
    }

    localStorage.setItem(TOKEN_KEY, token)
    return body.data
  }
}

export default dashboardApi
