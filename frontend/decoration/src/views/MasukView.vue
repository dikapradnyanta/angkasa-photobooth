<template>
  <div class="min-h-dvh bg-surface text-on-surface flex flex-col items-center justify-between p-md sm:p-lg font-sans">

    <header class="w-full max-w-lg flex items-center gap-xs py-2">
      <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0">
        <AngkasaLogo :size="20" />
      </span>
      <div class="flex flex-col">
        <span class="font-sm text-sm text-on-surface font-semibold leading-tight">Angkasa</span>
        <span class="font-xs text-xs text-secondary leading-tight">Photobooth Cloud</span>
      </div>
    </header>

    <main class="w-full max-w-lg my-auto py-lg">
      <div class="bg-surface-container-lowest border border-rule rounded-md p-lg text-center shadow-[0_8px_30px_rgba(21,16,47,0.08)]">
        <div class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center mx-auto mb-md">
          <span class="material-symbols-outlined text-[32px]" aria-hidden="true">photo_camera</span>
        </div>
        <h1 class="font-xl text-xl text-on-surface font-semibold mb-xs">Buka Hasil Photomu</h1>
        <p class="font-xs text-xs text-on-surface-variant leading-relaxed mb-lg text-pretty">
          Tempel tautan unduhan dari QR di layar booth, atau masukkan kode sesi untuk membuka fotomu.
        </p>

        <form class="space-y-3" @submit.prevent="openLink">
          <label class="block text-left">
            <span class="text-xs font-semibold text-on-surface-variant">Tautan atau kode sesi</span>
            <input
              v-model="tokenInput"
              type="text"
              inputmode="url"
              autocomplete="off"
              placeholder="abc123xyz atau tautan /share/abc123xyz"
              class="mt-1 w-full min-h-11 px-md rounded-full border border-rule bg-surface text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-secondary"
            />
          </label>

          <p v-if="errorMessage" class="text-xs text-error text-left">{{ errorMessage }}</p>

          <button
            type="submit"
            :disabled="!tokenInput.trim()"
            class="w-full inline-flex items-center justify-center gap-xs min-h-11 px-lg rounded-full bg-primary-container text-on-primary-container font-xs text-xs font-semibold hover:bg-primary transition-colors disabled:opacity-50"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">link</span>
            <span>Buka Tautan</span>
          </button>
        </form>

        <div class="mt-lg space-y-2">
          <button
            v-if="isInstallable"
            type="button"
            @click="installApp"
            class="w-full inline-flex items-center justify-center gap-xs min-h-11 px-lg rounded-full bg-surface-container border border-rule text-on-surface font-xs text-xs font-semibold hover:bg-paper-2 transition-colors"
          >
            <span class="material-symbols-outlined text-[18px] text-secondary" aria-hidden="true">install_mobile</span>
            <span>Tambahkan ke Layar Utama</span>
          </button>

          <a
            :href="boothUrl"
            class="block text-center py-2 text-xs font-semibold text-secondary hover:underline transition-colors"
          >
            Kembali ke Beranda Booth
          </a>
        </div>

        <p class="mt-md text-[11px] text-on-surface-variant">
          Di iPhone: tekan Bagikan lalu "Add to Home Screen".
        </p>
      </div>
    </main>

    <footer class="w-full max-w-lg text-center py-md font-xs text-xs text-on-surface-variant border-t border-rule">
      &copy; 2026 Angkasa Photobooth. Foto tersimpan aman secara privat selama 24 jam.
    </footer>
  </div>
</template>

<script setup>
/**
 * MasukView — entry point PWA.
 *
 * Aplikasi yang di-install dari layar utama dibuka tanpa query string, jadi
 * butuh layar ini: tempel tautan/kode sesi, atau tombol install.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { appUrl, stripTrailingSlash } from '@/config/urls'
import { promptInstall, usePwaInstall } from '@/composables/usePwaInstall'
import { showToast } from '@/composables/usePhotobooth'
import AngkasaLogo from '@shared/components/AngkasaLogo.vue'

const router = useRouter()
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))
const { isInstallable } = usePwaInstall()

const tokenInput = ref('')
const errorMessage = ref('')

// Terima kode sesi mentah maupun tautan penuh (…/share/TOKEN atau ?share_token=TOKEN).
function extractToken(value) {
  const raw = value.trim()
  if (!raw) return ''

  if (/^[A-Za-z0-9_-]+$/.test(raw)) return raw

  try {
    const url = new URL(raw)
    const fromPath = url.pathname.match(/\/share\/([^/?#]+)/)
    if (fromPath) return fromPath[1]
    return url.searchParams.get('share_token') || ''
  } catch {
    const match = raw.match(/\/share\/([^/?#]+)/)
    return match ? match[1] : ''
  }
}

function openLink() {
  const token = extractToken(tokenInput.value)
  if (!token) {
    errorMessage.value = 'Tautan atau kode sesi tidak dikenali.'
    return
  }

  errorMessage.value = ''
  router.push({ name: 'share-download', params: { token } })
}

async function installApp() {
  const accepted = await promptInstall()
  if (!accepted) showToast('Aplikasi belum diinstalled.', 'error')
}
</script>
