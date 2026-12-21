/**
 * useMobileEditorFilters — filter foto (CSS filter).
 *
 * Nilai filter harus tetap kompatibel dengan yang disimpan di decoration_data
 * supaya sesi yang sama dibuka sama persis di booth dan decoration.
 */
import { ref } from 'vue'
import { KIOSK_FILTERS } from '../kioskTextPresets'

export function useMobileEditorFilters() {
  const filters = KIOSK_FILTERS
  const selectedFilter = ref('none')

  return {
    filters,
    selectedFilter
  }
}
