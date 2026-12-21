<template>
  <section class="grid grid-cols-1 sm:grid-cols-3 gap-md" aria-label="Ringkasan Sesi Lunas Hari Ini">
    <div class="adm-card p-md flex items-center justify-between gap-md">
      <div>
        <span class="block adm-meta">Sesi Lunas Hari Ini</span>
        <span class="block adm-title tabular-nums mt-2xs">{{ sessions }} Sesi</span>
      </div>
      <span class="w-10 h-10 rounded-full bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">photo_camera</span>
      </span>
    </div>
    <div class="adm-card p-md flex items-center justify-between gap-md">
      <div>
        <span class="block adm-meta">Omzet Sesi Lunas</span>
        <span class="block adm-title tabular-nums mt-2xs">{{ revenue }}</span>
      </div>
      <span class="w-10 h-10 rounded-full bg-success-container text-on-success-container flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
      </span>
    </div>
    <div class="adm-card p-md flex items-center justify-between gap-md">
      <div>
        <span class="block adm-meta">Total Cetak DNP</span>
        <span class="block adm-title tabular-nums mt-2xs">{{ prints }} Lembar</span>
      </div>
      <span class="w-10 h-10 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
      </span>
    </div>
  </section>
</template>

<script setup>
defineProps({
  sessions: { type: Number, default: 0 },
  revenue: { type: String, default: 'Rp 0' },
  prints: { type: Number, default: 0 },
})
</script>
