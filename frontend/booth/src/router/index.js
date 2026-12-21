import { createRouter, createWebHistory } from 'vue-router'
import KioskView from '@/views/KioskView.vue'
import MobileEditorView from '@/views/MobileEditorView.vue'
import NotFoundView from '@/views/NotFoundView.vue'
import AuthHandoffView from '@/views/AuthHandoffView.vue'

const routes = [
  { path: '/', name: 'kiosk', component: KioskView },
  { path: '/kiosk', redirect: '/' },
  { path: '/editor', name: 'mobile-editor', component: MobileEditorView },
  { path: '/auth/handoff', name: 'auth-handoff', component: AuthHandoffView },
  { path: '/:pathMatch(.*)*', name: 'booth-not-found', component: NotFoundView }
]

// Layar pratinjau lokal (dummy data) — hanya aktif di dev, file di src/dev tidak ikut repo.
if (import.meta.env.DEV) {
  const devViews = import.meta.glob('../dev/*.vue')
  Object.entries(devViews).forEach(([path, loader]) => {
    const name = path.split('/').pop().replace('.vue', '')
    routes.push({ path: `/__dev/${name}`, name: `dev-${name}`, component: loader })
  })
}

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

router.beforeEach((to) => {
  if (to.name === 'booth-not-found') return true

  if (to.name === 'kiosk' && !localStorage.getItem('angkasa_booth_token')) {
    return { name: 'booth-not-found' }
  }

  if (to.name === 'mobile-editor') {
    const token = typeof to.query.share_token === 'string' ? to.query.share_token.trim() : ''
    if (!token) return { name: 'booth-not-found' }
  }

  return true
})

export default router
