<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-lg">
    <article class="w-full max-w-[540px] bg-surface-container-lowest border border-rule rounded-md p-xl shadow-card flex flex-col items-center text-center gap-lg">
      <div class="inline-flex items-center gap-xs px-sm py-2xs rounded-full bg-paper-2 border border-rule text-on-surface-variant text-xs">
        <span class="w-1.5 h-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
        {{ statusLabel }}
      </div>

      <!-- Angka besar + maskot -->
      <div class="relative w-full py-md flex items-center justify-center">
        <div
          aria-hidden="true"
          class="select-none text-display text-paper-3 flex items-center justify-center gap-6 tracking-tight"
        >
          <span>{{ errorCode.slice(0, 1) }}</span>
          <span>{{ errorCode.slice(1) }}</span>
        </div>
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
          <svg
            width="136"
            height="148"
            viewBox="0 0 136 148"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            role="img"
            aria-label="Maskot AngkasaBooth kebingungan"
          >
            <defs>
              <linearGradient id="ab-mascot-body" x1="36" y1="26" x2="102" y2="128" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#56C8FF" />
                <stop offset="65%" stop-color="#2FA8F6" />
                <stop offset="100%" stop-color="#1E87DC" />
              </linearGradient>
            </defs>

            <ellipse cx="68" cy="138" rx="34" ry="6" fill="#15102F" fill-opacity="0.12" />
            <ellipse cx="53" cy="127" rx="11" ry="6.5" fill="#1B7ED1" />
            <ellipse cx="83" cy="127" rx="11" ry="6.5" fill="#1872C2" />

            <path d="M35 80C26 78 23 86 28 92C32 97 38 93 40 87Z" fill="#2CA3F2" />

            <path d="M44 38C36 27 33 17 38 14C43 11 52 21 54 32Z" fill="#2B9AE8" />
            <path d="M90 36C96 25 97 15 92 13C87 11 80 21 79 32Z" fill="#1F88DA" />

            <rect x="33" y="28" width="70" height="98" rx="35" fill="url(#ab-mascot-body)" />
            <path d="M45 46C49 36 59 32 69 33" stroke="#9BE2FF" stroke-width="4" stroke-linecap="round" opacity="0.65" />

            <path d="M98 79C112 72 114 48 102 35C97 30 90 29 87 33C84 37 89 43 93 46C101 53 99 66 92 71Z" fill="#2FA8F6" />
            <circle cx="89" cy="34" r="6" fill="#56C8FF" />

            <path d="M47 47C51 44 56 44 60 46" stroke="#15102F" stroke-width="2.5" stroke-linecap="round" />
            <path d="M74 46C78 44 83 44 87 47" stroke="#15102F" stroke-width="2.5" stroke-linecap="round" />

            <circle cx="55" cy="61" r="11.5" fill="#FFFFFF" />
            <circle cx="79" cy="61" r="11.5" fill="#FFFFFF" />
            <circle cx="56.5" cy="60" r="6" fill="#15102F" />
            <circle cx="77.5" cy="60" r="6" fill="#15102F" />
            <circle cx="54.5" cy="57.5" r="2.2" fill="#FFFFFF" />
            <circle cx="75.5" cy="57.5" r="2.2" fill="#FFFFFF" />

            <ellipse cx="43" cy="75" rx="5.5" ry="3.2" fill="#FF7EA8" opacity="0.85" />
            <ellipse cx="91" cy="75" rx="5.5" ry="3.2" fill="#FF7EA8" opacity="0.85" />

            <ellipse cx="67" cy="83" rx="6" ry="7.5" fill="#15102F" />
            <path d="M63 86.5C64.5 84 69.5 84 71 86.5C70 89 64 89 63 86.5Z" fill="#FF7A9A" />
          </svg>
        </div>
      </div>

      <div class="flex flex-col gap-xs">
        <h1 class="text-2xl text-on-surface">{{ headerTitle }}</h1>
        <p class="text-sm text-on-surface-variant max-w-[40ch] text-pretty">
          {{ headerDescription }}
        </p>
        <p v-if="apiMessage && apiMessage !== headerDescription" class="text-xs text-on-surface-variant break-words">
          Pesan server: {{ apiMessage }}
        </p>
      </div>

      <div class="flex flex-wrap items-center justify-center gap-sm pt-2xs">
        <router-link
          to="/admin/login"
          class="inline-flex items-center justify-center gap-xs min-h-11 px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
          <span class="text-sm">Kembali ke Login</span>
        </router-link>
        <router-link
          to="/beranda"
          class="inline-flex items-center justify-center gap-xs min-h-11 px-lg py-sm rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
          <span class="text-sm">Halaman Utama</span>
        </router-link>
      </div>

      <p class="w-full pt-md border-t border-rule text-xs text-on-surface-variant">
        {{ quickTip }}
      </p>
    </article>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const props = defineProps({
  code: { type: [String, Number], default: '' },
  message: { type: String, default: '' }
})

const route = useRoute()

const errorCode = computed(() => String(props.code || route.query.code || '500'))
const apiMessage = computed(() => {
  if (props.message) return props.message
  return typeof route.query.message === 'string' ? route.query.message : ''
})

const statusLabel = computed(() => {
  if (errorCode.value === '404') return 'Halaman Tidak Ditemukan (404)'
  if (errorCode.value === '429') return 'Batas Akses Tercapai (429)'
  if (errorCode.value.startsWith('5')) return `Gangguan Koneksi · ${errorCode.value}`
  if (errorCode.value === '401' || errorCode.value === '403') return `Akses Ditolak (${errorCode.value})`
  if (errorCode.value.startsWith('4')) return `Permintaan Tidak Valid (${errorCode.value})`
  return `Terjadi Kesalahan (${errorCode.value})`
})

const headerTitle = computed(() => {
  if (errorCode.value === '404') return 'Oops, kamu tersesat di Angkasa!'
  if (errorCode.value === '429') return 'Oops, terlalu banyak percobaan masuk!'
  if (errorCode.value.startsWith('5')) return 'Oops, server sedang bermasalah!'
  if (errorCode.value.startsWith('4')) return 'Oops, permintaan tidak dapat diproses!'
  return 'Oops, terjadi kesalahan!'
})

const headerDescription = computed(() => {
  if (errorCode.value === '404') {
    return 'Halaman yang kamu cari sepertinya sudah dipindahkan atau belum tersedia di bilik studio kami.'
  }
  if (errorCode.value === '429') {
    return 'Demi keamanan akun bilik fotomu, sistem membatasi permintaan login sementara. Tarik napas sejenak dan coba masuk 1-2 menit lagi ya!'
  }
  if (errorCode.value.startsWith('5')) {
    return 'Permintaan autentikasi belum dapat diproses karena gangguan sementara pada server. Silakan coba beberapa saat lagi.'
  }
  if (errorCode.value === '401' || errorCode.value === '403') {
    return 'Kamu tidak memiliki akses ke halaman ini. Silakan masuk kembali dengan akun yang sesuai.'
  }
  return 'Permintaan tidak dapat diproses saat ini. Silakan periksa kembali atau coba beberapa saat lagi.'
})

const quickTip = computed(() => {
  if (errorCode.value === '429') return 'Tunggu 1 menit jika terkena pembatasan frekuensi login (Rate Limit).'
  if (errorCode.value.startsWith('5')) return 'Jika masalah berlanjut, hubungi pengelola sistem.'
  if (errorCode.value === '404') return 'Periksa kembali URL atau kembali ke halaman utama.'
  return 'Silakan coba lagi beberapa saat lagi.'
})
</script>
