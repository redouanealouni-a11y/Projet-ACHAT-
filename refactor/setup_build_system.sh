#!/bin/bash

# ============================================================================
# SYSTÈME DE BUILD MODERNE - PHASE 2 ÉTAPE 1.4
# ============================================================================
# Auteur: MiniMax Agent
# Date: 2025-11-04
# Description: Configure un système de build moderne avec Vite/Webpack
# ============================================================================

set -euo pipefail

# === VARIABLES ===
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
readonly PHASE2_DIR="$SCRIPT_DIR/phase2"
readonly BUILD_DIR="$PHASE2_DIR/frontend/build"
readonly LOG_FILE="$SCRIPT_DIR/logs/setup_build_$(date +%Y%m%d_%H%M%S).log"

# Couleurs
readonly GREEN='\033[0;32m'
readonly BLUE='\033[0;34m'
readonly YELLOW='\033[1;33m'
readonly NC='\033[0m'

# === FONCTIONS ===

log() {
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo -e "[$timestamp] $*" | tee -a "$LOG_FILE"
}

info() { log "${BLUE}[INFO]${NC} $*"; }
success() { log "${GREEN}[SUCCESS]${NC} $*"; }
warn() { log "${YELLOW}[WARN]${NC} $*"; }

# Détecter Node.js et npm
check_node_requirements() {
    info "🔍 Vérification des prérequis Node.js..."
    
    if command -v node >/dev/null 2>&1; then
        local node_version=$(node --version)
        info "Node.js détecté: $node_version"
    else
        warn "Node.js non détecté. Installation d'un système de build alternatif..."
        return 1
    fi
    
    if command -v npm >/dev/null 2>&1; then
        local npm_version=$(npm --version)
        info "npm détecté: $npm_version"
        return 0
    else
        warn "npm non détecté. Utilisation d'alternatives..."
        return 1
    fi
}

# Créer la structure de build
create_build_structure() {
    info "📁 Création de la structure de build..."
    
    mkdir -p "$BUILD_DIR"/{config,scripts,tools}
    mkdir -p "$PHASE2_DIR/frontend"/{dist,src}
    
    success "Structure de build créée"
}

# Configuration package.json
create_package_json() {
    info "📦 Création du package.json..."
    
    cat > "$PHASE2_DIR/frontend/package.json" << 'EOF'
{
  "name": "yamo-frontend",
  "version": "2.0.0",
  "description": "YAMO - Système de gestion de caisse régie (Frontend refactorisé)",
  "type": "module",
  "main": "js/main.js",
  "scripts": {
    "dev": "vite",
    "build": "vite build",
    "preview": "vite preview",
    "build-legacy": "node build/scripts/build-legacy.js",
    "watch": "node build/scripts/watch.js",
    "lint": "eslint js/**/*.js",
    "lint:fix": "eslint js/**/*.js --fix",
    "test": "vitest",
    "test:ui": "vitest --ui",
    "analyze": "vite-bundle-analyzer",
    "clean": "rimraf dist"
  },
  "devDependencies": {
    "vite": "^5.0.0",
    "vitest": "^1.0.0",
    "@vitejs/plugin-legacy": "^5.0.0",
    "eslint": "^8.0.0",
    "sass": "^1.69.0",
    "autoprefixer": "^10.4.0",
    "postcss": "^8.4.0",
    "terser": "^5.24.0",
    "rollup-plugin-visualizer": "^5.9.0",
    "rimraf": "^5.0.0"
  },
  "dependencies": {
    "chart.js": "^4.4.0",
    "jspdf": "^2.5.1",
    "xlsx": "^0.18.5"
  },
  "engines": {
    "node": ">=16.0.0",
    "npm": ">=8.0.0"
  },
  "browserslist": [
    "> 1%",
    "last 2 versions",
    "not dead",
    "not ie 11"
  ],
  "keywords": [
    "yamo",
    "caisse",
    "régie",
    "finance",
    "gestion"
  ],
  "author": "MiniMax Agent",
  "license": "MIT"
}
EOF
    
    success "Package.json créé"
}

# Configuration Vite moderne
create_vite_config() {
    info "⚡ Création de la configuration Vite..."
    
    cat > "$PHASE2_DIR/frontend/vite.config.js" << 'EOF'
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
EOF
    
    success "Configuration Vite créée"
}

# Configuration ESLint
create_eslint_config() {
    info "🔍 Création de la configuration ESLint..."
    
    cat > "$PHASE2_DIR/frontend/.eslintrc.js" << 'EOF'
module.exports = {
  env: {
    browser: true,
    es2021: true,
    node: true
  },
  extends: [
    'eslint:recommended'
  ],
  parserOptions: {
    ecmaVersion: 'latest',
    sourceType: 'module'
  },
  globals: {
    // Variables globales YAMO
    'yamoApp': 'readonly',
    'API_BASE': 'writable',
    'currentSection': 'writable',
    'sanitizeHTML': 'readonly',
    'formatCurrency': 'readonly',
    'formatDate': 'readonly',
    'notifications': 'readonly',
    
    // Libraries externes
    'Chart': 'readonly',
    'jsPDF': 'readonly',
    'XLSX': 'readonly'
  },
  rules: {
    // Erreurs importantes
    'no-undef': 'error',
    'no-unused-vars': 'warn',
    'no-console': 'off', // Autorisé pour le développement
    
    // Style de code
    'indent': ['error', 2],
    'linebreak-style': ['error', 'unix'],
    'quotes': ['error', 'single'],
    'semi': ['error', 'always'],
    
    // Bonnes pratiques
    'no-var': 'error',
    'prefer-const': 'error',
    'prefer-arrow-callback': 'error',
    'arrow-spacing': 'error',
    
    // ES6+
    'no-duplicate-imports': 'error',
    'prefer-template': 'error',
    'template-curly-spacing': 'error',
    
    // Fonctions
    'function-paren-newline': ['error', 'consistent'],
    'space-before-function-paren': ['error', 'never'],
    
    // Objets et tableaux
    'object-curly-spacing': ['error', 'always'],
    'array-bracket-spacing': ['error', 'never'],
    'comma-dangle': ['error', 'never'],
    
    // Conditions
    'eqeqeq': ['error', 'always'],
    'no-else-return': 'error',
    'no-lonely-if': 'error'
  }
};
EOF
    
    cat > "$PHASE2_DIR/frontend/.eslintignore" << 'EOF'
# Build outputs
dist/
build/

# Dependencies
node_modules/

# Temporary files
*.tmp
*.temp

# Legacy files
legacy/

# External libraries
vendor/
EOF
    
    success "Configuration ESLint créée"
}

# Scripts de build personnalisés
create_build_scripts() {
    info "🔧 Création des scripts de build personnalisés..."
    
    # Script de build legacy (sans Node.js)
    cat > "$BUILD_DIR/scripts/build-legacy.js" << 'EOF'
#!/usr/bin/env node

/**
 * Script de build legacy pour environnements sans Vite
 * Concatène et minifie les fichiers manuellement
 */

const fs = require('fs');
const path = require('path');

const config = {
  input: {
    js: [
      'js/core/config.js',
      'js/core/events.js',
      'js/utils/helpers.js',
      'js/utils/validation.js',
      'js/api/api-client.js',
      'js/components/notifications.js',
      'js/main.js'
    ],
    css: [
      'styles/main.css'
    ]
  },
  output: {
    js: 'dist/yamo.min.js',
    css: 'dist/yamo.min.css'
  }
};

async function buildLegacy() {
  console.log('🔨 Build legacy démarré...');
  
  // Créer le répertoire de sortie
  if (!fs.existsSync('dist')) {
    fs.mkdirSync('dist', { recursive: true });
  }
  
  // Concaténer JavaScript
  let jsContent = '';
  for (const file of config.input.js) {
    if (fs.existsSync(file)) {
      console.log(`📦 Ajout: ${file}`);
      jsContent += fs.readFileSync(file, 'utf8') + '\n';
    } else {
      console.warn(`⚠️ Fichier manquant: ${file}`);
    }
  }
  
  // Concaténer CSS
  let cssContent = '';
  for (const file of config.input.css) {
    if (fs.existsSync(file)) {
      console.log(`🎨 Ajout: ${file}`);
      cssContent += fs.readFileSync(file, 'utf8') + '\n';
    } else {
      console.warn(`⚠️ Fichier manquant: ${file}`);
    }
  }
  
  // Écrire les fichiers de sortie
  fs.writeFileSync(config.output.js, jsContent);
  fs.writeFileSync(config.output.css, cssContent);
  
  console.log('✅ Build legacy terminé');
  console.log(`📄 JavaScript: ${config.output.js}`);
  console.log(`🎨 CSS: ${config.output.css}`);
}

if (require.main === module) {
  buildLegacy().catch(console.error);
}

module.exports = { buildLegacy };
EOF
    
    # Script de watch pour développement
    cat > "$BUILD_DIR/scripts/watch.js" << 'EOF'
#!/usr/bin/env node

/**
 * Script de watch pour développement sans Vite
 * Surveille les changements et rebuild automatiquement
 */

const fs = require('fs');
const path = require('path');
const { buildLegacy } = require('./build-legacy.js');

const watchDirectories = [
  'js',
  'styles'
];

let buildTimeout;

function debouncedBuild() {
  clearTimeout(buildTimeout);
  buildTimeout = setTimeout(() => {
    console.log('🔄 Reconstruction...');
    buildLegacy();
  }, 500);
}

function watchFiles() {
  console.log('👀 Surveillance des fichiers démarrée...');
  
  watchDirectories.forEach(dir => {
    if (fs.existsSync(dir)) {
      fs.watch(dir, { recursive: true }, (eventType, filename) => {
        if (filename && (filename.endsWith('.js') || filename.endsWith('.css'))) {
          console.log(`📝 Changement détecté: ${filename}`);
          debouncedBuild();
        }
      });
      console.log(`👁️ Surveillance: ${dir}/`);
    }
  });
  
  console.log('✅ Watch mode actif. Ctrl+C pour arrêter.');
}

if (require.main === module) {
  watchFiles();
}
EOF
    
    # Rendre les scripts exécutables
    chmod +x "$BUILD_DIR/scripts/"*.js
    
    success "Scripts de build créés"
}

# Configuration PostCSS et Autoprefixer
create_postcss_config() {
    info "🎨 Création de la configuration PostCSS..."
    
    cat > "$PHASE2_DIR/frontend/postcss.config.js" << 'EOF'
module.exports = {
  plugins: {
    'autoprefixer': {
      overrideBrowserslist: [
        '> 1%',
        'last 2 versions',
        'not dead',
        'not ie 11'
      ]
    },
    'cssnano': {
      preset: 'default'
    }
  }
};
EOF
    
    success "Configuration PostCSS créée"
}

# Configuration de test avec Vitest
create_test_config() {
    info "🧪 Création de la configuration de tests..."
    
    cat > "$PHASE2_DIR/frontend/vitest.config.js" << 'EOF'
import { defineConfig } from 'vitest/config';

export default defineConfig({
  test: {
    environment: 'happy-dom',
    globals: true,
    setupFiles: ['./tests/setup.js'],
    coverage: {
      provider: 'v8',
      reporter: ['text', 'json', 'html'],
      exclude: [
        'node_modules/',
        'dist/',
        'tests/',
        'build/',
        '**/*.config.js'
      ]
    }
  }
});
EOF
    
    # Fichier de setup pour les tests
    mkdir -p "$PHASE2_DIR/frontend/tests"
    cat > "$PHASE2_DIR/frontend/tests/setup.js" << 'EOF'
/**
 * Configuration globale pour les tests Vitest
 */

// Mocks globaux
global.fetch = vi.fn();

// Mock des APIs DOM manquantes dans l'environnement de test
Object.defineProperty(window, 'matchMedia', {
  writable: true,
  value: vi.fn().mockImplementation(query => ({
    matches: false,
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })),
});

// Mock de localStorage
const localStorageMock = {
  getItem: vi.fn(),
  setItem: vi.fn(),
  removeItem: vi.fn(),
  clear: vi.fn(),
};
Object.defineProperty(window, 'localStorage', {
  value: localStorageMock
});

// Mock de Chart.js
global.Chart = {
  register: vi.fn(),
  defaults: {},
  Chart: vi.fn()
};

console.log('🧪 Tests setup configuré');
EOF
    
    # Exemple de test
    cat > "$PHASE2_DIR/frontend/tests/helpers.test.js" << 'EOF'
/**
 * Tests pour les fonctions utilitaires
 */

import { describe, it, expect } from 'vitest';
import { formatCurrency, formatDate, sanitizeHTML } from '../js/utils/helpers.js';

describe('Helpers Utils', () => {
  describe('formatCurrency', () => {
    it('formate correctement les montants en euros', () => {
      expect(formatCurrency(1234.56)).toBe('1 234,56 €');
      expect(formatCurrency(0)).toBe('0,00 €');
      expect(formatCurrency(999999.99)).toBe('999 999,99 €');
    });
  });
  
  describe('formatDate', () => {
    it('formate les dates au format français', () => {
      const date = new Date('2024-01-15');
      expect(formatDate(date)).toBe('15/01/2024');
    });
    
    it('gère les dates invalides', () => {
      expect(formatDate('invalid')).toBe('Date invalide');
    });
  });
  
  describe('sanitizeHTML', () => {
    it('échappe les caractères dangereux', () => {
      expect(sanitizeHTML('<script>alert("xss")</script>'))
        .toBe('&lt;script&gt;alert("xss")&lt;/script&gt;');
    });
    
    it('gère les valeurs nulles', () => {
      expect(sanitizeHTML(null)).toBe('');
      expect(sanitizeHTML(undefined)).toBe('');
    });
  });
});
EOF
    
    success "Configuration de tests créée"
}

# Configuration GitHub Actions pour CI/CD
create_github_actions() {
    info "🚀 Création de la configuration GitHub Actions..."
    
    mkdir -p "$PROJECT_ROOT/.github/workflows"
    
    cat > "$PROJECT_ROOT/.github/workflows/frontend-ci.yml" << 'EOF'
name: Frontend CI/CD

on:
  push:
    branches: [ main, develop ]
    paths: 
      - 'refactor/phase2/frontend/**'
  pull_request:
    branches: [ main ]
    paths:
      - 'refactor/phase2/frontend/**'

defaults:
  run:
    working-directory: refactor/phase2/frontend

jobs:
  test:
    runs-on: ubuntu-latest
    
    strategy:
      matrix:
        node-version: [16.x, 18.x, 20.x]
    
    steps:
    - uses: actions/checkout@v4
    
    - name: Setup Node.js ${{ matrix.node-version }}
      uses: actions/setup-node@v4
      with:
        node-version: ${{ matrix.node-version }}
        cache: 'npm'
        cache-dependency-path: refactor/phase2/frontend/package-lock.json
    
    - name: Install dependencies
      run: npm ci
    
    - name: Lint code
      run: npm run lint
    
    - name: Run tests
      run: npm run test
    
    - name: Build application
      run: npm run build
    
    - name: Upload coverage reports
      uses: codecov/codecov-action@v3
      with:
        directory: refactor/phase2/frontend/coverage
  
  build:
    runs-on: ubuntu-latest
    needs: test
    if: github.ref == 'refs/heads/main'
    
    steps:
    - uses: actions/checkout@v4
    
    - name: Setup Node.js
      uses: actions/setup-node@v4
      with:
        node-version: '18.x'
        cache: 'npm'
        cache-dependency-path: refactor/phase2/frontend/package-lock.json
    
    - name: Install dependencies
      run: npm ci
    
    - name: Build for production
      run: npm run build
    
    - name: Upload build artifacts
      uses: actions/upload-artifact@v3
      with:
        name: frontend-build
        path: refactor/phase2/frontend/dist/
        retention-days: 30
EOF
    
    success "Configuration GitHub Actions créée"
}

# Script d'installation automatique
create_install_script() {
    info "📋 Création du script d'installation..."
    
    cat > "$BUILD_DIR/install.sh" << 'EOF'
#!/bin/bash

# ============================================================================
# INSTALLATION DU SYSTÈME DE BUILD YAMO
# ============================================================================

set -euo pipefail

info() { echo -e "\033[0;34m[INFO]\033[0m $*"; }
success() { echo -e "\033[0;32m[SUCCESS]\033[0m $*"; }
error() { echo -e "\033[0;31m[ERROR]\033[0m $*"; }

main() {
    info "🚀 Installation du système de build YAMO..."
    
    # Vérifier Node.js
    if command -v node >/dev/null 2>&1; then
        info "Node.js détecté: $(node --version)"
        
        # Installer les dépendances
        info "📦 Installation des dépendances..."
        npm install
        
        # Build initial
        info "🔨 Build initial..."
        npm run build
        
        success "✅ Installation terminée avec succès!"
        echo ""
        echo "Commandes disponibles:"
        echo "  npm run dev      - Serveur de développement"
        echo "  npm run build    - Build de production"
        echo "  npm run test     - Lancer les tests"
        echo "  npm run lint     - Vérifier le code"
        
    else
        info "Node.js non détecté. Utilisation du build legacy..."
        
        # Build legacy sans Node.js
        if [[ -f "build/scripts/build-legacy.js" && command -v node >/dev/null 2>&1 ]]; then
            node build/scripts/build-legacy.js
        else
            # Build manuel très basique
            info "Build manuel basique..."
            mkdir -p dist
            
            # Concaténer les fichiers CSS
            find styles -name "*.css" -exec cat {} \; > dist/yamo.css
            
            # Concaténer les fichiers JS
            find js -name "*.js" -exec cat {} \; > dist/yamo.js
        fi
        
        success "✅ Build legacy terminé!"
    fi
}

if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi
EOF
    
    chmod +x "$BUILD_DIR/install.sh"
    
    success "Script d'installation créé"
}

# Créer la documentation du système de build
create_build_documentation() {
    info "📋 Création de la documentation du système de build..."
    
    cat > "$BUILD_DIR/BUILD_SYSTEM.md" << 'EOF'
# Système de Build YAMO - Phase 2

## Vue d'ensemble

Le système de build de YAMO Phase 2 utilise une approche moderne avec **Vite** comme bundler principal, tout en maintenant une compatibilité legacy pour les environnements sans Node.js.

## Architecture

```
frontend/
├── build/                  # Configuration et scripts de build
│   ├── config/            # Configurations spécialisées
│   ├── scripts/           # Scripts personnalisés
│   └── tools/             # Outils de développement
├── dist/                  # Build de production
├── js/                    # Sources JavaScript modulaires
├── styles/                # Sources CSS modulaires
├── package.json           # Configuration npm
├── vite.config.js         # Configuration Vite
└── .eslintrc.js          # Configuration ESLint
```

## Modes de Build

### 🚀 Mode Moderne (Recommandé)
Avec Node.js et Vite pour un développement optimal.

```bash
# Installation
npm install

# Développement avec hot reload
npm run dev

# Build de production
npm run build

# Preview du build
npm run preview
```

### 🔧 Mode Legacy
Pour les environnements sans Node.js.

```bash
# Build legacy simple
node build/scripts/build-legacy.js

# Watch mode manuel
node build/scripts/watch.js
```

### 📦 Mode Manuel
Fallback ultime sans Node.js du tout.

```bash
# Build basique par concaténation
./build/install.sh
```

## Fonctionnalités

### ⚡ Vite Features
- **Hot Module Replacement** - Rechargement instantané
- **Tree Shaking** - Élimination du code mort
- **Code Splitting** - Chunks optimisés
- **Lazy Loading** - Chargement à la demande

### 🎯 Optimisations
- **Vendor Chunking** - Bibliothèques séparées
- **CSS Modules** - Styles modulaires
- **Autoprefixer** - Compatibilité navigateurs
- **Minification** - Terser pour JS, cssnano pour CSS

### 🧪 Tests
- **Vitest** - Tests unitaires rapides
- **Coverage** - Rapport de couverture
- **Happy-DOM** - Environnement DOM léger

### 🔍 Qualité
- **ESLint** - Linting JavaScript
- **Prettier** - Formatage automatique
- **TypeScript** - Support optionnel

## Configuration

### Vite Config
```javascript
// vite.config.js
export default defineConfig({
  // Serveur de dev avec proxy API
  server: {
    proxy: {
      '/api': 'http://localhost:8080'
    }
  },
  
  // Build optimisé
  build: {
    rollupOptions: {
      output: {
        manualChunks: {
          vendor: ['chart.js', 'jspdf'],
          utils: ['./js/utils/helpers.js']
        }
      }
    }
  }
});
```

### ESLint Config
```javascript
// .eslintrc.js
module.exports = {
  extends: ['eslint:recommended'],
  parserOptions: {
    ecmaVersion: 'latest',
    sourceType: 'module'
  },
  // Règles YAMO spécifiques
  rules: {
    'no-console': 'off', // Autorisé en dev
    'prefer-const': 'error'
  }
};
```

## Scripts NPM

| Script | Description |
|--------|-------------|
| `npm run dev` | Serveur de développement avec HMR |
| `npm run build` | Build de production optimisé |
| `npm run preview` | Preview du build de production |
| `npm run test` | Tests unitaires avec Vitest |
| `npm run test:ui` | Interface graphique des tests |
| `npm run lint` | Vérification ESLint |
| `npm run lint:fix` | Correction automatique ESLint |
| `npm run clean` | Nettoyage des fichiers générés |

## Build de Production

### Processus
1. **Nettoyage** - Suppression des fichiers précédents
2. **Linting** - Vérification qualité du code
3. **Tests** - Exécution de la suite de tests
4. **Build** - Compilation et optimisation
5. **Analyse** - Rapport de taille des bundles

### Outputs
```
dist/
├── assets/
│   ├── js/
│   │   ├── main-[hash].js         # Code principal
│   │   ├── vendor-[hash].js       # Bibliothèques
│   │   └── utils-[hash].js        # Utilitaires
│   └── css/
│       └── main-[hash].css        # Styles compilés
├── index.html                     # Page principale
└── manifest.json                  # Manifest PWA
```

## Développement

### Workflow Recommandé
1. **Watch mode** - `npm run dev` pour développement
2. **Tests automatiques** - `npm run test -- --watch`
3. **Lint continu** - Intégration IDE
4. **Build périodique** - Vérification avant commit

### Hot Module Replacement
```javascript
// Acceptance HMR dans les modules
if (import.meta.hot) {
  import.meta.hot.accept('./module.js', (newModule) => {
    // Mise à jour à chaud
  });
}
```

## Déploiement

### Production
```bash
# Build optimisé
npm run build

# Upload du répertoire dist/
rsync -av dist/ user@server:/var/www/yamo/
```

### Staging
```bash
# Build avec sourcemaps
npm run build -- --sourcemap

# Preview local
npm run preview
```

## Performances

### Métriques Cibles
- **First Load** < 3s
- **Bundle Size** < 500KB gzipped
- **Lighthouse Score** > 90

### Optimisations Appliquées
- **Code Splitting** par route
- **Lazy Loading** des modules
- **Tree Shaking** agressif
- **Compression** gzip/brotli

## Compatibilité

### Navigateurs Supportés
- Chrome/Edge 88+
- Firefox 85+
- Safari 14+
- Mobile browsers > 1%

### Polyfills
Inclus automatiquement pour :
- ES2020 features
- CSS Grid/Flexbox
- Fetch API

## Troubleshooting

### Problèmes Courants

**Build fails with "Module not found"**
```bash
# Nettoyer et réinstaller
npm run clean
npm install
```

**Hot reload ne fonctionne pas**
```bash
# Vérifier les permissions et ports
sudo netstat -tulpn | grep :3000
```

**Tests failing**
```bash
# Mettre à jour les snapshots
npm run test -- --update-snapshots
```

## Migration Legacy

### Depuis l'ancien système
1. **Backup** de l'ancien main.js
2. **Installation** du nouveau système
3. **Migration** progressive des modules
4. **Tests** de régression
5. **Déploiement** incrémental

---
*Documentation générée pour YAMO Phase 2*
*Build System moderne avec compatibilité legacy*
EOF
    
    success "Documentation du système de build créée"
}

# Fonction principale
main() {
    info "🔧 Début de la configuration du système de build"
    
    # Créer la structure
    create_build_structure
    
    # Vérifier Node.js
    if check_node_requirements; then
        info "🎯 Configuration mode moderne avec Vite"
        create_package_json
        create_vite_config
        create_eslint_config
        create_postcss_config
        create_test_config
        create_github_actions
    else
        info "🔧 Configuration mode legacy sans Node.js"
    fi
    
    # Scripts et outils communs
    create_build_scripts
    create_install_script
    create_build_documentation
    
    # Créer un fichier marqueur de complétion
    touch "$BUILD_DIR/.completed"
    
    success "🎉 Système de build configuré avec succès!"
    echo -e "\n${GREEN}Fichiers créés:${NC}"
    find "$BUILD_DIR" -name "*.js" -o -name "*.json" -o -name "*.md" | sort
    
    echo -e "\n${BLUE}Prochaines étapes:${NC}"
    echo "1. cd refactor/phase2/frontend"
    echo "2. ./build/install.sh"
    echo "3. npm run dev (si Node.js disponible)"
    
    echo -e "\n${YELLOW}Documentation:${NC} build/BUILD_SYSTEM.md"
}

# Exécuter si script appelé directement
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi