/**
 * Helper unduh foto halaman share.
 *
 * Foto sesi sekarang berupa URL Cloudinary (cross-origin), sehingga atribut
 * `download` pada anchor biasa diabaikan browser. Ambil blob via fetch lalu
 * unduh lewat object URL; fallback buka foto di tab baru kalau fetch gagal.
 */

export function photoDownloadName(url, index, token) {
  const value = String(url || '')
  const match = value.match(/\.(jpe?g|png|webp)(?:\?|#|$)/i)
  const ext = match
    ? match[1].toLowerCase().replace('jpeg', 'jpg')
    : (value.startsWith('data:image/png') ? 'png' : 'jpg')
  return `angkasa-pose-${index + 1}-${token || 'download'}.${ext}`
}

function triggerAnchorDownload(href, filename) {
  const link = document.createElement('a')
  link.href = href
  link.download = filename
  link.rel = 'noopener'
  document.body.appendChild(link)
  link.click()
  link.remove()
}

export async function downloadPhotoResource(url, filename) {
  if (!url) return false

  if (url.startsWith('data:')) {
    triggerAnchorDownload(url, filename)
    return true
  }

  try {
    const response = await fetch(url, { mode: 'cors' })
    if (!response.ok) throw new Error(`HTTP ${response.status}`)
    const blob = await response.blob()
    const objectUrl = URL.createObjectURL(blob)

    try {
      triggerAnchorDownload(objectUrl, filename)
    } finally {
      setTimeout(() => URL.revokeObjectURL(objectUrl), 1000)
    }

    return true
  } catch (error) {
    console.warn('Gagal mengunduh berkas langsung:', error)
    window.open(url, '_blank', 'noopener')
    return false
  }
}
