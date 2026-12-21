<template>
  <AuthShell>
    <template #form>
      <header class="flex flex-col items-center text-center gap-2xs">
        <h1 class="text-3xl text-on-surface">Selamat datang kembali!</h1>
        <p class="text-sm text-on-surface-variant">Masuk untuk mengelola bilik booth, preset, dan sesi.</p>
      </header>

      <form class="flex flex-col gap-sm" @submit.prevent="handleLogin" novalidate>
        <Input
          id="login-email"
          v-model="email"
          name="email"
          autocomplete="email"
          type="text"
          required
          placeholder="Email admin"
          :error="fieldError('email')"
          @blur="touched.email = true"
        />

        <Input
          id="login-password"
          v-model="password"
          name="password"
          autocomplete="current-password"
          :type="showPassword ? 'text' : 'password'"
          required
          placeholder="Kata sandi"
          :error="fieldError('password')"
          @blur="touched.password = true"
        >
          <template #right>
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="text-xs text-on-surface-variant hover:text-on-surface font-medium whitespace-nowrap"
            >
              {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
            </button>
          </template>
        </Input>

        <div class="flex items-center justify-between pt-2xs pb-xs">
          <label class="inline-flex items-center gap-xs cursor-pointer">
            <input
              type="checkbox"
              v-model="rememberMe"
              class="w-4 h-4 rounded-sm border-rule text-secondary focus:ring-focus"
            />
            <span class="text-xs text-on-surface-variant">Ingat saya</span>
          </label>
          <a href="#" class="text-xs text-secondary font-medium hover:underline">Lupa sandi?</a>
        </div>

        <button
          type="submit"
          :disabled="isLoading || isGoogleLoading"
          class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary active:scale-[0.98] transition-all duration-micro disabled:opacity-60 disabled:cursor-not-allowed"
        >
          <span v-if="isLoading" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
          <span class="text-sm">{{ isLoading ? 'Memverifikasi...' : 'Masuk' }}</span>
          <span v-if="!isLoading" class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
        </button>
      </form>

      <div class="flex items-center gap-sm">
        <span class="h-px flex-1 bg-rule"></span>
        <span class="text-xs text-on-surface-variant">atau</span>
        <span class="h-px flex-1 bg-rule"></span>
      </div>

      <button
        type="button"
        @click="handleGoogleLogin"
        :disabled="isLoading || isGoogleLoading"
        class="w-full inline-flex items-center justify-center gap-xs min-h-12 px-md py-sm rounded-full bg-paper-2/60 border border-rule text-on-surface hover:bg-paper-2 active:scale-[0.98] transition-all duration-micro disabled:opacity-60 disabled:cursor-not-allowed"
      >
        <span v-if="isGoogleLoading" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
        <svg v-else class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
          <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
          <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
          <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
          <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
        </svg>
        <span class="text-sm">{{ isGoogleLoading ? 'Menghubungkan...' : 'Lanjutkan dengan Google' }}</span>
      </button>

      <p class="text-center text-xs text-on-surface-variant">
        Belum punya akun? <router-link to="/admin/daftar" class="text-secondary font-semibold hover:underline">Daftar sekarang</router-link>
      </p>
    </template>
  </AuthShell>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { showToast, adminAuth, fetchAdminProfile } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import AuthShell from '@/components/auth/AuthShell.vue'
import Input from '@/components/ui/Input.vue'

const router = useRouter()
const route = useRoute()
const email = ref('')
const password = ref('')
const showPassword = ref(false)
const rememberMe = ref(true)
const isLoading = ref(false)
const isGoogleLoading = ref(false)
const touched = ref({ email: false, password: false })
const submitAttempted = ref(false)
const errors = computed(() => ({
  email: email.value.trim() ? '' : 'Email atau username wajib diisi.',
  password: password.value ? '' : 'Kata sandi wajib diisi.'
}))

function fieldError(field) {
  return touched.value[field] || submitAttempted.value ? errors.value[field] : ''
}

if (route.query.error === 'google_cancelled') {
  showToast('Login Google dibatalkan.', 'info')
} else if (route.query.error === 'account_inactive') {
  showToast('Akun admin Anda dinonaktifkan. Hubungi pengelola sistem.', 'error')
} else if (route.query.error === 'not_authorized') {
  const emailQuery = route.query.email ? ` (${route.query.email})` : ''
  showToast(`Akun Google${emailQuery} tidak terdaftar sebagai admin.`, 'error')
} else if (route.query.error === 'google_callback_failed') {
  showToast('Login Google gagal. Silakan coba lagi.', 'error')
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

async function handleLogin() {
  submitAttempted.value = true
  if (errors.value.email || errors.value.password) return
  isLoading.value = true
  try {
    const data = await dashboardApi.login({
      email: email.value,
      password: password.value
    })
    adminAuth.value.isAuthenticated = true
    adminAuth.value.profileLoaded = false
    try {
      await fetchAdminProfile()
    } catch {
      adminAuth.value.user = data.admin || null
      adminAuth.value.profileLoaded = Boolean(data.admin)
    }
    showToast(adminAuth.value.user?.name ? `Selamat datang kembali, ${adminAuth.value.user.name}!` : 'Login berhasil.')
    router.push(safeRedirect())
  } catch (err) {
    if (err.status === 429 || err.status >= 500) {
      router.push({ name: 'auth-error', query: { code: String(err.status), message: err.message } })
      return
    }
    showToast(err.message || 'Login gagal. Silakan coba lagi.', 'error')
  } finally {
    isLoading.value = false
  }
}

function handleGoogleLogin() {
  isGoogleLoading.value = true
  try {
    window.location.href = dashboardApi.getGoogleLoginUrl()
  } finally {
    isGoogleLoading.value = false
  }
}

onMounted(() => {
  isLoading.value = false
  isGoogleLoading.value = false
})
</script>
