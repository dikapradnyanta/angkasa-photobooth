<template>
  <div class="adm-card shadow-soft-sm overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-surface-container-low border-b border-rule">
          <th class="px-md py-sm adm-meta font-medium">ID &amp; Waktu</th>
          <th class="px-md py-sm adm-meta font-medium">Paket &amp; Frame</th>
          <th class="px-md py-sm adm-meta font-medium">Pembayaran</th>
          <th class="px-md py-sm adm-meta font-medium">Total</th>
          <th class="px-md py-sm adm-meta font-medium">Status &amp; Cetak</th>
          <th class="px-md py-sm adm-meta font-medium text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-rule">
        <tr
          v-for="item in sessions"
          :key="item.id"
          tabindex="0"
          class="hover:bg-surface-container-low/60 focus-visible:bg-surface-container-low/60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-secondary transition-colors cursor-pointer"
          :class="isLoading ? 'opacity-50' : ''"
          @click="$emit('open', item)"
          @keydown.enter="$emit('open', item)"
        >
          <td class="px-md py-sm">
            <span class="block text-sm font-semibold text-on-surface tabular-nums">{{ item.id }}</span>
            <span class="block adm-meta tabular-nums">{{ item.timestamp }}</span>
          </td>
          <td class="px-md py-sm">
            <span class="block text-sm text-on-surface">{{ item.preset }}</span>
            <span class="block adm-meta truncate max-w-[180px]">
              {{ item.customer !== '-' ? item.customer : (item.frame || '-') }}
            </span>
          </td>
          <td class="px-md py-sm text-sm text-on-surface-variant">{{ item.paymentMethod }}</td>
          <td class="px-md py-sm text-sm font-semibold text-on-surface tabular-nums">{{ formatRupiah(item.amount) }}</td>
          <td class="px-md py-sm">
            <div class="flex flex-wrap items-center gap-xs">
              <Badge :variant="statusVariant(item.status)" size="sm">{{ item.status }}</Badge>
              <span class="adm-meta">{{ item.printStatus }}</span>
            </div>
          </td>
          <td class="px-md py-sm text-right">
            <button
              type="button"
              @click.stop="$emit('open', item)"
              class="adm-btn bg-surface-container-low text-on-surface hover:bg-paper-2 text-xs font-medium"
            >
              Detail
            </button>
          </td>
        </tr>
        <tr v-if="!sessions.length && isLoading">
          <td colspan="6" class="py-xl text-center text-sm text-on-surface-variant">Memuat riwayat sesi…</td>
        </tr>
        <tr v-else-if="!sessions.length && errorMessage">
          <td colspan="6" class="py-xl text-center text-sm text-on-error-container">{{ errorMessage }}</td>
        </tr>
        <tr v-else-if="!sessions.length">
          <td colspan="6" class="py-xl text-center text-sm text-on-surface-variant">
            <span class="material-symbols-outlined text-[28px] block mb-xs opacity-40" aria-hidden="true">inbox</span>
            Belum ada sesi yang cocok dengan pencarian atau filter ini.
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import Badge from '@/components/ui/Badge.vue'
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  sessions: { type: Array, default: () => [] },
  isLoading: { type: Boolean, default: false },
  errorMessage: { type: String, default: '' },
  statusVariant: { type: Function, required: true },
})

defineEmits(['open'])
</script>
