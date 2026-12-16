// Satu pintu ke backend pembayaran: UI hanya bicara ke bentuk seragam di bawah,
// jadi ganti provider (Midtrans/QRIS statis) cukup lewat env VITE_PAYMENT_*.
import { clientApi } from '@/api/clientApi'
import { simulatedQrisPayload } from '@shared/composables/qrImage'

const PROVIDER = import.meta.env.VITE_PAYMENT_PROVIDER || 'midtrans'
const METHOD = import.meta.env.VITE_PAYMENT_METHOD || 'QRIS'

export function normalizeCharge(data = {}) {
  const qrUrl = data.qr_url || data.qr_url_v2 || ''
  const isPaid = data.is_paid === true || data.status === 'PAID'
  const amountIdr = Number(data.amount_idr ?? 0)
  return {
    provider: data.provider || PROVIDER,
    method: data.method || METHOD,
    qrUrl,
    qrPayload: data.qr_string || simulatedQrisPayload(data.order_id || data.invoice_ref, amountIdr),
    isSimulated: !data.qr_url && !data.qr_url_v2,
    orderId: data.order_id || '',
    invoiceRef: data.invoice_ref || '',
    amountIdr,
    expiredAt: data.expired_at || '',
    isPaid,
    statusLabel: isPaid ? 'Lunas' : 'Menunggu'
  }
}

export function normalizeStatus(data = {}) {
  const isPaid = data.is_paid === true || data.status === 'PAID'
  return { isPaid, statusLabel: isPaid ? 'Lunas' : 'Menunggu' }
}

// Idempotency key & error handling tetap milik clientApi — jangan bikin request sendiri.
export async function createCharge(token) {
  const response = await clientApi.charge(token, METHOD)
  return normalizeCharge(response?.data || {})
}

export async function fetchStatus(token) {
  const response = await clientApi.paymentStatus(token)
  return normalizeStatus(response?.data || {})
}
