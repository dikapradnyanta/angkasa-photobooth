import { createRouter, createWebHistory } from 'vue-router'
import MobileEditorView from '@/views/MobileEditorView.vue'
import ShareDownloadView from '@/views/ShareDownloadView.vue'

const routes = [
  { path: '/', name: 'mobile-editor', component: MobileEditorView },
  { path: '/editor', name: 'editor-direct', component: MobileEditorView },
  { path: '/share/:token?', name: 'share-download', component: ShareDownloadView },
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
