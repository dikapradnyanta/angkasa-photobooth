import { createRouter, createWebHistory } from 'vue-router'
import { adminAuth, clearAdminProfile, fetchAdminProfile } from '@/composables/usePhotobooth'

import LandingView from '@/views/LandingView.vue'
import PrivacyView from '@/views/PrivacyView.vue'
import TermsView from '@/views/TermsView.vue'
import AdminLoginView from '@/views/admin/AdminLoginView.vue'
import AdminRegisterView from '@/views/admin/AdminRegisterView.vue'
import AuthCallbackView from '@/views/admin/AuthCallbackView.vue'
import AdminDashboardView from '@/views/admin/AdminDashboardView.vue'
import AdminPresetView from '@/views/admin/AdminPresetView.vue'
import AdminAsetView from '@/views/admin/AdminAsetView.vue'
import AdminRiwayatView from '@/views/admin/AdminRiwayatView.vue'
import AdminPengaturanView from '@/views/admin/AdminPengaturanView.vue'
import AuthErrorView from '@/views/AuthErrorView.vue'
import NotFoundView from '@/views/NotFoundView.vue'

const LANDING_SEEN_KEY = 'angkasa_landing_seen'

const routes = [
  { path: '/', name: 'landing', component: LandingView },
  { path: '/beranda', name: 'landing-home', component: LandingView },
  { path: '/kebijakan-privasi', name: 'privacy', component: PrivacyView },
  { path: '/syarat-ketentuan', name: 'terms', component: TermsView },
  { path: '/login', redirect: '/admin/login' },
  { path: '/auth/error', name: 'auth-error', component: AuthErrorView },
  { path: '/admin', redirect: '/admin/ringkasan' },
  { path: '/admin/login', name: 'admin-login', component: AdminLoginView },
  { path: '/admin/daftar', name: 'admin-register', component: AdminRegisterView },
  { path: '/auth/callback', name: 'auth-callback', component: AuthCallbackView },
  { path: '/admin/ringkasan', name: 'admin-dashboard', component: AdminDashboardView },
  { path: '/admin/preset', name: 'admin-preset', component: AdminPresetView },
  { path: '/admin/aset', name: 'admin-aset', component: AdminAsetView },
  { path: '/admin/riwayat', name: 'admin-riwayat', component: AdminRiwayatView },
  { path: '/admin/pengaturan', name: 'admin-pengaturan', component: AdminPengaturanView },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    }
    if (to.hash) {
      return { el: to.hash, behavior: 'smooth' }
    }
    return { top: 0, behavior: 'smooth' }
  }
})

const publicRouteNames = new Set([
  'landing',
  'landing-home',
  'privacy',
  'terms',
  'admin-login',
  'admin-register',
  'auth-callback',
  'auth-error'
])

router.beforeEach(async (to, from, next) => {
  // Tab landing (cara-kerja, paket, galeri, faq) tetap publik: jangan lempar ke dashboard.
  if (to.name === 'landing' && !to.query.tab) {
    if (localStorage.getItem(LANDING_SEEN_KEY)) {
      return next({ name: 'admin-dashboard' })
    }
    localStorage.setItem(LANDING_SEEN_KEY, '1')
    return next()
  }

  if (to.name === 'not-found' || to.name === 'auth-error') {
    return next()
  }

  const isPublic = Boolean(to.name && publicRouteNames.has(to.name))

  if (to.name === 'admin-login') {
    if (adminAuth.value.isAuthenticated) {
      return next({ name: 'admin-dashboard' })
    }
    return next()
  }

  if (isPublic) {
    return next()
  }

  if (!adminAuth.value.isAuthenticated) {
    return next({ name: 'admin-login', query: { redirect: to.fullPath } })
  }

  if (!adminAuth.value.profileLoaded) {
    try {
      await fetchAdminProfile()
      return next()
    } catch {
      clearAdminProfile()
      localStorage.removeItem('angkasa_admin_token')
      return next({ name: 'admin-login', query: { redirect: to.fullPath } })
    }
  }

  return next()
})

export default router
