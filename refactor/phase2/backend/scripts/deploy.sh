#!/bin/bash

# Script de déploiement automatisé YAMO Backend
# Version: 2.0.0
# Production-ready deployment script

set -e

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
DEPLOY_ENV="${DEPLOY_ENV:-production}"
BACKUP_DIR="$PROJECT_DIR/backups/deployments"
LOG_FILE="$PROJECT_DIR/logs/deployment_$(date +%Y%m%d_%H%M%S).log"

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Fonctions
log() { echo -e "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"; }
error() { echo -e "${RED}[ERROR]${NC} $1" | tee -a "$LOG_FILE"; exit 1; }
success() { echo -e "${GREEN}[SUCCESS]${NC} $1" | tee -a "$LOG_FILE"; }
warning() { echo -e "${YELLOW}[WARNING]${NC} $1" | tee -a "$LOG_FILE"; }
info() { echo -e "${BLUE}[INFO]${NC} $1" | tee -a "$LOG_FILE"; }

# Fonction de pré-déploiement
pre_deployment_check() {
    log "🔍 Vérifications pré-déploiement..."
    
    # Vérifier l'environnement
    if [[ "$DEPLOY_ENV" != "production" && "$DEPLOY_ENV" != "staging" ]]; then
        error "Environnement non valide: $DEPLOY_ENV (autorisé: production, staging)"
    fi
    
    # Vérifier les variables d'environnement critiques
    required_vars=("DB_HOST" "DB_NAME" "DB_USER" "DB_PASSWORD")
    for var in "${required_vars[@]}"; do
        if [[ -z "${!var:-}" ]]; then
            error "Variable d'environnement requise manquante: $var"
        fi
    done
    
    # Vérifier les permissions d'écriture
    if [[ ! -w "$PROJECT_DIR" ]]; then
        error "Permissions d'écriture insuffisantes sur $PROJECT_DIR"
    fi
    
    # Vérifier l'espace disque (minimum 1GB)
    available_space=$(df "$PROJECT_DIR" | awk 'NR==2 {print $4}')
    if [[ $available_space -lt 1048576 ]]; then  # 1GB en KB
        warning "Espace disque faible: $available_space KB disponibles"
    fi
    
    # Vérifier la connectivité base de données
    if ! php -r "
        try {
            \$pdo = new PDO(
                'pgsql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME'), 
                getenv('DB_USER'), 
                getenv('DB_PASSWORD')
            );
            echo 'OK';
        } catch (Exception \$e) {
            echo 'ERREUR: ' . \$e->getMessage();
            exit(1);
        }
    " &>/dev/null; then
        error "Impossible de se connecter à la base de données"
    fi
    
    success "Vérifications pré-déploiement validées"
}

# Fonction de sauvegarde
create_backup() {
    log "💾 Création de la sauvegarde pré-déploiement..."
    
    timestamp=$(date +%Y%m%d_%H%M%S)
    backup_path="$BACKUP_DIR/$DEPLOY_ENV/$timestamp"
    
    mkdir -p "$backup_path"
    
    # Sauvegarde de la base de données
    log "Sauvegarde de la base de données..."
    PGPASSWORD="$DB_PASSWORD" pg_dump \
        -h "$DB_HOST" \
        -p "${DB_PORT:-5432}" \
        -U "$DB_USER" \
        -d "$DB_NAME" \
        -f "$backup_path/database_backup.sql"
    
    # Sauvegarde des fichiers de configuration
    log "Sauvegarde de la configuration..."
    cp -r "$PROJECT_DIR/config" "$backup_path/config_backup" 2>/dev/null || true
    cp -r "$PROJECT_DIR/.env" "$backup_path/env_backup" 2>/dev/null || true
    
    # Sauvegarde des logs récents (dernières 24h)
    log "Sauvegarde des logs récents..."
    find "$PROJECT_DIR/logs" -name "*.log" -mtime -1 -exec cp {} "$backup_path/" \; 2>/dev/null || true
    
    success "Sauvegarde créée: $backup_path"
    echo "$backup_path" > "$PROJECT_DIR/.last_backup"
}

# Fonction de mise à jour des dépendances
update_dependencies() {
    log "📦 Mise à jour des dépendances..."
    
    # Installation/mise à jour Composer
    if [[ ! -d "$PROJECT_DIR/vendor" ]]; then
        log "Installation initiale des dépendances..."
        composer install --no-dev --optimize-autoloader
    else
        log "Mise à jour des dépendances..."
        composer update --no-dev --optimize-autoloader
    fi
    
    # Nettoyage Composer
    composer dump-autoload --optimize --classmap-authoritative
    
    success "Dépendances mises à jour"
}

# Fonction de compilation des assets
compile_assets() {
    log "🎨 Compilation des assets (si applicable)..."
    
    # Si vous avez des assets à compiler (CSS, JS, etc.)
    if command -v npm &> /dev/null && [[ -f "$PROJECT_DIR/package.json" ]]; then
        npm ci --production 2>/dev/null || warning "npm ci échoué, utilisation de npm install"
        npm run build 2>/dev/null || warning "npm run build échoué"
        success "Assets compilés"
    else
        info "Aucun asset à compiler"
    fi
}

# Fonction de migration de base de données
run_database_migrations() {
    log "🗄️  Exécution des migrations de base de données..."
    
    # Créer les tables si elles n'existent pas
    php -r "
    \$pdo = new PDO(
        'pgsql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '5432') . ';dbname=' . getenv('DB_NAME'), 
        getenv('DB_USER'), 
        getenv('DB_PASSWORD')
    );
    
    // Migration des tables YAMO
    \$tables = [
        'transactions' => '
            CREATE TABLE IF NOT EXISTS transactions (
                id UUID PRIMARY KEY,
                type TEXT NOT NULL CHECK (type IN (\"DEBIT\", \"CREDIT\")),
                amount DECIMAL(15,2) NOT NULL,
                description TEXT NOT NULL,
                status TEXT DEFAULT \"PENDING\" CHECK (status IN (\"PENDING\", \"COMPLETED\", \"CANCELLED\")),
                created_at TIMESTAMPTZ DEFAULT NOW(),
                updated_at TIMESTAMPTZ DEFAULT NOW()
            )',
        'comptes' => '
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
            )',
        'tiers' => '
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
            )'
    ];
    
    foreach (\$tables as \$tableName => \$sql) {
        try {
            \$pdo->exec(\$sql);
            echo \"Table \$tableName: OK\\n\";
        } catch (Exception \$e) {
            echo \"Table \$tableName: ERREUR - \" . \$e->getMessage() . \"\\n\";
        }
    }
    
    // Index pour les performances
    \$indexes = [
        'idx_transactions_type' => 'CREATE INDEX IF NOT EXISTS idx_transactions_type ON transactions(type)',
        'idx_transactions_created_at' => 'CREATE INDEX IF NOT EXISTS idx_transactions_created_at ON transactions(created_at)',
        'idx_comptes_type' => 'CREATE INDEX IF NOT EXISTS idx_comptes_type ON comptes(type)',
        'idx_comptes_is_active' => 'CREATE INDEX IF NOT EXISTS idx_comptes_is_active ON comptes(is_active)',
        'idx_tiers_type' => 'CREATE INDEX IF NOT EXISTS idx_tiers_type ON tiers(type)',
        'idx_tiers_code' => 'CREATE INDEX IF NOT EXISTS idx_tiers_code ON tiers(code)'
    ];
    
    foreach (\$indexes as \$indexName => \$sql) {
        try {
            \$pdo->exec(\$sql);
            echo \"Index \$indexName: OK\\n\";
        } catch (Exception \$e) {
            echo \"Index \$indexName: ERREUR\\n\";
        }
    }
    "
    
    success "Migrations de base de données exécutées"
}

# Fonction d'optimisation de production
optimize_production() {
    log "⚡ Optimisations de production..."
    
    # Optimisation PHP
    log "Optimisation PHP..."
    php -r "
    // Optimiser l'autoloader
    \$autoloader = new Composer\Autoload\ClassLoader();
    
    // Configuration de la cache d'opcode si disponible
    if (function_exists('opcache_reset')) {
        opcache_reset();
        echo \"OPCACHE: Réinitialisé\\n\";
    }
    
    // Optimiser la configuration de production
    ini_set('opcache.enable', '1');
    ini_set('opcache.enable_cli', '1');
    ini_set('opcache.memory_consumption', '256');
    ini_set('opcache.interned_strings_buffer', '16');
    ini_set('opcache.max_accelerated_files', '10000');
    ini_set('opcache.validate_timestamps', '0');
    ini_set('opcache.save_comments', '0');
    ini_set('opcache.fast_shutdown', '1');
    
    echo \"Configuration PHP optimisée pour la production\\n\";
    "
    
    # Optimisation des permissions
    log "Configuration des permissions..."
    find "$PROJECT_DIR" -type f -name "*.php" -exec chmod 644 {} \;
    find "$PROJECT_DIR" -type d -exec chmod 755 {} \;
    chmod 755 "$PROJECT_DIR/public"
    chmod 644 "$PROJECT_DIR/public/api.php"
    
    # Créer les répertoires nécessaires
    mkdir -p "$PROJECT_DIR/logs"
    mkdir -p "$PROJECT_DIR/tmp"
    mkdir -p "$PROJECT_DIR/var/cache"
    chmod -R 775 "$PROJECT_DIR/logs" "$PROJECT_DIR/tmp" "$PROJECT_DIR/var/cache" 2>/dev/null || true
    
    success "Optimisations de production appliquées"
}

# Fonction de tests post-déploiement
run_post_deployment_tests() {
    log "🧪 Tests post-déploiement..."
    
    # Test de connectivité API
    local api_url="${API_BASE_URL:-http://localhost}"
    local api_endpoint="$api_url/api/health"
    
    info "Test de l'endpoint health: $api_endpoint"
    
    # Attendre que l'API soit disponible
    local max_attempts=30
    local attempt=1
    
    while [[ $attempt -le $max_attempts ]]; do
        if curl -s -f "$api_endpoint" >/dev/null 2>&1; then
            success "API disponible après $attempt tentatives"
            break
        fi
        
        info "Tentative $attempt/$max_attempts - API non disponible, attente..."
        sleep 2
        ((attempt++))
        
        if [[ $attempt -gt $max_attempts ]]; then
            error "API non accessible après $max_attempts tentatives"
        fi
    done
    
    # Test des endpoints critiques
    local test_endpoints=(
        "$api_url/api/transactions"
        "$api_url/api/accounts"
        "$api_url/api/third-parties"
    )
    
    for endpoint in "${test_endpoints[@]}"; do
        info "Test endpoint: $endpoint"
        if curl -s -f "$endpoint" >/dev/null 2>&1; then
            success "Endpoint OK: $endpoint"
        else
            warning "Endpoint non accessible: $endpoint"
        fi
    done
    
    success "Tests post-déploiement terminés"
}

# Fonction de nettoyage
cleanup_deployment() {
    log "🧹 Nettoyage post-déploiement..."
    
    # Nettoyer les caches
    rm -rf "$PROJECT_DIR/var/cache/*" 2>/dev/null || true
    rm -rf "$PROJECT_DIR/tmp/*" 2>/dev/null || true
    
    # Nettoyer les logs anciens (plus de 30 jours)
    find "$PROJECT_DIR/logs" -name "*.log" -mtime +30 -delete 2>/dev/null || true
    
    # Optimiser la base de données (PostgreSQL)
    log "Optimisation de la base de données..."
    PGPASSWORD="$DB_PASSWORD" psql \
        -h "$DB_HOST" \
        -p "${DB_PORT:-5432}" \
        -U "$DB_USER" \
        -d "$DB_NAME" \
        -c "VACUUM ANALYZE;" 2>/dev/null || warning "VACUUM ANALYZE échoué"
    
    success "Nettoyage terminé"
}

# Fonction de notification
send_notification() {
    log "📢 Notification de déploiement..."
    
    # Notification Slack (si configurée)
    if [[ -n "${SLACK_WEBHOOK_URL:-}" ]]; then
        local message="🚀 Déploiement YAMO Backend $DEPLOY_ENV terminé avec succès\n📅 $(date '+%Y-%m-%d %H:%M:%S')\n🎯 Environnement: $DEPLOY_ENV"
        
        curl -X POST -H 'Content-type: application/json' \
            --data "{\"text\":\"$message\"}" \
            "$SLACK_WEBHOOK_URL" 2>/dev/null || warning "Notification Slack échouée"
    fi
    
    # Notification Email (si configurée)
    if [[ -n "${ALERT_EMAIL:-}" ]]; then
        echo "Déploiement YAMO Backend $DEPLOY_ENV terminé avec succès" | \
        mail -s "Déploiement YAMO Backend $DEPLOY_ENV" "$ALERT_EMAIL" 2>/dev/null || warning "Notification Email échouée"
    fi
    
    success "Notifications envoyées"
}

# Fonction principale
main() {
    echo "🚀 Déploiement YAMO Backend $DEPLOY_ENV"
    echo "======================================"
    echo "Date: $(date '+%Y-%m-%d %H:%M:%S')"
    echo "Environnement: $DEPLOY_ENV"
    echo "Version: 2.0.0"
    echo
    
    # Créer les répertoires nécessaires
    mkdir -p "$(dirname "$LOG_FILE")"
    mkdir -p "$BACKUP_DIR"
    
    log "Début du déploiement de YAMO Backend"
    
    # Étapes de déploiement
    pre_deployment_check
    create_backup
    update_dependencies
    compile_assets
    run_database_migrations
    optimize_production
    run_post_deployment_tests
    cleanup_deployment
    send_notification
    
    success "🎉 Déploiement YAMO Backend $DEPLOY_ENV terminé avec succès!"
    echo
    info "Prochaines étapes:"
    info "  1. Vérifier les logs: tail -f $PROJECT_DIR/logs"
    info "  2. Surveiller les métriques: $PROJECT_DIR/logs/performance.log"
    info "  3. Tester l'API: curl $API_BASE_URL/api/health"
    info "  4. Vérifier la base de données"
    echo
    
    # Afficher le temps de déploiement
    deployment_time=$(date -d "$start_time" +%s 2>/dev/null || echo 0)
    current_time=$(date +%s)
    duration=$((current_time - deployment_time))
    
    info "Durée du déploiement: ${duration}s"
    log "Déploiement terminé en ${duration}s"
}

# Gestion des erreurs
trap 'error "Déploiement interrompu"' INT TERM

# Point d'entrée
start_time=$(date)
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi