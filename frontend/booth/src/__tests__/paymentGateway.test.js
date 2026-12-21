import { describe, it, expect } from 'vitest'
import { normalizeCharge, normalizeStatus } from '../services/paymentGateway.js'

describe('paymentGateway', () => {
  it('normalizeCharge: pakai qr_url dari backend', () => {
    const out = normalizeCharge({
      qr_url: 'https://pay.example/qr.png',
      qr_string: 'IGNORED',
      order_id: 'ORD-1',
      invoice_ref: 'INV-20261104-00042',
      amount_idr: 35000,
      expired_at: '2026-11-04T00:45:00+00:00',
      status: 'PENDING'
    })
    expect(out.qrUrl).toBe('https://pay.example/qr.png')
    expect(out.isSimulated).toBe(false)
    expect(out.orderId).toBe('ORD-1')
    expect(out.invoiceRef).toBe('INV-20261104-00042')
    expect(out.amountIdr).toBe(35000)
    expect(out.expiredAt).toBe('2026-11-04T00:45:00+00:00')
    expect(out.isPaid).toBe(false)
    expect(out.statusLabel).toBe('Menunggu')
  })

  it('normalizeCharge: pakai qr_url_v2 bila qr_url kosong', () => {
    const out = normalizeCharge({ qr_url_v2: 'https://pay.example/v2.png', amount_idr: 10000 })
    expect(out.qrUrl).toBe('https://pay.example/v2.png')
    expect(out.isSimulated).toBe(false)
  })

  it('normalizeCharge: tanpa url pakai qr_string dan ditandai simulasi', () => {
    const out = normalizeCharge({ qr_string: '000201...', order_id: 'SIM-1', amount_idr: 25000 })
    expect(out.qrUrl).toBe('')
    expect(out.qrPayload).toBe('000201...')
    expect(out.isSimulated).toBe(true)
  })

  it('normalizeCharge: tanpa url & qr_string fallback ke payload simulasi', () => {
    const out = normalizeCharge({ order_id: 'SIM-ABC12345', amount_idr: 25000 })
    expect(out.isSimulated).toBe(true)
    expect(out.qrPayload).toContain('SIM-ABC12345')
    expect(out.qrPayload.length).toBeGreaterThan(20)
  })

  it('normalizeStatus: PAID terdeteksi dari is_paid', () => {
    expect(normalizeStatus({ is_paid: true, status: 'PENDING' })).toEqual({ isPaid: true, statusLabel: 'Lunas' })
  })

  it('normalizeStatus: PAID terdeteksi dari status', () => {
    expect(normalizeStatus({ status: 'PAID' })).toEqual({ isPaid: true, statusLabel: 'Lunas' })
  })

  it('normalizeStatus: selain PAID dianggap menunggu', () => {
    expect(normalizeStatus({ status: 'PENDING' })).toEqual({ isPaid: false, statusLabel: 'Menunggu' })
    expect(normalizeStatus({})).toEqual({ isPaid: false, statusLabel: 'Menunggu' })
  })
})
