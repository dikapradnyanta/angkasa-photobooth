import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_BASE_URL = stripTrailingSlash(apiUrl())
const API_ROOT_URL = API_BASE_URL.replace(/\/v1\/?$/, '')
const TOKEN_KEY = 'angkasa_admin_token'

const idempotencyKeys = new Map()
const etags = new Map()

function withIdempotency(action, send) {
  const key = idempotencyKeys.get(action) || crypto.randomUUID()
  idempotencyKeys.set(action, key)
  return Promise.resolve()
    .then(() => send(key))
    .then((result) => {
      idempotencyKeys.delete(action)
      return result
    })
}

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
  const { idempotencyKey, ...fetchOptions } = options
  const method = (fetchOptions.method || 'GET').toUpperCase()
  const cached = method === 'GET' ? etags.get(path) : null
  const headers = {
    ...getAuthHeader(),
    ...(idempotencyKey ? { 'Idempotency-Key': idempotencyKey } : {}),
    ...(cached?.etag ? { 'If-None-Match': cached.etag } : {}),
    ...(options.headers || {})
  }
  if (options.body instanceof FormData) {
    delete headers['Content-Type']
  }

  const res = await fetch(`${baseUrl}${path}`, {
    ...fetchOptions,
    headers
  })

  if (res.status === 401) {
    localStorage.removeItem(TOKEN_KEY)
    throw apiError('Sesi admin berakhir. Silakan login ulang.', 401)
  }

  // 304: server bilang data belum berubah — pakai body cache terakhir.
  if (res.status === 304) {
    return cached?.body ?? null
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

  if (res.status === 204) {
    return null
  }

  const body = await res.json()
  const responseEtag = res.headers.get('ETag')
  if (method === 'GET' && responseEtag) {
    etags.set(path, { etag: responseEtag, body })
  }
  return body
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

  cancelSession(sessionId) {
    return request(`/admin/sessions/${encodeURIComponent(sessionId)}`, { method: 'DELETE' }, API_ROOT_URL)
  },

  // Lepas bilik paksa untuk sesi yang nyangkut (AB-79).
  forceRelease(sessionId, reason) {
    return withIdempotency(`session:force-release:${sessionId}`, (idempotencyKey) =>
      request(`/admin/sessions/${encodeURIComponent(sessionId)}/force-release`, {
        method: 'POST',
        body: JSON.stringify({ reason }),
        idempotencyKey
      }, API_ROOT_URL)
    )
  },

  markInvoicePaid(id) {
    return withIdempotency(`invoice:paid:${id}`, (idempotencyKey) =>
      request(`/admin/invoices/${encodeURIComponent(id)}/mark-paid`, {
        method: 'POST',
        idempotencyKey
      }, API_ROOT_URL)
    )
  },

  setDecorationLock(sessionId, locked) {
    return withIdempotency(`session:decoration-lock:${sessionId}:${locked}`, (idempotencyKey) =>
      request(`/admin/sessions/${encodeURIComponent(sessionId)}/decoration-lock`, {
        method: 'PATCH',
        body: JSON.stringify({ locked }),
        idempotencyKey
      }, API_ROOT_URL)
    )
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

  updateBooth(payload) {
    return request('/booths/me', { method: 'PUT', body: JSON.stringify(payload) })
  },

  getAdminPresets() {
    return request('/admin/presets?per_page=100', {}, API_ROOT_URL)
  },

  getAdminPreset(id) {
    return request(`/admin/presets/${id}`, {}, API_ROOT_URL)
  },

  createPreset(payload) {
    return request('/admin/presets', {
      method: 'POST',
      body: JSON.stringify(payload)
    }, API_ROOT_URL)
  },

  updatePreset(id, payload) {
    return request(`/admin/presets/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload)
    }, API_ROOT_URL)
  },

  duplicatePreset(id) {
    return request(`/admin/presets/${id}/duplicate`, { method: 'POST' }, API_ROOT_URL)
  },

  deletePreset(id) {
    return request(`/admin/presets/${id}`, { method: 'DELETE' }, API_ROOT_URL)
  },

  getAdminAssets() {
    return request('/admin/assets?per_page=100', {}, API_ROOT_URL)
  },

  uploadAsset(formData) {
    return request('/admin/assets', { method: 'POST', body: formData }, API_ROOT_URL)
  },

  updateAsset(id, payload) {
    return request(`/admin/assets/${id}`, {
      method: 'PATCH',
      body: JSON.stringify(payload)
    }, API_ROOT_URL)
  },

  deleteAsset(id) {
    return request(`/admin/assets/${id}`, { method: 'DELETE' }, API_ROOT_URL)
  },

  updateSessionPrice(id, amountIdr) {
    return request(`/admin/sessions/${id}/price`, {
      method: 'PATCH',
      body: JSON.stringify({ amount_idr: Number(amountIdr) })
    }, API_ROOT_URL)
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
