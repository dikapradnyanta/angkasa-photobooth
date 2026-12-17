import { describe, it, expect } from 'vitest'
import {
  formatRemaining,
  shareBadgeText,
  shareStatusBadge,
  extractShareToken
} from '../composables/useShareMeta'

describe('formatRemaining', () => {
  const now = Date.UTC(2026, 11, 17, 10, 0, 0)

  it('hitung jam & menit sisa waktu', () => {
    const expires = new Date(now + (23 * 60 + 45) * 60000).toISOString()
    expect(formatRemaining(expires, now)).toBe('23 Jam 45 Menit')
  })

  it('hanya menit kalau sisa waktu di bawah satu jam', () => {
    const expires = new Date(now + 12 * 60000).toISOString()
    expect(formatRemaining(expires, now)).toBe('12 Menit')
  })

  it('nol menit kalau sudah lewat', () => {
    const expires = new Date(now - 60000).toISOString()
    expect(formatRemaining(expires, now)).toBe('0 Menit')
  })

  it('string kosong kalau waktu tidak valid', () => {
    expect(formatRemaining('bukan tanggal', now)).toBe('')
    expect(formatRemaining('', now)).toBe('')
  })
})

describe('shareBadgeText', () => {
  it('t者优先 tampilkan status kedaluwarsa dan error', () => {
    expect(shareBadgeText({ isExpired: true, loadError: 'boom', timeRemaining: '1 Jam' })).toBe('Tautan Kedaluwarsa')
    expect(shareBadgeText({ loadError: 'boom' })).toBe('Gagal Dimuat')
  })

  it('tampilkan status sedang berlangsung', () => {
    expect(shareBadgeText({ isInProgress: true })).toBe('Sedang Berlangsung')
  })

  it('tampilkan sisa waktu, atau "Aktif" kalau tidak ada', () => {
    expect(shareBadgeText({ timeRemaining: '23 Jam 45 Menit' })).toBe('Aktif, 23 Jam 45 Menit')
    expect(shareBadgeText({})).toBe('Aktif')
  })
})

describe('shareStatusBadge', () => {
  it('siap unduh kalau ada foto', () => {
    expect(shareStatusBadge({ photoCount: 4 })).toBe('Siap Unduh')
  })

  it('belum ada foto kalau foto kosong', () => {
    expect(shareStatusBadge({ photoCount: 0 })).toBe('Belum Ada Foto')
  })

  it('error dan proses lebih dulu', () => {
    expect(shareStatusBadge({ loadError: 'boom', photoCount: 4 })).toBe('Gagal Dimuat')
    expect(shareStatusBadge({ isInProgress: true, photoCount: 4 })).toBe('Sedang Berlangsung')
  })
})

describe('extractShareToken', () => {
  it('terima kode sesi mentah', () => {
    expect(extractShareToken('abc123XYZ_-')).toBe('abc123XYZ_-')
  })

  it('ambil token dari tautan /share/', () => {
    expect(extractShareToken('https://staging-deco.angkasa.digital/share/abc123')).toBe('abc123')
    expect(extractShareToken('/share/abc123')).toBe('abc123')
  })

  it('ambil token dari query share_token', () => {
    expect(extractShareToken('https://staging-deco.angkasa.digital/masuk?share_token=abc123')).toBe('abc123')
  })

  it('kosong untuk input ngawur atau kosong', () => {
    expect(extractShareToken('')).toBe('')
    expect(extractShareToken('   ')).toBe('')
    expect(extractShareToken('https://contoh.test/halaman')).toBe('')
  })
})
