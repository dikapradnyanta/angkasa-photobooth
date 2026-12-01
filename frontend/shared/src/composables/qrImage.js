import QRCode from 'qrcode'

export async function qrDataUrl(text, size = 220) {
  if (!text) return ''
  return QRCode.toDataURL(text, { width: size, margin: 1 })
}

function tlv(tag, value) {
  const text = String(value)
  return `${tag}${String(text.length).padStart(2, '0')}${text}`
}

function crc16Ccitt(value) {
  let crc = 0xffff
  for (let index = 0; index < value.length; index += 1) {
    crc ^= value.charCodeAt(index) << 8
    for (let bit = 0; bit < 8; bit += 1) {
      crc = crc & 0x8000 ? ((crc << 1) ^ 0x1021) & 0xffff : (crc << 1) & 0xffff
    }
  }
  return crc.toString(16).toUpperCase().padStart(4, '0')
}

// Payload QRIS simulasi mengikuti struktur EMV: akun merchant (51) + jumlah (54) + CRC (63).
// Bukan bukti pembayaran; dipakai untuk mengisi simulator pembayaran lokal.
export function simulatedQrisPayload(reference, amountIdr = 0) {
  const id = String(reference || '').toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 25)
  if (!id) return ''

  const nmid = `ID${id.replace(/-/g, '').padEnd(13, '0').slice(0, 13)}`
  const amount = Math.max(0, Number(amountIdr) || 0).toFixed(2)
  const merchantAccount = tlv('00', 'ID.CO.QRIS.WWW') + tlv('01', nmid)

  const body = [
    tlv('00', '01'),
    tlv('01', '12'),
    tlv('51', merchantAccount),
    tlv('52', '5812'),
    tlv('53', '360'),
    tlv('54', amount),
    tlv('58', 'ID'),
    tlv('59', 'ANGKASA BOOTH'),
    tlv('60', 'INDONESIA'),
    tlv('62', tlv('07', id))
  ].join('')

  return body + tlv('63', crc16Ccitt(body + '6304'))
}
