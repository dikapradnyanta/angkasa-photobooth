import { dashboardApi } from '@/api/dashboardApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'

const BOOTH_URL = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))
const DASHBOARD_URL = stripTrailingSlash(import.meta.env.VITE_DASHBOARD_URL || appUrl('dashboard'))

function randomState() {
  const bytes = new Uint8Array(16)
  if (globalThis.crypto?.getRandomValues) {
    globalThis.crypto.getRandomValues(bytes)
  } else {
    for (let i = 0; i < bytes.length; i += 1) {
      bytes[i] = Math.floor(Math.random() * 256)
    }
  }
  return Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('')
}

export async function openBooth({ newTab = false } = {}) {
  if (!localStorage.getItem('angkasa_admin_token')) {
    const redirect = encodeURIComponent('/admin/ringkasan')
    window.location.assign(`${DASHBOARD_URL}/admin/login?redirect=${redirect}`)
    return
  }

  const state = randomState()
  const response = await dashboardApi.createHandoff('booth', state)
  const params = new URLSearchParams({
    code: response?.data?.code || '',
    state: response?.data?.state || state
  })
  const url = `${BOOTH_URL}/auth/handoff?${params.toString()}`

  if (newTab) {
    window.open(url, '_blank', 'noopener,noreferrer')
  } else {
    window.location.assign(url)
  }
}

export default openBooth
