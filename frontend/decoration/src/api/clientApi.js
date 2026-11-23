import { apiUrl, stripTrailingSlash } from '@/config/urls'

const API_ROOT_URL = stripTrailingSlash(import.meta.env.VITE_API_URL || apiUrl()).replace(/\/v1\/?$/, '')

async function request(path, { token, method = 'GET', body } = {}) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
  if (token) {
    headers['X-Client-Token'] = token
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
    throw new Error(payload?.error?.message || payload?.message || `HTTP error! status: ${res.status}`)
  }

  return payload
}

export const clientApi = {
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
    return request('/client/payments/charge', { token, method: 'POST', body: { method } })
  },

  paymentStatus(token) {
    return request('/client/payments/status', { token })
  },

  confirmPayment(token) {
    return request('/client/payments/confirm', { token, method: 'POST' })
  },

  invoice(token) {
    return request('/client/session/invoice', { token })
  },

  shareData(token) {
    return request(`/share/${encodeURIComponent(token)}`)
  }
}

export default clientApi
