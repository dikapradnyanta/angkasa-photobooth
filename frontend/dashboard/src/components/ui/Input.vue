<template>
  <div class="w-full">
    <label v-if="label" :for="id || undefined" class="block text-xs font-medium text-on-surface-variant mb-2xs">
      {{ label }}
      <span v-if="required" class="text-error">*</span>
    </label>
    <div class="relative">
      <span v-if="iconLeft" class="material-symbols-outlined absolute left-md top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px] pointer-events-none">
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
        class="w-full min-h-12 rounded-md border border-transparent bg-paper-2/70 px-md py-xs text-sm text-on-surface placeholder:text-on-surface-variant focus:bg-surface-container-lowest focus:border-focus focus:ring-2 focus:ring-focus/20 focus:outline-none transition-colors duration-micro disabled:opacity-50 disabled:cursor-not-allowed"
        :class="[iconLeft ? 'pl-xl' : '', $slots.right || iconRight ? 'pr-24' : '', error ? 'border-error focus:border-error' : '']"
      />
      <div v-if="$slots.right || iconRight" class="absolute right-md top-1/2 -translate-y-1/2 flex items-center">
        <slot name="right">
          <span v-if="iconRight" class="material-symbols-outlined text-on-surface-variant text-[18px]">
            {{ iconRight }}
          </span>
        </slot>
      </div>
    </div>
    <p v-if="error" :id="errorId" class="text-xs text-error mt-2xs flex items-center gap-2xs">
      <span class="material-symbols-outlined text-[14px]" aria-hidden="true">error</span>
      <span>{{ error }}</span>
    </p>
    <p v-else-if="hint" :id="hintId" class="text-xs text-on-surface-variant mt-2xs">{{ hint }}</p>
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
