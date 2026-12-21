import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_ROOT_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl()).replace(/\/v1\/?$/, '')
const BOOTH_TOKEN_KEY = 'angkasa_booth_token'
const idempotencyKeys = new Map()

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
  const { idempotencyKey, ...fetchOptions } = options
  const res = await fetch(`${baseUrl}${path}`, {
    ...fetchOptions,
    headers: {
      ...getHeaders(),
      ...(idempotencyKey ? { 'Idempotency-Key': idempotencyKey } : {}),
      ...(options.headers || {})
    }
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

  heartbeat() {
    return request('/booth/heartbeat', { method: 'POST' })
  },

  createSession(presetId, frameId = null) {
    return request('/booth/sessions', {
      method: 'POST',
      body: JSON.stringify(frameId ? { preset_id: presetId, frame_id: frameId } : { preset_id: presetId })
    })
  },

  // Sesi aktif milik kiosk — dipakai untuk melanjutkan sesi tertinggal (AB-79).
  getCurrentSession() {
    return request('/booth/sessions/current')
  },

  releaseSession(sessionId, { force = false } = {}) {
    return withIdempotency(`release:${sessionId}${force ? ':force' : ''}`, (idempotencyKey) =>
      request(`/booth/sessions/${encodeURIComponent(sessionId)}/release`, {
        method: 'POST',
        body: JSON.stringify({ force }),
        idempotencyKey
      })
    )
  },

  logout() {
    localStorage.removeItem(BOOTH_TOKEN_KEY)
  }
}

export default boothApi
