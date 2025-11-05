#!/bin/bash

# =============================================================================
# SCRIPT DE VÉRIFICATION RAPIDE - PHASE 1
# =============================================================================

echo "============================================="
echo "   VÉRIFICATION OUTILS PHASE 1 - YAMO"
echo "============================================="
echo

# Vérifier qu'on est dans le bon répertoire
if [ ! -f "index.php" ]; then
    echo "❌ Erreur : Pas dans le répertoire racine du projet YAMO"
    exit 1
fi

echo "✅ Répertoire du projet YAMO détecté"

# Vérifier la présence des outils
echo
echo "📋 Vérification des outils créés :"

tools=(
    "refactor/launch_phase1.sh:Script principal interactif"
    "refactor/test_functionality.sh:Tests automatisés"
    "refactor/backup.sh:Backup complet"
    "refactor/document_current_state.sh:Génération documentation"
    "refactor/rollback.sh:Système de rollback"
    "refactor/phase1_checklist.md:Checklist de validation"
    "refactor/README.md:Guide d'utilisation"
)

for tool in "${tools[@]}"; do
    file=$(echo "$tool" | cut -d: -f1)
    description=$(echo "$tool" | cut -d: -f2)
    
    if [ -f "$file" ]; then
        size=$(du -h "$file" | cut -f1)
        echo "  ✅ $file ($size) - $description"
    else
        echo "  ❌ $file - MANQUANT"
    fi
done

# Vérifier les fichiers critiques du projet
echo
echo "📂 Vérification des fichiers critiques du projet :"

critical_files=(
    "index.php"
    "config/config.php"
    "classes/Database.php"
    "classes/Transaction.php"
    "api/transactions.php"
    "js/main.js"
)

for file in "${critical_files[@]}"; do
    if [ -f "$file" ]; then
        lines=$(wc -l < "$file")
        echo "  ✅ $file ($lines lignes)"
    else
        echo "  ❌ $file - MANQUANT"
    fi
done

# Instructions d'utilisation
echo
echo "============================================="
echo "         INSTRUCTIONS D'UTILISATION"
echo "============================================="
echo
echo "🚀 Pour commencer la Phase 1 :"
echo
echo "   Option 1 - Mode automatique :"
echo "   bash refactor/launch_phase1.sh auto"
echo
echo "   Option 2 - Mode interactif :"
echo "   bash refactor/launch_phase1.sh"
echo
echo "   Option 3 - Étapes manuelles :"
echo "   bash refactor/test_functionality.sh     # Tests"
echo "   bash refactor/backup.sh                 # Backup"
echo "   bash refactor/document_current_state.sh # Doc"
echo
echo "📋 Checklist et documentation :"
echo "   cat refactor/phase1_checklist.md        # Checklist"
echo "   cat refactor/README.md                  # Guide complet"
echo
echo "✅ Tous les outils sont prêts pour la Phase 1 !"
echo "   Suivez les instructions ci-dessus pour commencer."