import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// 开发期：Vite(5173) 代理 /api 与 /uploads 到本机 Apache 虚拟站点。
// 通过改写 Host 头访问 mallnav.test，避免开发机修改 hosts 文件也能联调。
const backendTarget = process.env.API_PROXY_TARGET || 'http://127.0.0.1:80'
const backendHeaders = { Host: 'mallnav.test' }

export default defineConfig({
  plugins: [vue()],
  server: {
    port: 5173,
    proxy: {
      '/api': {
        target: backendTarget,
        changeOrigin: false,
        headers: backendHeaders
      },
      '/uploads': {
        target: backendTarget,
        changeOrigin: false,
        headers: backendHeaders
      }
    }
  },
  build: {
    outDir: '../backend/public',
    emptyOutDir: false,
    assetsDir: 'assets'
  }
})
