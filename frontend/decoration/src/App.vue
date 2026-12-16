<template>
  <div class="min-h-screen flex flex-col bg-surface text-on-surface">
    <router-view />
    <ToastNotification />
  </div>
</template>

<script setup>
import ToastNotification from '@/components/ToastNotification.vue'
</script>
