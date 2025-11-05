# Rapport de Métriques - YAMO

## Métriques de Code

### Taille du Projet
- **Total lignes de code** : 67727
- **Fichiers PHP** : 62
- **Fichiers JavaScript** : 21
- **Taille index.php** : 6085 lignes
- **Taille main.js** : 9387 lignes

### Répartition par Type
- **Frontend** : 6085 lignes (HTML/CSS/JS intégré)
- **Backend** : 3864 lignes
- **Configuration** : 884 lignes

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
