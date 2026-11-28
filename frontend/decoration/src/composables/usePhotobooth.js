import { ref } from 'vue'
import { boothApi } from '@/api/boothApi'

export const activeLandingTab = ref('beranda')

export const toast = ref({
  show: false,
  message: '',
  type: 'success'
})

let toastTimer = null
let toastStartedAt = 0
let toastRemaining = 0
const toastHolds = new Set()

function stopToastTimer() {
  if (toastTimer === null) return
  clearTimeout(toastTimer)
  toastTimer = null
  toastRemaining = Math.max(0, toastRemaining - (Date.now() - toastStartedAt))
}

function startToastTimer() {
  if (toastTimer !== null || !toast.value.show || toastHolds.size > 0) return
  if (toastRemaining <= 0) {
    toast.value.show = false
    return
  }
  toastStartedAt = Date.now()
  toastTimer = setTimeout(() => {
    toastTimer = null
    toastRemaining = 0
    toast.value.show = false
  }, toastRemaining)
}

function holdToastTimer(reason) {
  if (toastHolds.has(reason)) return
  if (toastHolds.size === 0) stopToastTimer()
  toastHolds.add(reason)
}

function releaseToastTimer(reason) {
  if (!toastHolds.delete(reason)) return
  if (toastHolds.size === 0) startToastTimer()
}

export function holdToast(held) {
  if (held) holdToastTimer('interaction')
  else releaseToastTimer('interaction')
}

export function closeToast() {
  stopToastTimer()
  toastRemaining = 0
  toast.value.show = false
}

export function showToast(message, type = 'success', duration = 3000) {
  stopToastTimer()
  toastRemaining = duration
  toast.value = { show: true, message, type }
  startToastTimer()
}

if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
  if (document.hidden) holdToastTimer('hidden')
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) holdToastTimer('hidden')
    else releaseToastTimer('hidden')
  })
}

export const adminAuth = ref({
  isAuthenticated: true,
  user: {
    name: 'Admin Angkasa',
    email: 'admin@angkasabooth.com',
    role: 'Super Admin',
    location: 'Grand Atrium - Booth #01'
  }
})

export const presets = ref([])

export const sessions = ref([])

export const sessionMeta = ref({
  current_page: 1,
  per_page: 10,
  total: 0,
  total_pages: 0,
  has_next_page: false,
  has_prev_page: false
})

export const kioskStatus = ref(null)

function mapPreset(item) {
  const layout = item.layout_config || {}
  const columns = Number(layout.columns ?? 0)
  const rows = Number(layout.rows ?? 0)
  const poses = Number(item.poses ?? layout.poses ?? layout.photo_count ?? (columns && rows ? columns * rows : 1))

  return {
    id: item.id,
    code: item.code || '',
    name: item.name || '',
    category: item.category || 'Photostrip',
    description: item.description || '',
    price: Number(item.pricing_config?.session_price ?? item.price ?? 0),
    poses,
    prints: Number(item.pricing_config?.free_prints_included ?? item.prints ?? 0),
    badge: item.badge || '',
    active: item.active !== false,
    accentColor: item.accent_color || '#8E8AE0',
    frameLayout: item.frame_layout || layout.frame_layout || 'single',
    previewImage: item.preview_image_url || item.thumbnail_url || ''
  }
}

function mapSession(item) {
  return {
    id: item.id,
    booth: item.booth_id || '',
    customer: item.customer_name || '-',
    preset: item.preset?.name || '-',
    timestamp: item.created_at_formatted || item.created_at || '',
    amount: Number(item.amount ?? 0),
    paymentMethod: item.payment?.method || '-',
    status: item.status_label || item.status || '',
    printStatus: item.print_status || '-',
    posesCount: Number(item.preset?.poses ?? item.photos_count ?? 0),
    downloadCount: Number(item.download_count ?? 0),
    preview: item.preview_image_url || ''
  }
}

function mapBooth(data) {
  return {
    boothId: data.booth_id || '',
    boothName: data.booth_name || '',
    location: data.location || '',
    isOnline: Boolean(data.is_online),
    camera: {
      status: data.hardware?.camera?.status || '',
      name: data.hardware?.camera?.name || '',
      fps: Number(data.hardware?.camera?.fps ?? 0),
      resolution: data.hardware?.camera?.resolution || ''
    },
    printer: {
      status: data.hardware?.printer?.status || '',
      name: data.hardware?.printer?.name || '',
      paperRemaining: Number(data.hardware?.printer?.paper_remaining ?? 0),
      totalCapacity: Number(data.hardware?.printer?.total_capacity ?? 0)
    },
    payment: {
      status: data.hardware?.payment?.status || '',
      gateway: data.hardware?.payment?.gateway || '',
      ping: Number(data.hardware?.payment?.ping_ms ?? 0)
    },
    screenTimeout: Number(data.screen_timeout_seconds ?? 0)
  }
}

export async function fetchPresets() {
  const response = await boothApi.getPresets()
  const data = Array.isArray(response?.data) ? response.data : []
  presets.value = data.map(mapPreset)
  return presets.value
}

export async function fetchSessions(params = {}) {
  const response = await boothApi.getSessions(params)
  const data = Array.isArray(response?.data) ? response.data : []
  sessions.value = data.map(mapSession)
  sessionMeta.value = response?.meta || sessionMeta.value
  return sessions.value
}

export async function fetchSessionDetail(id) {
  const response = await boothApi.getSession(id)
  return response?.data || null
}

export async function fetchBoothStatus() {
  const response = await boothApi.getBooth()
  kioskStatus.value = mapBooth(response?.data || {})
  return kioskStatus.value
}

export function formatRupiah(num) {
  return 'Rp ' + Number(num).toLocaleString('id-ID')
}
