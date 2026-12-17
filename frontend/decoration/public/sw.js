/* AngkasaBooth Decoration PWA service worker.
 *
 * Strategy: app shell di-cache (precache) supaya app tetap terbuka saat offline,
 * navigasi selalu pakai network-first (fallback ke cache), aset statis pakai
 * stale-while-revalidate, dan request API / auth tidak pernah di-cache.
 *
 * VERSION harus naik setiap kali file ini berubah — SW lama nempel di perangkat
 * pengguna kalau versinya sama.
 */
const VERSION = 'v3'
const SHELL_CACHE = `angkasabooth-shell-${VERSION}`
const RUNTIME_CACHE = `angkasabooth-runtime-${VERSION}`

// Halaman share hanya berlaku 24 jam, jadi cache runtime dibersihkan setelah
// itu: tautan expired tidak lagi bisa dibuka dari cache dan URL token tidak
// tersimpan selamanya di perangkat.
const MAX_AGE_MS = 24 * 60 * 60 * 1000

const SHELL_ASSETS = [
  '/',
  '/index.html',
  '/manifest.webmanifest',
  '/favicon.svg',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/apple-touch-icon.png'
]

// Cache runtime menyimpan waktu simpan di header supaya umurnya bisa dicek.
async function putWithTimestamp(cache, request, response) {
  if (!response || !response.body || response.status === 0) return

  const copy = response.clone()
  const stamped = new Response(copy.body, {
    status: response.status,
    statusText: response.statusText,
    headers: response.headers
  })
  stamped.headers.set('x-cached-at', String(Date.now()))
  await cache.put(request, stamped)
}

async function purgeExpired(cache) {
  const keys = await cache.keys()
  const now = Date.now()

  await Promise.all(keys.map(async (request) => {
    const response = await cache.match(request)
    const cachedAt = Number(response?.headers?.get('x-cached-at') || 0)
    if (!cachedAt || now - cachedAt > MAX_AGE_MS) {
      await cache.delete(request)
    }
  }))
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(SHELL_CACHE)
      // addAll gagal total kalau satu aset 404; pakai add per-aset biar partial failure tetap jalan.
      .then((cache) => Promise.all(SHELL_ASSETS.map((url) => cache.add(url).catch(() => null))))
      .then(() => self.skipWaiting())
  )
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key !== SHELL_CACHE && key !== RUNTIME_CACHE)
          .map((key) => caches.delete(key))
      ))
      .then(() => caches.open(RUNTIME_CACHE).then(purgeExpired))
      .then(() => self.clients.claim())
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  if (request.method !== 'GET') return

  const url = new URL(request.url)
  if (url.origin !== self.location.origin) return
  // Data sesi, pembayaran, dan handoff tidak boleh bocor ke cache.
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/v1/') || url.pathname.startsWith('/client/')) return

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const cache = caches.open(RUNTIME_CACHE)
          cache.then((c) => putWithTimestamp(c, request, response)).catch(() => null)
          cache.then(purgeExpired).catch(() => null)
          return response
        })
        .catch(() => caches.match(request).then((cached) => cached || caches.match('/index.html')))
    )
    return
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      const network = fetch(request)
        .then((response) => {
          if (response && response.status === 200 && response.type === 'basic') {
            const cache = caches.open(RUNTIME_CACHE)
            cache.then((c) => putWithTimestamp(c, request, response)).catch(() => null)
          }
          return response
        })
        .catch(() => cached)
      return cached || network
    })
  )
})
