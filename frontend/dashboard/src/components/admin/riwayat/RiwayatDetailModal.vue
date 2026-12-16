<template>
  <div
    v-if="session"
    class="fixed inset-0 z-50 bg-on-surface/40 flex items-center justify-center p-md"
    role="dialog"
    aria-modal="true"
    aria-labelledby="detail-session-id"
    @click.self="$emit('close')"
    @keydown.esc.window="$emit('close')"
  >
    <div class="w-full max-w-[480px] bg-surface-container-lowest border border-rule rounded-lg p-xl shadow-[0_20px_50px_rgba(21,16,47,0.18)] flex flex-col gap-lg">
      <!-- Header -->
      <div class="flex items-start justify-between gap-md">
        <div class="flex flex-col gap-2xs">
          <span class="adm-meta">Detail Transaksi Sesi</span>
          <div class="flex items-center gap-sm">
            <h2 id="detail-session-id" class="adm-title tabular-nums">{{ session.id }}</h2>
            <Badge :variant="statusVariant(session.status)" size="sm">{{ session.status }}</Badge>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          aria-label="Tutup detail"
          class="w-10 h-10 rounded-full bg-surface-container-low hover:bg-paper-2 text-on-surface flex items-center justify-center shrink-0 transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
      </div>

      <!-- Total & Metode -->
      <div class="rounded-md bg-surface border border-rule px-md py-sm flex items-center justify-between gap-md">
        <div class="flex flex-col">
          <span class="adm-meta">Total Pembayaran</span>
          <span class="text-xl font-semibold text-on-surface tabular-nums">{{ formatRupiah(session.amount) }}</span>
        </div>
        <div class="text-right flex flex-col">
          <span class="adm-meta">Metode</span>
          <span class="text-sm font-semibold text-on-surface">{{ session.paymentMethod }}</span>
        </div>
      </div>

      <!-- Metadata Sesi -->
      <dl class="grid grid-cols-2 gap-md text-sm">
        <div class="flex flex-col gap-2xs">
          <dt class="adm-meta">Paket &amp; Frame</dt>
          <dd class="text-sm font-semibold text-on-surface">{{ session.preset }}</dd>
        </div>
        <div class="flex flex-col gap-2xs">
          <dt class="adm-meta">Cetak DNP</dt>
          <dd class="text-sm font-semibold text-on-surface">{{ session.printStatus }}</dd>
        </div>
      </dl>

      <!-- QR Session -->
      <RiwayatQrPanel
        :qr-mode="qrMode"
        :qr-value="qrValue"
        :qr-image-src="qrImageSrc"
        :copied-label="copiedLabel"
        @copy="$emit('copy')"
        @update:qr-mode="$emit('update:qrMode', $event)"
      />

      <!-- Aksi Operator -->
      <div
        v-if="session.boothHeld"
        class="rounded-md border border-error-container bg-error-container/10 p-md flex flex-wrap items-center gap-xs"
      >
        <span class="text-xs text-on-error-container">
          Sesi ini masih menahan bilik. Lepas paksa agar kiosk bisa dipakai antrean berikutnya.
        </span>
        <button
          type="button"
          @click="$emit('release-booth')"
          :disabled="isReleasingBooth"
          class="min-h-10 px-md py-xs rounded-full bg-error-container text-on-error-container text-xs font-medium transition-colors disabled:opacity-50"
        >
          {{ isReleasingBooth ? 'Melepas...' : 'Lepas Bilik' }}
        </button>
      </div>

      <div
        v-if="!isTerminalStatus(session.statusCode) || (session.invoiceId && session.paymentStatus !== 'PAID')"
        class="flex flex-wrap items-center gap-xs"
      >
        <button
          v-if="!isTerminalStatus(session.statusCode)"
          type="button"
          @click="$emit('cancel')"
          :disabled="isCancelling"
          class="min-h-10 px-md py-xs rounded-full bg-error-container text-on-error-container text-xs font-medium transition-colors disabled:opacity-50"
        >
          {{ isCancelling ? 'Membatalkan...' : 'Batalkan Sesi' }}
        </button>
        <button
          v-if="session.invoiceId && session.paymentStatus !== 'PAID'"
          type="button"
          @click="$emit('mark-paid')"
          :disabled="isMarkingPaid"
          class="min-h-10 px-md py-xs rounded-full bg-warning-container text-on-warning-container text-xs font-medium transition-colors disabled:opacity-50"
        >
          {{ isMarkingPaid ? 'Menandai...' : 'Tandai Invoice Lunas' }}
        </button>
        <a
          v-if="shareLink"
          :href="shareLink"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-2xs min-h-10 px-md py-xs rounded-full bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim text-xs font-medium transition-colors"
        >
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">open_in_new</span>
          <span>Buka Halaman Unduh</span>
        </a>
      </div>

      <div class="flex justify-end">
        <button
          type="button"
          @click="$emit('close')"
          class="min-h-10 px-lg py-xs rounded-full bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 text-xs font-medium transition-colors"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import Badge from '@/components/ui/Badge.vue'
import RiwayatQrPanel from '@/components/admin/riwayat/RiwayatQrPanel.vue'
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  session: { type: Object, default: null },
  shareLink: { type: String, default: '' },
  qrMode: { type: String, default: 'bayar' },
  qrValue: { type: String, default: '' },
  qrImageSrc: { type: String, default: '' },
  copiedLabel: { type: String, default: 'Salin' },
  isCancelling: { type: Boolean, default: false },
  isMarkingPaid: { type: Boolean, default: false },
  isReleasingBooth: { type: Boolean, default: false },
  statusVariant: { type: Function, required: true },
  isTerminalStatus: { type: Function, required: true },
})

defineEmits(['close', 'cancel', 'mark-paid', 'release-booth', 'copy', 'update:qrMode'])
</script>
