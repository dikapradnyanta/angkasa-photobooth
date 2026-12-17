import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_ROOT_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl()).replace(/\/v1\/?$/, '')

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

async function request(path, { token, method = 'GET', body, idempotencyKey } = {}) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
  if (token) {
    headers['X-Client-Token'] = token
  }
  if (idempotencyKey) {
    headers['Idempotency-Key'] = idempotencyKey
  }

  const res = await fetch(`${API_ROOT_URL}${path}`, {
    method,
    headers,
    ...(body ? { body: JSON.stringify(body) } : {})
  })

  let payload = null
  try {
    payload = await res.json()
  } catch {
    payload = null
  }

  if (!res.ok) {
    const error = new Error(payload?.error?.message || payload?.message || `HTTP error! status: ${res.status}`)
    error.status = res.status
    error.payload = payload
    throw error
  }

  return payload
}

export const clientApi = {
  handoffExchange(handoffToken) {
    return request('/client/handoff/exchange', { method: 'POST', body: { handoff_token: handoffToken } })
  },

  getSession(token) {
    return request('/client/session', { token })
  },

  savePhotos(token, payload) {
    return request('/client/session/photos', { token, method: 'PATCH', body: payload })
  },

  getDecoration(token) {
    return request('/client/session/decoration', { token })
  },

  saveDecoration(token, decorationData) {
    return request('/client/session/decoration', {
      token,
      method: 'PATCH',
      body: { decoration_data: decorationData }
    })
  },

  charge(token, method = 'QRIS') {
    return withIdempotency(`charge:${token}`, (idempotencyKey) =>
      request('/client/payments/charge', { token, method: 'POST', body: { method }, idempotencyKey })
    )
  },

  paymentStatus(token) {
    return request('/client/payments/status', { token })
  },

  lockDecoration(token) {
    return withIdempotency(`lock:${token}`, (idempotencyKey) =>
      request('/client/session/decoration/lock', { token, method: 'POST', idempotencyKey })
    )
  },

  invoice(token) {
    return request('/client/session/invoice', { token })
  },

  shareData(token) {
    return request(`/share/${encodeURIComponent(token)}`)
  }
}

export default clientApi
