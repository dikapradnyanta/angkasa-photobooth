const LOCAL_URLS = {
  api: 'http://localhost:8000/api/v1',
  dashboard: 'http://localhost:5174',
  booth: 'http://localhost:5173',
  decoration: 'http://localhost:5175'
}

const HOST_URLS = {
  production: {
    api: 'https://api.angkasa.digital',
    // Relay lewat Vercel (lihat vercel.json): browser tidak pernah TLS langsung ke IP VPS.
    apiProxy: '/api-prod',
    dashboard: 'https://dashboard.angkasa.digital',
    booth: 'https://photobooth.angkasa.digital',
    decoration: 'https://deco.angkasa.digital'
  },
  staging: {
    api: 'https://staging-api.angkasa.digital',
    apiProxy: '/api-staging',
    dashboard: 'https://staging-dashboard.angkasa.digital',
    booth: 'https://staging-photobooth.angkasa.digital',
    decoration: 'https://staging-deco.angkasa.digital'
  }
}

function hostname() {
  return globalThis.location?.hostname || ''
}

function isLocal(hostnameValue) {
  return !hostnameValue || hostnameValue === 'localhost' || hostnameValue === '127.0.0.1' || /^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.)/.test(hostnameValue)
}

function environment() {
  const currentHost = hostname()
  if (isLocal(currentHost)) {
    return 'local'
  }
  return currentHost.startsWith('staging-') ? 'staging' : 'production'
}

export function apiUrl(path = '/api/v1') {
  const currentHost = hostname()
  if (isLocal(currentHost)) {
    // Dev lokal boleh diarahkan ke backend lain lewat VITE_API_URL.
    return stripTrailingSlash(import.meta.env.VITE_API_URL || LOCAL_URLS.api)
  }
  return `${HOST_URLS[environment()].apiProxy}${path}`
}

export function appUrl(name) {
  const currentHost = hostname()
  if (isLocal(currentHost)) {
    return LOCAL_URLS[name]
  }
  return HOST_URLS[environment()][name]
}

export function stripTrailingSlash(value) {
  return value.replace(/\/$/, '')
}

export function shareUrl(token) {
  return `${stripTrailingSlash(appUrl('decoration'))}/share/${token}`
}
