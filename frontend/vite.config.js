import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  server: {
    port: 5173,
    proxy: {
      // Проксируем API на dev-сервер Yii (php yii serve --port=8080)
      '/api': 'http://localhost:8080',
    },
  },
})
