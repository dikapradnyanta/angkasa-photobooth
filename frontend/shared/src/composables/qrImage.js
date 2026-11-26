import QRCode from 'qrcode'

export async function qrDataUrl(text, size = 220) {
  if (!text) return ''
  return QRCode.toDataURL(text, { width: size, margin: 1 })
}
