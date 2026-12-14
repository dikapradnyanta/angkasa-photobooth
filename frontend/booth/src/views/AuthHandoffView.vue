<template>
  <div class="min-h-screen bg-surface flex flex-col items-center justify-center gap-xl p-xl text-center">
    <div class="flex items-center gap-sm">
      <span class="w-9 h-9 rounded-full bg-surface-container-lowest border border-rule flex items-center justify-center shrink-0">
        <AngkasaLogo :size="20" />
      </span>
      <span class="text-sm font-semibold text-on-surface">Angkasa Photostudio Kiosk</span>
    </div>

    <div class="kiosk-card w-full max-w-sm p-2xl flex flex-col items-center gap-md">
      <div
        class="w-14 h-14 rounded-full flex items-center justify-center"
        :class="status === 'error' ? 'bg-error-container text-error' : 'bg-secondary-fixed text-secondary'"
      >
        <span
          class="material-symbols-outlined text-[30px]"
          :class="status === 'error' ? '' : 'animate-spin'"
        >{{ status === 'error' ? 'error' : 'progress_activity' }}</span>
      </div>
      <div class="flex flex-col gap-2xs">
        <h1 class="text-title font-semibold text-on-surface">
          {{ status === 'error' ? 'Gagal membuka kiosk' : 'Menyiapkan kiosk…' }}
        </h1>
        <p class="text-sm text-on-surface-variant">{{ message }}</p>
      </div>
      <a v-if="status === 'error'" :href="dashboardUrl" class="kiosk-btn kiosk-btn--primary kiosk-btn--lg">
        <span class="material-symbols-outlined text-[18px]">login</span>
        <span>Kembali ke Dashboard</span>
      </a>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { boothApi } from '@/api/boothApi'
import AngkasaLogo from '@/components/AngkasaLogo.vue'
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
