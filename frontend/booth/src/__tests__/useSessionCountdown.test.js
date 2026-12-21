import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { useSessionCountdown } from '../composables/useSessionCountdown.js'

describe('hitung mundur sesi kiosk', () => {
  beforeEach(() => {
    vi.useFakeTimers()
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('menampilkan sisa waktu dari screen timeout', () => {
    const { remaining, start } = useSessionCountdown()
    start(180)
    expect(remaining.value).toBe(180)
  })

  it('berkurang satu detik tiap detik', () => {
    const { remaining, start } = useSessionCountdown()
    start(180)
    vi.advanceTimersByTime(1000)
    expect(remaining.value).toBe(179)
    vi.advanceTimersByTime(3000)
    expect(remaining.value).toBe(176)
  })

  it('berhenti di nol dan tidak pernah negatif', () => {
    const { remaining, start } = useSessionCountdown()
    start(2)
    vi.advanceTimersByTime(5000)
    expect(remaining.value).toBe(0)
  })

  it('tidak menampilkan apa pun saat pengaturan tidak tersedia', () => {
    const { remaining, isRunning, start } = useSessionCountdown()
    start(0)
    expect(remaining.value).toBe(0)
    expect(isRunning.value).toBe(false)
  })

  it('reset mengembalikan layar ke keadaan awal', () => {
    const { remaining, start, reset } = useSessionCountdown()
    start(180)
    vi.advanceTimersByTime(5000)
    reset()
    expect(remaining.value).toBe(0)
  })
})
