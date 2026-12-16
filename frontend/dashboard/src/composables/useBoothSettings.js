/**
 * useBoothSettings — konfigurasi booth (nama, lokasi, batas idle).
 *
 * @module useBoothSettings
 */
import { ref, computed } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { kioskStatus, showToast } from '@/composables/usePhotobooth'

export function useBoothSettings() {
  const isEditingBooth = ref(false)
  const editForm = ref({
    boothId: '',
    boothName: '',
    location: '',
    idleMinutes: 2
  })

  function idleMinutes(seconds) {
    return Math.round((Number(seconds) || 0) / 60)
  }

  function idleLabel(minutes) {
    return `${minutes} Menit`
  }

  const idleOptions = computed(() => {
    const base = [1, 2, 3, 5, 10]
    const current = idleMinutes(kioskStatus.value?.screenTimeout ?? 0)
    return base.includes(current) ? base : [...base, current].sort((a, b) => a - b)
  })

  function startEditBooth() {
    if (!kioskStatus.value) return
    editForm.value = {
      boothId: kioskStatus.value.boothId,
      boothName: kioskStatus.value.boothName,
      location: kioskStatus.value.location,
      idleMinutes: idleMinutes(kioskStatus.value.screenTimeout)
    }
    isEditingBooth.value = true
  }

  async function saveEditBooth() {
    if (!editForm.value.boothName.trim()) {
      showToast('Nama booth tidak boleh kosong.', 'error')
      return
    }
    if (!editForm.value.location.trim()) {
      showToast('Lokasi booth tidak boleh kosong.', 'error')
      return
    }
    if (Number(editForm.value.idleMinutes) < 1) {
      showToast('Batas waktu idle minimal 1 menit.', 'error')
      return
    }

    try {
      const { data } = await dashboardApi.updateBooth({
        name: editForm.value.boothName.trim(),
        location: editForm.value.location.trim(),
        screen_timeout_seconds: Number(editForm.value.idleMinutes) * 60
      })
      if (!data) {
        throw new Error('Data booth kosong dari server.')
      }

      kioskStatus.value.boothName = data.booth_name ?? kioskStatus.value.boothName
      kioskStatus.value.location = data.location ?? kioskStatus.value.location
      kioskStatus.value.screenTimeout = data.screen_timeout_seconds ?? kioskStatus.value.screenTimeout

      isEditingBooth.value = false
      showToast('Konfigurasi booth berhasil diperbarui!')
    } catch (err) {
      showToast(err?.message || 'Gagal memperbarui konfigurasi booth.', 'error')
    }
  }

  return {
    isEditingBooth,
    editForm,
    idleMinutes,
    idleLabel,
    idleOptions,
    startEditBooth,
    saveEditBooth,
  }
}
