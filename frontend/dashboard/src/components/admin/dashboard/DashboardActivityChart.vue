<template>
  <article class="lg:col-span-8 adm-card p-lg shadow-soft-sm flex flex-col justify-between gap-lg">
    <div class="flex flex-wrap items-start justify-between gap-md">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Aktivitas Sesi</h2>
        <p class="adm-meta">Jumlah sesi foto per periode</p>
      </div>
      <div role="tablist" aria-label="Periode grafik" class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface border border-rule">
        <button
          v-for="range in RANGES"
          :key="range"
          type="button"
          role="tab"
          :aria-selected="selectedRange === range"
          class="px-md py-2xs rounded-full text-xs transition-colors duration-micro"
          :class="selectedRange === range ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-paper-2'"
          @click="$emit('update:selectedRange', range)"
        >
          {{ range }}
        </button>
      </div>
    </div>

    <!-- Bar Chart -->
    <div class="flex flex-col gap-sm pt-md">
      <div class="w-full overflow-x-auto">
        <div class="h-44 min-w-[520px] flex items-end justify-between gap-xs border-b border-rule pb-xs">
          <div
            v-for="(bar, idx) in visibleChartData"
            :key="bar.label"
            class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer relative"
          >
            <span class="absolute opacity-0 group-hover:opacity-100 transition-opacity bg-primary-container text-on-primary-container text-xs px-sm py-2xs rounded-sm pointer-events-none whitespace-nowrap tabular-nums z-10 -mt-lg">
              {{ bar.value }} sesi
            </span>
            <div
              class="w-full max-w-[24px] rounded-t-sm transition-colors duration-500"
              :style="{ height: `${Math.max(6, (bar.value / maxChartValue) * 160)}px` }"
              :class="idx === visibleChartData.length - 1 ? 'bg-secondary' : 'bg-paper-3'"
            ></div>
            <span class="adm-meta whitespace-nowrap tabular-nums mt-xs">{{ bar.label }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="pt-sm border-t border-rule flex flex-wrap items-center justify-between gap-sm adm-meta">
      <span class="tabular-nums">Puncak kepadatan: {{ peakHour }} WIB</span>
      <span class="inline-flex items-center gap-2xs">
        <span class="w-2 h-2 rounded-full bg-secondary" aria-hidden="true"></span>
        Periode berjalan
      </span>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue'

const RANGES = ['Harian', 'Mingguan', 'Bulanan']

const props = defineProps({
  chartData: { type: Array, default: () => [] },
  maxChartValue: { type: Number, default: 1 },
  selectedRange: { type: String, default: 'Harian' },
  peakHour: { type: String, default: '-' },
})

defineEmits(['update:selectedRange'])

// Grafik harian hanya menampilkan jam yang sudah berjalan.
const visibleChartData = computed(() => {
  if (props.selectedRange !== 'Harian') return props.chartData
  const hour = Number(new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Jakarta', hour: '2-digit', hour12: false
  }).format(new Date()))
  return props.chartData.filter(d => Number(d.label.slice(0, 2)) <= hour)
})
</script>
