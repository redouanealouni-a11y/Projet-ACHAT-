#!/bin/bash

# ============================================================================
# PHASE 2 : SÉPARATION DES PRÉOCCUPATIONS - SCRIPT PRINCIPAL
# ============================================================================
# Auteur: MiniMax Agent
# Date: 2025-11-04
# Version: 1.0
# Description: Script maître pour orchestrer la Phase 2 du refactoring YAMO
# ============================================================================

set -euo pipefail  # Mode strict bash

# === VARIABLES GLOBALES ===
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
readonly PHASE2_DIR="$SCRIPT_DIR/phase2"
readonly BACKUP_DIR="$SCRIPT_DIR/backups"
readonly LOG_FILE="$SCRIPT_DIR/logs/phase2_$(date +%Y%m%d_%H%M%S).log"

# Couleurs pour affichage
readonly RED='\033[0;31m'
readonly GREEN='\033[0;32m'
readonly YELLOW='\033[1;33m'
readonly BLUE='\033[0;34m'
readonly PURPLE='\033[0;35m'
readonly CYAN='\033[0;36m'
readonly NC='\033[0m' # No Color

# === FONCTIONS UTILITAIRES ===

# Fonction de logging
log() {
    local level="$1"
    shift
    local message="$*"
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo -e "[$timestamp] [$level] $message" | tee -a "$LOG_FILE"
}

info() { log "INFO" "$@"; }
warn() { log "WARN" "${YELLOW}$*${NC}"; }
error() { log "ERROR" "${RED}$*${NC}"; }
success() { log "SUCCESS" "${GREEN}$*${NC}"; }

# Fonction pour créer les répertoires nécessaires
create_directories() {
    info "📁 Création de la structure Phase 2..."
    
    mkdir -p "$PHASE2_DIR"/{frontend,backend,scripts,tests}
    mkdir -p "$PHASE2_DIR/frontend"/{layouts,components,pages,styles,assets}
    mkdir -p "$PHASE2_DIR/backend"/{Controllers,Services,Repositories,Validators}
    mkdir -p "$SCRIPT_DIR/logs"
    
    success "Structure Phase 2 créée avec succès"
}

# Fonction pour vérifier les prérequis
check_prerequisites() {
    info "🔍 Vérification des prérequis Phase 2..."
    
    # Vérifier que Phase 1 est complète
    if [[ ! -f "$SCRIPT_DIR/PHASE1_RAPPORT_FINAL.md" ]]; then
        error "❌ Phase 1 non complétée. Exécutez d'abord la Phase 1."
        exit 1
    fi
    
    # Vérifier les fichiers critiques
    local critical_files=("$PROJECT_ROOT/index.php" "$PROJECT_ROOT/js/main.js" "$PROJECT_ROOT/classes/Transaction.php")
    for file in "${critical_files[@]}"; do
        if [[ ! -f "$file" ]]; then
            error "❌ Fichier critique manquant: $file"
            exit 1
        fi
    done
    
    # Vérifier l'espace disque (minimum 100MB)
    local available_space=$(df "$PROJECT_ROOT" | awk 'NR==2 {print $4}')
    if [[ $available_space -lt 100000 ]]; then
        warn "⚠️ Espace disque faible: ${available_space}K disponible"
    fi
    
    success "✅ Prérequis validés"
}

# Menu principal interactif
show_main_menu() {
    clear
    echo -e "${CYAN}"
    echo "╔══════════════════════════════════════════════════════════════╗"
    echo "║                    🏗️  PHASE 2 - YAMO REFACTORING           ║"
    echo "║                  Séparation des Préoccupations              ║"
    echo "╠══════════════════════════════════════════════════════════════╣"
    echo "║                                                              ║"
    echo "║  1. 🎨 Étape 1: Restructuration Frontend                    ║"
    echo "║     └── Extraction CSS, HTML modulaire, JS organisé         ║"
    echo "║                                                              ║"
    echo "║  2. 🔧 Étape 2: Refactoring Backend                         ║"
    echo "║     └── Services, Routing, Middleware                       ║"
    echo "║                                                              ║"
    echo "║  3. 🏭 Étape 3: Couche Métier                               ║"
    echo "║     └── Business Logic, Validators, Calculators             ║"
    echo "║                                                              ║"
    echo "║  4. 🚀 Étape 4: Optimisation                                ║"
    echo "║     └── Cache, Tests, Documentation                         ║"
    echo "║                                                              ║"
    echo "║  A. 🤖 Mode Automatique (Toutes les étapes)                ║"
    echo "║  S. 📊 Statut et Progression                                ║"
    echo "║  R. 📋 Rapport Détaillé                                     ║"
    echo "║  Q. ❌ Quitter                                               ║"
    echo "║                                                              ║"
    echo "╚══════════════════════════════════════════════════════════════╝"
    echo -e "${NC}"
}

# Fonction pour l'étape 1: Frontend
execute_step1_frontend() {
    info "🎨 ÉTAPE 1: Restructuration Frontend"
    echo -e "${BLUE}================================================${NC}"
    
    # 1.1 Extraction du CSS
    info "1.1 Extraction du CSS depuis index.php..."
    "$SCRIPT_DIR/extract_css_from_index.sh"
    
    # 1.2 Séparation HTML
    info "1.2 Séparation HTML en composants..."
    "$SCRIPT_DIR/separate_html_components.sh"
    
    # 1.3 Modularisation JavaScript
    info "1.3 Modularisation JavaScript avancée..."
    "$SCRIPT_DIR/modularize_javascript.sh"
    
    # 1.4 Système de build
    info "1.4 Configuration du système de build..."
    "$SCRIPT_DIR/setup_build_system.sh"
    
    success "✅ Étape 1 Frontend terminée avec succès"
}

# Fonction pour l'étape 2: Backend
execute_step2_backend() {
    info "🔧 ÉTAPE 2: Refactoring Backend"
    echo -e "${BLUE}================================================${NC}"
    
    # 2.1 Séparation Transaction.php
    info "2.1 Refactoring classe Transaction..."
    "$SCRIPT_DIR/refactor_transaction_class.sh"
    
    # 2.2 Routing centralisé
    info "2.2 Mise en place du routing centralisé..."
    "$SCRIPT_DIR/setup_centralized_routing.sh"
    
    # 2.3 Middleware
    info "2.3 Création des middleware..."
    "$SCRIPT_DIR/create_middleware.sh"
    
    # 2.4 Pattern Repository
    info "2.4 Implémentation pattern Repository..."
    "$SCRIPT_DIR/implement_repository_pattern.sh"
    
    success "✅ Étape 2 Backend terminée avec succès"
}

# Fonction pour l'étape 3: Couche Métier
execute_step3_business() {
    info "🏭 ÉTAPE 3: Couche Métier"
    echo -e "${BLUE}================================================${NC}"
    
    # 3.1 Services métier
    info "3.1 Création des services métier..."
    "$SCRIPT_DIR/create_business_services.sh"
    
    # 3.2 Validators
    info "3.2 Implémentation des validators..."
    "$SCRIPT_DIR/create_validators.sh"
    
    # 3.3 Calculators
    info "3.3 Création des calculators..."
    "$SCRIPT_DIR/create_calculators.sh"
    
    # 3.4 Events system
    info "3.4 Système d'événements..."
    "$SCRIPT_DIR/setup_events_system.sh"
    
    success "✅ Étape 3 Couche Métier terminée avec succès"
}

# Fonction pour l'étape 4: Optimisation
execute_step4_optimization() {
    info "🚀 ÉTAPE 4: Optimisation"
    echo -e "${BLUE}================================================${NC}"
    
    # 4.1 Cache
    info "4.1 Mise en place du cache..."
    "$SCRIPT_DIR/setup_caching.sh"
    
    # 4.2 Tests
    info "4.2 Génération des tests unitaires..."
    "$SCRIPT_DIR/generate_unit_tests.sh"
    
    # 4.3 Documentation
    info "4.3 Génération de la documentation..."
    "$SCRIPT_DIR/generate_documentation.sh"
    
    # 4.4 Monitoring
    info "4.4 Configuration du monitoring..."
    "$SCRIPT_DIR/setup_monitoring.sh"
    
    success "✅ Étape 4 Optimisation terminée avec succès"
}

# Mode automatique
execute_automatic_mode() {
    info "🤖 MODE AUTOMATIQUE - Exécution complète Phase 2"
    echo -e "${PURPLE}================================================================${NC}"
    
    local start_time=$(date +%s)
    
    # Sauvegarde avant démarrage
    info "💾 Création d'une sauvegarde pré-Phase 2..."
    "$SCRIPT_DIR/backup.sh" "pre-phase2"
    
    # Exécution séquentielle
    execute_step1_frontend
    execute_step2_backend
    execute_step3_business
    execute_step4_optimization
    
    # Validation finale
    info "🔍 Validation finale du refactoring..."
    "$SCRIPT_DIR/validate_phase2.sh"
    
    local end_time=$(date +%s)
    local duration=$((end_time - start_time))
    
    success "🎉 Phase 2 terminée en ${duration} secondes!"
    
    # Génération du rapport final
    "$SCRIPT_DIR/generate_phase2_report.sh"
}

# Affichage du statut
show_status() {
    echo -e "${CYAN}📊 STATUT PHASE 2${NC}"
    echo "=================================="
    
    # Vérifier les étapes complétées
    local steps_completed=0
    
    [[ -f "$PHASE2_DIR/frontend/.completed" ]] && { echo "✅ Étape 1: Frontend"; ((steps_completed++)); } || echo "⏳ Étape 1: Frontend"
    [[ -f "$PHASE2_DIR/backend/.completed" ]] && { echo "✅ Étape 2: Backend"; ((steps_completed++)); } || echo "⏳ Étape 2: Backend"
    [[ -f "$PHASE2_DIR/business/.completed" ]] && { echo "✅ Étape 3: Métier"; ((steps_completed++)); } || echo "⏳ Étape 3: Métier"
    [[ -f "$PHASE2_DIR/optimization/.completed" ]] && { echo "✅ Étape 4: Optimisation"; ((steps_completed++)); } || echo "⏳ Étape 4: Optimisation"
    
    echo ""
    echo "Progression: $steps_completed/4 étapes ($(( steps_completed * 25 ))%)"
    
    if [[ $steps_completed -eq 4 ]]; then
        success "🎉 Phase 2 complètement terminée!"
    fi
}

# Générer rapport détaillé
generate_detailed_report() {
    info "📋 Génération du rapport détaillé..."
    "$SCRIPT_DIR/generate_phase2_report.sh" --detailed
    success "Rapport généré: $SCRIPT_DIR/PHASE2_RAPPORT_DETAILLE.md"
}

# === FONCTION PRINCIPALE ===
main() {
    # Initialisation
    create_directories
    check_prerequisites
    
    info "🚀 Démarrage Phase 2 - Séparation des Préoccupations"
    
    # Boucle du menu principal
    while true; do
        show_main_menu
        echo -n "Votre choix: "
        read -r choice
        
        case $choice in
            1)
                execute_step1_frontend
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            2)
                execute_step2_backend
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            3)
                execute_step3_business
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            4)
                execute_step4_optimization
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            [Aa])
                execute_automatic_mode
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            [Ss])
                show_status
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            [Rr])
                generate_detailed_report
                echo -e "\n${GREEN}Appuyez sur Entrée pour continuer...${NC}"
                read -r
                ;;
            [Qq])
                info "👋 Fin de Phase 2"
                exit 0
                ;;
            *)
                warn "⚠️ Choix invalide. Veuillez réessayer."
                sleep 2
                ;;
        esac
    done
}

# Gestion des erreurs
trap 'error "❌ Erreur inattendue à la ligne $LINENO"; exit 1' ERR

# Point d'entrée
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi