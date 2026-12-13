<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="inline-flex items-center justify-center font-medium transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary select-none disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.98]"
    :class="[variantClasses, sizeClasses, roundedClass, block ? 'w-full' : '']"
  >
    <span v-if="loading" class="material-symbols-outlined animate-spin text-[18px] mr-2">progress_activity</span>
    <span v-else-if="iconLeft" class="material-symbols-outlined text-[18px] mr-1.5">{{ iconLeft }}</span>
    <slot />
    <span v-if="iconRight && !loading" class="material-symbols-outlined text-[18px] ml-1.5">{{ iconRight }}</span>
  </button>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  type: { type: String, default: 'button' },
  variant: { type: String, default: 'primary' }, // primary, secondary, outline, ghost, danger
  size: { type: String, default: 'md' }, // sm, md, lg
  rounded: { type: String, default: 'full' }, // md, lg, full
  block: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  iconLeft: { type: String, default: '' },
  iconRight: { type: String, default: '' }
})

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'secondary':
      return 'bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim'
    case 'outline':
      return 'bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2'
    case 'ghost':
      return 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'
    case 'danger':
      return 'bg-error text-on-error hover:opacity-90'
    case 'primary':
    default:
      return 'bg-primary-container text-on-primary-container hover:bg-primary'
  }
})

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'min-h-9 px-md py-2xs text-xs'
    case 'lg':
      return 'min-h-12 px-xl py-md text-sm'
    case 'md':
    default:
      return 'min-h-11 px-lg py-sm text-sm'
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
