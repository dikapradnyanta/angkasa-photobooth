<template>
  <header class="px-xl py-md border-b border-rule bg-surface-container-lowest flex flex-wrap items-center justify-between gap-md">
    <div class="flex items-center gap-sm">
      <slot name="leading" />
      <h1 class="text-xl text-on-surface">{{ title }}</h1>
    </div>
    <div class="flex items-center gap-xs">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: 'Panel Admin'
  }
})
</script>
