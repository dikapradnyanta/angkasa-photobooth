<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-6">
    <div class="glass-card w-full max-w-sm p-7 text-center">
      <div class="w-14 h-14 rounded-full bg-secondary-fixed/50 text-secondary flex items-center justify-center mx-auto mb-4">
        <span class="material-symbols-outlined text-[30px]">{{ status === 'error' ? 'error' : 'sync' }}</span>
      </div>
      <h1 class="text-lg font-bold text-primary mb-2">
        {{ status === 'error' ? 'Gagal membuka kiosk' : 'Menyiapkan kiosk…' }}
      </h1>
      <p class="text-xs text-on-surface-variant leading-relaxed">
        {{ message }}
      </p>
      <a
        v-if="status === 'error'"
        :href="dashboardUrl"
        class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold"
      >
        <span class="material-symbols-outlined text-[16px]">login</span>
        Kembali ke Dashboard
      </a>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { boothApi } from '@/api/boothApi'

const route = useRoute()
const router = useRouter()

const status = ref('loading')
const message = ref('Menukar kredensial dari dashboard…')

const dashboardUrl = computed(() => {
  const configured = import.meta.env.VITE_DASHBOARD_URL
  return (configured ? configured.replace(/\/$/, '') : 'http://localhost:5174') + '/'
})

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
