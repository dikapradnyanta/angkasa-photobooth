<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-lg">
    <article class="w-full max-w-[420px] bg-surface-container-lowest border border-rule rounded-md p-xl shadow-card flex flex-col items-center text-center gap-lg">
      <div class="w-14 h-14 rounded-md bg-paper-2 text-secondary flex items-center justify-center">
        <span class="material-symbols-outlined text-[28px]">{{ hasError ? 'error' : 'progress_activity' }}</span>
      </div>
      <div class="flex flex-col gap-xs">
        <h1 class="text-2xl text-on-surface">
          {{ hasError ? 'Login Google Gagal' : 'Memproses Login Google' }}
        </h1>
        <p class="text-sm text-on-surface-variant max-w-prose text-pretty">
          {{ hasError ? 'Silakan coba lagi dari halaman masuk admin.' : 'Menyiapkan sesi admin kamu, mohon tunggu...' }}
        </p>
      </div>
    </article>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { adminAuth, clearAdminProfile, fetchAdminProfile, showToast } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'

const route = useRoute()
const router = useRouter()
const hasError = ref(false)

function fail(error) {
  hasError.value = true
  clearAdminProfile()
  localStorage.removeItem('angkasa_admin_token')
  if (error?.status === 429 || error?.status >= 500) {
    router.replace({ name: 'auth-error', query: { code: String(error.status), message: error.message } })
    return
  }
  router.replace({ name: 'admin-login', query: { error: 'google_callback_failed' } })
}

function safeRedirect() {
  const raw = route.query.redirect
  if (typeof raw !== 'string' || !raw.startsWith('/admin/') || raw === '/admin/login') {
    return '/admin/ringkasan'
  }
  if (router.resolve(raw).name === 'not-found') {
    return '/admin/ringkasan'
  }
  return raw
}

onMounted(async () => {
  const code = typeof route.query.code === 'string' ? route.query.code : ''
  const state = typeof route.query.state === 'string' ? route.query.state : ''
  if (!code || !state) {
    fail()
    return
  }

  try {
    await dashboardApi.exchangeHandoff({ code, state, audience: 'dashboard' })
  } catch (error) {
    console.warn('Failed to exchange handoff code:', error)
    fail(error)
    return
  }

  adminAuth.value.isAuthenticated = true
  adminAuth.value.profileLoaded = false

  try {
    await fetchAdminProfile()
    showToast('Login Google berhasil.')
    router.replace(safeRedirect())
  } catch (error) {
    fail(error)
  }
})
</script>
