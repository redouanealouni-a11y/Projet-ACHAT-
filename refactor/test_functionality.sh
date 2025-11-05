#!/bin/bash

# =============================================================================
# SCRIPT DE TESTS AUTOMATISÉS - PROJET YAMO
# Phase 1 du Refactoring - Validation Fonctionnelle
# =============================================================================

# Configuration
PROJECT_ROOT="$(pwd)"
TEST_LOG="./refactor/test_results_$(date +%Y%m%d_%H%M%S).log"
API_BASE_URL="http://localhost"  # À adapter selon votre configuration

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Compteurs
TESTS_TOTAL=0
TESTS_PASSED=0
TESTS_FAILED=0

# Fonctions d'affichage
print_header() {
    echo "============================================="
    echo "   TESTS AUTOMATISÉS - PROJET YAMO"
    echo "   Phase 1 : Validation Fonctionnelle"
    echo "============================================="
}

print_test() {
    echo -e "${BLUE}[TEST]${NC} $1"
    ((TESTS_TOTAL++))
}

print_pass() {
    echo -e "${GREEN}[PASS]${NC} $1"
    ((TESTS_PASSED++))
}

print_fail() {
    echo -e "${RED}[FAIL]${NC} $1"
    ((TESTS_FAILED++))
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

# Logger
log_result() {
    echo "[$(date)] $1" >> "$TEST_LOG"
}

# Test 1: Structure des fichiers critiques
test_file_structure() {
    print_test "Vérification de la structure des fichiers critiques"
    
    CRITICAL_FILES=(
        "index.php"
        "config/config.php"
        "classes/Database.php"
        "classes/Transaction.php"
        "api/transactions.php"
        "api/tiers.php"
        "api/comptes.php"
        "js/main.js"
        "install/create_database.sql"
    )
    
    local missing_files=0
    
    for file in "${CRITICAL_FILES[@]}"; do
        if [ -f "$file" ]; then
            echo "  ✓ $file"
        else
            echo "  ✗ $file MANQUANT"
            ((missing_files++))
        fi
    done
    
    if [ $missing_files -eq 0 ]; then
        print_pass "Structure des fichiers OK"
        log_result "PASS: Structure des fichiers OK"
    else
        print_fail "Structure des fichiers INCOMPLÈTE ($missing_files fichiers manquants)"
        log_result "FAIL: Structure des fichiers INCOMPLÈTE"
    fi
}

# Test 2: Syntaxe PHP
test_php_syntax() {
    print_test "Vérification de la syntaxe PHP"
    
    local syntax_errors=0
    
    # Trouver tous les fichiers PHP
    while IFS= read -r -d '' file; do
        if php -l "$file" > /dev/null 2>&1; then
            echo "  ✓ $file"
        else
            echo "  ✗ $file - ERREUR DE SYNTAXE"
            ((syntax_errors++))
        fi
    done < <(find . -name "*.php" -type f -print0)
    
    if [ $syntax_errors -eq 0 ]; then
        print_pass "Syntaxe PHP OK"
        log_result "PASS: Syntaxe PHP OK"
    else
        print_fail "Erreurs de syntaxe PHP détectées ($syntax_errors fichiers)"
        log_result "FAIL: Erreurs de syntaxe PHP détectées"
    fi
}

# Test 3: Configuration
test_configuration() {
    print_test "Vérification de la configuration"
    
    if [ -f "config/config.php" ]; then
        # Vérifier que les constantes importantes sont définies
        php -r "
        include 'config/config.php';
        \$required_constants = ['DB_HOST', 'DB_NAME', 'DB_USER'];
        \$missing = [];
        foreach (\$required_constants as \$const) {
            if (!defined(\$const)) {
                \$missing[] = \$const;
            }
        }
        if (empty(\$missing)) {
            echo 'OK';
        } else {
            echo 'MISSING: ' . implode(', ', \$missing);
        }
        " 2>/dev/null
        
        if [ $? -eq 0 ]; then
            print_pass "Configuration OK"
            log_result "PASS: Configuration OK"
        else
            print_fail "Problème de configuration détecté"
            log_result "FAIL: Problème de configuration détecté"
        fi
    else
        print_fail "Fichier de configuration manquant"
        log_result "FAIL: Fichier de configuration manquant"
    fi
}

# Test 4: Classes principales
test_main_classes() {
    print_test "Vérification des classes principales"
    
    local class_errors=0
    
    # Test Database class
    if php -r "
    include 'config/config.php';
    include 'classes/Database.php';
    try {
        \$reflection = new ReflectionClass('Database');
        if (\$reflection->hasMethod('getInstance') && \$reflection->hasMethod('query')) {
            echo 'Database: OK';
        } else {
            echo 'Database: MISSING_METHODS';
        }
    } catch (Exception \$e) {
        echo 'Database: ERROR';
    }
    " 2>/dev/null | grep -q "Database: OK"; then
        echo "  ✓ Database class"
    else
        echo "  ✗ Database class"
        ((class_errors++))
    fi
    
    # Test Transaction class
    if php -r "
    include 'config/config.php';
    include 'classes/Database.php';
    include 'classes/Transaction.php';
    try {
        \$reflection = new ReflectionClass('Transaction');
        if (\$reflection->hasMethod('createTransaction') && \$reflection->hasMethod('getTransactions')) {
            echo 'Transaction: OK';
        } else {
            echo 'Transaction: MISSING_METHODS';
        }
    } catch (Exception \$e) {
        echo 'Transaction: ERROR';
    }
    " 2>/dev/null | grep -q "Transaction: OK"; then
        echo "  ✓ Transaction class"
    else
        echo "  ✗ Transaction class"
        ((class_errors++))
    fi
    
    if [ $class_errors -eq 0 ]; then
        print_pass "Classes principales OK"
        log_result "PASS: Classes principales OK"
    else
        print_fail "Problèmes détectés dans les classes ($class_errors erreurs)"
        log_result "FAIL: Problèmes détectés dans les classes"
    fi
}

# Test 5: JavaScript
test_javascript() {
    print_test "Vérification du JavaScript"
    
    if [ -f "js/main.js" ]; then
        # Vérifier la taille du fichier (doit être > 1000 lignes)
        local lines=$(wc -l < "js/main.js")
        
        if [ $lines -gt 1000 ]; then
            echo "  ✓ main.js ($lines lignes)"
            
            # Vérifier quelques fonctions critiques
            if grep -q "function sanitizeHTML" "js/main.js" && \
               grep -q "function loadTransactions" "js/main.js"; then
                print_pass "JavaScript OK"
                log_result "PASS: JavaScript OK"
            else
                print_fail "Fonctions JavaScript critiques manquantes"
                log_result "FAIL: Fonctions JavaScript critiques manquantes"
            fi
        else
            print_fail "Fichier JavaScript trop petit ($lines lignes)"
            log_result "FAIL: Fichier JavaScript trop petit"
        fi
    else
        print_fail "Fichier JavaScript principal manquant"
        log_result "FAIL: Fichier JavaScript principal manquant"
    fi
}

# Test 6: APIs REST
test_api_endpoints() {
    print_test "Vérification des endpoints API"
    
    local api_files=("api/transactions.php" "api/tiers.php" "api/comptes.php")
    local api_errors=0
    
    for api_file in "${api_files[@]}"; do
        if [ -f "$api_file" ]; then
            # Vérifier que le fichier contient les méthodes HTTP de base
            if grep -q "GET\|POST\|PUT\|DELETE" "$api_file"; then
                echo "  ✓ $api_file"
            else
                echo "  ✗ $api_file - Méthodes HTTP manquantes"
                ((api_errors++))
            fi
        else
            echo "  ✗ $api_file - MANQUANT"
            ((api_errors++))
        fi
    done
    
    if [ $api_errors -eq 0 ]; then
        print_pass "APIs REST OK"
        log_result "PASS: APIs REST OK"
    else
        print_fail "Problèmes détectés dans les APIs ($api_errors erreurs)"
        log_result "FAIL: Problèmes détectés dans les APIs"
    fi
}

# Test 7: Base de données (structure)
test_database_schema() {
    print_test "Vérification du schéma de base de données"
    
    if [ -f "install/create_database.sql" ]; then
        # Vérifier que le script contient les éléments essentiels
        if grep -qi "CREATE DATABASE\|CREATE USER" "install/create_database.sql"; then
            echo "  ✓ Script de création DB"
            print_pass "Schéma de base de données OK"
            log_result "PASS: Schéma de base de données OK"
        else
            print_fail "Script de base de données incomplet"
            log_result "FAIL: Script de base de données incomplet"
        fi
    else
        print_fail "Script de création de base de données manquant"
        log_result "FAIL: Script de création de base de données manquant"
    fi
}

# Test 8: Interface utilisateur
test_user_interface() {
    print_test "Vérification de l'interface utilisateur"
    
    if [ -f "index.php" ]; then
        local ui_elements=0
        
        # Vérifier les éléments UI critiques
        if grep -q "Tailwind\|tailwindcss" "index.php"; then
            echo "  ✓ Framework CSS (Tailwind)"
            ((ui_elements++))
        fi
        
        if grep -q "Chart.js\|chartjs" "index.php"; then
            echo "  ✓ Bibliothèque de graphiques"
            ((ui_elements++))
        fi
        
        if grep -q "jsPDF\|xlsx" "index.php"; then
            echo "  ✓ Fonctions d'export"
            ((ui_elements++))
        fi
        
        if [ $ui_elements -ge 2 ]; then
            print_pass "Interface utilisateur OK"
            log_result "PASS: Interface utilisateur OK"
        else
            print_fail "Éléments d'interface manquants"
            log_result "FAIL: Éléments d'interface manquants"
        fi
    else
        print_fail "Fichier principal d'interface manquant"
        log_result "FAIL: Fichier principal d'interface manquant"
    fi
}

# Génération du rapport final
generate_test_report() {
    local success_rate=$((TESTS_PASSED * 100 / TESTS_TOTAL))
    
    echo
    echo "============================================="
    echo "           RAPPORT DE TESTS"
    echo "============================================="
    echo "Tests exécutés    : $TESTS_TOTAL"
    echo "Tests réussis     : $TESTS_PASSED"
    echo "Tests échoués     : $TESTS_FAILED"
    echo "Taux de réussite  : $success_rate%"
    echo "============================================="
    
    # Créer un rapport détaillé
    cat > "./refactor/test_report.md" << EOF
# Rapport de Tests Automatisés - YAMO

## Résumé
- **Date :** $(date)
- **Tests exécutés :** $TESTS_TOTAL
- **Tests réussis :** $TESTS_PASSED
- **Tests échoués :** $TESTS_FAILED
- **Taux de réussite :** $success_rate%

## Statut Global
$(if [ $success_rate -ge 90 ]; then echo "✅ **EXCELLENT** - Projet prêt pour le refactoring"; elif [ $success_rate -ge 80 ]; then echo "⚠️ **BON** - Quelques ajustements recommandés"; elif [ $success_rate -ge 70 ]; then echo "⚠️ **ACCEPTABLE** - Corrections nécessaires"; else echo "❌ **PROBLÉMATIQUE** - Corrections majeures requises"; fi)

## Détails des Tests
Voir le fichier de log détaillé : \`$(basename "$TEST_LOG")\`

## Recommandations
$(if [ $success_rate -ge 90 ]; then echo "- Procéder à la Phase 2 du refactoring"; elif [ $success_rate -ge 80 ]; then echo "- Corriger les problèmes mineurs avant Phase 2"; else echo "- Corriger tous les problèmes identifiés avant de continuer"; fi)

## Actions Requises
$(if [ $TESTS_FAILED -gt 0 ]; then echo "1. Analyser le log détaillé
2. Corriger les erreurs identifiées  
3. Relancer les tests
4. Valider avant passage Phase 2"; else echo "Aucune action requise - Tests OK"; fi)
EOF

    if [ $success_rate -ge 90 ]; then
        print_pass "TESTS GLOBALEMENT RÉUSSIS - Prêt pour Phase 2"
    elif [ $success_rate -ge 70 ]; then
        print_warning "TESTS PARTIELLEMENT RÉUSSIS - Corrections recommandées"
    else
        print_fail "TESTS LARGEMENT ÉCHOUÉS - Corrections requises"
    fi
    
    echo "Rapport détaillé : ./refactor/test_report.md"
    echo "Log détaillé     : $TEST_LOG"
}

# Fonction principale
main() {
    print_header
    echo
    
    # Créer le dossier de résultats
    mkdir -p "./refactor"
    
    # Initialiser le log
    echo "=== DÉBUT DES TESTS $(date) ===" > "$TEST_LOG"
    
    # Exécuter les tests
    test_file_structure
    test_php_syntax
    test_configuration
    test_main_classes
    test_javascript
    test_api_endpoints
    test_database_schema
    test_user_interface
    
    # Générer le rapport
    generate_test_report
    
    # Log final
    echo "=== FIN DES TESTS $(date) ===" >> "$TEST_LOG"
}

# Vérifier si on est dans le bon répertoire
if [ ! -f "index.php" ]; then
    echo -e "${RED}[ERROR]${NC} Script à exécuter depuis la racine du projet YAMO"
    exit 1
fi

# Exécution
main "$@"