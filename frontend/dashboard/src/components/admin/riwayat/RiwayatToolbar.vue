<template>
  <div class="flex flex-wrap items-center justify-between gap-md">
    <div class="flex flex-wrap items-center gap-md">
      <div class="relative flex items-center w-full sm:w-72">
        <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-md pointer-events-none" aria-hidden="true">search</span>
        <input
          :value="searchQuery"
          type="search"
          placeholder="Cari ID sesi, paket, atau frame..."
          aria-label="Cari ID sesi, paket, atau frame"
          class="min-h-11 w-full rounded-full border border-rule bg-surface-container-lowest pl-xl pr-md py-xs text-sm text-on-surface placeholder:text-on-surface-variant focus:border-focus focus:ring-2 focus:ring-focus/20 focus:outline-none"
          @input="$emit('search', $event.target.value)"
        />
      </div>

      <!-- Status Filter Pills -->
      <div role="tablist" aria-label="Filter status transaksi" class="hidden md:inline-flex flex-wrap items-center gap-2xs p-2xs rounded-full bg-surface-container-lowest border border-rule">
        <button
          v-for="st in statusFilters"
          :key="st.value"
          type="button"
          role="tab"
          :aria-selected="selectedStatus === st.value"
          @click="$emit('status-change', st.value)"
          class="min-h-10 px-md py-xs rounded-full text-xs transition-colors"
          :class="selectedStatus === st.value
            ? 'bg-primary-container text-on-primary-container font-medium'
            : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
        >
          {{ st.value === 'Semua' ? `Semua (${totalRecords})` : st.label }}
        </button>
      </div>

      <select
        :value="selectedStatus"
        @change="$emit('status-change', $event.target.value)"
        aria-label="Filter status pembayaran"
        class="md:hidden w-full rounded-full bg-surface-container-lowest border border-rule px-md py-xs text-sm text-on-surface"
      >
        <option v-for="st in statusFilters" :key="st.value" :value="st.value">{{ st.label }}</option>
      </select>
    </div>

    <button
      type="button"
      @click="$emit('export')"
      class="inline-flex items-center gap-xs min-h-11 px-lg py-sm rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors"
    >
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
      <span>Ekspor CSV</span>
    </button>
  </div>
</template>

<script setup>
defineProps({
  searchQuery: { type: String, default: '' },
  selectedStatus: { type: String, default: 'Semua' },
  statusFilters: { type: Array, default: () => [] },
  totalRecords: { type: Number, default: 0 },
})

defineEmits(['search', 'status-change', 'export'])
</script>
