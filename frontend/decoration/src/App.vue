<template>
  <div class="min-h-screen flex flex-col bg-[#06030f] text-white">
    <router-view />
    <ToastNotification />
  </div>
</template>

<script setup>
import ToastNotification from '@/components/ToastNotification.vue'
</script>
