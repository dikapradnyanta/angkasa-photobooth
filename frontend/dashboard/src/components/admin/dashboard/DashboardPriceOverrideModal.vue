<template>
  <div v-if="show" class="adm-modal">
    <div role="dialog" aria-modal="true" aria-label="Override Harga Sesi" class="w-full max-w-md bg-surface-container-lowest rounded-md border border-rule shadow-soft-xl p-lg">
      <div class="flex items-center justify-between pb-md mb-md border-b border-rule">
        <div class="flex items-center gap-sm">
          <span class="w-9 h-9 rounded-sm bg-warning-container text-on-warning-container flex items-center justify-center">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">price_change</span>
          </span>
          <span class="flex flex-col">
            <span class="adm-title">Override Harga Sesi</span>
            <span class="adm-meta tabular-nums">Sesi #{{ session?.id }}</span>
          </span>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-paper-2"
          aria-label="Tutup"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
      </div>

      <div class="flex flex-col gap-md">
        <div class="p-md rounded-sm bg-surface-container-low border border-rule flex items-center justify-between gap-sm">
          <div class="min-w-0">
            <p class="text-sm text-on-surface font-medium truncate">{{ session?.preset }}</p>
            <p class="adm-meta">{{ session?.customer }}</p>
          </div>
          <div class="text-right shrink-0">
            <span class="adm-meta block">Harga Saat Ini</span>
            <span class="text-sm text-on-surface tabular-nums font-medium">{{ formatRupiah(session?.amount || 0) }}</span>
          </div>
        </div>

        <div class="flex flex-col gap-xs">
          <label for="override-price" class="adm-meta">Harga Baru (Rp)</label>
          <input
            id="override-price"
            :value="price"
            type="number"
            min="0"
            step="5000"
            class="adm-input tabular-nums"
            @input="$emit('update:price', Number($event.target.value))"
          />
        </div>

        <div class="flex gap-xs">
          <button
            type="button"
            @click="$emit('discount', 0.5)"
            class="flex-1 min-h-10 px-md py-xs rounded-full bg-surface-container-low text-on-surface text-sm hover:bg-paper-2 transition-colors"
          >
            Diskon 50%
          </button>
          <button
            type="button"
            @click="$emit('discount', 0)"
            class="flex-1 min-h-10 px-md py-xs rounded-full bg-surface-container-low text-on-surface text-sm hover:bg-paper-2 transition-colors"
          >
            Gratis (VIP)
          </button>
        </div>
      </div>

      <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
        <button
          type="button"
          @click="$emit('close')"
          class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full text-sm text-on-surface-variant hover:bg-paper-2"
        >
          Batal
        </button>
        <button
          type="button"
          @click="$emit('confirm')"
          :disabled="isSaving"
          class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary-container disabled:opacity-50"
        >
          <span class="text-sm">{{ isSaving ? 'Menyimpan...' : 'Terapkan Perubahan' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  show: { type: Boolean, default: false },
  session: { type: Object, default: null },
  price: { type: Number, default: 0 },
  isSaving: { type: Boolean, default: false },
})

defineEmits(['close', 'confirm', 'discount', 'update:price'])
</script>
