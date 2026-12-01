<template>
  <div class="min-h-screen bg-surface flex text-on-surface">
    <!-- Sidebar: fixed in the flex row on desktop, drawer on small screens -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="sidebarOpen = false"></div>
    <aside
      id="admin-sidebar"
      class="w-64 bg-surface-container-lowest border-r border-surface-container-high/70 flex-col shrink-0 min-h-screen z-30"
      :class="sidebarOpen
        ? 'flex fixed inset-y-0 left-0 h-screen z-50 shadow-soft-xl lg:sticky lg:top-0 lg:bottom-auto lg:h-screen lg:z-30 lg:shadow-none'
        : 'hidden lg:flex lg:sticky lg:top-0 lg:h-screen'"
    >
      <!-- Sidebar Brand Header -->
      <div class="p-6 border-b border-surface-container-high/60 flex items-center justify-between">
        <router-link to="/admin/ringkasan" class="flex items-center gap-3" @click="sidebarOpen = false">
          <div class="w-10 h-10 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm shrink-0"></div>
          <div class="whitespace-nowrap">
            <span class="text-base font-bold text-primary tracking-tight block">Angkasa</span>
            <span class="text-[11px] font-bold text-secondary block -mt-0.5">Admin Studio</span>
          </div>
        </router-link>
        <button
          type="button"
          @click="sidebarOpen = false"
          aria-label="Tutup menu navigasi"
          class="lg:hidden w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:text-primary"
        >
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 p-4 space-y-1 overflow-y-auto">
        <router-link
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          @click="sidebarOpen = false"
          class="flex items-center gap-3 px-4 py-3 rounded-2xl text-xs font-semibold transition-colors group"
          :class="$route.path === item.path ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary hover:bg-surface-container-low'"
        >
          <span class="material-symbols-outlined text-[20px] transition-transform" :class="{ 'fill-1': $route.path === item.path }">
            {{ item.icon }}
          </span>
          <span class="flex-1 whitespace-nowrap">{{ item.label }}</span>
          <span v-if="item.badge" class="px-2 py-0.5 rounded-full text-[11px] font-bold" :class="$route.path === item.path ? 'bg-secondary text-on-secondary' : 'bg-secondary-container/40 text-on-secondary-container'">
            {{ item.badge }}
          </span>
        </router-link>
      </nav>

      <!-- Bottom Quick Actions & Profile -->
      <div class="p-4 border-t border-surface-container-high/60 space-y-3">
        <!-- Quick Kiosk View Button -->
        <button
          type="button"
          @click="openBooth({ newTab: true })"
          class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-surface-container-low hover:bg-secondary-fixed text-primary text-xs font-semibold border border-surface-container-high/60 transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]">open_in_new</span>
          <span class="whitespace-nowrap">Buka Layar Kiosk</span>
        </button>

        <!-- Admin Profile Info -->
        <div class="flex items-center gap-3 p-2 rounded-2xl bg-surface-container-lowest">
          <div class="w-9 h-9 rounded-full bg-secondary text-on-secondary flex items-center justify-center font-bold text-xs shadow-soft-sm">
            {{ profileInitials }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-primary truncate">{{ adminAuth.user?.name || '-' }}</p>
            <p class="text-[11px] text-on-surface-variant truncate">{{ adminAuth.user?.role || '-' }}</p>
          </div>
          <button
            type="button"
            @click="handleLogout"
            class="text-on-surface-variant hover:text-error transition-colors p-1"
            title="Keluar"
          >
            <span class="material-symbols-outlined text-[18px]">logout</span>
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Layout -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Top Bar -->
      <header class="h-20 bg-surface-container-lowest/80 backdrop-blur-md border-b border-surface-container-high/70 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20">
        <button
          type="button"
          @click="sidebarOpen = true"
          :aria-expanded="sidebarOpen"
          aria-controls="admin-sidebar"
          aria-label="Buka menu navigasi"
          class="lg:hidden w-10 h-10 mr-3 shrink-0 rounded-full bg-surface-container-lowest hover:bg-surface-container-low border border-surface-container-high/70 flex items-center justify-center text-on-surface-variant hover:text-primary transition-colors shadow-soft-sm"
        >
          <span class="material-symbols-outlined text-[20px]">menu</span>
        </button>
        <div>
          <h1 class="text-lg font-bold text-primary tracking-tight">{{ title }}</h1>
          <p class="text-xs text-on-surface-variant">{{ subtitle }}</p>
          <p class="text-[11px] font-semibold text-secondary mt-0.5">
            Booth: {{ kioskStatus?.boothName || kioskStatus?.boothId || 'Booth 01' }}
          </p>
        </div>

        <div class="flex items-center gap-2.5">
          <!-- Kiosk Terminal Status Chip (Moved from Sidebar to Top Header for cleaner layout) -->
          <div class="hidden sm:flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface-container-low border border-surface-container-high/70 text-xs">
            <span
              class="w-2 h-2 rounded-full shrink-0"
              :class="kioskStatus?.isOnline ? 'bg-success ' : 'bg-error'"
            ></span>
            <span class="font-semibold text-primary max-w-[140px] truncate">{{ kioskStatus?.boothName || kioskStatus?.boothId || 'Booth' }}</span>
            <span 
              class="text-[11px] font-bold px-1.5 py-0.5 rounded-md"
              :class="kioskStatus?.isOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
            >
              {{ kioskStatus?.isOnline ? 'Online' : 'Offline' }}
            </span>
          </div>

          <!-- Live Sync Badge with 60s Auto Refresh -->
          <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-surface-container-low border border-surface-container-high/70 text-xs">
            <span class="w-2 h-2 rounded-full shrink-0" :class="kioskStatus?.isOnline ? 'bg-success' : 'bg-error'"></span>
            <span class="font-semibold text-primary">{{ kioskStatus?.isOnline ? 'Tersinkron Live' : 'Booth Offline' }}</span>
            <span class="text-on-surface-variant text-[11px] bg-surface-container px-1.5 py-0.5 rounded-md font-bold">
              60s
            </span>
          </div>

          <!-- Notification Bell & Dropdown -->
          <div class="relative">
            <button
              @click="showNotifications = !showNotifications"
              class="w-10 h-10 rounded-full bg-surface-container-lowest hover:bg-surface-container-low border border-surface-container-high/70 flex items-center justify-center text-on-surface-variant hover:text-primary transition-colors relative shadow-soft-sm"
              title="Notifikasi Booth"
            >
              <span class="material-symbols-outlined text-[20px]">notifications</span>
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
              class="absolute right-0 mt-2 w-80 sm:w-96 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/80 shadow-soft-xl p-4 z-50 animate-fade"
            >
              <div class="flex items-center justify-between pb-3 mb-3 border-b border-surface-container-high/60">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-primary">Aktivitas Booth Terbaru</span>
                  <span class="text-[11px] px-2 py-0.5 rounded-full bg-secondary-fixed text-primary font-bold">
                    {{ notifications.length }} item
                  </span>
                </div>
                <button
                  @click="showNotifications = false"
                  class="text-[11px] text-secondary hover:underline font-semibold whitespace-nowrap"
                >
                  Tutup
                </button>
              </div>

              <!-- Notifications list -->
              <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                <div 
                  v-for="notif in notifications" 
                  :key="notif.id"
                  class="p-3 rounded-2xl transition-colors border text-xs"
                  :class="notif.read ? 'bg-surface-container-low/40 border-transparent' : 'bg-surface-container-low border-surface-container-high/60'"
                >
                  <div class="flex items-start gap-2.5">
                    <div 
                      class="w-7 h-7 rounded-xl flex items-center justify-center shrink-0 mt-0.5"
                      :class="notif.type === 'warning' ? 'bg-warning-container text-on-warning-container' : notif.type === 'success' ? 'bg-success-container text-on-success-container' : 'bg-secondary-fixed text-primary'"
                    >
                      <span class="material-symbols-outlined text-[16px]">{{ notif.icon }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="font-bold text-primary text-[11px]">{{ notif.title }}</p>
                      <p class="text-on-surface-variant text-[11px] leading-tight mt-0.5">{{ notif.desc }}</p>
                      <span class="text-[11px] text-on-surface-variant mt-1 block">{{ notif.time }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <div v-if="!notifications.length" class="py-8 text-center text-xs text-on-surface-variant">
                <span class="material-symbols-outlined text-3xl block mb-1 opacity-40">notifications_off</span>
                Belum ada notifikasi dari server.
              </div>
            </div>
          </div>

          <!-- Manual Sync Button -->
          <button
            @click="handleSync"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-surface-container-lowest hover:bg-surface-container-low text-xs font-semibold text-primary transition-colors border border-surface-container-high/60 shadow-soft-sm"
          >
            <span class="material-symbols-outlined text-[16px] text-success" :class="{ 'animate-spin': isSyncing }">sync</span>
            <span class="hidden sm:inline whitespace-nowrap">Sinkron Hardware</span>
          </button>
        </div>
      </header>

      <!-- Content Page Body -->
      <main class="flex-1 p-4 lg:p-8 overflow-y-auto scroll-mt-20">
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
  { path: '/admin/ringkasan', label: 'Ringkasan', icon: 'dashboard' },
  { path: '/admin/preset', label: 'Katalog Preset', icon: 'filter_frames' },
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
