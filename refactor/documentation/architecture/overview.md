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
