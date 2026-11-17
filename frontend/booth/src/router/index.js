import { createRouter, createWebHistory } from 'vue-router'
import KioskView from '@/views/KioskView.vue'

const routes = [
  { path: '/', name: 'kiosk', component: KioskView },
  { path: '/kiosk', redirect: '/' },
  { path: '/:pathMatch(.*)*', redirect: '/' }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

export default router
