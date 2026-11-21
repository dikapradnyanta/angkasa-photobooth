import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_BASE_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl())
const TOKEN_KEY = 'angkasa_admin_token'

function getHeaders() {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) {
    headers.Authorization = `Bearer ${token}`
  }
  return headers
}

async function request(path, options = {}) {
  const res = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers: { ...getHeaders(), ...(options.headers || {}) }
  })

  let body = null
  try {
    body = await res.json()
  } catch {
    body = null
  }

  if (!res.ok) {
    throw new Error(body?.message || body?.error?.message || `HTTP error! status: ${res.status}`)
  }

  return body
}

export const boothApi = {
  getPresets() {
    return request('/presets')
  },

  getSessions({ page = 1, limit = 10 } = {}) {
    const query = new URLSearchParams({ page, limit }).toString()
    return request(`/sessions?${query}`)
  },

  getSession(id) {
    return request(`/sessions/${encodeURIComponent(id)}`)
  },

  getSessionPhotos(id) {
    return request(`/session/${encodeURIComponent(id)}`)
  },

  syncSessionPhotos(id, payload) {
    return request(`/session/${encodeURIComponent(id)}`, {
      method: 'POST',
      body: JSON.stringify(payload)
    })
  },

  getBooth() {
    return request('/booths/me')
  }
}

export default boothApi
