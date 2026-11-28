<template>
  <div class="snippet-copy mt-1">
    <span v-if="label" class="block text-[10px] font-bold text-secondary">{{ label }}</span>
    <code class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ value }}</code>
    <button
      type="button"
      class="mt-1 rounded-lg bg-secondary px-2 py-1 text-[11px] font-bold text-on-primary"
      @click="copy"
    >
      {{ copied ? 'Tersalin' : buttonLabel }}
    </button>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  label: { type: String, default: '' },
  value: { type: String, required: true },
  buttonLabel: { type: String, default: 'Salin' }
})

const copied = ref(false)

watch(() => props.value, () => {
  copied.value = false
})

async function copy() {
  try {
    await navigator.clipboard.writeText(props.value)
    copied.value = true
  } catch {
    copied.value = false
  }
}
</script>
