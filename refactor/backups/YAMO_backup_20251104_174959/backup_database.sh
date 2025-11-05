#!/bin/bash
# Script de backup de la base de données PostgreSQL

# Variables (à adapter selon votre configuration)
DB_HOST="localhost"
DB_PORT="5432" 
DB_NAME="caisse_regie"
DB_USER="postgres"

# Demander le mot de passe
echo "Entrez le mot de passe PostgreSQL:"
read -s DB_PASS

# Export de la base
PGPASSWORD="$DB_PASS" pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" > "./database_backup.sql"

if [ $? -eq 0 ]; then
    echo "✓ Base de données sauvegardée dans database_backup.sql"
else
    echo "✗ Erreur lors de la sauvegarde de la base de données"
fi
