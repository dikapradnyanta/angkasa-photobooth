<template>
  <div class="min-h-dvh flex flex-col justify-between">
    <header class="w-full px-md py-md bg-surface-container-lowest border-b border-rule flex items-center justify-between gap-sm">
      <div class="flex flex-col">
        <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Status Pembayaran</span>
        <span class="font-xs text-xs text-secondary leading-tight">Angkasa Booth</span>
      </div>
      <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-success-container text-on-success-container font-xs text-xs font-medium whitespace-nowrap">
        <span class="w-2 h-2 rounded-full bg-success" aria-hidden="true"></span>
        Lunas
      </span>
    </header>

    <main class="flex-1 px-md py-md flex flex-col gap-md">
      <section class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_8px_30px_rgba(21,16,47,0.08)] flex flex-col items-center text-center gap-sm">
        <div class="w-14 h-14 rounded-full bg-success-container text-on-success-container flex items-center justify-center">
          <span class="material-symbols-outlined text-[32px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">check_circle</span>
        </div>
        <div class="flex flex-col gap-2xs items-center">
          <h1 class="font-xl text-xl text-on-surface font-semibold text-balance">Pembayaran Berhasil</h1>
          <p class="font-xs text-xs text-on-surface-variant text-pretty max-w-[30ch]">
            Pembayaran QRIS kamu sudah terkonfirmasi. Foto siap diunduh dan dicetak.
          </p>
        </div>
        <span class="font-2xl text-2xl text-on-surface font-semibold tabular-nums">
          {{ amountLabel }}
        </span>
      </section>

      <section class="bg-surface-container-lowest border border-rule rounded-md p-md shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-md">
        <div class="flex items-center justify-between gap-sm">
          <div class="flex items-center gap-sm min-w-0">
            <img v-if="photos[0]" :src="photos[0]" alt="Pratinjau Photostrip" class="w-12 h-12 rounded-sm object-cover border border-rule shrink-0" />
            <div class="min-w-0">
              <h2 class="font-sm text-sm text-on-surface font-semibold truncate">{{ frameLabel }}</h2>
              <p class="font-xs text-xs text-on-surface-variant truncate">Cetak 4R + Salinan Digital 24j</p>
            </div>
          </div>
          <span class="px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed font-xs text-xs font-semibold shrink-0">QRIS</span>
        </div>
        <div class="pt-sm border-t border-rule flex flex-col gap-xs">
          <div class="flex items-center justify-between gap-sm">
            <span class="font-xs text-xs text-on-surface-variant">Kode Sesi</span>
            <span class="font-xs text-xs text-on-surface font-semibold tabular-nums">{{ sessionId }}</span>
          </div>
          <div class="flex items-center justify-between gap-sm">
            <span class="font-xs text-xs text-on-surface-variant">Total Ornamen</span>
            <span class="font-xs text-xs text-secondary font-semibold tabular-nums">{{ assetCount }} Aset</span>
          </div>
        </div>
      </section>

      <p v-if="error" class="text-[11px] font-semibold text-on-error-container">{{ error }}</p>

      <button
        type="button"
        class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg rounded-full bg-primary-container text-on-primary-container shadow-[0_4px_16px_rgba(42,37,69,0.08)] hover:bg-primary disabled:opacity-50 disabled:cursor-not-allowed"
        :disabled="isLocked || isLocking"
        @click="emit('finish')"
      >
        <span>{{ isLocking ? 'Mengunci...' : isLocked ? 'Dekorasi Terkunci' : 'Selesai' }}</span>
      </button>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { formatRupiah } from '@/composables/usePhotobooth'

const props = defineProps({
  photos: { type: Array, default: () => [] },
  sessionId: { type: String, default: '' },
  frameLabel: { type: String, default: '' },
  amount: { type: Number, default: 0 },
  formattedAmount: { type: String, default: '' },
  assetCount: { type: Number, default: 0 },
  isLocked: { type: Boolean, default: false },
  isLocking: { type: Boolean, default: false },
  error: { type: String, default: '' }
})

const emit = defineEmits(['finish'])

const amountLabel = computed(() => props.formattedAmount || formatRupiah(props.amount || 0))
</script>
