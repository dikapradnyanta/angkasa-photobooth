<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-6 relative overflow-hidden">
    <!-- Ambient glowing backdrop blobs -->

    <div class="w-full max-w-md rounded-[20px] bg-surface-container-lowest/90 backdrop-blur-xl border border-surface-container-high/70 shadow-soft-xl p-8 sm:p-10 relative z-10">
      <!-- Brand & Header -->
      <div class="text-center mb-8">
        <div class="w-14 h-14 rounded-2xl bg-primary-container text-on-primary flex items-center justify-center mx-auto mb-4 shadow-soft-sm">
          <span class="material-symbols-outlined text-[28px]">admin_panel_settings</span>
        </div>
        <h1 class="text-2xl font-light text-primary tracking-tight">Masuk Panel Admin</h1>
        <p class="text-xs text-on-surface-variant mt-1.5">Kelola sesi, preset, aset, dan status kiosk booth</p>
      </div>

      <!-- Login Form -->
      <form @submit.prevent="handleLogin" novalidate class="space-y-5">
        <div>
          <label for="login-email" class="block text-xs font-bold text-primary mb-2">Email / Username</label>
          <Input
            id="login-email"
            v-model="email"
            name="email"
            autocomplete="email"
            type="text"
            required
            placeholder="email admin"
            icon-left="mail"
            :error="fieldError('email')"
            @blur="touched.email = true"
          />
        </div>

        <div>
          <div class="flex items-center justify-between mb-2">
            <label for="login-password" class="text-xs font-bold text-primary">Kata Sandi</label>
            <a href="#" class="text-xs text-secondary hover:underline font-medium">Lupa sandi?</a>
          </div>
          <Input
            id="login-password"
            v-model="password"
            name="password"
            autocomplete="current-password"
            :type="showPassword ? 'text' : 'password'"
            required
            placeholder="••••••••"
            icon-left="lock"
            :error="fieldError('password')"
            @blur="touched.password = true"
          >
            <template #right>
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="text-on-surface-variant hover:text-primary"
              >
                <span class="material-symbols-outlined text-[18px]">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
              </button>
            </template>
          </Input>
        </div>

        <div class="flex items-center gap-2">
          <input
            id="remember"
            type="checkbox"
            v-model="rememberMe"
            class="rounded border-outline-variant text-secondary focus:ring-secondary"
          />
          <label for="remember" class="text-xs text-on-surface-variant cursor-pointer">Ingat saya di perangkat ini</label>
        </div>

        <button
          type="submit"
          :disabled="isLoading || isGoogleLoading"
          class="w-full py-3.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-md hover:shadow-soft-lg hover:scale-[1.01] transition-colors flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed"
        >
          <span v-if="isLoading" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
          <span>{{ isLoading ? 'Memverifikasi...' : 'Masuk ke Dashboard' }}</span>
        </button>
      </form>

      <!-- Divider -->
      <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center">
          <div class="w-full border-t border-surface-container-high"></div>
        </div>
        <div class="relative flex justify-center text-xs">
          <span class="bg-surface-container-lowest px-3 text-[11px] font-bold text-on-surface-variant">
            atau lanjutkan dengan
          </span>
        </div>
      </div>

      <!-- Google OAuth Button -->
      <button
        type="button"
        @click="handleGoogleLogin"
        :disabled="isLoading || isGoogleLoading"
        class="w-full py-3 px-4 rounded-full border border-surface-container-high bg-surface-container-lowest hover:bg-surface-container-low text-primary text-xs font-semibold shadow-soft-sm hover:shadow-soft-md hover:scale-[1.01] transition-colors flex items-center justify-center gap-3 disabled:opacity-60 disabled:cursor-not-allowed"
      >
        <span v-if="isGoogleLoading" class="material-symbols-outlined text-[18px] animate-spin text-secondary">progress_activity</span>
        <svg v-else class="w-4 h-4" viewBox="0 0 24 24">
          <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
          <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
          <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
          <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
        </svg>
        <span>{{ isGoogleLoading ? 'Menghubungkan Akun Google...' : 'Masuk dengan Google (OAuth 2.0)' }}</span>
      </button>

      <!-- Register Link -->
      <div class="text-center mt-5">
        <p class="text-xs text-on-surface-variant">
          Belum punya akun booth?
          <router-link to="/admin/daftar" class="text-secondary font-bold hover:underline ml-1">
            Daftar Operator
          </router-link>
        </p>
      </div>

      <!-- Back Link -->
      <div class="text-center mt-6 pt-5 border-t border-surface-container-high/60">
        <router-link to="/beranda" class="inline-flex items-center gap-1.5 text-xs text-on-surface-variant hover:text-primary transition-colors">
          <span class="material-symbols-outlined text-[16px]">arrow_back</span>
          <span>Kembali ke Beranda Publik</span>
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { showToast, adminAuth, fetchAdminProfile } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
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
