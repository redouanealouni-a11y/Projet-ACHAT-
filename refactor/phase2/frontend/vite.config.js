import { defineConfig } from 'vite';
import legacy from '@vitejs/plugin-legacy';
import { resolve } from 'path';

export default defineConfig({
  // Répertoire racine
  root: '.',
  
  // Configuration du serveur de développement
  server: {
    port: 3000,
    host: true,
    open: false,
    cors: true,
    proxy: {
      // Proxy API vers le backend PHP
      '/api': {
        target: 'http://localhost:8080',
        changeOrigin: true,
        secure: false
      }
    }
  },
  
  // Configuration de build
  build: {
    outDir: 'dist',
    assetsDir: 'assets',
    sourcemap: true,
    minify: 'terser',
    target: 'es2020',
    rollupOptions: {
      input: {
        main: resolve(__dirname, 'index.php'),
        app: resolve(__dirname, 'js/main.js')
      },
      output: {
        manualChunks: {
          // Vendor chunks pour optimisation cache
          vendor: ['chart.js', 'jspdf', 'xlsx'],
          utils: ['./js/utils/helpers.js', './js/utils/validation.js'],
          api: ['./js/api/api-client.js'],
          components: ['./js/components/notifications.js']
        },
        // Nommage des chunks
        chunkFileNames: 'assets/js/[name]-[hash].js',
        entryFileNames: 'assets/js/[name]-[hash].js',
        assetFileNames: 'assets/[ext]/[name]-[hash].[ext]'
      }
    },
    // Optimisation de la taille des chunks
    chunkSizeWarningLimit: 1000
  },
  
  // Plugins
  plugins: [
    // Support des navigateurs legacy
    legacy({
      targets: ['defaults', 'not IE 11'],
      additionalLegacyPolyfills: ['regenerator-runtime/runtime'],
      modernPolyfills: true
    })
  ],
  
  // Configuration CSS
  css: {
    preprocessorOptions: {
      scss: {
        additionalData: `@import "./styles/base/variables.scss";`
      }
    },
    postcss: {
      plugins: [
        require('autoprefixer')
      ]
    }
  },
  
  // Optimisation des dépendances
  optimizeDeps: {
    include: ['chart.js', 'jspdf', 'xlsx'],
    exclude: []
  },
  
  // Configuration des alias
  resolve: {
    alias: {
      '@': resolve(__dirname, './js'),
      '@components': resolve(__dirname, './js/components'),
      '@utils': resolve(__dirname, './js/utils'),
      '@api': resolve(__dirname, './js/api'),
      '@styles': resolve(__dirname, './styles')
    }
  },
  
  // Variables d'environnement
  define: {
    __APP_VERSION__: JSON.stringify(process.env.npm_package_version),
    __BUILD_DATE__: JSON.stringify(new Date().toISOString())
  }
});
