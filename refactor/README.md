# Phase 1 : Préparation et Sauvegarde - YAMO Project

## 🎯 Objectif
Sécuriser le projet YAMO avant toute modification de refactoring en créant des sauvegardes complètes, des tests de validation et une documentation de référence.

## 🚀 Démarrage Rapide

### Option 1 : Exécution Automatique Complète
```bash
cd /path/to/projet-yamo
bash refactor/launch_phase1.sh auto
```

### Option 2 : Mode Interactif
```bash
cd /path/to/projet-yamo
bash refactor/launch_phase1.sh
```

### Option 3 : Exécution Manuelle Étape par Étape
```bash
# Tests automatisés
bash refactor/test_functionality.sh

# Backup complet
bash refactor/backup.sh

# Documentation
bash refactor/document_current_state.sh

# Test rollback (optionnel)
bash refactor/rollback.sh --list
```

## 📁 Structure des Outils

```
refactor/
├── README.md                      # Ce fichier
├── launch_phase1.sh              # Script principal (interface interactive)
├── test_functionality.sh         # Tests automatisés
├── backup.sh                     # Backup complet du projet
├── document_current_state.sh     # Génération documentation
├── rollback.sh                   # Système de restauration
├── phase1_checklist.md           # Checklist de validation
├── backups/                      # Dossier des sauvegardes
├── documentation/                # Documentation générée
└── logs/                         # Logs d'exécution
```

## 🔧 Outils Disponibles

### 1. 🚀 Script Principal - `launch_phase1.sh`
Interface interactive pour exécuter toutes les étapes.

**Modes :**
- **Interactif** : Menu guidé
- **Automatique** : Exécution complète (`bash launch_phase1.sh auto`)
- **Partiel** : Test, backup, doc séparément

### 2. 🧪 Tests Automatisés - `test_functionality.sh`
Valide l'état actuel du projet.

**Vérifie :**
- Structure des fichiers critiques
- Syntaxe PHP
- Configuration système
- Classes principales
- APIs REST
- Interface utilisateur

**Sortie :** Rapport détaillé avec taux de réussite

### 3. 💾 Backup Complet - `backup.sh`
Crée une sauvegarde complète avant refactoring.

**Inclut :**
- Code source PHP complet
- Configuration système
- Scripts JavaScript
- APIs et classes
- Métadonnées et rapport

**Sortie :** Archive `.tar.gz` avec script de backup DB

### 4. 📚 Documentation - `document_current_state.sh`
Génère une documentation complète du projet.

**Documente :**
- Architecture générale
- APIs REST
- Classes métier
- Schéma de base de données
- Interface utilisateur
- Analyse de sécurité
- Métriques de code

### 5. 🔄 Rollback - `rollback.sh`
Système de restauration d'urgence.

**Fonctionnalités :**
- Liste des backups disponibles
- Restauration interactive
- Sauvegarde avant rollback
- Validation post-restauration

## 📋 Checklist Phase 1

### ✅ Étapes à Réaliser
- [ ] 1. Tests automatisés (≥ 90% de réussite)
- [ ] 2. Backup complet créé et validé
- [ ] 3. Documentation générée et révisée
- [ ] 4. Système de rollback testé
- [ ] 5. Validation fonctionnelle manuelle
- [ ] 6. Checklist complètement cochée

### 📊 Critères de Validation
- [ ] **Tests** : Taux de réussite ≥ 90%
- [ ] **Backup** : Archive créée et testée
- [ ] **Documentation** : Complète et exacte
- [ ] **Rollback** : Procédure fonctionnelle
- [ ] **Validation** : Toutes les fonctions OK

## 🚨 Résolution de Problèmes

### Erreurs Courantes

#### "Permission denied"
```bash
# Solution : Utiliser bash directement
bash refactor/script_name.sh
```

#### "Base de données inaccessible"
```bash
# Vérifier la configuration
cat config/config.php
# Tester la connexion PostgreSQL
psql -h localhost -U postgres -d caisse_regie
```

#### "Tests échoués"
```bash
# Consulter le rapport détaillé
cat refactor/test_results_*.log
cat refactor/test_report.md
```

### Support de Débogage
- **Logs détaillés** : `refactor/phase1_execution_*.log`
- **Rapports de tests** : `refactor/test_report.md`
- **Documentation générée** : `refactor/documentation/README.md`

## 🎯 Validation Finale

### Avant de Passer à la Phase 2
1. **✅ Tous les tests passent** (≥ 90%)
2. **✅ Backup complet créé** et validé
3. **✅ Documentation générée** et révisée
4. **✅ Rollback testé** et fonctionnel
5. **✅ Checklist complète** (`phase1_checklist.md`)

### Commande de Validation Rapide
```bash
bash refactor/launch_phase1.sh status
```

## 🚀 Prochaine Étape : Phase 2
Une fois la Phase 1 validée ✅, procéder à la **Phase 2 : Séparation des Préoccupations**.

---

## ℹ️ Informations
- **Date de création :** 2025-11-04
- **Version :** Phase 1 - Préparation
- **Responsable :** Équipe Développement
- **Status :** Prêt pour exécution

## 📞 Support
En cas de problème, consulter :
1. Les logs dans `refactor/logs/`
2. La documentation dans `refactor/documentation/`
3. La checklist `phase1_checklist.md`