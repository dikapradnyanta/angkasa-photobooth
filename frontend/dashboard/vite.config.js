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
    port: 5174,
    host: '0.0.0.0',
    open: false,
    fs: {
      allow: [path.resolve(__dirname, '..')]
    }
  }
})
