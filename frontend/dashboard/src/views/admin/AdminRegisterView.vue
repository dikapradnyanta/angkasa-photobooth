<template>
  <AuthShell reverse>
    <template #form>
      <header class="flex flex-col items-center text-center gap-2xs">
        <h1 class="text-3xl text-on-surface">Daftar akun operator</h1>
        <p class="text-sm text-on-surface-variant">Siapkan bilik photobooth dan mulai pantau sesi dalam hitungan menit.</p>
      </header>

      <form class="flex flex-col gap-sm" @submit.prevent="handleRegister" novalidate>
        <Input
          id="register-name"
          v-model="name"
          name="name"
          autocomplete="name"
          type="text"
          required
          placeholder="Nama lengkap operator"
          :error="fieldError('name')"
          @blur="touched.name = true"
        />

        <Input
          id="register-email"
          v-model="email"
          name="email"
          autocomplete="email"
          type="email"
          required
          placeholder="Email studio"
          :error="fieldError('email')"
          @blur="touched.email = true"
        />

        <Input
          id="register-password"
          v-model="password"
          name="password"
          autocomplete="new-password"
          :type="showPassword ? 'text' : 'password'"
          required
          placeholder="Kata sandi (min. 6 karakter)"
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

        <Input
          id="register-confirm-password"
          v-model="confirmPassword"
          name="confirmPassword"
          autocomplete="new-password"
          :type="showPassword ? 'text' : 'password'"
          required
          placeholder="Ulangi kata sandi"
          :error="fieldError('confirmPassword')"
          @blur="touched.confirmPassword = true"
        />

        <button
          type="submit"
          :disabled="isLoading || isGoogleLoading"
          class="mt-xs w-full inline-flex items-center justify-center gap-xs min-h-12 px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary active:scale-[0.98] transition-all duration-micro disabled:opacity-60 disabled:cursor-not-allowed"
        >
          <span v-if="isLoading" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
          <span class="text-sm">{{ isLoading ? 'Mendaftarkan...' : 'Daftar Sekarang' }}</span>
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
        <span class="text-sm">{{ isGoogleLoading ? 'Menghubungkan...' : 'Daftar dengan Google' }}</span>
      </button>

      <p class="text-center text-xs text-on-surface-variant">
        Sudah punya akun? <router-link to="/admin/login" class="text-secondary font-semibold hover:underline">Masuk di sini</router-link>
      </p>
    </template>
  </AuthShell>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { showToast, adminAuth, fetchAdminProfile } from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import AuthShell from '@/components/auth/AuthShell.vue'
import Input from '@/components/ui/Input.vue'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const showPassword = ref(false)
const isLoading = ref(false)
const isGoogleLoading = ref(false)
const touched = ref({ name: false, email: false, password: false, confirmPassword: false })
const submitAttempted = ref(false)
const errors = computed(() => ({
  name: name.value.trim() ? '' : 'Nama lengkap wajib diisi.',
  email: !email.value.trim() ? 'Email wajib diisi.' : /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()) ? '' : 'Format email tidak valid.',
  password: password.value.length >= 6 ? '' : 'Kata sandi minimal 6 karakter.',
  confirmPassword: !confirmPassword.value ? 'Konfirmasi kata sandi wajib diisi.' : confirmPassword.value === password.value ? '' : 'Konfirmasi kata sandi tidak cocok.'
}))

function fieldError(field) {
  return touched.value[field] || submitAttempted.value ? errors.value[field] : ''
}

async function handleRegister() {
  submitAttempted.value = true
  if (Object.values(errors.value).some(Boolean)) return

  isLoading.value = true
  try {
    const data = await dashboardApi.register({
      name: name.value,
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
    showToast(adminAuth.value.user?.name ? `Selamat datang, ${adminAuth.value.user.name}!` : 'Registrasi berhasil!')
    router.push('/admin/ringkasan')
  } catch (err) {
    showToast(err.message || 'Registrasi gagal. Silakan coba lagi.', 'error')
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
