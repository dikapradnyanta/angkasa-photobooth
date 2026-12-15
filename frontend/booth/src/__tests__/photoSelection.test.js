import { describe, it, expect } from 'vitest'
import { autoPickedIds } from '@/utils/photoSelection'

function pool(first, retake) {
  return [
    ...first.map((src, i) => ({ id: `first-${i}`, src, label: `Pose ${i + 1}` })),
    ...retake.map((src, i) => ({ id: `retake-${i}`, src, label: `Pose ulang ${i + 1}` }))
  ]
}

describe('pilihan foto otomatis', () => {
  it('sesi pertama: semua foto terpilih', () => {
    const ids = autoPickedIds(pool(['a', 'b', 'c', 'd'], []), 4)
    expect(ids).toEqual(['first-0', 'first-1', 'first-2', 'first-3'])
  })

  it('setelah foto ulang: foto terbaru yang terpilih, bukan sesi lama', () => {
    const ids = autoPickedIds(pool(['a', 'b', 'c', 'd'], ['e', 'f', 'g', 'h']), 4)
    expect(ids).toEqual(['retake-0', 'retake-1', 'retake-2', 'retake-3'])
  })

  it('kurang dari jumlah foto: pilih yang tersedia', () => {
    expect(autoPickedIds(pool(['a', 'b'], []), 4)).toEqual(['first-0', 'first-1'])
    expect(autoPickedIds([], 4)).toEqual([])
  })
})
