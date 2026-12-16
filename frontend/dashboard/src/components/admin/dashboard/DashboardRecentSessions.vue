<template>
  <article class="lg:col-span-8 adm-card p-lg shadow-soft-sm flex flex-col gap-md">
    <div class="flex items-start justify-between gap-sm">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Sesi Foto Terkini</h2>
        <p class="adm-meta">Aksi override harga dan status cetak bilik</p>
      </div>
      <router-link
        to="/admin/riwayat"
        class="inline-flex items-center gap-2xs text-xs text-secondary hover:underline shrink-0"
      >
        <span>Lihat Semua</span>
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_forward</span>
      </router-link>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-rule">
            <th class="py-sm pr-sm adm-meta font-medium">ID Sesi</th>
            <th class="py-sm px-sm adm-meta font-medium">Pelanggan</th>
            <th class="py-sm px-sm adm-meta font-medium">Paket</th>
            <th class="py-sm px-sm adm-meta font-medium">Nominal</th>
            <th class="py-sm px-sm adm-meta font-medium">Status</th>
            <th class="py-sm pl-sm adm-meta font-medium text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-rule">
          <tr v-for="item in sessions.slice(0, 5)" :key="item.id" class="group hover:bg-surface-container-low/40 transition-colors">
            <td class="py-sm pr-sm text-xs text-on-surface tabular-nums font-medium whitespace-nowrap">{{ item.id }}</td>
            <td class="py-sm px-sm text-sm text-on-surface-variant">{{ item.customer }}</td>
            <td class="py-sm px-sm text-sm text-on-surface whitespace-nowrap">{{ item.preset }}</td>
            <td class="py-sm px-sm text-sm text-on-surface tabular-nums font-medium whitespace-nowrap">
              {{ formatRupiah(item.amount) }}
            </td>
            <td class="py-sm px-sm">
              <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface border border-rule text-xs text-on-surface whitespace-nowrap">
                <span
                  class="w-1.5 h-1.5 rounded-full"
                  :class="item.status === 'Lunas' || item.status === 'COMPLETED' || item.status === 'PAID' ? 'bg-success' : 'bg-warning'"
                  aria-hidden="true"
                ></span>
                {{ item.status === 'COMPLETED' || item.status === 'PAID' ? 'Lunas' : item.status }}
              </span>
            </td>
            <td class="py-sm pl-sm text-right">
              <div class="flex justify-end gap-2xs opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100 max-md:opacity-100">
                <button
                  type="button"
                  @click="$emit('price-override', item)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-full hover:bg-paper-2 text-on-surface-variant"
                  title="Ubah Harga Sesi"
                  aria-label="Ubah Harga Sesi"
                >
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span>
                </button>
                <button
                  type="button"
                  @click="$emit('unlock-decoration', item)"
                  :disabled="isUnlockingDecoration"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-full hover:bg-paper-2 text-on-surface-variant disabled:opacity-50"
                  title="Buka Kunci Dekorasi"
                  aria-label="Buka Kunci Dekorasi"
                >
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_open</span>
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!sessions.length">
            <td colspan="6" class="py-lg text-center adm-meta">Belum ada sesi hari ini</td>
          </tr>
        </tbody>
      </table>
    </div>
  </article>
</template>

<script setup>
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  sessions: { type: Array, default: () => [] },
  isUnlockingDecoration: { type: Boolean, default: false },
})

defineEmits(['price-override', 'unlock-decoration'])
</script>
