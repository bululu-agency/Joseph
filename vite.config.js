import { defineConfig } from 'vite';
import { svelte } from '@sveltejs/vite-plugin-svelte';
import { writeFileSync, rmSync } from 'node:fs';

// Joseph's Vite config. See docs/TECHNICAL_PLAN.md §13.6.
export default defineConfig(() => ({
  root: 'frontend',
  base: '/assets/build/',
  plugins: [
    svelte(),
    {
      name: 'joseph-hot',
      configureServer(server) {
        server.httpServer?.once('listening', () => {
          try {
            writeFileSync('storage/vite.hot', 'http://localhost:5173');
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
