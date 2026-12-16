import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import './assets/main.css'
import { registerServiceWorker, watchInstallPrompt } from './composables/usePwaInstall'

const app = createApp(App)
app.use(router)
app.mount('#app')

watchInstallPrompt()
registerServiceWorker()
