import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { bunny } from 'laravel-vite-plugin/fonts'
import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'

/**
 * Minio admin asset entry points, relative to the package root. The
 * manifest keys match the entry passed to Vite in admin/spa.blade.php.
 */
export const minioInput = ['resources/js/react/main.tsx']

/**
 * Build the package's own manifest + hot file so the host application can
 * consume the admin assets without knowing anything about how they are
 * produced. The MinioServiceProvider switches Laravel's Vite instance to
 * these locations for admin requests. `outDir` / `hotFile` are resolved
 * against this config file, so they are independent of the working
 * directory.
 *
 *   dev:   npm run dev
 *   build: npm run build
 */
export default defineConfig({
  resolve: {
    dedupe: ['react', 'react-dom'],
  },
  plugins: [
    laravel({
      input: minioInput,
      refresh: true,
      hotFile: fileURLToPath(new URL('public/hot', import.meta.url)),
      fonts: [
        bunny('Instrument Sans', {
          weights: [400, 500, 600],
          optimizedFallbacks: false,
        }),
      ],
    }),
    tailwindcss(),
    react(),
  ],
  build: {
    outDir: fileURLToPath(new URL('public/build', import.meta.url)),
    emptyOutDir: true,
  },
  server: {
    watch: {
      ignored: ['**/public/**', '**/vendor/**'],
    },
  },
})
