#!/bin/bash

# =============================================================================
# SCRIPT DE BACKUP AUTOMATIQUE - PROJET YAMO
# Phase 1 du Refactoring - Préparation et Sauvegarde
# =============================================================================

# Configuration
PROJECT_NAME="YAMO"
BACKUP_DIR="./refactor/backups"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
BACKUP_NAME="${PROJECT_NAME}_backup_${TIMESTAMP}"

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction d'affichage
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

# Création du répertoire de backup
create_backup_directory() {
    print_status "Création du répertoire de backup..."
    mkdir -p "$BACKUP_DIR/$BACKUP_NAME"
    
    if [ $? -eq 0 ]; then
        print_success "Répertoire de backup créé : $BACKUP_DIR/$BACKUP_NAME"
    else
        print_error "Impossible de créer le répertoire de backup"
        exit 1
    fi
}

# Backup du code source
backup_source_code() {
    print_status "Sauvegarde du code source..."
    
    # Liste des fichiers et dossiers à sauvegarder
    SOURCES=(
        "index.php"
        "version.php"
        "api/"
        "classes/"
        "config/"
        "includes/"
        "install/"
        "js/"
        "README.md"
        "LICENSE"
        "DEPLOYMENT.md"
    )
    
    # Copie de chaque élément
    for source in "${SOURCES[@]}"; do
        if [ -e "$source" ]; then
            cp -r "$source" "$BACKUP_DIR/$BACKUP_NAME/"
            print_status "✓ $source sauvegardé"
        else
            print_warning "✗ $source non trouvé"
        fi
    done
    
    print_success "Code source sauvegardé"
}

# Backup de la configuration
backup_configuration() {
    print_status "Sauvegarde de la configuration..."
    
    # Créer un fichier de métadonnées
    cat > "$BACKUP_DIR/$BACKUP_NAME/backup_metadata.json" << EOF
{
    "backup_date": "$(date -Iseconds)",
    "project_name": "$PROJECT_NAME",
    "backup_type": "full_source_backup",
    "php_version": "$(php -v | head -n 1)",
    "git_commit": "$(git rev-parse HEAD 2>/dev/null || echo 'N/A')",
    "git_branch": "$(git branch --show-current 2>/dev/null || echo 'N/A')",
    "files_backed_up": [
        "index.php",
        "version.php", 
        "api/",
        "classes/",
        "config/",
        "includes/",
        "install/",
        "js/"
    ]
}
EOF
    
    print_success "Métadonnées de backup créées"
}

# Backup de la base de données (si accessible)
backup_database() {
    print_status "Tentative de sauvegarde de la base de données..."
    
    # Lire la configuration de la base de données
    if [ -f "config/config.php" ]; then
        print_status "Configuration trouvée, extraction des paramètres DB..."
        
        # Créer un script de backup SQL
        cat > "$BACKUP_DIR/$BACKUP_NAME/backup_database.sh" << 'EOF'
#!/bin/bash
# Script de backup de la base de données PostgreSQL

# Variables (à adapter selon votre configuration)
DB_HOST="localhost"
DB_PORT="5432" 
DB_NAME="caisse_regie"
DB_USER="postgres"

# Demander le mot de passe
echo "Entrez le mot de passe PostgreSQL:"
read -s DB_PASS

# Export de la base
PGPASSWORD="$DB_PASS" pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" > "./database_backup.sql"

if [ $? -eq 0 ]; then
    echo "✓ Base de données sauvegardée dans database_backup.sql"
else
    echo "✗ Erreur lors de la sauvegarde de la base de données"
fi
EOF
        
        chmod +x "$BACKUP_DIR/$BACKUP_NAME/backup_database.sh"
        print_success "Script de backup DB créé (exécution manuelle requise)"
    else
        print_warning "Configuration DB non trouvée - backup manuel requis"
    fi
}

# Créer un archive compressée
create_archive() {
    print_status "Création de l'archive compressée..."
    
    cd "$BACKUP_DIR"
    tar -czf "${BACKUP_NAME}.tar.gz" "$BACKUP_NAME"
    
    if [ $? -eq 0 ]; then
        print_success "Archive créée : ${BACKUP_NAME}.tar.gz"
        
        # Calculer la taille
        SIZE=$(du -h "${BACKUP_NAME}.tar.gz" | cut -f1)
        print_status "Taille de l'archive : $SIZE"
    else
        print_error "Erreur lors de la création de l'archive"
    fi
    
    cd - > /dev/null
}

# Validation du backup
validate_backup() {
    print_status "Validation du backup..."
    
    BACKUP_PATH="$BACKUP_DIR/$BACKUP_NAME"
    
    # Vérifier les fichiers critiques
    CRITICAL_FILES=("index.php" "config/config.php" "classes/Database.php" "api/transactions.php")
    
    for file in "${CRITICAL_FILES[@]}"; do
        if [ -f "$BACKUP_PATH/$file" ]; then
            print_status "✓ $file présent"
        else
            print_error "✗ $file manquant - BACKUP INCOMPLET"
            return 1
        fi
    done
    
    print_success "Validation du backup réussie"
    return 0
}

# Génération du rapport
generate_report() {
    print_status "Génération du rapport de backup..."
    
    REPORT_FILE="$BACKUP_DIR/$BACKUP_NAME/backup_report.md"
    
    cat > "$REPORT_FILE" << EOF
# Rapport de Backup - $PROJECT_NAME

## Informations Générales
- **Date :** $(date)
- **Nom du backup :** $BACKUP_NAME
- **Type :** Backup complet pré-refactoring
- **Taille :** $(du -h "$BACKUP_DIR/${BACKUP_NAME}.tar.gz" 2>/dev/null | cut -f1 || echo "N/A")

## Fichiers Sauvegardés
- ✅ Code source PHP complet
- ✅ Configuration
- ✅ Scripts JavaScript
- ✅ APIs REST
- ✅ Classes métier
- ✅ Métadonnées

## Statut
- **Code Source :** ✅ Complet
- **Configuration :** ✅ Sauvegardée  
- **Base de Données :** ⚠️ Script fourni (exécution manuelle)
- **Archive :** ✅ Créée

## Instructions de Restauration
1. Extraire l'archive : \`tar -xzf ${BACKUP_NAME}.tar.gz\`
2. Restaurer les fichiers dans le répertoire du projet
3. Restaurer la base avec le script fourni
4. Vérifier la configuration

## Notes
Ce backup a été créé dans le cadre de la Phase 1 du refactoring.
Tous les fichiers critiques sont préservés.
EOF

    print_success "Rapport généré : $REPORT_FILE"
}

# Fonction principale
main() {
    echo "============================================="
    echo "   BACKUP AUTOMATIQUE - PROJET YAMO"
    echo "   Phase 1 : Préparation et Sauvegarde"
    echo "============================================="
    echo
    
    create_backup_directory
    backup_source_code
    backup_configuration
    backup_database
    create_archive
    
    if validate_backup; then
        generate_report
        echo
        print_success "BACKUP COMPLETÉ AVEC SUCCÈS !"
        print_status "Localisation : $BACKUP_DIR/${BACKUP_NAME}.tar.gz"
        echo
    else
        print_error "BACKUP INCOMPLET - Vérifiez les erreurs ci-dessus"
        exit 1
    fi
}

# Vérifier si on est dans le bon répertoire
if [ ! -f "index.php" ]; then
    print_error "Script à exécuter depuis la racine du projet YAMO"
    exit 1
fi

# Exécution
main "$@"