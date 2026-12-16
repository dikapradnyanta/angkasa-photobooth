<template>
  <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
    <!-- Card 1: Pendapatan Hari Ini -->
    <article class="adm-card p-lg shadow-soft-sm flex flex-col gap-sm">
      <div class="flex items-center justify-between gap-sm">
        <span class="adm-meta">Pendapatan Hari Ini</span>
        <span class="adm-icon-tile">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
        </span>
      </div>
      <span class="text-2xl text-on-surface tabular-nums">{{ todayRevenueFmt }}</span>
      <span
        class="adm-meta flex items-center gap-2xs"
        :class="yesterdayDeltaPct >= 0 ? 'text-success' : 'text-error'"
      >
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ yesterdayDeltaPct >= 0 ? 'trending_up' : 'trending_down' }}</span>
        <span class="tabular-nums">{{ yesterdayDeltaPct >= 0 ? '+' : '' }}{{ yesterdayDeltaPct }}% dibanding kemarin</span>
      </span>
    </article>

    <!-- Card 2: Total Sesi Foto -->
    <article class="adm-card p-lg shadow-soft-sm flex flex-col gap-sm">
      <div class="flex items-center justify-between gap-sm">
        <span class="adm-meta">Total Sesi Foto</span>
        <span class="adm-icon-tile">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
        </span>
      </div>
      <span class="text-2xl text-on-surface tabular-nums">{{ todaySessions }} Sesi</span>
      <span class="adm-meta flex items-center gap-2xs">
        <span class="material-symbols-outlined text-[14px] text-secondary" aria-hidden="true">check_circle</span>
        <span class="tabular-nums">{{ completionRate }}% sesi selesai</span>
      </span>
    </article>

    <!-- Card 3: Jam Puncak Sesi -->
    <article class="adm-card p-lg shadow-soft-sm flex flex-col gap-sm">
      <div class="flex items-center justify-between gap-sm">
        <span class="adm-meta">{{ peakRangeLabel }}</span>
        <span class="adm-icon-tile">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span>
        </span>
      </div>
      <span class="text-2xl text-on-surface tabular-nums">{{ peakHour }} WIB</span>
      <span class="adm-meta tabular-nums">{{ peakSessions }} sesi pada jam puncak</span>
    </article>

    <!-- Card 4: Kapasitas Kertas DNP -->
    <article class="adm-card p-lg shadow-soft-sm flex flex-col gap-sm">
      <div class="flex items-center justify-between gap-sm">
        <span class="adm-meta">Kapasitas Kertas DNP</span>
        <span class="adm-icon-tile">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
        </span>
      </div>
      <span class="text-2xl text-on-surface tabular-nums">
        <template v-if="boothState === 'normal' && kioskStatus">
          {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity }}
        </template>
        <template v-else>{{ boothState === 'error' ? '-' : '...' }}</template>
      </span>
      <span class="adm-meta tabular-nums">
        <template v-if="boothState === 'normal' && kioskStatus">{{ kioskStatus.printer.paperPercentage }}% kapasitas tersisa</template>
        <template v-else>{{ boothState === 'error' ? boothError : 'Memuat status printer...' }}</template>
      </span>
    </article>
  </section>
</template>

<script setup>
defineProps({
  todayRevenueFmt: { type: String, default: '' },
  todaySessions: { type: Number, default: 0 },
  completionRate: { type: Number, default: 0 },
  yesterdayDeltaPct: { type: Number, default: 0 },
  peakRangeLabel: { type: String, default: '' },
  peakHour: { type: String, default: '-' },
  peakSessions: { type: Number, default: 0 },
  boothState: { type: String, default: 'loading' },
  kioskStatus: { type: Object, default: null },
  boothError: { type: String, default: '' },
})
</script>
