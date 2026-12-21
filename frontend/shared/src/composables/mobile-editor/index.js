/**
 * useMobileEditor — inti editor dekorasi (mobile) yang dipakai app booth & decoration.
 *
 * Setiap domain dipisah ke file sendiri di folder ini:
 * - session.js  : token share, frame preset, masa berlaku sesi
 * - nav.js      : layar aktif & tab editor
 * - decor.js    : elemen dekorasi, stiker, drag & drop
 * - text.js     : preset teks, warna, caption strip
 * - filters.js  : filter foto
 * - sync.js     : baca/tulis dekorasi ke backend
 * - gestures.js : cegah zoom halaman
 * - zoom.js     : pinch-zoom kanvas
 *
 * Hal yang sama persis antar app diletakkan di sini; hal yang spesifik per app
 * (clientApi, router, pembayaran QRIS, kunci dekorasi) disuntikkan lewat parameter.
 */
export { useMobileEditorSession } from './session'
export { useMobileEditorNav } from './nav'
export { useMobileEditorDecor } from './decor'
export { useMobileEditorText } from './text'
export { useMobileEditorFilters } from './filters'
export { useMobileEditorSync } from './sync'
export { useMobileEditorGestures } from './gestures'
export { useCanvasZoom } from './zoom'
