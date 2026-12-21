<template>
  <div class="min-h-dvh flex flex-col justify-between">
    <header class="w-full px-md py-md bg-surface-container-lowest border-b border-rule flex items-center justify-between gap-sm">
      <div class="flex items-center gap-xs">
        <button
          type="button"
          aria-label="Kembali ke editor dekorasi"
          class="w-9 h-9 rounded-full bg-surface border border-rule flex items-center justify-center text-on-surface hover:bg-paper-2"
          @click="emit('back')"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        </button>
        <div class="flex flex-col">
          <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Bayar QRIS</span>
          <span class="font-xs text-xs text-secondary leading-tight">Angkasa Booth</span>
        </div>
      </div>
      <span
        class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full font-xs text-xs font-medium whitespace-nowrap"
        :class="isPaid
          ? 'bg-success-container text-on-success-container'
          : 'bg-warning-container text-on-warning-container'"
      >
        <span class="w-2 h-2 rounded-full" :class="isPaid ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
        {{ isPaid ? 'Lunas' : 'Menunggu Bayar' }}
      </span>
    </header>

    <main class="flex-1 px-md py-md flex flex-col gap-md overflow-y-auto">
      <section class="bg-surface-container-lowest border border-rule rounded-md p-sm shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex items-center justify-between gap-sm">
        <div class="flex items-center gap-sm min-w-0">
          <img v-if="photos[0]" :src="photos[0]" alt="Pratinjau Photostrip" class="w-12 h-12 rounded-sm object-cover border border-rule shrink-0" />
          <div class="min-w-0">
            <h1 class="font-sm text-sm text-on-surface font-semibold truncate">{{ frameLabel }}</h1>
            <p class="font-xs text-xs text-on-surface-variant truncate">{{ sessionId }} · Cetak + Digital</p>
          </div>
        </div>
        <span class="font-sm text-sm text-on-surface font-semibold tabular-nums shrink-0">
          {{ amountLabel }}
        </span>
      </section>

      <section class="bg-surface-container-lowest border border-rule rounded-md p-md shadow-[0_8px_30px_rgba(21,16,47,0.08)] flex flex-col items-center text-center gap-md">
        <div class="w-full flex items-center justify-between">
          <span class="px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed font-xs text-xs font-semibold">QRIS</span>
          <span class="font-xs text-xs text-on-surface-variant tabular-nums">Berlaku 15:00</span>
        </div>
        <div class="p-md rounded-md bg-surface border border-rule flex items-center justify-center">
          <img v-if="qrUrl" :src="qrUrl" alt="QR Code Pembayaran QRIS" width="224" height="224" class="w-44 h-44" />
          <span
            v-else-if="!error"
            role="status"
            aria-label="Menyiapkan tagihan QRIS"
            class="block w-44 h-44 rounded-lg bg-surface-container animate-pulse"
          ></span>
          <span v-else class="text-xs text-on-surface-variant block w-44 h-44 flex items-center justify-center">QR tidak tersedia</span>
        </div>
        <div v-if="qrUrls.length || isSimulatedQris" class="w-full text-left">
          <span class="block text-[11px] font-bold" :class="isSimulatedQris ? 'text-on-warning-container' : 'text-on-surface-variant'">
            {{ isSimulatedQris ? 'Payload QRIS simulasi (lokal)' : 'URL QR Midtrans' }}
          </span>
          <CopyField
            v-for="item in qrUrls"
            :key="item.name"
            :label="item.label"
            :value="item.url"
            class="mt-2"
          />
          <CopyField v-if="isSimulatedQris" label="Payload QRIS simulasi" :value="qrPayload" class="mt-2" />
        </div>
        <p v-if="error" class="text-[11px] font-semibold text-on-error-container">{{ error }}</p>
      </section>

      <button
        v-if="isPaid"
        type="button"
        class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg rounded-full bg-primary-container text-on-primary-container shadow-[0_4px_16px_rgba(42,37,69,0.08)] hover:bg-primary"
        @click="emit('paid')"
      >
        <span>Selesai</span>
      </button>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { formatRupiah } from '@/composables/usePhotobooth'
import CopyField from '@shared/components/CopyField.vue'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  sessionId: { type: String, default: '' },
  frameLabel: { type: String, default: '' },
  amount: { type: Number, default: 0 },
  formattedAmount: { type: String, default: '' },
  qrUrl: { type: String, default: '' },
  qrPayload: { type: String, default: '' },
  qrUrls: { type: Array, default: () => [] },
  isSimulatedQris: { type: Boolean, default: false },
  isPaid: { type: Boolean, default: false },
  error: { type: String, default: '' }
})

const emit = defineEmits(['back', 'paid'])

const amountLabel = computed(() => props.formattedAmount || formatRupiah(props.amount || 0))
</script>
