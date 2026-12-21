import { beforeAll, describe, expect, it, vi } from 'vitest'
import { ref, nextTick } from 'vue'

// useMobileEditorPayment mengimpor usePhotobooth → boothApi; stub sebelum import.
let useMobileEditorPayment

beforeAll(async () => {
  vi.stubGlobal('localStorage', {
    getItem: () => null,
    setItem: vi.fn(),
    removeItem: vi.fn()
  })
  ;({ useMobileEditorPayment } = await import('../composables/useMobileEditorPayment'))
})

describe('useMobileEditorPayment', () => {
  it('otomatis pindah ke layar sukses saat status pembayaran PAID', async () => {
    const clientApi = {
      paymentStatus: vi.fn().mockResolvedValue({
        data: {
          has_invoice: true,
          status: 'PAID',
          is_paid: true,
          session_status: 'DONE'
        }
      }),
      charge: vi.fn()
    }
    const screen = ref('welcome')
    const payment = useMobileEditorPayment({
      clientApi,
      shareToken: ref('tok-share-123'),
      screen
    })

    screen.value = 'payment'
    await vi.waitFor(() => expect(screen.value).toBe('success'))

    expect(payment.isPaid.value).toBe(true)
    expect(payment.sessionStatus.value).toBe('DONE')
    await nextTick()
  })
})
