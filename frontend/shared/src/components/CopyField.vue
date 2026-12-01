<script setup>
import { ref, onBeforeUnmount } from 'vue'

const props = defineProps({
  value: { type: String, required: true },
  label: { type: String, default: '' },
})

const copied = ref(false)
let timer = null

async function copy() {
  try {
    await navigator.clipboard.writeText(props.value)
  } catch {
    // Fallback untuk konteks non-HTTPS / browser lama
    const el = document.createElement('textarea')
    el.value = props.value
    el.style.position = 'fixed'
    el.style.opacity = '0'
    document.body.appendChild(el)
    el.select()
    document.execCommand('copy')
    document.body.removeChild(el)
  }
  copied.value = true
  clearTimeout(timer)
  timer = setTimeout(() => (copied.value = false), 1500)
}

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="copy-field">
    <label v-if="label" class="copy-field__label">{{ label }}</label>

    <div class="copy-field__box">
      <button
        type="button"
        class="copy-field__btn"
        :class="{ 'is-copied': copied }"
        :aria-label="copied ? 'Copied' : 'Copy to clipboard'"
        :title="copied ? 'Copied!' : 'Copy'"
        @click="copy"
      >
        <!-- check icon -->
        <svg v-if="copied" viewBox="0 0 24 24" width="16" height="16" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <!-- copy icon -->
        <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
          <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
        </svg>
      </button>

      <code class="copy-field__text">{{ value }}</code>
    </div>
  </div>
</template>

<style scoped>
.copy-field__label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  color: #6b7280;
}

.copy-field__box {
  position: relative;
  padding: 12px 44px 12px 14px; /* ruang di kanan untuk tombol */
  background: #f3f4f6;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.copy-field__text {
  display: block;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 13px;
  line-height: 1.5;
  color: #111827;
  word-break: break-all; /* URL panjang tetap wrap */
  user-select: all;
}

.copy-field__btn {
  position: absolute;
  top: 8px;
  right: 8px;
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  color: #6b7280;
  background: transparent;
  border: 0;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.15s, color 0.15s;
}

.copy-field__btn:hover {
  background: #e5e7eb;
  color: #111827;
}

.copy-field__btn.is-copied {
  color: #16a34a;
}
</style>
