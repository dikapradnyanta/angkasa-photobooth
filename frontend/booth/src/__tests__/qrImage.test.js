import { describe, it, expect } from 'vitest'
import { simulatedQrisPayload } from '../../../shared/src/composables/qrImage.js'

function parseTlv(payload) {
  const tags = {}
  for (let index = 0; index < payload.length;) {
    const tag = payload.slice(index, index + 2)
    const length = Number(payload.slice(index + 2, index + 4))
    tags[tag] = payload.slice(index + 4, index + 4 + length)
    index += 4 + length
  }
  return tags
}

describe('simulatedQrisPayload', () => {
  it('membuat payload EMV QRIS lengkap dengan CRC yang benar', () => {
    const payload = simulatedQrisPayload('SIM-ABC12345', 25000)
    const expected = '00020101021251370014ID.CO.QRIS.WWW0115IDSIMABC1234500520458125303360540825000.005802ID5913ANGKASA BOOTH6009INDONESIA62160712SIM-ABC1234563049E8A'

    expect(payload).toBe(expected) // nilai baku mengunci CRC dan seluruh TLV
    expect(payload).toBe(simulatedQrisPayload('SIM-ABC12345', 25000))

    const tags = parseTlv(payload)
    expect(tags['00']).toBe('01')
    expect(tags['01']).toBe('12')
    expect(tags['52']).toBe('5812')
    expect(tags['53']).toBe('360')
    expect(tags['54']).toBe('25000.00')
    expect(tags['58']).toBe('ID')
    expect(tags['59']).toBe('ANGKASA BOOTH')
    expect(tags['51']).toContain('IDSIMABC1234500')
    expect(parseTlv(tags['62'])['07']).toBe('SIM-ABC12345')
    expect(tags['63']).toBe('9E8A')
    expect(simulatedQrisPayload('SIM-LAIN', 25000)).not.toBe(payload)
    expect(simulatedQrisPayload('', 25000)).toBe('')
  })
})
