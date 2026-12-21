<template>
  <span
    class="inline-flex items-center gap-2xs font-medium transition-colors select-none"
    :class="[variantClasses, sizeClasses, roundedClass]"
  >
    <span v-if="dot" class="w-2 h-2 rounded-full" :class="dotClasses"></span>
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
      return 'bg-success-container text-on-success-container'
    case 'warning':
      return 'bg-warning-container text-on-warning-container'
    case 'error':
      return 'bg-error-container text-on-error-container'
    case 'secondary':
      return 'bg-secondary-fixed text-on-secondary-fixed'
    case 'neutral':
      return 'bg-surface-container text-on-surface-variant'
    case 'primary':
    default:
      return 'bg-primary-container text-on-primary-container'
  }
})

const dotClasses = computed(() => {
  switch (props.variant) {
    case 'success': return 'bg-success'
    case 'warning': return 'bg-warning'
    case 'error': return 'bg-error'
    case 'secondary': return 'bg-secondary'
    case 'neutral': return 'bg-on-surface-variant'
    case 'primary':
    default: return 'bg-surface-container-lowest'
  }
})

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'md':
      return 'px-md py-xs text-sm'
    case 'xs':
    case 'sm':
    default:
      return 'px-sm py-2xs text-xs'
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
