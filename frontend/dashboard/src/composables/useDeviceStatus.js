/**
 * useDeviceStatus — status perangkat (kamera & printer) dari kioskStatus.
 *
 * Dashboard dan Pengaturan menampilkan status yang sama, jadi dihitung satu kali.
 *
 * @module useDeviceStatus
 */
import { computed } from 'vue'
import { kioskStatus } from '@/composables/usePhotobooth'

export function useDeviceStatus() {
  const isCameraOnline = computed(() => {
    const s = kioskStatus.value?.camera?.status?.toLowerCase() || ''
    return s.includes('optimal') || s.includes('standby') || s.includes('ready') || s.includes('online') || s.includes('siap')
  })

  const isPrinterOnline = computed(() => {
    const s = kioskStatus.value?.printer?.status?.toLowerCase() || ''
    return !s.includes('offline') && !s.includes('error') && !s.includes('mati')
      && (s.includes('ready') || s.includes('siap') || s.includes('online'))
  })

  return { isCameraOnline, isPrinterOnline }
}
