#!/bin/bash

# =============================================================================
# SCRIPT DE ROLLBACK AUTOMATIQUE - PROJET YAMO
# Phase 1 du Refactoring - Script de Restauration d'Urgence
# =============================================================================

# Configuration
BACKUP_DIR="./refactor/backups"
PROJECT_ROOT="$(pwd)"

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Fonctions d'affichage
print_header() {
    echo "============================================="
    echo "     ROLLBACK AUTOMATIQUE - PROJET YAMO"
    echo "     Restauration d'Urgence"
    echo "============================================="
}

print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Fonction pour lister les backups disponibles
list_backups() {
    print_status "Backups disponibles :"
    echo
    
    if [ ! -d "$BACKUP_DIR" ]; then
        print_error "Aucun répertoire de backup trouvé"
        return 1
    fi
    
    local backup_count=0
    
    # Lister les archives
    for backup in "$BACKUP_DIR"/*.tar.gz; do
        if [ -f "$backup" ]; then
            local basename=$(basename "$backup" .tar.gz)
            local size=$(du -h "$backup" | cut -f1)
            local date=$(echo "$basename" | grep -o '[0-9]\{8\}_[0-9]\{6\}' | sed 's/_/ /' | sed 's/\([0-9]\{4\}\)\([0-9]\{2\}\)\([0-9]\{2\}\) \([0-9]\{2\}\)\([0-9]\{2\}\)\([0-9]\{2\}\)/\1-\2-\3 \4:\5:\6/')
            
            echo "  [$((++backup_count))] $basename"
            echo "      Date: $date"
            echo "      Taille: $size"
            echo "      Fichier: $backup"
            echo
        fi
    done
    
    if [ $backup_count -eq 0 ]; then
        print_error "Aucun backup trouvé dans $BACKUP_DIR"
        return 1
    fi
    
    return 0
}

# Fonction pour sélectionner un backup
select_backup() {
    echo "Entrez le nom complet du backup à restaurer (ou 'list' pour voir la liste) :"
    read -r SELECTED_BACKUP
    
    if [ "$SELECTED_BACKUP" = "list" ]; then
        list_backups
        select_backup
        return
    fi
    
    # Vérifier si le backup existe
    if [ ! -f "$BACKUP_DIR/${SELECTED_BACKUP}.tar.gz" ]; then
        print_error "Backup non trouvé : $BACKUP_DIR/${SELECTED_BACKUP}.tar.gz"
        return 1
    fi
    
    print_success "Backup sélectionné : $SELECTED_BACKUP"
    return 0
}

# Fonction de sauvegarde de l'état actuel
backup_current_state() {
    print_status "Sauvegarde de l'état actuel avant restauration..."
    
    local current_backup="current_state_before_rollback_$(date +%Y%m%d_%H%M%S)"
    mkdir -p "$BACKUP_DIR/$current_backup"
    
    # Sauvegarder les fichiers modifiés
    local files_to_backup=(
        "index.php"
        "config/"
        "classes/"
        "api/"
        "js/"
    )
    
    for file in "${files_to_backup[@]}"; do
        if [ -e "$file" ]; then
            cp -r "$file" "$BACKUP_DIR/$current_backup/"
        fi
    done
    
    # Créer une archive
    cd "$BACKUP_DIR"
    tar -czf "${current_backup}.tar.gz" "$current_backup"
    rm -rf "$current_backup"
    cd - > /dev/null
    
    print_success "État actuel sauvegardé : ${current_backup}.tar.gz"
}

# Fonction de validation pré-rollback
validate_rollback() {
    print_status "Validation pré-rollback..."
    
    # Vérifier que nous sommes dans le bon répertoire
    if [ ! -f "index.php" ]; then
        print_error "Pas dans le répertoire racine du projet YAMO"
        return 1
    fi
    
    # Vérifier l'accès en écriture
    if [ ! -w "." ]; then
        print_error "Pas de permission d'écriture dans le répertoire courant"
        return 1
    fi
    
    # Vérifier que le backup est accessible
    if [ ! -f "$BACKUP_DIR/${SELECTED_BACKUP}.tar.gz" ]; then
        print_error "Backup non accessible : $BACKUP_DIR/${SELECTED_BACKUP}.tar.gz"
        return 1
    fi
    
    print_success "Validation pré-rollback OK"
    return 0
}

# Fonction de restauration
restore_backup() {
    print_status "Extraction du backup..."
    
    # Créer un répertoire temporaire
    local temp_dir="/tmp/yamo_rollback_$$"
    mkdir -p "$temp_dir"
    
    # Extraire le backup
    cd "$temp_dir"
    tar -xzf "$PROJECT_ROOT/$BACKUP_DIR/${SELECTED_BACKUP}.tar.gz"
    
    if [ $? -ne 0 ]; then
        print_error "Erreur lors de l'extraction du backup"
        cd "$PROJECT_ROOT"
        rm -rf "$temp_dir"
        return 1
    fi
    
    # Trouver le dossier extrait
    local extracted_dir=$(ls -1 | head -n 1)
    
    if [ ! -d "$extracted_dir" ]; then
        print_error "Structure de backup invalide"
        cd "$PROJECT_ROOT"
        rm -rf "$temp_dir"
        return 1
    fi
    
    cd "$PROJECT_ROOT"
    
    print_status "Restauration des fichiers..."
    
    # Restaurer les fichiers un par un
    local files_restored=0
    
    for file in "$temp_dir/$extracted_dir"/*; do
        if [ -e "$file" ]; then
            local basename=$(basename "$file")
            
            # Supprimer l'ancien fichier/dossier s'il existe
            if [ -e "$basename" ]; then
                rm -rf "$basename"
            fi
            
            # Copier le nouveau
            cp -r "$file" .
            
            if [ $? -eq 0 ]; then
                print_status "✓ $basename restauré"
                ((files_restored++))
            else
                print_error "✗ Erreur lors de la restauration de $basename"
            fi
        fi
    done
    
    # Nettoyer
    rm -rf "$temp_dir"
    
    if [ $files_restored -gt 0 ]; then
        print_success "Restauration terminée ($files_restored fichiers/dossiers restaurés)"
        return 0
    else
        print_error "Aucun fichier restauré"
        return 1
    fi
}

# Fonction de validation post-rollback
validate_restored_state() {
    print_status "Validation de l'état restauré..."
    
    # Vérifier les fichiers critiques
    local critical_files=(
        "index.php"
        "config/config.php"
        "classes/Database.php"
        "classes/Transaction.php"
        "api/transactions.php"
        "js/main.js"
    )
    
    local missing_files=0
    
    for file in "${critical_files[@]}"; do
        if [ -f "$file" ]; then
            print_status "✓ $file présent"
        else
            print_error "✗ $file manquant"
            ((missing_files++))
        fi
    done
    
    if [ $missing_files -eq 0 ]; then
        print_success "Validation post-rollback OK"
        return 0
    else
        print_error "Validation post-rollback ÉCHEC ($missing_files fichiers manquants)"
        return 1
    fi
}

# Fonction de test rapide
quick_test() {
    print_status "Test rapide de l'application restaurée..."
    
    # Test syntaxe PHP
    if php -l index.php > /dev/null 2>&1; then
        print_status "✓ Syntaxe PHP OK"
    else
        print_error "✗ Erreur de syntaxe PHP"
        return 1
    fi
    
    # Test des classes principales
    if php -r "
    include 'config/config.php';
    include 'classes/Database.php';
    echo 'Classes OK';
    " > /dev/null 2>&1; then
        print_status "✓ Classes principales OK"
    else
        print_error "✗ Problème avec les classes"
        return 1
    fi
    
    print_success "Test rapide OK"
    return 0
}

# Génération du rapport de rollback
generate_rollback_report() {
    local report_file="./refactor/rollback_report_$(date +%Y%m%d_%H%M%S).md"
    
    cat > "$report_file" << EOF
# Rapport de Rollback - YAMO

## Informations Générales
- **Date :** $(date)
- **Backup restauré :** $SELECTED_BACKUP
- **Statut :** Rollback terminé

## Détails de l'Opération
- **Backup source :** $BACKUP_DIR/${SELECTED_BACKUP}.tar.gz
- **Sauvegarde état précédent :** Oui
- **Validation :** $(if validate_restored_state > /dev/null 2>&1; then echo "✅ OK"; else echo "❌ Problèmes détectés"; fi)

## Actions Post-Rollback
1. Vérifier le fonctionnement de l'application
2. Tester les fonctionnalités critiques
3. Valider la configuration de la base de données
4. Redémarrer les services si nécessaire

## Fichiers Restaurés
- Configuration système
- Classes PHP principales
- APIs REST
- Interface utilisateur
- Scripts JavaScript

## Notes
Ce rollback a été effectué dans le cadre du processus de refactoring.
L'état précédent a été sauvegardé avant la restauration.

## Prochaines Étapes
1. Identifier la cause du problème nécessitant le rollback
2. Corriger les problèmes identifiés
3. Reprendre le refactoring avec précaution
EOF

    print_success "Rapport de rollback généré : $report_file"
}

# Fonction de confirmation
confirm_rollback() {
    echo
    print_warning "⚠️  ATTENTION : Cette opération va restaurer le projet à un état antérieur"
    print_warning "⚠️  L'état actuel sera sauvegardé avant la restauration"
    echo
    echo "Voulez-vous continuer ? (oui/non)"
    read -r confirmation
    
    case "$confirmation" in
        oui|OUI|o|O|yes|YES|y|Y)
            return 0
            ;;
        *)
            print_status "Rollback annulé par l'utilisateur"
            return 1
            ;;
    esac
}

# Mode interactif
interactive_mode() {
    print_header
    echo
    
    # Lister les backups
    if ! list_backups; then
        exit 1
    fi
    
    # Sélectionner le backup
    if ! select_backup; then
        exit 1
    fi
    
    # Confirmer l'opération
    if ! confirm_rollback; then
        exit 0
    fi
    
    # Procéder au rollback
    execute_rollback
}

# Mode automatique
automatic_mode() {
    local backup_name="$1"
    
    if [ -z "$backup_name" ]; then
        print_error "Nom de backup requis en mode automatique"
        echo "Usage: $0 -auto <nom_backup>"
        exit 1
    fi
    
    SELECTED_BACKUP="$backup_name"
    
    if [ ! -f "$BACKUP_DIR/${SELECTED_BACKUP}.tar.gz" ]; then
        print_error "Backup non trouvé : $SELECTED_BACKUP"
        exit 1
    fi
    
    print_status "Mode automatique - Backup : $SELECTED_BACKUP"
    execute_rollback
}

# Exécution du rollback
execute_rollback() {
    print_status "Début du processus de rollback..."
    
    # Validation
    if ! validate_rollback; then
        exit 1
    fi
    
    # Sauvegarde de l'état actuel
    backup_current_state
    
    # Restauration
    if restore_backup; then
        # Validation
        if validate_restored_state; then
            # Test rapide
            if quick_test; then
                generate_rollback_report
                print_success "ROLLBACK TERMINÉ AVEC SUCCÈS !"
                echo
                print_status "L'application a été restaurée à l'état : $SELECTED_BACKUP"
                print_status "Veuillez tester le fonctionnement et consulter le rapport généré"
            else
                print_error "ROLLBACK TERMINÉ MAIS PROBLÈMES DÉTECTÉS"
                print_status "Consultez les logs et testez manuellement"
            fi
        else
            print_error "ROLLBACK INCOMPLET - Validation échouée"
        fi
    else
        print_error "ÉCHEC DU ROLLBACK"
        exit 1
    fi
}

# Affichage de l'aide
show_help() {
    echo "Usage: $0 [options]"
    echo
    echo "Options:"
    echo "  -i, --interactive    Mode interactif (défaut)"
    echo "  -a, --auto <backup>  Mode automatique avec nom de backup"
    echo "  -l, --list          Lister les backups disponibles"
    echo "  -h, --help          Afficher cette aide"
    echo
    echo "Exemples:"
    echo "  $0                           # Mode interactif"
    echo "  $0 -l                        # Lister les backups"
    echo "  $0 -a YAMO_backup_20251104_173000  # Rollback automatique"
}

# Fonction principale
main() {
    # Vérifier si on est dans le bon répertoire
    if [ ! -f "index.php" ]; then
        print_error "Script à exécuter depuis la racine du projet YAMO"
        exit 1
    fi
    
    # Parser les arguments
    case "${1:-}" in
        -l|--list)
            list_backups
            ;;
        -a|--auto)
            automatic_mode "$2"
            ;;
        -h|--help)
            show_help
            ;;
        ""|"-i"|"--interactive")
            interactive_mode
            ;;
        *)
            print_error "Option inconnue : $1"
            show_help
            exit 1
            ;;
    esac
}

# Exécution
main "$@"