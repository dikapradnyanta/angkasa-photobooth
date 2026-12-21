<template>
  <svg
    :style="{ width: `${size}px`, height: `${size}px` }"
    viewBox="0 0 120 120"
    fill="none"
    role="img"
    aria-label="Angkasa Digital"
    class="shrink-0"
  >
    <defs>
      <mask :id="maskId">
        <rect width="120" height="120" fill="white" />
        <path d="M8 74C32 54 62 72 112 46" stroke="black" stroke-width="9" stroke-linecap="round" />
        <circle cx="34" cy="40" r="5.5" fill="black" />
        <circle cx="84" cy="36" r="4.5" fill="black" />
      </mask>
    </defs>

    <g :mask="`url(#${maskId})`" fill="currentColor">
      <rect x="17" y="24" width="38" height="72" rx="7" transform="rotate(-7 36 60)" />
      <rect x="65" y="20" width="38" height="72" rx="7" transform="rotate(6 84 56)" />
    </g>
  </svg>
</template>

<script setup>
import { useId } from 'vue'

defineProps({
  size: {
    type: Number,
    default: 40
  }
})

const maskId = `angkasadigital-${useId()}`
</script>
