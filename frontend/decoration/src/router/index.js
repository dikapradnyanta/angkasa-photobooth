import { createRouter, createWebHistory } from 'vue-router'
import MobileEditorView from '@/views/MobileEditorView.vue'
import ShareDownloadView from '@/views/ShareDownloadView.vue'

const routes = [
  { path: '/', name: 'mobile-editor', component: MobileEditorView },
  { path: '/editor', redirect: '/' },
  { path: '/share/:token?', name: 'share-download', component: ShareDownloadView },
  { path: '/:pathMatch(.*)*', redirect: '/' }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

export default router
