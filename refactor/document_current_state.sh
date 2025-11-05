#!/bin/bash

# =============================================================================
# SCRIPT DE DOCUMENTATION AUTOMATIQUE - PROJET YAMO
# Phase 1 du Refactoring - Documentation de l'État Actuel
# =============================================================================

# Configuration
PROJECT_ROOT="$(pwd)"
DOC_DIR="./refactor/documentation"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Fonctions d'affichage
print_header() {
    echo "============================================="
    echo "   DOCUMENTATION AUTOMATIQUE - PROJET YAMO"
    echo "   Phase 1 : État Actuel du Système"
    echo "============================================="
}

print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

# Création de la structure de documentation
create_doc_structure() {
    print_status "Création de la structure de documentation..."
    
    mkdir -p "$DOC_DIR"/{architecture,api,classes,database,frontend,security}
    
    print_success "Structure créée dans $DOC_DIR"
}

# Documentation de l'architecture générale
document_architecture() {
    print_status "Documentation de l'architecture..."
    
    cat > "$DOC_DIR/architecture/overview.md" << 'EOF'
# Architecture du Projet YAMO

## Vue d'Ensemble
Le projet YAMO est un système de gestion de caisse régie développé en PHP avec PostgreSQL.

## Structure Générale
```
YAMO/
├── index.php              # Interface principale (6,086 lignes)
├── config/                # Configuration système
├── classes/               # Classes métier
├── api/                   # Endpoints REST
├── js/                    # Logic client-side
├── install/               # Scripts d'installation
└── refactor/              # Outils de refactoring (nouveau)
```

## Architecture Technique

### Couche Présentation
- **Frontend** : HTML/CSS/JavaScript intégré dans index.php
- **Framework CSS** : Tailwind CSS
- **Bibliothèques** : Chart.js, jsPDF, XLSX
- **Pattern** : SPA (Single Page Application) simulée

### Couche Application
- **APIs REST** : PHP natif avec routage manuel
- **Endpoints** : transactions.php, tiers.php, comptes.php
- **Format** : JSON pour toutes les communications

### Couche Métier
- **Classes principales** : Transaction, Database
- **Pattern** : Singleton pour Database
- **Validations** : Côté client et serveur

### Couche Données
- **SGBD** : PostgreSQL
- **Accès** : PDO avec requêtes préparées
- **Transactions** : Support ACID natif

## Flux de Données
1. Interface utilisateur (JavaScript)
2. Appel API REST (JSON)
3. Contrôleur PHP
4. Classe métier
5. Accès base de données (PDO)
6. Retour JSON vers frontend

## Points Forts
- Séparation logique des responsabilités
- Sécurité avec requêtes préparées
- Interface moderne et responsive
- Support des transactions financières

## Points d'Amélioration
- Monolithe frontend (index.php trop volumineux)
- Pas de framework PHP moderne
- Configuration en dur
- Tests automatisés manquants
EOF

    print_success "Architecture documentée"
}

# Documentation des APIs
document_apis() {
    print_status "Documentation des APIs..."
    
    # Analyser les APIs existantes
    for api_file in api/*.php; do
        if [ -f "$api_file" ]; then
            local api_name=$(basename "$api_file" .php)
            
            cat > "$DOC_DIR/api/${api_name}_api.md" << EOF
# API $api_name

## Fichier Source
\`$api_file\`

## Endpoints Détectés
EOF
            
            # Extraire les méthodes HTTP
            if grep -q "GET" "$api_file"; then
                echo "- **GET** : Lecture des données" >> "$DOC_DIR/api/${api_name}_api.md"
            fi
            if grep -q "POST" "$api_file"; then
                echo "- **POST** : Création de nouvelles entrées" >> "$DOC_DIR/api/${api_name}_api.md"
            fi
            if grep -q "PUT" "$api_file"; then
                echo "- **PUT** : Mise à jour des données" >> "$DOC_DIR/api/${api_name}_api.md"
            fi
            if grep -q "DELETE" "$api_file"; then
                echo "- **DELETE** : Suppression des données" >> "$DOC_DIR/api/${api_name}_api.md"
            fi
            
            cat >> "$DOC_DIR/api/${api_name}_api.md" << EOF

## Configuration CORS
$(if grep -q "Access-Control" "$api_file"; then echo "✅ Configuré"; else echo "❌ Non configuré"; fi)

## Gestion d'Erreurs
$(if grep -q "try.*catch\|error" "$api_file"; then echo "✅ Présente"; else echo "❌ Basique"; fi)

## Validation des Entrées
$(if grep -q "validate\|filter\|sanitize" "$api_file"; then echo "✅ Implémentée"; else echo "❌ À améliorer"; fi)

## Taille du Fichier
$(wc -l < "$api_file") lignes

## Structure Typique
1. Configuration CORS
2. Récupération des données d'entrée
3. Routage selon la méthode HTTP
4. Appel aux classes métier
5. Retour JSON formaté
EOF
        fi
    done
    
    print_success "APIs documentées"
}

# Documentation des classes
document_classes() {
    print_status "Documentation des classes..."
    
    for class_file in classes/*.php; do
        if [ -f "$class_file" ]; then
            local class_name=$(basename "$class_file" .php)
            
            cat > "$DOC_DIR/classes/${class_name}_class.md" << EOF
# Classe $class_name

## Fichier Source
\`$class_file\`

## Analyse de la Classe

### Taille
$(wc -l < "$class_file") lignes de code

### Méthodes Détectées
EOF
            
            # Extraire les méthodes publiques
            grep -n "function\s\+[a-zA-Z]" "$class_file" | head -20 | while read -r line; do
                echo "- $(echo "$line" | sed 's/.*function //' | sed 's/(.*$//')" >> "$DOC_DIR/classes/${class_name}_class.md"
            done
            
            cat >> "$DOC_DIR/classes/${class_name}_class.md" << EOF

### Dépendances
EOF
            
            # Vérifier les includes/requires
            if grep -q "include\|require" "$class_file"; then
                grep "include\|require" "$class_file" | head -5 | while read -r dep; do
                    echo "- $(echo "$dep" | sed 's/.*include[_once]*\|.*require[_once]*//' | tr -d "';() ")" >> "$DOC_DIR/classes/${class_name}_class.md"
                done
            else
                echo "- Aucune dépendance externe détectée" >> "$DOC_DIR/classes/${class_name}_class.md"
            fi
            
            cat >> "$DOC_DIR/classes/${class_name}_class.md" << EOF

### Utilisation de la Base de Données
$(if grep -q "SELECT\|INSERT\|UPDATE\|DELETE" "$class_file"; then echo "✅ Interaction avec la DB"; else echo "❌ Pas d'accès DB direct"; fi)

### Gestion d'Erreurs
$(if grep -q "try.*catch\|Exception" "$class_file"; then echo "✅ Gestion d'exceptions"; else echo "❌ Gestion basique"; fi)

### Patterns Utilisés
$(if grep -q "static.*instance\|getInstance" "$class_file"; then echo "- Singleton"; fi)
$(if grep -q "abstract\|interface" "$class_file"; then echo "- Abstraction"; fi)
$(if grep -q "extends" "$class_file"; then echo "- Héritage"; fi)

### Responsabilités Principales
EOF
            
            case "$class_name" in
                "Database")
                    echo "- Gestion des connexions PostgreSQL" >> "$DOC_DIR/classes/${class_name}_class.md"
                    echo "- Pattern Singleton" >> "$DOC_DIR/classes/${class_name}_class.md"
                    echo "- Exécution des requêtes préparées" >> "$DOC_DIR/classes/${class_name}_class.md"
                    ;;
                "Transaction")
                    echo "- Gestion des transactions financières" >> "$DOC_DIR/classes/${class_name}_class.md"
                    echo "- CRUD des opérations comptables" >> "$DOC_DIR/classes/${class_name}_class.md"
                    echo "- Calculs et statistiques" >> "$DOC_DIR/classes/${class_name}_class.md"
                    ;;
                *)
                    echo "- À analyser en détail" >> "$DOC_DIR/classes/${class_name}_class.md"
                    ;;
            esac
        fi
    done
    
    print_success "Classes documentées"
}

# Documentation de la base de données
document_database() {
    print_status "Documentation de la base de données..."
    
    cat > "$DOC_DIR/database/schema.md" << 'EOF'
# Schéma de Base de Données - YAMO

## Configuration
- **SGBD** : PostgreSQL
- **Base** : caisse_regie
- **Utilisateur** : postgres / caisse_user
- **Port** : 5432 (défaut)

## Scripts d'Installation
EOF
    
    # Analyser les scripts SQL
    if [ -f "install/create_database.sql" ]; then
        echo "### create_database.sql" >> "$DOC_DIR/database/schema.md"
        echo "- Création de la base de données" >> "$DOC_DIR/database/schema.md"
        echo "- Création de l'utilisateur" >> "$DOC_DIR/database/schema.md"
        echo "- Attribution des permissions" >> "$DOC_DIR/database/schema.md"
        echo "" >> "$DOC_DIR/database/schema.md"
    fi
    
    if [ -f "install/setup_postgres.sql" ]; then
        echo "### setup_postgres.sql" >> "$DOC_DIR/database/schema.md"
        echo "- Configuration PostgreSQL" >> "$DOC_DIR/database/schema.md"
        echo "- Permissions avancées" >> "$DOC_DIR/database/schema.md"
        echo "" >> "$DOC_DIR/database/schema.md"
    fi
    
    cat >> "$DOC_DIR/database/schema.md" << 'EOF'

## Tables Principales (Analyse du Code)
Based on code analysis:

### Transactions
- Gestion des opérations financières
- Types : recettes, dépenses, virements
- Statuts et catégories

### Tiers
- Clients et fournisseurs
- Informations de contact
- Historique des transactions

### Comptes
- Comptes bancaires et de caisse
- Soldes et historiques
- Types de comptes

## Contraintes de Sécurité
- Utilisateur dédié avec permissions limitées
- Accès via PDO et requêtes préparées
- Pas d'accès direct en production

## Backup et Restauration
- Scripts automatiques fournis
- Format : dump PostgreSQL standard
- Fréquence recommandée : quotidienne
EOF

    print_success "Base de données documentée"
}

# Documentation du frontend
document_frontend() {
    print_status "Documentation du frontend..."
    
    cat > "$DOC_DIR/frontend/interface.md" << 'EOF'
# Interface Utilisateur - YAMO

## Architecture Frontend

### Fichier Principal
- **index.php** : Monolithe contenant HTML, CSS et JavaScript
- **Taille** : 6,086 lignes
- **Approche** : SPA simulée avec JavaScript

### Frameworks et Bibliothèques

#### CSS
- **Tailwind CSS** : Framework CSS utility-first
- **Font Awesome** : Icônes
- **CSS Custom** : Variables et composants personnalisés

#### JavaScript
- **Vanilla JS** : Pas de framework externe
- **Chart.js** : Graphiques et visualisations
- **jsPDF** : Export PDF
- **XLSX** : Export Excel

### Structure de l'Interface

#### Navigation
- Sidebar avec menu principal
- Navigation par onglets/sections
- Responsive design

#### Sections Principales
1. **Dashboard** : Vue d'ensemble et statistiques
2. **Transactions** : Gestion CRUD des opérations
3. **Tiers** : Gestion clients/fournisseurs
4. **Comptes** : Gestion des comptes bancaires
5. **Rapports** : Export et visualisations

#### Composants UI
- Modals pour les formulaires
- Tables dynamiques
- Graphiques interactifs
- Système de notifications
- Formulaires de saisie

### Gestion des Données

#### Communication API
- Appels AJAX avec fetch()
- Format JSON pour tous les échanges
- Gestion d'erreurs côté client

#### Validation
- Validation côté client en JavaScript
- Sanitization des entrées utilisateur
- Feedback visuel en temps réel

### Fonctionnalités Avancées

#### Export
- Export PDF des rapports
- Export Excel des données
- Impression optimisée

#### Visualisations
- Graphiques en barres
- Graphiques circulaires
- Tableaux de bord interactifs

#### UX/UI
- Interface responsive
- Thème cohérent
- Animations et transitions

## Points d'Amélioration

### Structure
- Séparer HTML, CSS et JavaScript
- Modulariser le code JavaScript
- Utiliser un build system

### Performance
- Lazy loading des sections
- Optimisation des assets
- Cache côté client

### Maintenance
- Composants réutilisables
- Documentation du code
- Tests d'interface
EOF

    # Analyser le JavaScript
    if [ -f "js/main.js" ]; then
        cat > "$DOC_DIR/frontend/javascript.md" << EOF
# JavaScript - YAMO

## Fichier Principal
- **js/main.js** : $(wc -l < "js/main.js") lignes
- **Approche** : Vanilla JavaScript

## Fonctions Principales Détectées
EOF
        
        # Extraire les principales fonctions
        grep -n "function\s\+[a-zA-Z]" "js/main.js" | head -15 | while read -r line; do
            echo "- $(echo "$line" | sed 's/.*function //' | sed 's/(.*$//')" >> "$DOC_DIR/frontend/javascript.md"
        done
        
        cat >> "$DOC_DIR/frontend/javascript.md" << EOF

## Analyse du Code

### Sécurité
$(if grep -q "sanitize" "js/main.js"; then echo "✅ Fonctions de sanitization présentes"; else echo "❌ Sanitization à vérifier"; fi)

### API Communication
$(if grep -q "fetch\|XMLHttpRequest" "js/main.js"; then echo "✅ Communication API moderne"; else echo "❌ Méthodes obsolètes détectées"; fi)

### Gestion d'Erreurs
$(if grep -q "try.*catch\|\.catch" "js/main.js"; then echo "✅ Gestion d'erreurs présente"; else echo "❌ Gestion d'erreurs basique"; fi)

### Modularité
$(if grep -q "class\|module" "js/main.js"; then echo "✅ Code modulaire"; else echo "❌ Code procédural"; fi)

## Recommandations
- Séparer en modules distincts
- Utiliser ES6+ features
- Implémenter des tests unitaires
- Optimiser la taille du fichier
EOF
    fi
    
    print_success "Frontend documenté"
}

# Documentation de la sécurité
document_security() {
    print_status "Documentation de la sécurité..."
    
    cat > "$DOC_DIR/security/analysis.md" << 'EOF'
# Analyse de Sécurité - YAMO

## Mesures de Sécurité Actuelles

### Base de Données
EOF

    # Analyser la sécurité DB
    if grep -q "prepare\|PDO" classes/Database.php 2>/dev/null; then
        echo "✅ **Requêtes Préparées** : Utilisation de PDO avec paramètres" >> "$DOC_DIR/security/analysis.md"
    else
        echo "❌ **Injection SQL** : Risque potentiel" >> "$DOC_DIR/security/analysis.md"
    fi
    
    cat >> "$DOC_DIR/security/analysis.md" << 'EOF'

### Validation des Entrées
EOF

    # Vérifier la validation
    if grep -q "sanitize\|filter\|validate" js/main.js 2>/dev/null; then
        echo "✅ **Sanitization Client** : Fonctions de nettoyage détectées" >> "$DOC_DIR/security/analysis.md"
    else
        echo "❌ **XSS** : Validation côté client insuffisante" >> "$DOC_DIR/security/analysis.md"
    fi
    
    if grep -q "filter\|validate" api/*.php 2>/dev/null; then
        echo "✅ **Validation Serveur** : Contrôles côté serveur" >> "$DOC_DIR/security/analysis.md"
    else
        echo "❌ **Validation** : Validation serveur à renforcer" >> "$DOC_DIR/security/analysis.md"
    fi
    
    cat >> "$DOC_DIR/security/analysis.md" << 'EOF'

### Configuration
EOF

    # Vérifier la configuration
    if grep -q "password\|secret" config/config.php 2>/dev/null; then
        echo "⚠️ **Mots de Passe** : Vérifier le stockage des credentials" >> "$DOC_DIR/security/analysis.md"
    fi
    
    cat >> "$DOC_DIR/security/analysis.md" << 'EOF'

### Communication
EOF

    # Vérifier HTTPS et CORS
    if grep -q "Access-Control\|CORS" api/*.php 2>/dev/null; then
        echo "✅ **CORS** : Configuration présente" >> "$DOC_DIR/security/analysis.md"
    else
        echo "❌ **CORS** : Configuration manquante" >> "$DOC_DIR/security/analysis.md"
    fi
    
    cat >> "$DOC_DIR/security/analysis.md" << 'EOF'

## Recommandations de Sécurité

### Haute Priorité
1. **HTTPS Obligatoire** : Chiffrement de toutes les communications
2. **Variables d'Environnement** : Externaliser les credentials
3. **Authentification** : Système de login avec sessions sécurisées
4. **Autorisation** : Contrôle d'accès basé sur les rôles

### Priorité Moyenne
5. **Validation Stricte** : Validation serveur pour toutes les entrées
6. **Rate Limiting** : Protection contre les attaques par déni de service
7. **Logs de Sécurité** : Journalisation des accès et erreurs
8. **Tests de Sécurité** : Audit automatique du code

### Priorité Faible
9. **CSP Headers** : Content Security Policy
10. **CSRF Protection** : Protection contre les attaques cross-site
11. **Session Security** : Configuration avancée des sessions
12. **Input Encoding** : Encodage strict des sorties

## Tests de Sécurité Recommandés

### Automatisés
- Scan de vulnérabilités
- Test d'injection SQL
- Test XSS
- Analyse statique du code

### Manuels
- Test de pénétration
- Audit de configuration
- Revue de code sécurisé
- Test des contrôles d'accès

## Compliance et Standards
- **OWASP Top 10** : Vérification des vulnérabilités communes
- **ISO 27001** : Standards de sécurité informatique
- **RGPD** : Protection des données personnelles (si applicable)
EOF

    print_success "Sécurité documentée"
}

# Génération du rapport de métriques
generate_metrics_report() {
    print_status "Génération du rapport de métriques..."
    
    cat > "$DOC_DIR/metrics_report.md" << 'EOF'
# Rapport de Métriques - YAMO

## Métriques de Code

### Taille du Projet
EOF

    # Calculer les métriques
    local total_lines=$(find . -name "*.php" -o -name "*.js" -o -name "*.css" | xargs wc -l | tail -1 | awk '{print $1}')
    local php_files=$(find . -name "*.php" | wc -l)
    local js_files=$(find . -name "*.js" | wc -l)
    
    cat >> "$DOC_DIR/metrics_report.md" << EOF
- **Total lignes de code** : $total_lines
- **Fichiers PHP** : $php_files
- **Fichiers JavaScript** : $js_files
- **Taille index.php** : $(wc -l < "index.php" 2>/dev/null || echo "N/A") lignes
- **Taille main.js** : $(wc -l < "js/main.js" 2>/dev/null || echo "N/A") lignes

### Répartition par Type
EOF

    echo "- **Frontend** : $(wc -l < "index.php" 2>/dev/null || echo "0") lignes (HTML/CSS/JS intégré)" >> "$DOC_DIR/metrics_report.md"
    echo "- **Backend** : $(find classes api -name "*.php" 2>/dev/null | xargs wc -l 2>/dev/null | tail -1 | awk '{print $1}' || echo "0") lignes" >> "$DOC_DIR/metrics_report.md"
    echo "- **Configuration** : $(find config install -name "*.php" -o -name "*.sql" 2>/dev/null | xargs wc -l 2>/dev/null | tail -1 | awk '{print $1}' || echo "0") lignes" >> "$DOC_DIR/metrics_report.md"
    
    cat >> "$DOC_DIR/metrics_report.md" << 'EOF'

## Complexité

### Fichiers les Plus Volumineux
1. **index.php** : Interface monolithique
2. **js/main.js** : Logic JavaScript centralisée
3. **classes/Transaction.php** : Logique métier principale

### Indicateurs de Qualité
- **Monolithe Frontend** : ⚠️ Refactoring nécessaire
- **Séparation des Responsabilités** : ⚠️ À améliorer
- **Modularité** : ❌ Code peu modulaire
- **Réutilisabilité** : ❌ Composants non réutilisables

## Recommandations

### Refactoring Prioritaire
1. **Séparer index.php** en fichiers distincts
2. **Modulariser main.js** en modules
3. **Restructurer les classes** selon SOLID
4. **Implémenter un système de routing**

### Métriques Cibles Post-Refactoring
- **Fichiers < 500 lignes** : 90% des fichiers
- **Fonctions < 50 lignes** : 95% des fonctions
- **Cyclomatic complexity** : < 10 par fonction
- **Code coverage** : > 80%

## Historique des Modifications
- **État actuel** : Baseline avant refactoring
- **Version analysée** : $(date)
- **Prochaine mesure** : Après Phase 2 du refactoring
EOF

    print_success "Rapport de métriques généré"
}

# Génération de l'index de documentation
generate_documentation_index() {
    print_status "Génération de l'index de documentation..."
    
    cat > "$DOC_DIR/README.md" << 'EOF'
# Documentation Projet YAMO

## Vue d'Ensemble
Cette documentation a été générée automatiquement dans le cadre de la Phase 1 du refactoring du projet YAMO.

## Structure de la Documentation

### 📁 Architecture
- [`overview.md`](architecture/overview.md) - Vue d'ensemble de l'architecture système

### 📁 API
- [`transactions_api.md`](api/transactions_api.md) - API de gestion des transactions
- [`tiers_api.md`](api/tiers_api.md) - API de gestion des tiers
- [`comptes_api.md`](api/comptes_api.md) - API de gestion des comptes

### 📁 Classes
- [`Database_class.md`](classes/Database_class.md) - Classe de gestion de la base de données
- [`Transaction_class.md`](classes/Transaction_class.md) - Classe métier des transactions

### 📁 Database
- [`schema.md`](database/schema.md) - Schéma et configuration de la base de données

### 📁 Frontend
- [`interface.md`](frontend/interface.md) - Interface utilisateur et composants
- [`javascript.md`](frontend/javascript.md) - Code JavaScript et interactions

### 📁 Security
- [`analysis.md`](security/analysis.md) - Analyse et recommandations de sécurité

## Rapports
- [`metrics_report.md`](metrics_report.md) - Métriques et indicateurs de qualité

## Utilisation
Cette documentation sert de référence pour :
1. **Compréhension** du système existant
2. **Planification** du refactoring
3. **Validation** des changements
4. **Formation** des nouveaux développeurs

## Mise à Jour
- **Générée le** : $(date)
- **Version** : État pré-refactoring
- **Prochaine mise à jour** : Après chaque phase de refactoring

## Notes
- Documentation générée automatiquement
- Basée sur l'analyse statique du code
- Validation manuelle recommandée
- Mise à jour continue pendant le refactoring
EOF

    print_success "Index de documentation généé"
}

# Fonction principale
main() {
    print_header
    echo
    
    # Vérifier qu'on est dans le bon répertoire
    if [ ! -f "index.php" ]; then
        echo -e "${RED}[ERROR]${NC} Script à exécuter depuis la racine du projet YAMO"
        exit 1
    fi
    
    # Créer la structure
    create_doc_structure
    
    # Générer toute la documentation
    document_architecture
    document_apis
    document_classes
    document_database
    document_frontend
    document_security
    generate_metrics_report
    generate_documentation_index
    
    echo
    print_success "DOCUMENTATION COMPLÈTE GÉNÉRÉE !"
    echo
    print_status "Localisation : $DOC_DIR"
    print_status "Point d'entrée : $DOC_DIR/README.md"
    print_status "Total fichiers : $(find "$DOC_DIR" -name "*.md" | wc -l) documents"
    echo
    print_status "Cette documentation peut maintenant servir de référence"
    print_status "pour le processus de refactoring."
}

# Exécution
main "$@"