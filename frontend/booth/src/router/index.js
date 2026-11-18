import { createRouter, createWebHistory } from 'vue-router'
import KioskView from '@/views/KioskView.vue'
import MobileEditorView from '@/views/MobileEditorView.vue'

const routes = [
  { path: '/', name: 'kiosk', component: KioskView },
  { path: '/kiosk', redirect: '/' },
  { path: '/editor', name: 'mobile-editor', component: MobileEditorView },
  { path: '/:pathMatch(.*)*', redirect: '/' }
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

export default router
