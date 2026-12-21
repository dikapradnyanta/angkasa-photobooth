<template>
  <main class="kiosk-page-center">
    <div class="flex flex-col items-center text-center gap-md max-w-md">
      <div class="kiosk-status-icon">
        <span
          class="material-symbols-outlined text-[24px]"
          :class="status === 'loading' ? 'animate-spin' : ''"
          aria-hidden="true"
        >{{ status === 'loading' ? 'progress_activity' : 'error' }}</span>
      </div>

      <div class="flex flex-col gap-2xs">
        <h1 class="text-title font-semibold text-on-surface">
          {{ status === 'error' ? 'Gagal membuka kiosk' : 'Menyiapkan kiosk…' }}
        </h1>
        <p class="text-sm text-on-surface-variant">{{ message }}</p>
      </div>

      <a
        v-if="status === 'error'"
        :href="dashboardUrl"
        class="kiosk-btn kiosk-btn--primary kiosk-btn--md"
      >
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
        <span>Kembali ke Dashboard</span>
      </a>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { boothApi } from '@/api/boothApi'
import { appUrl, stripTrailingSlash } from '@/config/urls'

const route = useRoute()
const router = useRouter()

const status = ref('loading')
const message = ref('Menukar kredensial dari dashboard…')

const dashboardUrl = computed(() => `${stripTrailingSlash(import.meta.env.VITE_DASHBOARD_URL || appUrl('dashboard'))}/`)

onMounted(async () => {
  const code = typeof route.query.code === 'string' ? route.query.code : ''
  const state = typeof route.query.state === 'string' ? route.query.state : ''

  if (!code || !state) {
    status.value = 'error'
    message.value = 'Tautan handoff tidak lengkap. Buka kiosk dari dashboard.'
    return
  }

  try {
    const response = await boothApi.exchangeHandoff({ code, state, audience: 'booth' })
    localStorage.setItem('angkasa_booth_token', response?.data?.token || '')
    status.value = 'success'
    message.value = 'Berhasil. Mengarahkan ke layar kiosk…'
    await router.replace({ name: 'kiosk' })
  } catch (error) {
    status.value = 'error'
    message.value = error?.message || 'Handoff gagal. Silakan login ulang di dashboard.'
  }
})
</script>
