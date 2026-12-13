<template>
  <span
    class="inline-flex items-center gap-1.5 font-semibold transition-colors select-none"
    :class="[variantClasses, sizeClasses, roundedClass]"
  >
    <span v-if="dot" class="w-1.5 h-1.5 rounded-full" :class="dotClasses"></span>
    <span v-if="icon" class="material-symbols-outlined text-[14px]">{{ icon }}</span>
    <slot />
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary, secondary, success, warning, error, neutral
  size: { type: String, default: 'sm' }, // xs, sm, md
  rounded: { type: String, default: 'full' },
  dot: { type: Boolean, default: false },
  icon: { type: String, default: '' }
})

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'success':
      return 'bg-success-container text-success border border-success-container'
    case 'warning':
      return 'bg-warning-container text-on-warning-container border border-warning-container'
    case 'error':
      return 'bg-error-container text-on-error-container border border-error/20'
    case 'secondary':
      return 'bg-secondary-fixed text-primary border border-secondary/20'
    case 'neutral':
      return 'bg-surface-container text-on-surface-variant border border-surface-container-high'
    case 'primary':
    default:
      return 'bg-primary-container text-on-primary-container'
  }
})

const dotClasses = computed(() => {
  switch (props.variant) {
    case 'success': return 'bg-success '
    case 'warning': return 'bg-warning '
    case 'error': return 'bg-error'
    case 'secondary': return 'bg-secondary'
    case 'neutral': return 'bg-on-surface-variant'
    case 'primary':
    default: return 'bg-surface-container-lowest'
  }
})

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'xs': return 'px-2 py-0.5 text-[11px]'
    case 'md': return 'px-3 py-1.5 text-xs'
    case 'sm':
    default: return 'px-2.5 py-1 text-[11px]'
  }
})

const roundedClass = computed(() => {
  switch (props.rounded) {
    case 'md': return 'rounded-md'
    case 'lg': return 'rounded-xl'
    case 'full':
    default: return 'rounded-full'
  }
})
</script>
