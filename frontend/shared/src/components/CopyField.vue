<script setup>
import { ref, onBeforeUnmount } from 'vue'

const props = defineProps({
  value: { type: String, required: true },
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
    <div class="copy-field__row">
      <div class="copy-field__box">
        <code class="copy-field__text">{{ value }}</code>
      </div>

      <button
        type="button"
        class="copy-field__btn"
        :class="{ 'is-copied': copied }"
        :aria-label="copied ? 'Tersalin' : 'Salin ke papan klip'"
        @click="copy"
      >
        <!-- check icon -->
        <svg v-if="copied" viewBox="0 0 24 24" width="18" height="18" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12" />
        </svg>
        <!-- copy icon -->
        <span v-else class="material-symbols-outlined text-[18px]" style="color: var(--color-accent)" aria-hidden="true">content_copy</span>
        <span>{{ copied ? 'Tersalin' : 'Salin' }}</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.copy-field__row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.copy-field__box {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  min-height: 44px;
  padding: 8px 16px;
  background: var(--color-paper-2);
  border: 1px solid var(--color-rule);
  border-radius: 20px;
}

.copy-field__text {
  font-size: 14px;
  line-height: 1.5;
  color: var(--color-muted);
  word-break: break-all; /* URL panjang tetap wrap */
  user-select: all;
}

.copy-field__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex-shrink: 0;
  min-height: 44px;
  padding: 8px 24px;
  font-size: 14px;
  font-weight: 500;
  color: var(--color-ink);
  background: var(--color-paper);
  border: 1px solid var(--color-rule);
  border-radius: 999px;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.12s ease-out, color 0.12s ease-out;
}

.copy-field__btn:hover {
  background: var(--color-paper-3);
}

.copy-field__btn.is-copied {
  color: var(--color-success);
  border-color: var(--color-success);
}
</style>
