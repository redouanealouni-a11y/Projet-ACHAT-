# Classe Transaction

## Fichier Source
`classes/Transaction.php`

## Analyse de la Classe

### Taille
919 lignes de code

### Méthodes Détectées
- create
- createTransfer
- getAll
- getByTransferRef
- getAllFromView
- getAllFromTables
- getById
- delete
- getStats
- calculateNewBalance
- insertTransaction
- updateAccountBalance
- revertTransactionBalance
- update
- updateLinkedTransfer
- prepareLinkedTransferData
- updateSingleTransaction
- getAccountName
- updateAccountAfterTransfer
- recalculateBalancesForAccount

### Dépendances
- __DIR__./../config/database.php
- dfieldsaremissingordataisinvalid.
- d
- dFieldsText=type,description,amount
- d

### Utilisation de la Base de Données
✅ Interaction avec la DB

### Gestion d'Erreurs
✅ Gestion d'exceptions

### Patterns Utilisés
- Singleton



### Responsabilités Principales
- Gestion des transactions financières
- CRUD des opérations comptables
- Calculs et statistiques
