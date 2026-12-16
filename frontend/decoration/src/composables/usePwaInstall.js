/**
 * PWA install support: daftarkan service worker dan tangkap event install prompt.
 * Tidak menambah dependency; memakai API browser bawaan.
 */
import { ref } from 'vue'

const deferredPrompt = ref(null)
const isInstallable = ref(false)
const isInstalled = ref(false)

export function usePwaInstall() {
  return { deferredPrompt, isInstallable, isInstalled }
}

export async function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) return
  if (import.meta.env.DEV) return

  try {
    await navigator.serviceWorker.register('/sw.js', { scope: '/' })
  } catch (error) {
    console.warn('Service worker gagal didaftarkan:', error)
  }
}

export function watchInstallPrompt() {
  if (typeof window === 'undefined') return

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    deferredPrompt.value = event
    isInstallable.value = true
  })

  window.addEventListener('appinstalled', () => {
    deferredPrompt.value = null
    isInstallable.value = false
    isInstalled.value = true
  })
}

export async function promptInstall() {
  const prompt = deferredPrompt.value
  if (!prompt) return false
  prompt.prompt()
  const { outcome } = await prompt.userChoice
  deferredPrompt.value = null
  isInstallable.value = false
  return outcome === 'accepted'
}
