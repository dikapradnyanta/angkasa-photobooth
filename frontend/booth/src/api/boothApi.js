import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_ROOT_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl()).replace(/\/v1\/?$/, '')
const BOOTH_TOKEN_KEY = 'angkasa_booth_token'

function getHeaders() {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
  const token = localStorage.getItem(BOOTH_TOKEN_KEY)
  if (token) {
    headers.Authorization = `Bearer ${token}`
  }
  return headers
}

async function request(path, options = {}, baseUrl = API_ROOT_URL) {
  const res = await fetch(`${baseUrl}${path}`, {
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
    throw new Error(body?.error?.message || body?.message || `HTTP error! status: ${res.status}`)
  }

  return body
}

export const boothApi = {
  exchangeHandoff({ code, state, audience = 'booth' }) {
    return request('/auth/handoff/exchange', {
      method: 'POST',
      body: JSON.stringify({ code, state, audience })
    })
  },

  getPresets() {
    return request('/booth/presets')
  },

  getBooth() {
    return request('/booth/me')
  },

  createSession(presetId, frameId = null) {
    return request('/booth/sessions', {
      method: 'POST',
      body: JSON.stringify(frameId ? { preset_id: presetId, frame_id: frameId } : { preset_id: presetId })
    })
  },

  releaseSession(sessionId, invoiceRef) {
    return request(`/booth/sessions/${encodeURIComponent(sessionId)}/release`, {
      method: 'POST',
      body: JSON.stringify({ invoice_ref: invoiceRef })
    })
  },

  logout() {
    localStorage.removeItem(BOOTH_TOKEN_KEY)
  }
}

export default boothApi
