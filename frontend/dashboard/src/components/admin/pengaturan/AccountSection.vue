<template>
  <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-lg">
    <div class="flex flex-wrap items-center justify-between gap-md pb-md border-b border-rule">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Akun Operator &amp; Langganan</h2>
        <p class="text-sm text-on-surface-variant">Detail akun pengelola studio dan status paket aktif di angkasa.digital.</p>
      </div>
      <span class="px-sm py-2xs rounded-full bg-success-container text-on-success-container text-xs font-medium">Aktif &amp; Terverifikasi</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
        <span class="block adm-meta">Email Operator</span>
        <span class="block text-sm font-semibold text-on-surface mt-3xs">{{ user?.email || '-' }}</span>
        <span class="block adm-meta mt-3xs">Role: {{ user?.role || '-' }}</span>
      </div>

      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md">
        <span class="block adm-meta">Paket Aktif</span>
        <span class="block text-sm font-semibold text-on-surface mt-3xs">Belum tersedia</span>
        <span class="block adm-meta mt-3xs">Status langganan belum dikirim oleh server</span>
      </div>
    </div>
  </section>
</template>

<script setup>
defineProps({
  user: { type: Object, default: null },
})
</script>
