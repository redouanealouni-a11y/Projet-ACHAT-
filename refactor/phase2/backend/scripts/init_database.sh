#!/bin/bash

# Script d'initialisation de la base de données YAMO
# Version: 2.0.0
# Date: 2025-11-04

set -e

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
LOG_FILE="$PROJECT_DIR/logs/database_init.log"
BACKUP_DIR="$PROJECT_DIR/backups"

# Couleurs pour l'affichage
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonctions utilitaires
log() {
    echo -e "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

error() {
    echo -e "${RED}[ERROR]${NC} $1" | tee -a "$LOG_FILE"
    exit 1
}

success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1" | tee -a "$LOG_FILE"
}

warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1" | tee -a "$LOG_FILE"
}

info() {
    echo -e "${BLUE}[INFO]${NC} $1" | tee -a "$LOG_FILE"
}

# Vérification des prérequis
check_prerequisites() {
    log "🔍 Vérification des prérequis..."
    
    # Vérifier PHP
    if ! command -v php &> /dev/null; then
        error "PHP n'est pas installé ou n'est pas dans le PATH"
    fi
    
    # Vérifier Composer
    if ! command -v composer &> /dev/null; then
        error "Composer n'est pas installé ou n'est pas dans le PATH"
    fi
    
    # Vérifier PostgreSQL
    if ! command -v psql &> /dev/null; then
        error "PostgreSQL client n'est pas installé"
    fi
    
    # Vérifier les extensions PHP requises
    php -m | grep -q "pdo" || error "Extension PDO PHP manquante"
    php -m | grep -q "pdo_pgsql" || error "Extension pdo_pgsql manquante"
    php -m | grep -q "mbstring" || error "Extension mbstring manquante"
    
    success "Tous les prérequis sont satisfaits"
}

# Configuration des variables d'environnement
setup_environment() {
    log "⚙️  Configuration de l'environnement..."
    
    # Charger les variables d'environnement
    if [ -f "$PROJECT_DIR/.env" ]; then
        set -a
        source "$PROJECT_DIR/.env"
        set +a
        success "Variables d'environnement chargées depuis .env"
    else
        warning "Fichier .env non trouvé, utilisation des valeurs par défaut"
    fi
    
    # Définir les valeurs par défaut
    DB_HOST="${DB_HOST:-localhost}"
    DB_PORT="${DB_PORT:-5432}"
    DB_NAME="${DB_NAME:-yamo}"
    DB_USER="${DB_USER:-yamo_user}"
    DB_PASSWORD="${DB_PASSWORD:-yamo_secure_password_2025}"
    
    info "Configuration de base de données:"
    info "  Host: $DB_HOST"
    info "  Port: $DB_PORT"
    info "  Database: $DB_NAME"
    info "  User: $DB_USER"
}

# Sauvegarde de la base existante
backup_existing_database() {
    log "💾 Sauvegarde de la base de données existante..."
    
    if PGPASSWORD="$DB_PASSWORD" psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d postgres -c "SELECT 1" &> /dev/null; then
        
        # Créer le répertoire de sauvegarde
        mkdir -p "$BACKUP_DIR"
        
        # Créer la sauvegarde
        BACKUP_FILE="$BACKUP_DIR/yamo_backup_$(date +%Y%m%d_%H%M%S).sql"
        PGPASSWORD="$DB_PASSWORD" pg_dump \
            -h "$DB_HOST" \
            -p "$DB_PORT" \
            -U "$DB_USER" \
            -d "$DB_NAME" \
            -f "$BACKUP_FILE" \
            --verbose
            
        if [ $? -eq 0 ]; then
            success "Sauvegarde créée: $BACKUP_FILE"
        else
            error "Échec de la sauvegarde de la base de données"
        fi
    else
        warning "Base de données inaccessible, pas de sauvegarde nécessaire"
    fi
}

# Création de la base de données et des tables
create_database() {
    log "🗄️  Création de la base de données et des tables..."
    
    # Créer la base de données
    PGPASSWORD="$DB_PASSWORD" createdb \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U postgres \
        --owner="$DB_USER" \
        "$DB_NAME" 2>/dev/null || warning "Base de données déjà existante"
    
    success "Base de données '$DB_NAME' créée"
    
    # Créer les tables avec les scripts SQL
    TABLES_SQL="$SCRIPT_DIR/../src/Infrastructure/Database/migrations"
    
    if [ -d "$TABLES_SQL" ]; then
        for sql_file in "$TABLES_SQL"/*.sql; do
            if [ -f "$sql_file" ]; then
                info "Exécution de $(basename "$sql_file")"
                PGPASSWORD="$DB_PASSWORD" psql \
                    -h "$DB_HOST" \
                    -p "$DB_PORT" \
                    -U "$DB_USER" \
                    -d "$DB_NAME" \
                    -f "$sql_file" \
                    --quiet
                
                if [ $? -eq 0 ]; then
                    success "Tables créées avec succès"
                else
                    error "Échec de création des tables depuis $sql_file"
                fi
            fi
        done
    else
        warning "Répertoire de migrations non trouvé, création des tables via PHP"
        create_tables_via_php
    fi
}

# Création des tables via PHP
create_tables_via_php() {
    info "Création des tables via PHP..."
    
    php -r "
    \$pdo = new PDO(
        'pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME', 
        '$DB_USER', 
        '$DB_PASSWORD'
    );
    
    // Table des transactions
    \$pdo->exec('
        CREATE TABLE IF NOT EXISTS transactions (
            id UUID PRIMARY KEY,
            type TEXT NOT NULL CHECK (type IN (\"DEBIT\", \"CREDIT\")),
            amount DECIMAL(15,2) NOT NULL,
            description TEXT NOT NULL,
            status TEXT DEFAULT \"PENDING\" CHECK (status IN (\"PENDING\", \"COMPLETED\", \"CANCELLED\")),
            created_at TIMESTAMPTZ DEFAULT NOW(),
            updated_at TIMESTAMPTZ DEFAULT NOW()
        )
    ');
    
    // Table des comptes
    \$pdo->exec('
        CREATE TABLE IF NOT EXISTS comptes (
            id UUID PRIMARY KEY,
            nom TEXT NOT NULL,
            type TEXT NOT NULL CHECK (type IN (\"CHECKING\", \"SAVINGS\", \"BANK\")),
            solde DECIMAL(15,2) DEFAULT 0.00,
            bank_info JSONB,
            description TEXT,
            is_active BOOLEAN DEFAULT true,
            created_at TIMESTAMPTZ DEFAULT NOW(),
            updated_at TIMESTAMPTZ DEFAULT NOW()
        )
    ');
    
    // Table des tiers
    \$pdo->exec('
        CREATE TABLE IF NOT EXISTS tiers (
            id UUID PRIMARY KEY,
            code TEXT UNIQUE NOT NULL,
            nom TEXT NOT NULL,
            type TEXT NOT NULL CHECK (type IN (\"CLIENT\", \"SUPPLIER\")),
            credit_balance DECIMAL(15,2) DEFAULT 0.00,
            debt_balance DECIMAL(15,2) DEFAULT 0.00,
            contact_info JSONB,
            address JSONB,
            description TEXT,
            created_at TIMESTAMPTZ DEFAULT NOW(),
            updated_at TIMESTAMPTZ DEFAULT NOW()
        )
    ');
    
    // Index pour améliorer les performances
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_transactions_type ON transactions(type)');
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_transactions_created_at ON transactions(created_at)');
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_comptes_type ON comptes(type)');
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_comptes_is_active ON comptes(is_active)');
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_tiers_type ON tiers(type)');
    \$pdo->exec('CREATE INDEX IF NOT EXISTS idx_tiers_code ON tiers(code)');
    
    echo \"Tables créées avec succès\n\";
    "
    
    if [ $? -eq 0 ]; then
        success "Tables créées via PHP"
    else
        error "Échec de création des tables via PHP"
    fi
}

# Configuration des permissions et sécurité
setup_security() {
    log "🔒 Configuration des permissions et sécurité..."
    
    # Créer un utilisateur de lecture seule pour les rapports
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U postgres \
        -d "$DB_NAME" \
        -c "GRANT SELECT ON ALL TABLES IN SCHEMA public TO yamo_readonly;" 2>/dev/null || warning "Utilisateur readonly déjà configuré"
    
    # Révoquer les permissions publiques par défaut
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U postgres \
        -d "$DB_NAME" \
        -c "REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;" 2>/dev/null
    
    # Accorder les permissions au propriétaire
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U postgres \
        -d "$DB_NAME" \
        -c "GRANT ALL ON ALL TABLES IN SCHEMA public TO $DB_USER;"
    
    # Configurer RLS (Row Level Security) si nécessaire
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U "$DB_USER" \
        -d "$DB_NAME" \
        -c "ALTER TABLE transactions ENABLE ROW LEVEL SECURITY;" 2>/dev/null || warning "RLS déjà configuré"
    
    success "Permissions et sécurité configurées"
}

# Insertion des données de test
insert_test_data() {
    log "📊 Insertion des données de test..."
    
    read -p "Voulez-vous insérer des données de test ? (y/N): " -n 1 -r
    echo
    
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        php -r "
        \$pdo = new PDO(
            'pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME', 
            '$DB_USER', 
            '$DB_PASSWORD'
        );
        
        // Créer un compte de test
        \$compteId = bin2hex(random_bytes(16));
        \$pdo->prepare('INSERT INTO comptes (id, nom, type, solde) VALUES (?, ?, ?, ?)')->execute([
            \$compteId, 'Compte Test Principal', 'CHECKING', 1000.00
        ]);
        
        // Créer un tiers de test
        \$tiersId = bin2hex(random_bytes(16));
        \$pdo->prepare('INSERT INTO tiers (id, code, nom, type) VALUES (?, ?, ?, ?)')->execute([
            \$tiersId, 'CLI-001', 'Client Test', 'CLIENT'
        ]);
        
        // Créer des transactions de test
        \$pdo->prepare('INSERT INTO transactions (id, type, amount, description) VALUES (?, ?, ?, ?)')->execute([
            bin2hex(random_bytes(16)), 'DEBIT', 150.00, 'Achat de fournitures'
        ]);
        
        \$pdo->prepare('INSERT INTO transactions (id, type, amount, description) VALUES (?, ?, ?, ?)')->execute([
            bin2hex(random_bytes(16)), 'CREDIT', 500.00, 'Vente de services'
        ]);
        
        echo \"Données de test insérées avec succès\n\";
        "
        
        success "Données de test insérées"
    else
        info "Données de test ignorées"
    fi
}

# Validation de l'installation
validate_installation() {
    log "✅ Validation de l'installation..."
    
    # Tester la connexion
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U "$DB_USER" \
        -d "$DB_NAME" \
        -c "SELECT version();" &> /dev/null || error "Impossible de se connecter à la base de données"
    
    # Vérifier l'existence des tables
    TABLES=$(PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "$DB_PORT" \
        -U "$DB_USER" \
        -d "$DB_NAME" \
        -t -c "SELECT tablename FROM pg_tables WHERE schemaname = 'public';" | wc -l)
    
    if [ "$TABLES" -ge 3 ]; then
        success "Toutes les tables sont présentes ($TABLES tables)"
    else
        error "Tables manquantes détectées ($TABLES tables trouvées, 3 attendues)"
    fi
    
    # Tester l'application PHP
    cd "$PROJECT_DIR"
    php -r "
    require_once 'bootstrap.php';
    echo 'Application test: ' . (class_exists('Yamo\\\\Infrastructure\\\\Database\\\\DatabaseManager') ? 'OK' : 'ERREUR') . \"\n\";
    "
    
    success "Installation validée"
}

# Nettoyage
cleanup() {
    log "🧹 Nettoyage final..."
    
    # Créer les répertoires manquants
    mkdir -p "$PROJECT_DIR/logs"
    mkdir -p "$PROJECT_DIR/tmp"
    mkdir -p "$PROJECT_DIR/var/cache"
    mkdir -p "$PROJECT_DIR/var/log"
    
    # Changer les permissions
    chown -R www-data:www-data "$PROJECT_DIR" 2>/dev/null || warning "Impossible de changer les propriétaires"
    chmod -R 755 "$PROJECT_DIR"
    chmod -R 775 "$PROJECT_DIR/logs" 2>/dev/null
    chmod -R 775 "$PROJECT_DIR/tmp" 2>/dev/null
    
    success "Nettoyage terminé"
}

# Affichage du résumé
show_summary() {
    log "📋 Résumé de l'installation"
    echo
    success "Base de données configurée avec succès !"
    echo
    info "Configuration de la base de données:"
    info "  Host: $DB_HOST:$DB_PORT"
    info "  Database: $DB_NAME"
    info "  User: $DB_USER"
    echo
    info "Prochaines étapes:"
    info "  1. Configurer votre serveur web (Apache/Nginx)"
    info "  2. Définir les variables d'environnement"
    info "  3. Tester l'API: curl -X GET http://localhost/api/health"
    info "  4. Exécuter les tests: ./vendor/bin/phpunit"
    echo
    warning "Important: Changez le mot de passe par défaut en production!"
    echo
    success "Installation YAMO Backend terminée !"
}

# Fonction principale
main() {
    echo "🏗️  YAMO Backend Database Initialization"
    echo "========================================="
    echo "Date: $(date '+%Y-%m-%d %H:%M:%S')"
    echo
    
    # Créer le répertoire de logs
    mkdir -p "$(dirname "$LOG_FILE")"
    
    log "Début de l'initialisation de la base de données YAMO"
    
    # Étapes de l'installation
    check_prerequisites
    setup_environment
    backup_existing_database
    create_database
    setup_security
    insert_test_data
    validate_installation
    cleanup
    show_summary
    
    log "Initialisation de la base de données terminée avec succès"
}

# Gestion des erreurs
trap 'error "Script interrompu"' INT TERM

# Exécution
if [ "${BASH_SOURCE[0]}" == "${0}" ]; then
    main "$@"
fi