import { createRouter, createWebHistory } from 'vue-router'
import MobileEditorView from '@/views/MobileEditorView.vue'
import ShareDownloadView from '@/views/ShareDownloadView.vue'
import MasukView from '@/views/MasukView.vue'
import NotFoundView from '@/views/NotFoundView.vue'

const routes = [
  { path: '/masuk', name: 'masuk', component: MasukView },
  { path: '/', name: 'mobile-editor', component: MobileEditorView },
  { path: '/editor', name: 'editor-direct', component: MobileEditorView },
  { path: '/share/:token?', name: 'share-download', component: ShareDownloadView },
  { path: '/:pathMatch(.*)*', name: 'decoration-not-found', component: NotFoundView }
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

router.beforeEach((to) => {
  if (to.name === 'decoration-not-found') return true
  if (to.name === 'masuk') return true

  const needsSession = to.name === 'mobile-editor' || to.name === 'editor-direct'
  const hasSession = typeof to.query.share_token === 'string' && to.query.share_token.trim().length > 0
  if (needsSession && !hasSession) {
    // Tanpa token tidak ada yang bisa diedit → arahkan ke entry point.
    return { name: 'masuk' }
  }

  if (to.name === 'share-download') {
    const hasToken = typeof to.params.token === 'string' && to.params.token.trim().length > 0
    if (!hasToken) return { name: 'decoration-not-found' }
  }

  return true
})

export default router
