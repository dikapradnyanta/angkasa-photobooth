<template>
  <div class="min-h-screen bg-surface flex text-on-surface">
    <!-- Sidebar: fixed in the flex row on desktop, drawer on small screens -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="sidebarOpen = false"></div>
    <aside
      id="admin-sidebar"
      class="w-64 shrink-0 min-h-screen bg-surface-container-lowest border-r border-rule flex-col justify-between p-lg z-30"
      :class="sidebarOpen
        ? 'flex fixed inset-y-0 left-0 h-screen z-50 shadow-soft-xl lg:sticky lg:top-0 lg:bottom-auto lg:h-screen lg:z-30 lg:shadow-none'
        : 'hidden lg:flex lg:sticky lg:top-0 lg:h-screen'"
    >
      <div class="flex flex-col gap-xl">
        <!-- Brand -->
        <router-link to="/admin/ringkasan" class="flex items-center gap-sm" @click="sidebarOpen = false">
          <span class="w-10 h-10 rounded-full bg-surface border border-rule flex items-center justify-center shrink-0">
            <img :src="logo" alt="AngkasaBooth" class="w-6 h-6" />
          </span>
          <span class="flex flex-col leading-tight">
            <span class="text-sm text-on-surface font-semibold">Angkasa</span>
            <span class="text-xs text-secondary">Admin Studio</span>
          </span>
        </router-link>

        <!-- Navigation Links -->
        <nav aria-label="Menu Admin" class="flex flex-col gap-2xs">
          <router-link
            v-for="item in navItems"
            :key="item.path"
            :to="item.path"
            @click="sidebarOpen = false"
            class="flex items-center gap-sm px-md py-sm rounded-full text-sm transition-colors duration-micro"
            :class="$route.path === item.path
              ? 'bg-primary-container text-on-primary font-semibold'
              : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ item.icon }}</span>
            <span class="whitespace-nowrap">{{ item.label }}</span>
          </router-link>
        </nav>
      </div>

      <div class="flex flex-col gap-md">
        <!-- Quick Kiosk View Button -->
        <button
          type="button"
          @click="openBooth({ newTab: true })"
          class="w-full inline-flex items-center justify-center gap-xs min-h-[44px] px-md py-xs rounded-full bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 text-sm transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
          <span class="whitespace-nowrap">Buka Layar Kiosk</span>
        </button>

        <!-- Admin Profile Info -->
        <div class="pt-md border-t border-rule flex items-center justify-between gap-sm">
          <div class="flex items-center gap-sm min-w-0">
            <span class="w-9 h-9 rounded-full bg-secondary text-on-secondary flex items-center justify-center text-sm font-semibold shrink-0">
              {{ profileInitials }}
            </span>
            <span class="flex flex-col leading-tight min-w-0">
              <span class="text-xs text-on-surface font-semibold truncate">{{ adminAuth.user?.name || '-' }}</span>
              <span class="text-xs text-on-surface-variant truncate">{{ adminAuth.user?.role || '-' }}</span>
            </span>
          </div>
          <button
            type="button"
            @click="handleLogout"
            class="text-on-surface-variant hover:text-on-surface transition-colors shrink-0"
            title="Keluar"
            aria-label="Keluar"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Layout -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Bar -->
      <header class="px-xl py-md border-b border-rule bg-surface-container-lowest flex flex-wrap items-center justify-between gap-md">
        <div class="flex items-center gap-sm">
          <button
            type="button"
            @click="sidebarOpen = true"
            :aria-expanded="sidebarOpen"
            aria-controls="admin-sidebar"
            aria-label="Buka menu navigasi"
            class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 transition-colors duration-micro shrink-0"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu</span>
          </button>
          <div class="flex flex-col gap-3xs">
            <h1 class="text-xl text-on-surface">{{ title }}</h1>
            <p class="text-xs text-on-surface-variant">{{ subtitle }}</p>
          </div>
        </div>

        <div class="flex items-center gap-xs">
          <!-- Kiosk Terminal Status Chip -->
          <span class="inline-flex items-center gap-xs h-10 px-md rounded-full bg-surface border border-rule text-on-surface">
            <span
              class="w-2 h-2 rounded-full shrink-0"
              :class="kioskStatus?.isOnline ? 'bg-success' : 'bg-error'"
              aria-hidden="true"
            ></span>
            <span class="text-xs">{{ kioskStatus?.boothName || kioskStatus?.boothId || 'Booth #01' }}</span>
            <span class="text-xs text-on-surface-variant">· {{ kioskStatus?.isOnline ? 'Online' : 'Offline' }}</span>
          </span>

          <!-- Manual Sync Button -->
          <button
            type="button"
            @click="handleSync"
            aria-label="Sinkron Hardware"
            title="Sinkron Hardware"
            class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 transition-colors duration-micro"
          >
            <span class="material-symbols-outlined text-[18px]" :class="{ 'animate-spin': isSyncing }" aria-hidden="true">sync</span>
          </button>

          <!-- Notification Bell & Dropdown -->
          <div class="relative">
            <button
              type="button"
              @click="showNotifications = !showNotifications"
              aria-label="Notifikasi"
              title="Notifikasi"
              class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-surface border border-rule text-on-surface hover:bg-paper-2 transition-colors duration-micro relative"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">notifications</span>
              <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full bg-error text-on-error text-[11px] font-bold flex items-center justify-center"
              >
                {{ unreadCount }}
              </span>
            </button>

            <!-- Notification Dropdown Panel -->
            <div
              v-if="showNotifications"
              class="absolute right-0 mt-2 w-80 sm:w-96 rounded-card bg-surface-container-lowest border border-rule shadow-soft-xl p-lg z-50"
            >
              <div class="flex items-center justify-between pb-sm mb-sm border-b border-rule">
                <span class="text-sm text-on-surface font-semibold">Aktivitas Booth Terbaru</span>
                <button
                  type="button"
                  @click="showNotifications = false"
                  class="text-xs text-secondary hover:underline whitespace-nowrap"
                >
                  Tutup
                </button>
              </div>

              <!-- Notifications list -->
              <div class="flex flex-col gap-xs max-h-72 overflow-y-auto pr-1">
                <div
                  v-for="notif in notifications"
                  :key="notif.id"
                  class="p-sm rounded-sm border transition-colors"
                  :class="notif.read ? 'bg-surface-container-low/40 border-transparent' : 'bg-surface-container-low border-rule'"
                >
                  <div class="flex items-start gap-xs">
                    <span
                      class="w-7 h-7 rounded-sm flex items-center justify-center shrink-0 mt-0.5"
                      :class="notif.type === 'warning' ? 'bg-warning-container text-on-warning-container' : notif.type === 'success' ? 'bg-success-container text-on-success-container' : 'bg-paper-2 text-secondary'"
                    >
                      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ notif.icon }}</span>
                    </span>
                    <span class="flex-1 min-w-0 flex flex-col">
                      <span class="text-xs text-on-surface font-semibold">{{ notif.title }}</span>
                      <span class="text-xs text-on-surface-variant leading-tight mt-0.5">{{ notif.desc }}</span>
                      <span class="text-xs text-on-surface-variant mt-1 block">{{ notif.time }}</span>
                    </span>
                  </div>
                </div>
              </div>
              <p v-if="!notifications.length" class="py-lg text-center text-xs text-on-surface-variant">
                Belum ada notifikasi dari server.
              </p>
            </div>
          </div>
        </div>
      </header>

      <!-- Content Page Body -->
      <main class="flex-1 p-xl overflow-y-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  adminAuth,
  clearAdminProfile,
  kioskStatus,
  boothState,
  loadBoothStatus,
  formatRupiah,
  showToast
} from '@/composables/usePhotobooth'
import { dashboardApi } from '@/api/dashboardApi'
import { openBooth } from '@/api/authHandoff'
import logo from '@/assets/landing/logo.svg'

const router = useRouter()

defineProps({
  title: {
    type: String,
    default: 'Panel Admin'
  },
  subtitle: {
    type: String,
    default: 'Kelola seluruh operasional photobooth Angkasa'
  }
})

const profileInitials = computed(() => {
  const name = adminAuth.value.user?.name || ''
  return name.split(' ').filter(Boolean).slice(0, 2).map(part => part[0].toUpperCase()).join('') || '-'
})

const showNotifications = ref(false)
const sidebarOpen = ref(false)
const notifications = ref([])
let refreshTimer = null

watch(() => router.currentRoute.value.path, () => { sidebarOpen.value = false })

async function refreshData() {
  await loadBoothStatus()
}

onMounted(() => {
  refreshData()
  refreshTimer = setInterval(refreshData, 60_000)
})

onUnmounted(() => {
  if (refreshTimer) clearInterval(refreshTimer)
})

async function loadNotifications() {
  try {
    const res = await dashboardApi.getSessions({ limit: 5 })
    const items = Array.isArray(res?.data) ? res.data : []
    const list = items.map(item => {
      const paid = item.status_label === 'Lunas'
      return {
        id: item.id || item._id,
        title: `Sesi ${item.status_label || item.status || '-'}`,
        desc: `${item.customer_name || '-'}, ${item.preset?.name || '-'}, ${formatRupiah(item.amount || 0)}`,
        time: item.created_at_formatted || '-',
        icon: paid ? 'payments' : 'receipt_long',
        type: paid ? 'success' : 'info',
        read: false
      }
    })
    if (kioskStatus.value?.printer && kioskStatus.value.printer.paperPercentage < 20) {
      list.unshift({
        id: 'printer-paper',
        title: 'Kertas Printer Menipis',
        desc: `Sisa ${kioskStatus.value.printer.paperRemaining} lembar di ${kioskStatus.value.boothName}`,
        time: kioskStatus.value.lastPingAt || '-',
        icon: 'print',
        type: 'warning',
        read: false
      })
    }
    notifications.value = list
  } catch {
    notifications.value = []
  }
}

watch(showNotifications, (open) => {
  if (open) {
    loadNotifications()
  }
})

const unreadCount = computed(() => notifications.value.filter(n => !n.read).length)

const isSyncing = ref(false)

async function handleSync() {
  isSyncing.value = true
  try {
    await refreshData()
    showToast(boothState.value === 'error' ? 'Gagal menyinkronkan status booth.' : 'Status booth berhasil disinkronkan dari server.', boothState.value === 'error' ? 'error' : 'success')
  } finally {
    isSyncing.value = false
  }
}

async function handleLogout() {
  try {
    await dashboardApi.logout()
  } catch (err) {
    showToast(err.message || 'Gagal mengakhiri sesi di server.', 'error')
  }
  clearAdminProfile()
  localStorage.removeItem('angkasa_token')
  localStorage.removeItem('angkasa_user')
  sessionStorage.removeItem('angkasa_token')
  showToast('Anda telah keluar dari Panel Admin', 'info')
  router.push('/admin/login')
}

const navItems = [
  { path: '/admin/ringkasan', label: 'Ringkasan', icon: 'grid_view' },
  { path: '/admin/preset', label: 'Katalog Preset', icon: 'style' },
  { path: '/admin/aset', label: 'Frame & Stiker', icon: 'palette' },
  { path: '/admin/riwayat', label: 'Riwayat Sesi', icon: 'receipt_long' },
  { path: '/admin/pengaturan', label: 'Pengaturan Kiosk', icon: 'tune' },
]
</script>

<style>
html {
  scroll-padding-top: 5rem;
}
</style>
