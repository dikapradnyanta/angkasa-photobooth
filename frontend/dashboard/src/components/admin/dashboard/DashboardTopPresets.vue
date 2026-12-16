<template>
  <article class="lg:col-span-4 adm-card p-lg shadow-soft-sm flex flex-col gap-md">
    <div class="flex items-start justify-between gap-sm">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Preset Terpopuler</h2>
        <p class="adm-meta">Pilihan favorit pengunjung bulan ini</p>
      </div>
      <router-link to="/admin/preset" class="text-xs text-secondary hover:underline shrink-0">Kelola Preset</router-link>
    </div>

    <div v-if="topPresets.length" class="flex flex-col gap-md pt-xs">
      <div v-for="item in topPresets" :key="item.id || item.name" class="flex flex-col gap-xs">
        <div class="flex items-center justify-between text-sm">
          <span class="text-on-surface font-medium truncate">{{ item.name }}</span>
          <span class="adm-meta tabular-nums">{{ item.count }} sesi ({{ item.percentage }}%)</span>
        </div>
        <div class="h-2 rounded-full bg-paper-2 overflow-hidden">
          <div class="h-full rounded-full bg-secondary" :style="{ width: item.percentage + '%' }"></div>
        </div>
      </div>
    </div>

    <p v-else class="adm-meta py-md text-center">Belum ada data preset bulan ini</p>
  </article>
</template>

<script setup>
defineProps({
  topPresets: { type: Array, default: () => [] },
})
</script>
