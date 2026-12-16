<template>
  <div class="border-t border-rule pt-md flex flex-col gap-sm">
    <div class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface border border-rule self-start" role="tablist" aria-label="Pilih jenis QR">
      <button
        type="button"
        role="tab"
        :aria-selected="qrMode === 'bayar'"
        @click="$emit('update:qrMode', 'bayar')"
        class="min-h-9 px-md py-2xs rounded-full text-xs font-medium transition-colors"
        :class="qrMode === 'bayar' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface'"
      >
        QR Bayar
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="qrMode === 'sesi'"
        @click="$emit('update:qrMode', 'sesi')"
        class="min-h-9 px-md py-2xs rounded-full text-xs font-medium transition-colors"
        :class="qrMode === 'sesi' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:text-on-surface'"
      >
        QR Sesi
      </button>
    </div>

    <div class="rounded-md bg-surface border border-rule p-md flex items-center gap-md">
      <div class="w-20 h-20 rounded-sm bg-surface-container-lowest border border-rule p-xs flex items-center justify-center shrink-0">
        <img
          v-if="qrImageSrc"
          :src="qrImageSrc"
          :alt="qrMode === 'bayar' ? 'QR pembayaran QRIS' : 'QR sesi tamu'"
          class="w-full h-full object-contain"
        />
        <span v-else class="material-symbols-outlined text-[40px] text-on-surface" aria-hidden="true">qr_code_2</span>
      </div>
      <div class="min-w-0 flex-1 flex flex-col gap-xs">
        <div>
          <span class="block text-sm font-semibold text-on-surface">
            {{ qrMode === 'bayar' ? 'QR Pembayaran QRIS' : 'QR Sesi Tamu' }}
          </span>
          <span class="block adm-meta">
            {{ qrMode === 'bayar' ? 'Invoice pembayaran untuk sesi ini' : 'Pindai untuk buka editor & unduh foto' }}
          </span>
        </div>
        <div class="flex items-center gap-xs">
          <span class="min-w-0 flex-1 truncate text-xs text-secondary font-medium tabular-nums">{{ qrValue }}</span>
          <button
            type="button"
            @click="$emit('copy')"
            :disabled="!qrValue"
            class="inline-flex items-center gap-2xs h-8 px-sm rounded-full bg-surface-container-lowest border border-rule hover:bg-paper-2 text-xs font-medium text-on-surface shrink-0 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">content_copy</span>
            <span>{{ copiedLabel }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  qrMode: { type: String, default: 'bayar' },
  qrValue: { type: String, default: '' },
  qrImageSrc: { type: String, default: '' },
  copiedLabel: { type: String, default: 'Salin' },
})

defineEmits(['copy', 'update:qrMode'])
</script>
