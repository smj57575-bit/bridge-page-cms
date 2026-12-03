import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// GitHub Pages 는 https://아이디.github.io/bridge-page-cms/ 아래에서 동작 → BASE_PATH 로 경로 앞부분을 맞춘다
export default defineConfig({
  plugins: [react()],
  base: process.env.BASE_PATH ?? '/',
})
