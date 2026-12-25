import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vitest/config';

// The tests don't use vite.config.js, because its Laravel plugin refuses to
// start a server on GitHub.
export default defineConfig({
  resolve: {
    alias: { '@': fileURLToPath(new URL('./ui', import.meta.url)) },
    extensions: ['.js', '.vue'],
  },
});
