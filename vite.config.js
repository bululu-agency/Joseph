import { defineConfig } from 'vite';
import { svelte } from '@sveltejs/vite-plugin-svelte';
import { writeFileSync, rmSync } from 'node:fs';

// Joseph's Vite config. See docs/TECHNICAL_PLAN.md §13.6.
//
// `base` only applies to the production build: it's the prefix PHP's
// Vite::tags() uses to link compiled assets (public/assets/build/...).
// The dev server must NOT use it — it would prefix the dev server's own
// routes (/@vite/client, HMR websocket, etc.), breaking hot reload.
export default defineConfig(({ command }) => ({
  root: 'frontend',
  base: command === 'build' ? '/assets/build/' : '/',
  plugins: [
    svelte(),
    {
      name: 'joseph-hot',
      configureServer(server) {
        server.httpServer?.once('listening', () => {
          try {
            writeFileSync('storage/vite.hot', 'http://localhost:' + (process.env.VITE_PUBLIC_PORT || 5173));
          } catch {
            // storage/ may not exist in some dev setups; non-fatal.
          }
        });
        process.on('exit', () => {
          try {
            rmSync('storage/vite.hot', { force: true });
          } catch {
            // ignore
          }
        });
      },
    },
  ],
  build: {
    outDir: '../public/assets/build',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: { input: 'frontend/main.js' },
    target: 'es2020',
  },
  server: { port: 5173, strictPort: true, cors: true },
}));
