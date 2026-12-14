<template>
  <section class="w-full max-w-[920px] mx-auto px-xl pb-xl pt-sm flex flex-col items-center justify-center text-center gap-xl">
    <h1 class="text-3xl font-semibold text-on-surface">Scan untuk hias di HP atau bayar QRIS</h1>

    <section class="w-full max-w-[740px] grid grid-cols-1 md:grid-cols-2 gap-xl items-stretch">
      <article class="kiosk-card h-full p-xl shadow-card flex flex-col items-center gap-lg">
        <h2 class="text-title font-semibold text-on-surface">Hias di HP</h2>

        <div class="p-md rounded-md bg-surface-container-lowest border border-rule">
          <img v-if="editorQr" :src="editorQr" alt="QR Code Editor Mobile" class="w-44 h-44" />
          <span v-else class="w-44 h-44 flex items-center justify-center text-xs text-on-surface-variant">
            Menyiapkan QR...
          </span>
        </div>

        <div class="flex flex-col items-center gap-xs">
          <span class="text-2xl font-semibold text-secondary tabular-nums">{{ sessionCode }}</span>
          <span class="text-sm text-on-surface-variant">Scan untuk buka editor &amp; bayar di HP</span>
        </div>
      </article>

      <article class="kiosk-card h-full p-xl shadow-card flex flex-col items-center gap-lg">
        <h2 class="text-title font-semibold text-on-surface">Bayar QRIS</h2>

        <div class="p-md rounded-md bg-surface-container-lowest border border-rule">
          <img v-if="paymentQr" :src="paymentQr" alt="QRIS Angkasa" class="w-44 h-44" />
          <span v-else class="w-44 h-44 flex items-center justify-center text-xs text-on-surface-variant">
            Menyiapkan tagihan...
          </span>
        </div>

        <div class="flex flex-col items-center gap-xs">
          <span class="text-2xl font-semibold text-on-surface tabular-nums">{{ formatRupiah(price) }}</span>
          <span class="inline-flex items-center gap-xs text-sm text-on-surface-variant">
            <span class="w-2 h-2 rounded-full" :class="paid ? 'bg-success' : 'bg-warning'"></span>
            {{ paid ? 'Lunas' : 'Menunggu pembayaran' }}
          </span>
        </div>

        <div v-if="qrLinks.length || simulated" class="w-full flex flex-col gap-2xs text-left mt-auto">
          <span class="text-xs text-on-surface-variant">
            {{ simulated ? 'Payload QRIS simulasi (lokal)' : 'Tautan QRIS' }}
          </span>
          <CopyField v-for="item in qrLinks" :key="item.name" :label="item.label" :value="item.url" class="mt-2" />
          <CopyField v-if="simulated" label="Payload QRIS simulasi" :value="simulatedPayload" class="mt-2" />
        </div>
      </article>
    </section>

    <div class="flex flex-wrap items-center justify-center gap-md">
      <button type="button" @click="emit('decorate')" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg">
        <span class="material-symbols-outlined text-[18px]">brush</span>
        Hias di Layar Ini
      </button>
      <button type="button" @click="emit('finish')" :disabled="releasing" class="kiosk-btn kiosk-btn--outline kiosk-btn--lg">
        <span class="material-symbols-outlined text-[18px]">person_add</span>
        {{ releasing ? 'Memvalidasi...' : 'Selesai & Antrean Baru' }}
      </button>
    </div>
  </section>
</template>

<script setup>
import CopyField from '@shared/components/CopyField.vue'
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  editorQr: { type: String, default: '' },
  paymentQr: { type: String, default: '' },
  sessionCode: { type: String, default: '' },
  price: { type: Number, default: 0 },
  paid: { type: Boolean, default: false },
  qrLinks: { type: Array, default: () => [] },
  simulated: { type: Boolean, default: false },
  simulatedPayload: { type: String, default: '' },
  releasing: { type: Boolean, default: false }
})

const emit = defineEmits(['decorate', 'finish'])
</script>
