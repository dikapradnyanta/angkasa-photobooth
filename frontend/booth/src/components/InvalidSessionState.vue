<template>
  <div class="min-h-screen bg-surface flex flex-col items-center justify-center p-6 text-center select-none relative overflow-hidden">
    <!-- Ambient glowing backdrop blobs -->
    <div class="absolute -top-32 -left-32 w-80 h-80 bg-secondary-fixed/40 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-80 h-80 bg-primary-fixed/30 rounded-full blur-[120px] pointer-events-none"></div>

    <div class="w-full max-w-md p-8 sm:p-10 rounded-3xl bg-surface-container-lowest/90 backdrop-blur-xl border border-surface-container-high/70 shadow-soft-xl relative z-10 flex flex-col items-center">
      <!-- Engaging Pinterest-Style Graphic Illustration -->
      <div class="relative w-36 h-36 mb-6 flex items-center justify-center">
        <!-- Background circular badge -->
        <div class="absolute inset-0 rounded-full bg-secondary-fixed/50 animate-pulse"></div>
        
        <!-- Custom Vector Illustration: Broken Photostrip with Cat Ghost -->
        <svg class="w-32 h-32 relative z-10 drop-shadow-md" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
          <!-- Film Strip Card tilted -->
          <rect x="22" y="16" width="46" height="88" rx="8" fill="#15102f" stroke="#e2dfff" stroke-width="2.5" transform="rotate(-6 22 16)"/>
          <rect x="28" y="24" width="34" height="22" rx="4" fill="#2a2545" transform="rotate(-6 28 24)"/>
          <rect x="31" y="52" width="34" height="22" rx="4" fill="#2a2545" transform="rotate(-6 31 52)"/>
          
          <!-- Cute Detective Cat with Magnifying Glass -->
          <circle cx="76" cy="68" r="24" fill="#ffffff" stroke="#15102f" stroke-width="3"/>
          <polygon points="56,54 62,36 72,50" fill="#ffffff" stroke="#15102f" stroke-width="3" stroke-linejoin="round"/>
          <polygon points="59,51 63,40 69,48" fill="#fda4af"/>
          <polygon points="80,50 90,36 96,54" fill="#ffffff" stroke="#15102f" stroke-width="3" stroke-linejoin="round"/>
          <polygon points="83,48 89,40 93,51" fill="#fda4af"/>
          
          <!-- Eyes & Blushing -->
          <ellipse cx="68" cy="66" rx="3.5" ry="5" fill="#15102f"/>
          <ellipse cx="84" cy="66" rx="3.5" ry="5" fill="#15102f"/>
          <ellipse cx="62" cy="72" rx="4.5" ry="2.5" fill="#f43f5e" opacity="0.7"/>
          <ellipse cx="90" cy="72" rx="4.5" ry="2.5" fill="#f43f5e" opacity="0.7"/>
          <path d="M73 72 Q76 75 79 72" stroke="#15102f" stroke-width="2.5" stroke-linecap="round"/>

          <!-- Question marks floating -->
          <text x="88" y="32" font-family="'Plus Jakarta Sans', sans-serif" font-weight="900" font-size="18" fill="#5854a6">?</text>
          <text x="18" y="30" font-family="'Plus Jakarta Sans', sans-serif" font-weight="900" font-size="14" fill="#ec4899">✦</text>
        </svg>
      </div>

      <!-- Title & Message -->
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container/60 text-on-error-container text-[11px] font-bold uppercase tracking-wider mb-3">
        <span class="material-symbols-outlined text-[14px]">link_off</span>
        <span>Kode Sesi Tidak Ditemukan</span>
      </span>

      <h1 class="text-2xl font-light text-primary tracking-tight mb-2">
        Ups, Belum Ada Sesi Foto!
      </h1>
      
      <p class="text-xs text-on-surface-variant leading-relaxed max-w-xs mb-6">
        Halaman dekorasi memerlukan sesi aktif dari bilik photobooth. Pindai kode QR di layar booth atau masukkan kode sesi secara manual di bawah.
      </p>

      <!-- Manual Session Input -->
      <form @submit.prevent="submitSessionCode" class="w-full space-y-3 mb-6">
        <div class="relative">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">key</span>
          <input
            v-model="manualCode"
            type="text"
            placeholder="cth: ANGKASA-ABC123"
            class="w-full pl-10 pr-4 py-3 rounded-2xl bg-surface border border-surface-container-high text-xs font-mono font-bold uppercase tracking-wider text-primary placeholder:text-outline focus:outline-none focus:border-secondary focus:ring-2 focus:ring-secondary/20 transition-all text-center"
          />
        </div>

        <button
          type="submit"
          :disabled="!manualCode.trim()"
          class="btn-primary w-full disabled:opacity-40"
        >
          <span class="material-symbols-outlined text-[18px]">check_circle</span>
          <span>Buka Dekorasi Sesi</span>
        </button>
      </form>

      <!-- Secondary Quick Help Links -->
      <div class="w-full pt-4 border-t border-surface-container-high/60 space-y-2 text-xs">
        <button
          type="button"
          @click="startDemoSession"
          class="w-full py-2.5 rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-primary font-bold text-xs transition-colors flex items-center justify-center gap-2"
        >
          <span class="material-symbols-outlined text-[16px]">play_circle</span>
          <span>Coba Mode Demo (Simulasi)</span>
        </button>

        <a
          href="/"
          class="block py-2 text-on-surface-variant hover:text-primary transition-colors text-[11px] font-semibold"
        >
          ← Kembali ke Halaman Utama Angkasa
        </a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()
const manualCode = ref('')

const emit = defineEmits(['start-demo', 'session-resolved'])

function submitSessionCode() {
  const code = manualCode.value.trim().toUpperCase()
  if (code) {
    emit('session-resolved', code)
    router.push({ path: '/editor', query: { session: code } })
  }
}

function startDemoSession() {
  const demoCode = 'ANGKASA-DEMO' + Math.floor(100 + Math.random() * 900)
  emit('start-demo', demoCode)
  router.push({ path: '/editor', query: { session: demoCode, demo: 'true' } })
}
</script>

<style scoped>
.btn-primary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 20px;
  border-radius: 9999px;
  font-weight: 700;
  font-size: 13px;
  color: #ffffff;
  background: #2a2545;
  border: none;
  cursor: pointer;
  transition: all 0.15s;
}
.btn-primary:active { transform: scale(0.97); }
</style>
