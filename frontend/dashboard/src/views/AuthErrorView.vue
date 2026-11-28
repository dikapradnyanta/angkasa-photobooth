<template>
  <div class="min-h-screen bg-[#0c091d] flex items-center justify-center p-4 sm:p-6 relative overflow-hidden select-none font-sans text-on-primary">
    <!-- Ambient glowing celestial blobs & clouds -->

    <!-- Main Card Container ala Pinterest Showcase Card -->
    <div class="w-full max-w-2xl rounded-[36px] bg-gradient-to-b from-[#1b153b]/90 to-[#120d2a]/95 backdrop-blur-2xl border border-surface-container-lowest/10 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.7)] p-6 sm:p-10 relative z-10 flex flex-col items-center text-center overflow-hidden">
      
      <!-- Top Subtle Status Pill -->
      <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-surface-container-lowest/5 border border-surface-container-lowest/10 text-xs font-semibold text-secondary-fixed mb-4 backdrop-blur-md">
        <span class="w-2 h-2 rounded-full bg-warning animate-ping"></span>
        <span>{{ statusLabel }}</span>
      </div>

      <!-- Hero Visual: Big 3D Bold "404" / "429" with Cute Fluffy Monster in the center -->
      <div class="relative w-full max-w-md h-56 sm:h-64 flex items-center justify-center my-2">
        <!-- Huge 3D Typography "4" and "4" / "9" in the background -->
        <div class="absolute inset-0 flex items-center justify-between px-2 sm:px-6 pointer-events-none">
          <span class="text-7xl sm:text-9xl font-black tracking-tighter text-on-primary/15 select-none drop-shadow-2xl">
            {{ errorCode.slice(0, 1) }}
          </span>
          <span class="text-7xl sm:text-9xl font-black tracking-tighter text-on-primary/15 select-none drop-shadow-2xl">
            {{ errorCode.slice(1) }}
          </span>
        </div>

        <!-- Fluffy Mascot Character (SVG Vector Cute Blue Fur Monster) -->
        <svg aria-hidden="true" class="w-48 sm:w-56 h-48 sm:h-56 relative z-10 drop-shadow-[0_20px_35px_rgba(0,0,0,0.6)] animate-float" viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
          <!-- Fluffy Cloud Under Feet -->
          <ellipse cx="80" cy="148" rx="45" ry="8" fill="rgba(0,0,0,0.4)" filter="blur(4px)"/>
          <ellipse cx="80" cy="145" rx="35" ry="6" fill="#38bdf8" opacity="0.3"/>

          <!-- Monster Body (Fluffy Blue Round Body) -->
          <path d="M42 120 C32 105 32 60 48 42 C64 25 96 25 112 42 C128 60 128 105 118 120 C110 132 50 132 42 120 Z" fill="#38bdf8"/>
          <!-- Shading & Texture Fur Highlight -->
          <path d="M48 42 C64 25 96 25 112 42 C124 56 126 90 120 115 C114 90 105 45 68 40 C56 38 50 40 48 42 Z" fill="#7dd3fc" opacity="0.6"/>

          <!-- Monster Horns / Cute Ears -->
          <ellipse cx="48" cy="36" rx="6" ry="12" fill="#0284c7" transform="rotate(-25 48 36)"/>
          <ellipse cx="112" cy="36" rx="6" ry="12" fill="#0284c7" transform="rotate(25 112 36)"/>

          <!-- Big Cute Confused Eyes -->
          <circle cx="65" cy="62" r="13" class="fill-on-primary"/>
          <circle cx="95" cy="62" r="13" class="fill-on-primary"/>
          <!-- Pupils looking up / confused -->
          <circle cx="67" cy="59" r="6" fill="#0f172a"/>
          <circle cx="97" cy="59" r="6" fill="#0f172a"/>
          <circle cx="65" cy="57" r="2.5" class="fill-on-primary"/>
          <circle cx="95" cy="57" r="2.5" class="fill-on-primary"/>

          <!-- Little Eyebrows (Confused slant) -->
          <path d="M56 46 Q66 50 72 45" stroke="#0369a1" stroke-width="3" stroke-linecap="round"/>
          <path d="M88 45 Q94 50 104 46" stroke="#0369a1" stroke-width="3" stroke-linecap="round"/>

          <!-- Cute Mouth (O-shaped Confused) -->
          <ellipse cx="80" cy="82" rx="7" ry="9" fill="#0c4a6e"/>
          <path d="M76 86 Q80 89 84 86" stroke="#f43f5e" stroke-width="2.5" fill="#f43f5e"/>

          <!-- Rosy Cheeks -->
          <ellipse cx="50" cy="74" rx="7" ry="4" fill="#f472b6" opacity="0.7"/>
          <ellipse cx="110" cy="74" rx="7" ry="4" fill="#f472b6" opacity="0.7"/>

          <!-- Little Hand Scratching Head (Confused gesture) -->
          <path d="M116 80 C128 70 134 48 118 40 C114 38 108 44 112 48" stroke="#38bdf8" stroke-width="8" stroke-linecap="round" fill="none"/>
          <circle cx="114" cy="42" r="6" fill="#0284c7"/>

          <!-- Left Cute Hand -->
          <circle cx="40" cy="85" r="7" fill="#0284c7"/>

          <!-- Feet -->
          <ellipse cx="62" cy="132" rx="10" ry="6" fill="#0284c7"/>
          <ellipse cx="98" cy="132" rx="10" ry="6" fill="#0284c7"/>
        </svg>
      </div>

      <!-- Typography Header inspired by Pinterest: "Oops, I think we're lost" -->
      <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-on-primary mb-2">
        {{ headerTitle }}
      </h1>
      
      <div class="mb-8 max-w-md">
        <p class="text-xs sm:text-sm text-rule/80 leading-relaxed">
          {{ headerDescription }}
        </p>
        <p
          v-if="apiMessage && apiMessage !== headerDescription"
          class="mt-2 text-[11px] text-rule/70 break-words"
        >
          Pesan server: {{ apiMessage }}
        </p>
      </div>

      <!-- Primary & Secondary Interactive Action Buttons -->
      <div class="flex flex-col sm:flex-row items-center justify-center gap-3 w-full max-w-sm">
        <router-link
          to="/admin/login"
          class="w-full sm:w-auto flex-1 py-3.5 px-6 rounded-full bg-surface-container-lowest text-primary font-bold text-xs shadow-soft-lg hover:bg-surface-container hover:scale-[1.02] active:scale-95 transition-colors flex items-center justify-center gap-2 cursor-pointer"
        >
          <span class="material-symbols-outlined text-[18px]">login</span>
          <span>Kembali ke Login</span>
        </router-link>

        <a
          href="/beranda"
          class="w-full sm:w-auto flex-1 py-3.5 px-6 rounded-full bg-surface-container-lowest/10 hover:bg-surface-container-lowest/15 text-on-primary font-semibold text-xs border border-surface-container-lowest/15 hover:scale-[1.02] active:scale-95 transition-colors flex items-center justify-center gap-2 cursor-pointer"
        >
          <span class="material-symbols-outlined text-[18px]">home</span>
          <span>Halaman Utama</span>
        </a>
      </div>

      <!-- Quick Tips Pill -->
      <p class="mt-8 text-[11px] text-rule/80">
        {{ quickTip }}
      </p>
    </div>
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
  if (errorCode.value.startsWith('5')) return `Kesalahan Server (${errorCode.value})`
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
    return 'Server sedang mengalami gangguan. Permintaanmu belum dapat diproses, silakan coba beberapa saat lagi.'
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

<style scoped>
@keyframes float {
  0%, 100% {
    transform: translateY(0px) rotate(0deg);
  }
  50% {
    transform: translateY(-8px) rotate(1deg);
  }
}

.animate-float {
  animation: float 4s ease-in-out infinite;
}
</style>
