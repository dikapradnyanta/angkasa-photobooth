<template>
  <section class="w-full max-w-[920px] mx-auto px-xl py-lg flex flex-col items-center text-center gap-xl">
    <div class="flex flex-col gap-2xs">
      <h1 class="text-3xl font-semibold text-on-surface">Pembayaran Digital QRIS</h1>
      <p class="text-sm text-on-surface-variant">
        Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking apa saja.
      </p>
    </div>

    <div class="w-full max-w-[520px] kiosk-card p-xl shadow-card flex flex-col items-center gap-lg">
      <div class="w-full flex items-center justify-between pb-md border-b border-rule text-xs">
        <div>
          <span class="text-on-surface-variant block">Paket:</span>
          <span class="font-semibold text-on-surface">{{ presetName }}</span>
        </div>
        <div class="text-right">
          <span class="text-on-surface-variant block">Total Tagihan:</span>
          <span class="text-title font-semibold text-on-surface tabular-nums">{{ formatRupiah(price) }}</span>
        </div>
      </div>

      <div class="p-md rounded-md bg-surface-container-lowest border border-rule">
        <img v-if="qrUrl" :src="qrUrl" alt="QRIS Angkasa" class="w-52 h-52" />
        <span v-else class="w-52 h-52 flex items-center justify-center text-xs text-on-surface-variant">Menyiapkan tagihan...</span>
      </div>

      <div class="inline-flex items-center gap-xs text-sm font-medium" :class="paid ? 'text-success' : 'text-on-surface-variant'">
        <span class="material-symbols-outlined text-[18px]">{{ paid ? 'verified' : 'timer' }}</span>
        <span>{{ paid ? 'Lunas' : `Menunggu pembayaran... (${countdown})` }}</span>
      </div>

      <div v-if="qrLinks.length || simulated" class="w-full flex flex-col gap-2xs text-left">
        <span class="text-xs" :class="simulated ? 'text-on-warning-container' : 'text-on-surface-variant'">
          {{ simulated ? 'Payload QRIS simulasi (lokal)' : 'Tautan QRIS' }}
        </span>
        <CopyField v-for="item in qrLinks" :key="item.name" :label="item.label" :value="item.url" class="mt-2" />
        <CopyField v-if="simulated" label="Payload QRIS simulasi" :value="simulatedPayload" class="mt-2" />
      </div>
    </div>
  </section>
</template>

<script setup>
import CopyField from '@shared/components/CopyField.vue'
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  presetName: { type: String, default: '-' },
  price: { type: Number, default: 0 },
  qrUrl: { type: String, default: '' },
  paid: { type: Boolean, default: false },
  countdown: { type: String, default: '--:--' },
  qrLinks: { type: Array, default: () => [] },
  simulated: { type: Boolean, default: false },
  simulatedPayload: { type: String, default: '' }
})
</script>
