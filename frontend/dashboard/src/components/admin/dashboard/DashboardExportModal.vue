<template>
  <div v-if="show" class="adm-modal">
    <div role="dialog" aria-modal="true" aria-label="Unduh Laporan Operasional" class="w-full max-w-md bg-surface-container-lowest rounded-md border border-rule shadow-soft-xl p-lg">
      <div class="flex items-center justify-between pb-md mb-md border-b border-rule">
        <div class="flex items-center gap-sm">
          <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
          </span>
          <span class="flex flex-col">
            <span class="adm-title">Unduh Laporan Operasional</span>
            <span class="adm-meta">Ekspor riwayat transaksi &amp; cetak bilik</span>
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
        <p class="text-sm text-on-surface-variant">Format: CSV (.csv)</p>

        <div class="flex flex-col gap-xs">
          <label for="export-range" class="adm-meta">Rentang Waktu</label>
          <select
            id="export-range"
            :value="range"
            @change="$emit('update:range', $event.target.value)"
            class="adm-input"
          >
            <option value="today">Hari Ini</option>
            <option value="7days">7 Hari Terakhir</option>
            <option value="30days">Bulan Ini</option>
            <option value="all">100 Sesi Terakhir</option>
          </select>
        </div>

        <div v-if="isExporting" class="flex flex-col gap-xs">
          <div class="flex items-center justify-between adm-meta">
            <span>Menyusun file laporan...</span>
            <span class="tabular-nums">{{ progress }}%</span>
          </div>
          <div class="w-full h-2 rounded-full bg-paper-2 overflow-hidden">
            <div class="h-full bg-secondary rounded-full transition-colors duration-300" :style="{ width: progress + '%' }"></div>
          </div>
        </div>
      </div>

      <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
        <button
          type="button"
          @click="$emit('close')"
          :disabled="isExporting"
          class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full text-sm text-on-surface-variant hover:bg-paper-2 disabled:opacity-50"
        >
          Batal
        </button>
        <button
          type="button"
          @click="$emit('export')"
          :disabled="isExporting"
          class="adm-btn bg-primary-container text-on-primary-container disabled:opacity-50"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ isExporting ? 'progress_activity' : 'file_download' }}</span>
          <span class="text-sm">{{ isExporting ? 'Memproses...' : 'Unduh Sekarang' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  show: { type: Boolean, default: false },
  isExporting: { type: Boolean, default: false },
  progress: { type: Number, default: 0 },
  range: { type: String, default: 'today' },
})

defineEmits(['close', 'export', 'update:range'])
</script>
