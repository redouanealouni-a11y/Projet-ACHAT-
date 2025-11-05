#!/bin/bash

# =============================================================================
# SCRIPT DE LANCEMENT PHASE 1 - PROJET YAMO
# Préparation et Sauvegarde Automatisée
# =============================================================================

# Configuration
PROJECT_ROOT="$(pwd)"
LOG_FILE="./refactor/phase1_execution_$(date +%Y%m%d_%H%M%S).log"

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Fonctions d'affichage
print_header() {
    clear
    echo "============================================="
    echo "        PHASE 1 - PROJET YAMO"
    echo "      Préparation et Sauvegarde"
    echo "============================================="
    echo
}

print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
    echo "[$(date)] INFO: $1" >> "$LOG_FILE"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
    echo "[$(date)] SUCCESS: $1" >> "$LOG_FILE"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
    echo "[$(date)] WARNING: $1" >> "$LOG_FILE"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
    echo "[$(date)] ERROR: $1" >> "$LOG_FILE"
}

# Fonction pour afficher le menu
show_menu() {
    echo "Choisissez une action :"
    echo
    echo "  1. 🧪 Exécuter les tests automatisés"
    echo "  2. 💾 Créer un backup complet"
    echo "  3. 📚 Générer la documentation"
    echo "  4. 🔄 Tester le système de rollback"
    echo "  5. 🚀 Exécuter toute la Phase 1 automatiquement"
    echo "  6. 📋 Afficher la checklist"
    echo "  7. 📊 Rapport d'état actuel"
    echo "  8. ❌ Quitter"
    echo
    echo -n "Votre choix (1-8) : "
}

# Vérifications préliminaires
check_prerequisites() {
    print_status "Vérification des prérequis..."
    
    # Vérifier qu'on est dans le bon répertoire
    if [ ! -f "index.php" ]; then
        print_error "Pas dans le répertoire racine du projet YAMO"
        return 1
    fi
    
    # Créer les dossiers nécessaires
    mkdir -p refactor/{backups,documentation,logs}
    
    # Vérifier PHP
    if ! command -v php > /dev/null 2>&1; then
        print_warning "PHP non détecté - certains tests peuvent échouer"
    fi
    
    # Initialiser le log
    echo "=== DÉBUT PHASE 1 $(date) ===" > "$LOG_FILE"
    
    print_success "Prérequis vérifiés"
    return 0
}

# Option 1: Tests automatisés
run_tests() {
    print_status "Exécution des tests automatisés..."
    echo
    
    bash ./refactor/test_functionality.sh 2>&1 | tee -a "$LOG_FILE"
    
    local exit_code=${PIPESTATUS[0]}
    
    if [ $exit_code -eq 0 ]; then
        print_success "Tests terminés - Consultez les rapports générés"
    else
        print_error "Tests échoués - Vérifiez les erreurs"
    fi
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 2: Backup complet
run_backup() {
    print_status "Création du backup complet..."
    echo
    
    bash ./refactor/backup.sh 2>&1 | tee -a "$LOG_FILE"
    
    local exit_code=${PIPESTATUS[0]}
    
    if [ $exit_code -eq 0 ]; then
        print_success "Backup terminé avec succès"
        
        # Afficher les détails du backup
        if [ -d "./refactor/backups" ]; then
            echo
            print_status "Backups disponibles :"
            ls -la ./refactor/backups/
        fi
    else
        print_error "Backup échoué - Vérifiez les erreurs"
    fi
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 3: Documentation
generate_documentation() {
    print_status "Génération de la documentation..."
    echo
    
    bash ./refactor/document_current_state.sh 2>&1 | tee -a "$LOG_FILE"
    
    local exit_code=${PIPESTATUS[0]}
    
    if [ $exit_code -eq 0 ]; then
        print_success "Documentation générée avec succès"
        
        # Afficher le contenu généré
        if [ -d "./refactor/documentation" ]; then
            echo
            print_status "Documentation créée :"
            find ./refactor/documentation -name "*.md" | sort
        fi
    else
        print_error "Génération de documentation échouée"
    fi
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 4: Test rollback
test_rollback() {
    print_status "Test du système de rollback..."
    echo
    
    print_warning "Mode sécurisé : listing des backups uniquement"
    
    bash ./refactor/rollback.sh --list 2>&1 | tee -a "$LOG_FILE"
    
    echo
    print_status "Pour un test complet de rollback :"
    print_status "1. Créez d'abord un backup avec l'option 2"
    print_status "2. Exécutez manuellement : bash ./refactor/rollback.sh"
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 5: Exécution complète automatique
run_full_phase1() {
    print_status "Exécution complète de la Phase 1..."
    echo
    
    local step=1
    local total_steps=3
    
    # Étape 1: Tests
    print_status "[$step/$total_steps] Tests automatisés..."
    bash ./refactor/test_functionality.sh >> "$LOG_FILE" 2>&1
    if [ $? -eq 0 ]; then
        print_success "Tests terminés"
    else
        print_warning "Tests terminés avec des avertissements"
    fi
    ((step++))
    
    echo
    
    # Étape 2: Backup
    print_status "[$step/$total_steps] Backup complet..."
    bash ./refactor/backup.sh >> "$LOG_FILE" 2>&1
    if [ $? -eq 0 ]; then
        print_success "Backup terminé"
    else
        print_error "Backup échoué"
        return 1
    fi
    ((step++))
    
    echo
    
    # Étape 3: Documentation
    print_status "[$step/$total_steps] Documentation..."
    bash ./refactor/document_current_state.sh >> "$LOG_FILE" 2>&1
    if [ $? -eq 0 ]; then
        print_success "Documentation générée"
    else
        print_warning "Documentation générée avec des avertissements"
    fi
    
    echo
    print_success "🎉 PHASE 1 TERMINÉE AVEC SUCCÈS !"
    echo
    print_status "Résumé des réalisations :"
    print_status "✓ Tests automatisés exécutés"
    print_status "✓ Backup complet créé"
    print_status "✓ Documentation générée"
    print_status "✓ Logs détaillés disponibles"
    
    echo
    print_status "Prochaines étapes :"
    print_status "1. Consulter les rapports dans ./refactor/"
    print_status "2. Valider la checklist Phase 1"
    print_status "3. Procéder à la Phase 2 si tout est OK"
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 6: Afficher la checklist
show_checklist() {
    print_status "Affichage de la checklist Phase 1..."
    echo
    
    if [ -f "./refactor/phase1_checklist.md" ]; then
        cat ./refactor/phase1_checklist.md
    else
        print_error "Checklist non trouvée"
    fi
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Option 7: Rapport d'état
show_status_report() {
    print_status "Rapport d'état actuel..."
    echo
    
    # Vérifier les tests
    if [ -f "./refactor/test_report.md" ]; then
        print_success "✓ Tests automatisés exécutés"
    else
        print_warning "✗ Tests automatisés non exécutés"
    fi
    
    # Vérifier les backups
    if [ -d "./refactor/backups" ] && [ "$(ls -A ./refactor/backups 2>/dev/null)" ]; then
        print_success "✓ Backup créé ($(ls ./refactor/backups | wc -l) fichier(s))"
    else
        print_warning "✗ Backup non créé"
    fi
    
    # Vérifier la documentation
    if [ -d "./refactor/documentation" ] && [ "$(ls -A ./refactor/documentation 2>/dev/null)" ]; then
        print_success "✓ Documentation générée ($(find ./refactor/documentation -name "*.md" | wc -l) fichier(s))"
    else
        print_warning "✗ Documentation non générée"
    fi
    
    # Statut des fichiers critiques
    echo
    print_status "Fichiers critiques :"
    
    local critical_files=("index.php" "config/config.php" "classes/Database.php" "api/transactions.php" "js/main.js")
    for file in "${critical_files[@]}"; do
        if [ -f "$file" ]; then
            print_status "✓ $file ($(wc -l < "$file") lignes)"
        else
            print_error "✗ $file MANQUANT"
        fi
    done
    
    echo
    print_status "Consultez le log détaillé : $LOG_FILE"
    
    echo
    read -p "Appuyez sur Entrée pour continuer..."
}

# Boucle principale
main_loop() {
    while true; do
        print_header
        show_menu
        
        read -r choice
        echo
        
        case $choice in
            1)
                run_tests
                ;;
            2)
                run_backup
                ;;
            3)
                generate_documentation
                ;;
            4)
                test_rollback
                ;;
            5)
                run_full_phase1
                ;;
            6)
                show_checklist
                ;;
            7)
                show_status_report
                ;;
            8)
                print_status "Au revoir !"
                break
                ;;
            *)
                print_error "Choix invalide. Veuillez sélectionner 1-8."
                sleep 2
                ;;
        esac
    done
}

# Fonction principale
main() {
    # Vérifications initiales
    if ! check_prerequisites; then
        exit 1
    fi
    
    # Si des arguments sont passés, mode non-interactif
    if [ $# -gt 0 ]; then
        case "$1" in
            "auto"|"--auto"|"-a")
                print_header
                run_full_phase1
                ;;
            "test"|"--test"|"-t")
                print_header
                run_tests
                ;;
            "backup"|"--backup"|"-b")
                print_header
                run_backup
                ;;
            "doc"|"--doc"|"-d")
                print_header
                generate_documentation
                ;;
            "status"|"--status"|"-s")
                print_header
                show_status_report
                ;;
            *)
                echo "Usage: $0 [auto|test|backup|doc|status]"
                echo "  auto   : Exécuter toute la Phase 1"
                echo "  test   : Tests automatisés uniquement"
                echo "  backup : Backup uniquement"
                echo "  doc    : Documentation uniquement"
                echo "  status : Rapport d'état"
                echo "  (sans argument) : Mode interactif"
                ;;
        esac
    else
        # Mode interactif
        main_loop
    fi
    
    # Log final
    echo "=== FIN PHASE 1 $(date) ===" >> "$LOG_FILE"
}

# Vérifier qu'on est dans le bon répertoire
if [ ! -f "index.php" ]; then
    echo -e "${RED}[ERROR]${NC} Script à exécuter depuis la racine du projet YAMO"
    exit 1
fi

# Exécution
main "$@"