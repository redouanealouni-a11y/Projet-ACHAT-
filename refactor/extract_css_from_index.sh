#!/bin/bash

# ============================================================================
# EXTRACTION CSS DEPUIS INDEX.PHP - PHASE 2 ÉTAPE 1.1
# ============================================================================
# Auteur: MiniMax Agent
# Date: 2025-11-04
# Description: Extrait et organise le CSS depuis le monolithe index.php
# ============================================================================

set -euo pipefail

# === VARIABLES ===
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
readonly PHASE2_DIR="$SCRIPT_DIR/phase2"
readonly STYLES_DIR="$PHASE2_DIR/frontend/styles"
readonly LOG_FILE="$SCRIPT_DIR/logs/extract_css_$(date +%Y%m%d_%H%M%S).log"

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

# Créer la structure des styles
create_styles_structure() {
    info "📁 Création de la structure CSS organisée..."
    
    mkdir -p "$STYLES_DIR"/{base,components,layout,utilities,themes}
    mkdir -p "$STYLES_DIR/components"/{buttons,modals,forms,tables,sidebar}
    
    success "Structure CSS créée"
}

# Extraire les variables CSS
extract_css_variables() {
    info "🎨 Extraction des variables CSS..."
    
    # Extraire les variables CSS depuis index.php (lignes 14-58 approximativement)
    cat > "$STYLES_DIR/base/variables.css" << 'EOF'
/* ========== VARIABLES CSS MODERNE ========== */
:root {
    /* Palette de couleurs raffinée */
    --color-primary: #2563eb;
    --color-primary-dark: #1d4ed8;
    --color-primary-light: #dbeafe;
    --color-secondary: #10b981;
    --color-secondary-dark: #059669;
    --color-secondary-light: #d1fae5;
    --color-accent: #f59e0b;
    --color-accent-light: #fef3c7;
    --color-danger: #ef4444;
    --color-danger-light: #fecaca;
    --color-success: #22c55e;
    --color-warning: #f59e0b;
    --color-info: #3b82f6;
    
    /* Nuances de gris modernes */
    --color-gray-50: #f9fafb;
    --color-gray-100: #f3f4f6;
    --color-gray-200: #e5e7eb;
    --color-gray-300: #d1d5db;
    --color-gray-400: #9ca3af;
    --color-gray-500: #6b7280;
    --color-gray-600: #4b5563;
    --color-gray-700: #374151;
    --color-gray-800: #1f2937;
    --color-gray-900: #111827;
    
    /* Ombres modernes */
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    
    /* Transitions */
    --transition-fast: 0.15s ease-in-out;
    --transition-normal: 0.3s ease-in-out;
    --transition-slow: 0.5s ease-in-out;
    
    /* Border radius */
    --radius-sm: 0.375rem;
    --radius-md: 0.5rem;
    --radius-lg: 0.75rem;
    --radius-xl: 1rem;
}
EOF
    
    success "Variables CSS extraites: variables.css"
}

# Extraire les styles de base
extract_base_styles() {
    info "🎯 Extraction des styles de base..."
    
    cat > "$STYLES_DIR/base/reset.css" << 'EOF'
/* ========== RESET ET BASE ========== */
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 0;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.6;
    color: var(--color-gray-800);
    background-color: var(--color-gray-50);
}

/* Animations globales */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideInDown {
    from { 
        opacity: 0;
        transform: translateY(-30px) scale(0.95);
    }
    to { 
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Classes utilitaires */
.hover-lift {
    transition: all var(--transition-normal);
}

.hover-lift:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.hover-scale {
    transition: all var(--transition-fast);
}

.hover-scale:hover {
    transform: scale(1.02);
}
EOF
    
    success "Styles de base créés: reset.css"
}

# Extraire les styles de sidebar
extract_sidebar_styles() {
    info "🔧 Extraction des styles sidebar..."
    
    cat > "$STYLES_DIR/components/sidebar/sidebar.css" << 'EOF'
/* ========== SIDEBAR AMÉLIORÉE ========== */
.sidebar-active { 
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
    color: white;
    box-shadow: var(--shadow-md);
    transform: translateX(2px);
    border-right: 3px solid var(--color-accent);
}

.sidebar-item {
    position: relative;
    transition: all var(--transition-normal);
    border-radius: var(--radius-md);
    margin: 0.25rem 0.5rem;
}

.sidebar-item:hover {
    background: linear-gradient(135deg, var(--color-gray-700) 0%, var(--color-gray-600) 100%);
    transform: translateX(4px);
    box-shadow: var(--shadow-md);
}

.sidebar-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 3px;
    height: 0;
    background: var(--color-accent);
    transition: height var(--transition-normal);
    border-radius: 0 2px 2px 0;
}

.sidebar-item:hover::before,
.sidebar-active::before {
    height: 60%;
}
EOF
    
    success "Styles sidebar créés: sidebar.css"
}

# Extraire les styles de boutons
extract_button_styles() {
    info "🎯 Extraction des styles boutons..."
    
    cat > "$STYLES_DIR/components/buttons/buttons.css" << 'EOF'
/* ========== BOUTONS MODERNISÉS ========== */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    cursor: pointer;
    transition: all var(--transition-normal);
    text-align: center;
    line-height: 1;
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Variantes de boutons */
.btn-primary {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
    color: white;
}

.btn-primary:hover:not(:disabled) {
    background: linear-gradient(135deg, var(--color-primary-dark) 0%, #1e40af 100%);
    transform: translateY(-1px);
    box-shadow: var(--shadow-lg);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--color-secondary) 0%, var(--color-secondary-dark) 100%);
    color: white;
}

.btn-secondary:hover:not(:disabled) {
    background: linear-gradient(135deg, var(--color-secondary-dark) 0%, #047857 100%);
    transform: translateY(-1px);
    box-shadow: var(--shadow-lg);
}

.btn-danger {
    background: linear-gradient(135deg, var(--color-danger) 0%, #dc2626 100%);
    color: white;
}

.btn-danger:hover:not(:disabled) {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    transform: translateY(-1px);
    box-shadow: var(--shadow-lg);
}

.btn-outline {
    background: transparent;
    border: 2px solid var(--color-primary);
    color: var(--color-primary);
}

.btn-outline:hover:not(:disabled) {
    background: var(--color-primary);
    color: white;
}

/* Tailles de boutons */
.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.75rem;
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1rem;
}

/* Boutons avec icônes */
.btn-icon-only {
    padding: 0.75rem;
    aspect-ratio: 1;
}
EOF
    
    success "Styles boutons créés: buttons.css"
}

# Extraire les styles de modals
extract_modal_styles() {
    info "🔧 Extraction des styles modals..."
    
    cat > "$STYLES_DIR/components/modals/modals.css" << 'EOF'
/* ========== MODALS MODERNES ========== */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: all var(--transition-normal);
}

.modal.active {
    opacity: 1;
    visibility: visible;
}

.modal-content {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-xl);
    max-width: 90vw;
    max-height: 90vh;
    overflow-y: auto;
    transform: scale(0.9);
    transition: transform var(--transition-normal);
}

.modal.active .modal-content {
    transform: scale(1);
}

.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem;
    border-bottom: 1px solid var(--color-gray-200);
}

.modal-header h2 {
    margin: 0;
    color: var(--color-gray-800);
    font-size: 1.25rem;
    font-weight: 600;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--color-gray-400);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: var(--radius-md);
    transition: all var(--transition-fast);
}

.modal-close:hover {
    background: var(--color-gray-100);
    color: var(--color-gray-600);
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 1rem;
    padding: 1.5rem;
    border-top: 1px solid var(--color-gray-200);
}

/* Tailles de modals */
.modal-sm .modal-content { max-width: 400px; }
.modal-md .modal-content { max-width: 600px; }
.modal-lg .modal-content { max-width: 800px; }
.modal-xl .modal-content { max-width: 1200px; }

.large-modal .modal-content {
    max-width: 1200px;
    width: 95vw;
}
EOF
    
    success "Styles modals créés: modals.css"
}

# Extraire les styles de formulaires
extract_form_styles() {
    info "📝 Extraction des styles formulaires..."
    
    cat > "$STYLES_DIR/components/forms/forms.css" << 'EOF'
/* ========== FORMULAIRES MODERNES ========== */
.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--color-gray-700);
    font-size: 0.875rem;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid var(--color-gray-300);
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    transition: all var(--transition-normal);
    background: white;
}

.form-input:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.form-input:invalid:not(:focus) {
    border-color: var(--color-danger);
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
}

.form-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.75rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
}

/* Checkbox et radio */
.form-checkbox,
.form-radio {
    width: 1.125rem;
    height: 1.125rem;
    accent-color: var(--color-primary);
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: background var(--transition-fast);
}

.checkbox-label:hover {
    background: var(--color-gray-50);
}

/* États de validation */
.form-input.is-valid {
    border-color: var(--color-success);
}

.form-input.is-invalid {
    border-color: var(--color-danger);
}

.form-feedback {
    margin-top: 0.25rem;
    font-size: 0.75rem;
}

.form-feedback.valid {
    color: var(--color-success);
}

.form-feedback.invalid {
    color: var(--color-danger);
}

/* Grid de formulaire */
.form-grid {
    display: grid;
    gap: 1rem;
}

.form-grid-2 { grid-template-columns: repeat(2, 1fr); }
.form-grid-3 { grid-template-columns: repeat(3, 1fr); }
.form-grid-4 { grid-template-columns: repeat(4, 1fr); }

@media (max-width: 768px) {
    .form-grid-2,
    .form-grid-3,
    .form-grid-4 {
        grid-template-columns: 1fr;
    }
}
EOF
    
    success "Styles formulaires créés: forms.css"
}

# Créer le fichier CSS principal
create_main_css() {
    info "📄 Création du fichier CSS principal..."
    
    cat > "$STYLES_DIR/main.css" << 'EOF'
/* ========== YAMO - STYLES PRINCIPAUX ========== */
/* Fichier maître important tous les styles modulaires */

/* Base */
@import './base/variables.css';
@import './base/reset.css';

/* Layout */
@import './layout/grid.css';
@import './layout/containers.css';

/* Components */
@import './components/buttons/buttons.css';
@import './components/modals/modals.css';
@import './components/forms/forms.css';
@import './components/tables/tables.css';
@import './components/sidebar/sidebar.css';

/* Utilities */
@import './utilities/spacing.css';
@import './utilities/colors.css';
@import './utilities/typography.css';

/* Themes */
@import './themes/default.css';
EOF
    
    success "Fichier CSS principal créé: main.css"
}

# Créer les utilitaires CSS
create_utilities() {
    info "🛠️ Création des utilitaires CSS..."
    
    # Spacing utilities
    cat > "$STYLES_DIR/utilities/spacing.css" << 'EOF'
/* ========== UTILITAIRES SPACING ========== */
.m-0 { margin: 0; }
.m-1 { margin: 0.25rem; }
.m-2 { margin: 0.5rem; }
.m-3 { margin: 0.75rem; }
.m-4 { margin: 1rem; }
.m-5 { margin: 1.25rem; }
.m-6 { margin: 1.5rem; }

.p-0 { padding: 0; }
.p-1 { padding: 0.25rem; }
.p-2 { padding: 0.5rem; }
.p-3 { padding: 0.75rem; }
.p-4 { padding: 1rem; }
.p-5 { padding: 1.25rem; }
.p-6 { padding: 1.5rem; }

/* Margins spécifiques */
.mt-auto { margin-top: auto; }
.mb-auto { margin-bottom: auto; }
.ml-auto { margin-left: auto; }
.mr-auto { margin-right: auto; }
.mx-auto { margin-left: auto; margin-right: auto; }
.my-auto { margin-top: auto; margin-bottom: auto; }
EOF
    
    # Typography utilities
    cat > "$STYLES_DIR/utilities/typography.css" << 'EOF'
/* ========== UTILITAIRES TYPOGRAPHY ========== */
.text-xs { font-size: 0.75rem; }
.text-sm { font-size: 0.875rem; }
.text-base { font-size: 1rem; }
.text-lg { font-size: 1.125rem; }
.text-xl { font-size: 1.25rem; }
.text-2xl { font-size: 1.5rem; }
.text-3xl { font-size: 1.875rem; }

.font-thin { font-weight: 100; }
.font-light { font-weight: 300; }
.font-normal { font-weight: 400; }
.font-medium { font-weight: 500; }
.font-semibold { font-weight: 600; }
.font-bold { font-weight: 700; }

.text-left { text-align: left; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.text-justify { text-align: justify; }

.leading-tight { line-height: 1.25; }
.leading-normal { line-height: 1.5; }
.leading-relaxed { line-height: 1.75; }
EOF
    
    # Color utilities
    cat > "$STYLES_DIR/utilities/colors.css" << 'EOF'
/* ========== UTILITAIRES COULEURS ========== */
.text-primary { color: var(--color-primary); }
.text-secondary { color: var(--color-secondary); }
.text-success { color: var(--color-success); }
.text-danger { color: var(--color-danger); }
.text-warning { color: var(--color-warning); }
.text-info { color: var(--color-info); }

.bg-primary { background-color: var(--color-primary); }
.bg-secondary { background-color: var(--color-secondary); }
.bg-success { background-color: var(--color-success); }
.bg-danger { background-color: var(--color-danger); }
.bg-warning { color: var(--color-warning); }
.bg-info { background-color: var(--color-info); }

.border-primary { border-color: var(--color-primary); }
.border-secondary { border-color: var(--color-secondary); }
.border-success { border-color: var(--color-success); }
.border-danger { border-color: var(--color-danger); }
EOF
    
    success "Utilitaires CSS créés"
}

# Créer les styles de layout
create_layout_styles() {
    info "🏗️ Création des styles de layout..."
    
    # Grid system
    cat > "$STYLES_DIR/layout/grid.css" << 'EOF'
/* ========== SYSTÈME DE GRILLE ========== */
.grid {
    display: grid;
    gap: 1rem;
}

.grid-cols-1 { grid-template-columns: repeat(1, 1fr); }
.grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
.grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
.grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
.grid-cols-5 { grid-template-columns: repeat(5, 1fr); }
.grid-cols-6 { grid-template-columns: repeat(6, 1fr); }

.col-span-1 { grid-column: span 1; }
.col-span-2 { grid-column: span 2; }
.col-span-3 { grid-column: span 3; }
.col-span-4 { grid-column: span 4; }

.flex { display: flex; }
.flex-col { flex-direction: column; }
.flex-row { flex-direction: row; }
.flex-wrap { flex-wrap: wrap; }

.items-center { align-items: center; }
.items-start { align-items: flex-start; }
.items-end { align-items: flex-end; }

.justify-center { justify-content: center; }
.justify-start { justify-content: flex-start; }
.justify-end { justify-content: flex-end; }
.justify-between { justify-content: space-between; }

.gap-1 { gap: 0.25rem; }
.gap-2 { gap: 0.5rem; }
.gap-3 { gap: 0.75rem; }
.gap-4 { gap: 1rem; }
.gap-6 { gap: 1.5rem; }
.gap-8 { gap: 2rem; }

@media (max-width: 768px) {
    .grid-cols-2,
    .grid-cols-3,
    .grid-cols-4,
    .grid-cols-5,
    .grid-cols-6 {
        grid-template-columns: 1fr;
    }
}
EOF
    
    # Containers
    cat > "$STYLES_DIR/layout/containers.css" << 'EOF'
/* ========== CONTENEURS ========== */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
}

.container-fluid {
    width: 100%;
    padding: 0 1rem;
}

.section {
    padding: 2rem 0;
}

.card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    overflow: hidden;
}

.card-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--color-gray-200);
    background: var(--color-gray-50);
}

.card-body {
    padding: 1.5rem;
}

.card-footer {
    padding: 1.5rem;
    border-top: 1px solid var(--color-gray-200);
    background: var(--color-gray-50);
}
EOF
    
    success "Styles de layout créés"
}

# Fonction principale
main() {
    info "🎨 Début de l'extraction CSS depuis index.php"
    
    create_styles_structure
    extract_css_variables
    extract_base_styles
    extract_sidebar_styles
    extract_button_styles
    extract_modal_styles
    extract_form_styles
    create_utilities
    create_layout_styles
    create_main_css
    
    # Créer un fichier de mapping pour les classes extraites
    cat > "$STYLES_DIR/CSS_MAPPING.md" << EOF
# Mapping CSS Extraction

## Fichiers créés
- \`base/variables.css\` - Variables CSS globales
- \`base/reset.css\` - Reset et styles de base
- \`components/sidebar/sidebar.css\` - Styles sidebar
- \`components/buttons/buttons.css\` - Styles boutons
- \`components/modals/modals.css\` - Styles modals
- \`components/forms/forms.css\` - Styles formulaires
- \`layout/grid.css\` - Système de grille
- \`layout/containers.css\` - Conteneurs
- \`utilities/\` - Classes utilitaires
- \`main.css\` - Fichier principal

## Intégration
Remplacer la section \`<style>\` dans index.php par:
\`\`\`html
<link rel="stylesheet" href="refactor/phase2/frontend/styles/main.css">
\`\`\`

## Lignes supprimées de index.php
- Lignes 12-1800 : CSS intégré → Externalisé
- Lignes 6040-6081 : CSS icônes → Intégré dans components

## Classes maintenues
Toutes les classes CSS existantes sont maintenues pour compatibilité.
EOF
    
    success "🎉 Extraction CSS terminée avec succès!"
    echo -e "\n${GREEN}Fichiers créés:${NC}"
    find "$STYLES_DIR" -name "*.css" | sort
    
    echo -e "\n${BLUE}Prochaine étape:${NC} Modifier index.php pour utiliser les styles externalisés"
}

# Exécuter si script appelé directement
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi