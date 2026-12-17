/**
 * Helper murni untuk halaman share + layar masuk.
 *
 * Dipisah dari komponen `.vue` supaya bisa diuji tanpa browser
 * (hitung countdown, label badge, parsing kode sesi).
 */

/**
 * Sisa waktu menuju kedaluwarsa, mis. "23 Jam 45 Menit".
 * @param {string} expiresAt waktu kedaluwarsa ISO
 * @param {number} now waktu sekarang (ms epoch) — untuk tes
 * @returns {string} teks sisa waktu, '' kalau tidak valid
 */
export function formatRemaining(expiresAt, now = Date.now()) {
  const diff = new Date(expiresAt).getTime() - now
  if (!Number.isFinite(diff)) return ''
  if (diff <= 0) return '0 Menit'

  const hours = Math.floor(diff / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  if (hours > 0) return `${hours} Jam ${minutes} Menit`
  return `${minutes} Menit`
}

/**
 * Label badge status di header halaman share.
 */
export function shareBadgeText({ isExpired = false, loadError = '', isInProgress = false, timeRemaining = '' } = {}) {
  if (isExpired) return 'Tautan Kedaluwarsa'
  if (loadError) return 'Gagal Dimuat'
  if (isInProgress) return 'Sedang Berlangsung'
  return timeRemaining ? `Aktif, ${timeRemaining}` : 'Aktif'
}

/**
 * Label badge status di card photostrip.
 */
export function shareStatusBadge({ loadError = '', isInProgress = false, photoCount = 0 } = {}) {
  if (loadError) return 'Gagal Dimuat'
  if (isInProgress) return 'Sedang Berlangsung'
  return photoCount ? 'Siap Unduh' : 'Belum Ada Foto'
}

/**
 * Ambil kode sesi dari kode mentah maupun tautan penuh
 * (…/share/TOKEN atau ?share_token=TOKEN).
 * @returns {string} kode sesi, '' kalau tidak dikenali
 */
export function extractShareToken(value) {
  const raw = String(value || '').trim()
  if (!raw) return ''

  if (/^[A-Za-z0-9_-]+$/.test(raw)) return raw

  try {
    const url = new URL(raw)
    const fromPath = url.pathname.match(/\/share\/([^/?#]+)/)
    if (fromPath) return fromPath[1]
    return url.searchParams.get('share_token') || ''
  } catch {
    const match = raw.match(/\/share\/([^/?#]+)/)
    return match ? match[1] : ''
  }
}
