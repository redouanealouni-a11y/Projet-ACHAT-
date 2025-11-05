<?php

// Test simple pour vérifier l'endpoint tiers.php
require_once 'config/database.php';
require_once 'classes/Tiers.php';

try {
    echo "🔍 Test de l'endpoint tiers.php\n";
    echo "=================================\n\n";
    
    // Test de la classe Tiers
    echo "1. Test de la classe Tiers :\n";
    $tiers = new Tiers();
    echo "   ✅ Classe Tiers instanciée avec succès\n\n";
    
    // Test récupération des fournisseurs
    echo "2. Test de récupération des fournisseurs :\n";
    $fournisseurs = $tiers->getAll('fournisseur');
    echo "   📊 Nombre de fournisseurs trouvés : " . count($fournisseurs) . "\n";
    
    if (count($fournisseurs) > 0) {
        echo "   📝 Premiers fournisseurs :\n";
        foreach (array_slice($fournisseurs, 0, 3) as $fournisseur) {
            echo "      - ID: {$fournisseur['id']}, Raison sociale: {$fournisseur['raison_sociale']}, Type: {$fournisseur['type']}\n";
        }
    } else {
        echo "   ⚠️  Aucun fournisseur trouvé dans la base de données\n";
    }
    
    echo "\n3. Test de récupération des catégories :\n";
    $pdo = Database::getInstance();
    $stmt = $pdo->query("SELECT * FROM categories_pieces_achat ORDER BY nom LIMIT 5");
    $categories = $stmt->fetchAll();
    echo "   📊 Nombre de catégories trouvées : " . count($categories) . "\n";
    
    if (count($categories) > 0) {
        echo "   📝 Premières catégories :\n";
        foreach ($categories as $category) {
            echo "      - ID: {$category['id']}, Nom: {$category['nom']}\n";
        }
    } else {
        echo "   ⚠️  Aucune catégorie trouvée dans la base de données\n";
    }
    
    echo "\n✅ Test terminé avec succès\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors du test : " . $e->getMessage() . "\n";
    echo "📍 Fichier : " . $e->getFile() . "\n";
    echo "📍 Ligne : " . $e->getLine() . "\n";
}
?>