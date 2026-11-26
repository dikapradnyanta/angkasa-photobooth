import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
      '@shared': path.resolve(__dirname, '../shared/src'),
      qrcode: path.resolve(__dirname, 'node_modules/qrcode')
    }
  },
  server: {
    port: 5175,
    host: '0.0.0.0',
    open: false,
    fs: {
      allow: [path.resolve(__dirname, '..')]
    },
    // Proxy /api/session/* to booth dev server (5173) which holds the in-memory session store
    proxy: {
      '/api': {
        target: 'http://localhost:5173',
        changeOrigin: true,
      }
    }
  }
})
