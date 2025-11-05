# Schéma de Base de Données - YAMO

## Configuration
- **SGBD** : PostgreSQL
- **Base** : caisse_regie
- **Utilisateur** : postgres / caisse_user
- **Port** : 5432 (défaut)

## Scripts d'Installation
### create_database.sql
- Création de la base de données
- Création de l'utilisateur
- Attribution des permissions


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
