import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
  plugins: [laravel({ input: ['resources/js/app.ts'], refresh: true }), vue()],
  test: { environment: 'jsdom', include: ['resources/js/**/*.spec.ts'] },
});
