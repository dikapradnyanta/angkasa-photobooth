import { ref } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { templateSlots } from './useFrameSlots'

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
  isAuthenticated: Boolean(localStorage.getItem('angkasa_admin_token')),
  profileLoaded: false,
  user: null
})

export async function fetchAdminProfile() {
  const res = await dashboardApi.getAdminMe()
  const profile = res?.data
  if (!profile) {
    throw new Error('Profil admin tidak ditemukan dari server.')
  }
  adminAuth.value.user = {
    id: profile.id,
    name: profile.name || '-',
    email: profile.email || '-',
    role: profile.role || '-',
    avatar: profile.avatar || null,
    isActive: profile.is_active ?? false
  }
  adminAuth.value.isAuthenticated = true
  adminAuth.value.profileLoaded = true
  return adminAuth.value.user
}

export function clearAdminProfile() {
  adminAuth.value.isAuthenticated = false
  adminAuth.value.profileLoaded = false
  adminAuth.value.user = null
}

export const presets = ref([])
export const presetState = ref('loading')
export const presetError = ref('')

export function mapPreset(item) {
  const layout = item.layout_config || {}
  const pricing = item.pricing_config || {}
  const poses = Number(layout.poses_per_session ?? 0)
  const prints = Number(pricing.free_prints_included ?? 0)
  return {
    id: item.id,
    code: item.code || '',
    name: item.name || '-',
    category: item.category || 'Photostrip',
    description: item.description || '',
    active: Boolean(item.active),
    badge: item.badge || item.category || '-',
    accentColor: item.accent_color || '#8E8AE0',
    price: Number(pricing.session_price ?? 0),
    poses,
    prints,
    tags: [item.category, `${poses} Pose`, `Cetak ${prints} Lembar`].filter(Boolean),
    previewImage: item.preview_image_url || ''
  }
}

export async function loadPresets() {
  presetState.value = 'loading'
  presetError.value = ''
  try {
    const res = await dashboardApi.getPresets()
    const items = Array.isArray(res?.data) ? res.data : []
    presets.value = items.map(mapPreset)
    presetState.value = items.length ? 'normal' : 'empty'
  } catch (err) {
    presets.value = []
    presetError.value = err.message || 'Gagal memuat preset dari server.'
    presetState.value = 'error'
  }
}

export const assetFrames = ref([])
export const assetStickers = ref([])
export const assetState = ref('loading')
export const assetError = ref('')

export function mapAsset(item) {
  const meta = item.meta || {}
  const type = String(item.type || '').toUpperCase()
  const id = item.id || item._id
  const geometry = type === 'FRAME'
    ? {
        asset_id: id,
        url: item.thumbnail_url || item.url || '',
        layout: item.layout || 'single',
        canvas: meta.canvas || {
          layout: item.layout === 'sheet' ? 'full_4r' : 'strip_2x6',
          orientation: 'portrait',
          width: item.layout === 'sheet' ? 1200 : 600,
          height: 1800,
          duplicate: true,
          mirror: false,
          frame_layer: 'background'
        },
        slots: Array.isArray(meta.slots) ? meta.slots : templateSlots(4)
      }
    : null

  return {
    id,
    name: item.name || '-',
    type,
    category: item.tags?.[0] || meta.category || '-',
    uses: Number(meta.uses_count ?? 0),
    file: item.url || '',
    thumbnail: item.thumbnail_url || item.url || '',
    layout: item.layout || 'single',
    active: item.is_active ?? true,
    icon: meta.icon || 'auto_awesome',
    geometry
  }
}

/**
 * Tambahkan aset hasil unggahan ke daftar lokal tanpa fetch ulang.
 *
 * Response POST /admin/assets sudah memuat aset yang dibuat, jadi daftar
 * bisa langsung di-update — hemat satu round-trip ke server.
 */
export function addAsset(item) {
  if (!item) return
  const mapped = mapAsset(item)
  const list = mapped.type === 'STICKER' ? assetStickers : assetFrames
  if (list.value.some(existing => existing.id === mapped.id)) return
  list.value = [mapped, ...list.value]
  assetState.value = 'normal'
}

export async function loadAssets() {
  assetState.value = 'loading'
  assetError.value = ''
  try {
    const res = await dashboardApi.getAdminAssets()
    const items = Array.isArray(res?.data) ? res.data : []
    assetFrames.value = items.filter(item => String(item.type).toUpperCase() === 'FRAME').map(mapAsset)
    assetStickers.value = items.filter(item => String(item.type).toUpperCase() === 'STICKER').map(mapAsset)
    assetState.value = assetFrames.value.length || assetStickers.value.length ? 'normal' : 'empty'
  } catch (err) {
    assetFrames.value = []
    assetStickers.value = []
    assetError.value = err.message || 'Gagal memuat aset dari server.'
    assetState.value = 'error'
  }
}

export const kioskStatus = ref(null)
export const boothState = ref('loading')
export const boothError = ref('')

export async function loadBoothStatus() {
  boothState.value = 'loading'
  boothError.value = ''
  try {
    const res = await dashboardApi.getBoothStatus()
    const d = res?.data
    if (!d) {
      throw new Error('Data booth kosong dari server.')
    }
    const hardware = d.hardware || {}
    const camera = hardware.camera || {}
    const printer = hardware.printer || {}
    kioskStatus.value = {
      boothId: d.booth_id || '-',
      boothName: d.booth_name || '-',
      location: d.location || '-',
      isOnline: Boolean(d.is_online),
      lastPingAt: d.last_ping_at || null,
      screenTimeout: d.screen_timeout_seconds ?? 0,
      camera: {
        status: camera.status || '-',
        name: camera.name || '-',
        fps: camera.fps ?? 0,
        resolution: camera.resolution || '-',
        temperature: camera.temperature_celsius ?? 0
      },
      printer: {
        status: printer.status || '-',
        name: printer.name || '-',
        paperRemaining: printer.paper_remaining ?? 0,
        totalCapacity: printer.total_capacity ?? 0,
        paperPercentage: printer.paper_percentage ?? 0,
        ribbonStatus: printer.ribbon_status || '-'
      }
    }
    boothState.value = 'normal'
  } catch (err) {
    kioskStatus.value = null
    boothError.value = err.message || 'Gagal memuat status booth dari server.'
    boothState.value = 'error'
  }
}

export function formatRupiah(num) {
  return 'Rp ' + Number(num).toLocaleString('id-ID')
}
