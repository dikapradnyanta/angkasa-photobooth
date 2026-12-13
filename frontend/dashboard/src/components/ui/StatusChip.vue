<template>
  <span class="inline-flex items-center gap-xs h-10 px-md rounded-full bg-surface border border-rule text-on-surface">
    <span
      class="w-2 h-2 rounded-full shrink-0"
      :class="online ? 'bg-success' : 'bg-error'"
      aria-hidden="true"
    ></span>
    <span class="text-xs">{{ label }}</span>
  </span>
</template>

<script setup>
defineProps({
  label: {
    type: String,
    default: 'Booth #01'
  },
  online: {
    type: Boolean,
    default: false
  }
})
</script>
