/**
 * usePresets — daftar preset & formulir tambah/ubah preset.
 *
 * @module usePresets
 */
import { ref, computed, watch, onMounted } from 'vue'
import { dashboardApi } from '@/api/dashboardApi'
import { showToast } from '@/composables/usePhotobooth'
import { assetFrames, loadAssets } from '@/composables/usePhotobooth'

function framePhotoCount(frame) {
  const slots = frame.geometry?.slots
  return Array.isArray(slots) && slots.length ? slots.length / 2 : 4
}

export function usePresets() {
  const presets = ref([])
  const openMenuId = ref(null)
  const showModal = ref(false)
  const isSaving = ref(false)
  const editingPresetId = ref(null)
  let editingLayout = {}
  const presetForm = ref({
    name: '',
    description: '',
    price_idr: 35000,
    duration_sec: 90,
    category: 'Photostrip',
    photo_count: 4,
    prints: 2,
    is_active: true,
    frameIds: []
  })

  const activeAssetFrames = computed(() => assetFrames.value.filter(
    frame => frame.active && framePhotoCount(frame) === Number(presetForm.value.photo_count)
  ))

  // Frame yang tidak cocok jumlah foto ikut dibuang dari pilihan.
  watch(() => presetForm.value.photo_count, () => {
    presetForm.value.frameIds = presetForm.value.frameIds.filter(
      id => activeAssetFrames.value.some(frame => frame.id === id)
    )
  })

  const previewFrame = computed(() => activeAssetFrames.value.find(frame => presetForm.value.frameIds?.includes(frame.id)) || null)

  async function loadPresets() {
    try {
      const res = await dashboardApi.getAdminPresets()
      presets.value = (res.data || []).map(item => ({
        id: item.id || item._id,
        name: item.name || '-',
        description: item.description || '',
        active: Boolean(item.is_active),
        price: Number(item.price_idr || 0),
        poses: Number(item.photo_count || 0),
        prints: Number(item.layout?.free_prints_included || 0)
      }))
    } catch (err) {
      showToast(err.message || 'Gagal memuat preset.', 'error')
    }
  }

  function resetForm() {
    editingPresetId.value = null
    editingLayout = {}
    presetForm.value = {
      name: '',
      description: '',
      price_idr: 35000,
      duration_sec: 90,
      category: 'Photostrip',
      photo_count: 4,
      prints: 2,
      is_active: true,
      frameIds: []
    }
  }

  function openCreate() {
    resetForm()
    showModal.value = true
  }

  async function openEdit(item) {
    isSaving.value = true
    try {
      const res = await dashboardApi.getAdminPreset(item.id)
      const raw = res.data
      editingPresetId.value = item.id
      editingLayout = raw.layout || {}
      presetForm.value = {
        name: raw.name || '',
        description: raw.description || '',
        price_idr: raw.price_idr ?? 0,
        duration_sec: raw.duration_sec ?? 90,
        category: editingLayout.category || item.category || 'Photostrip',
        photo_count: raw.photo_count ?? 4,
        prints: editingLayout.free_prints_included ?? item.prints ?? 2,
        is_active: raw.is_active ?? item.active,
        frameIds: (editingLayout.active_frame_ids || []).map(String)
      }
      presetForm.value.frameIds = presetForm.value.frameIds.filter(
        id => activeAssetFrames.value.some(frame => frame.id === id)
      )
      showModal.value = true
    } catch (err) {
      showToast(err.message || 'Gagal memuat preset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  function closeModal() {
    showModal.value = false
    resetForm()
  }

  function buildPayload() {
    const form = presetForm.value
    return {
      name: form.name.trim(),
      description: form.description.trim() || null,
      price_idr: Number(form.price_idr),
      duration_sec: Number(form.duration_sec),
      photo_count: Number(form.photo_count),
      is_active: Boolean(form.is_active),
      layout: {
        ...editingLayout,
        category: form.category.trim() || 'Photostrip',
        free_prints_included: Number(form.prints),
        active_frame_ids: (form.frameIds || []).map(String)
      }
    }
  }

  async function submitPreset() {
    isSaving.value = true
    try {
      if (editingPresetId.value) {
        await dashboardApi.updatePreset(editingPresetId.value, buildPayload())
        showToast('Preset berhasil diperbarui.')
      } else {
        await dashboardApi.createPreset(buildPayload())
        showToast('Preset berhasil ditambahkan.')
      }
      closeModal()
      await loadPresets()
    } catch (err) {
      showToast(err.message || 'Gagal menyimpan preset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  async function togglePreset(item) {
    isSaving.value = true
    try {
      await dashboardApi.updatePreset(item.id, { is_active: !item.active })
      showToast(item.active ? 'Preset dinonaktifkan.' : 'Preset diaktifkan.')
      await loadPresets()
    } catch (err) {
      showToast(err.message || 'Gagal mengubah status preset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  async function duplicatePreset(item) {
    isSaving.value = true
    try {
      await dashboardApi.duplicatePreset(item.id)
      showToast('Preset berhasil diduplikat.')
      await loadPresets()
    } catch (err) {
      showToast(err.message || 'Gagal menduplikat preset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  async function confirmDelete(item) {
    if (!window.confirm(`Hapus preset "${item.name}"?`)) return

    isSaving.value = true
    try {
      await dashboardApi.deletePreset(item.id)
      showToast('Preset berhasil dihapus.')
      await loadPresets()
    } catch (err) {
      showToast(err.message || 'Gagal menghapus preset.', 'error')
    } finally {
      isSaving.value = false
    }
  }

  onMounted(async () => {
    if (!assetFrames.value.length) {
      await loadAssets()
    }
    await loadPresets()
  })

  return {
    presets,
    openMenuId,
    showModal,
    isSaving,
    editingPresetId,
    presetForm,
    activeAssetFrames,
    previewFrame,
    openCreate,
    openEdit,
    closeModal,
    submitPreset,
    togglePreset,
    duplicatePreset,
    confirmDelete,
  }
}
