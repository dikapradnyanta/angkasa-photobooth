<template>
  <div class="min-h-screen flex flex-col bg-surface text-on-surface">
    <router-view />
    <ToastNotification v-if="!isEditorRoute" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import ToastNotification from '@/components/ToastNotification.vue'

const route = useRoute()
const isEditorRoute = computed(() => route.path === '/editor')
</script>
