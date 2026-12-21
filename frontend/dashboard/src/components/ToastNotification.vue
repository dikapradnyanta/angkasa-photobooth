<template>
  <Transition name="fade">
    <div
      v-if="toast.show"
      tabindex="0"
      class="fixed bottom-6 right-6 z-[9999] flex items-center gap-3 px-5 py-3.5 rounded-full shadow-soft-xl border backdrop-blur-md transition-colors duration-300 pointer-events-none"
      :class="toastClasses"
      @mouseenter="pointerOver = true; syncHold()"
      @mouseleave="pointerOver = false; syncHold()"
      @focusin="focusInside = true; syncHold()"
      @focusout="onFocusOut"
    >
      <span class="material-symbols-outlined text-[20px]">{{ iconName }}</span>
      <span class="text-sm font-medium tracking-tight">{{ toast.message }}</span>
      <button 
        @click="closeToast" 
        class="relative ml-2 hover:opacity-75 transition-opacity pointer-events-auto"
        aria-label="Tutup notifikasi"
      >
        <span class="absolute -inset-3.5" aria-hidden="true"></span>
        <span class="material-symbols-outlined text-[16px]">close</span>
      </button>
    </div>
  </Transition>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { toast, holdToast, closeToast } from '@/composables/usePhotobooth'

const pointerOver = ref(false)
const focusInside = ref(false)

function syncHold() {
  holdToast(pointerOver.value || focusInside.value)
}

function onFocusOut(event) {
  if (event.currentTarget.contains(event.relatedTarget)) return
  focusInside.value = false
  syncHold()
}

watch(() => toast.value.show, shown => {
  if (shown) return
  pointerOver.value = false
  focusInside.value = false
  syncHold()
})

const toastClasses = computed(() => {
  switch (toast.value.type) {
    case 'error':
      return 'bg-error-container text-on-error-container border-error/20'
    case 'warning':
      return 'bg-warning-container text-on-warning-container border-warning'
    case 'info':
      return 'bg-secondary-fixed text-on-secondary-fixed border-secondary/20'
    case 'success':
    default:
      return 'bg-primary-container text-on-primary-container border-primary/20'
  }
})

const iconName = computed(() => {
  switch (toast.value.type) {
    case 'error':
      return 'error'
    case 'warning':
      return 'warning'
    case 'info':
      return 'info'
    case 'success':
    default:
      return 'check_circle'
  }
})
</script>
