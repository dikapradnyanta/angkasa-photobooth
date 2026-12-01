<template>
  <div class="w-full">
    <label v-if="label" :for="id || undefined" class="block text-xs font-bold text-primary mb-2">
      {{ label }}
      <span v-if="required" class="text-error">*</span>
    </label>
    <div class="relative">
      <span v-if="iconLeft" class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px] pointer-events-none">
        {{ iconLeft }}
      </span>
      <input
        :id="id || undefined"
        :name="name || undefined"
        :autocomplete="autocomplete || undefined"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy"
        @input="$emit('update:modelValue', $event.target.value)"
        @blur="$emit('blur')"
        class="w-full py-3 rounded-2xl bg-surface border border-surface-container-high text-xs text-on-surface placeholder:text-outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary transition-colors disabled:opacity-50 disabled:bg-surface-container-low disabled:cursor-not-allowed"
        :class="[iconLeft ? 'pl-12' : 'pl-4', iconRight || $slots.right ? 'pr-12' : 'pr-4', error ? 'border-error focus-visible:outline-error' : '']"
      />
      <div v-if="$slots.right || iconRight" class="absolute right-4 top-1/2 -translate-y-1/2 flex items-center">
        <slot name="right">
          <span v-if="iconRight" class="material-symbols-outlined text-on-surface-variant text-[18px]">
            {{ iconRight }}
          </span>
        </slot>
      </div>
    </div>
    <p v-if="error" :id="errorId" class="text-[11px] text-error mt-1.5 flex items-center gap-1">
      <span class="material-symbols-outlined text-[14px]">error</span>
      <span>{{ error }}</span>
    </p>
    <p v-else-if="hint" :id="hintId" class="text-[11px] text-on-surface-variant mt-1.5">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed, useId } from 'vue'

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
  iconLeft: { type: String, default: '' },
  iconRight: { type: String, default: '' },
  id: { type: String, default: '' },
  name: { type: String, default: '' },
  autocomplete: { type: String, default: '' }
})

const uid = useId()
const errorId = `${uid}-error`
const hintId = `${uid}-hint`
const describedBy = computed(() => {
  if (props.error) return errorId
  if (props.hint) return hintId
  return undefined
})

defineEmits(['update:modelValue', 'blur'])
</script>
