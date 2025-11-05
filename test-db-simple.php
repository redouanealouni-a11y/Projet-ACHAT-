<?php
/**
 * Test simple pour vérifier les données des filtres
 */

// Changer le répertoire de travail
chdir(__DIR__);

// Configuration de la base de données
try {
    // Test direct de la base de données
    $host = 'localhost';
    $dbname = 'hm_projet';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔍 Test de la Base de Données - Filtres d'Achats</h2>";
    
    // Test 1: Vérifier la table tiers
    echo "<h3>1. Test table tiers (fournisseurs):</h3>";
    try {
        $stmt = $pdo->query("SELECT id, raison_sociale, type FROM tiers WHERE type = 'fournisseur' ORDER BY raison_sociale ASC LIMIT 10");
        $fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($fournisseurs)) {
            echo "<p>⚠️ Aucun fournisseur trouvé dans la table tiers</p>";
            echo "<p>Test de tous les tiers :</p>";
            $stmtAll = $pdo->query("SELECT COUNT(*) as total FROM tiers");
            $totalTiers = $stmtAll->fetch(PDO::FETCH_ASSOC);
            echo "<p>Total tiers en base: " . $totalTiers['total'] . "</p>";
        } else {
            echo "<p>✅ " . count($fournisseurs) . " fournisseur(s) trouvé(s):</p>";
            echo "<ul>";
            foreach ($fournisseurs as $fournisseur) {
                echo "<li>ID: " . $fournisseur['id'] . " - Nom: " . $fournisseur['raison_sociale'] . "</li>";
            }
            echo "</ul>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Erreur table tiers: " . $e->getMessage() . "</p>";
    }
    
    // Test 2: Vérifier la table categories_pieces_achat
    echo "<h3>2. Test table categories_pieces_achat:</h3>";
    try {
        $stmt = $pdo->query("SELECT id, nom as categorie, description FROM categories_pieces_achat ORDER BY nom ASC LIMIT 10");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($categories)) {
            echo "<p>⚠️ Aucune catégorie trouvée dans categories_pieces_achat</p>";
            echo "<p>Test de l'existence de la table:</p>";
            $stmtCheck = $pdo->query("SHOW TABLES LIKE 'categories_pieces_achat'");
            $tableExists = $stmtCheck->fetch();
            echo "<p>Table existe: " . ($tableExists ? 'OUI' : 'NON') . "</p>";
        } else {
            echo "<p>✅ " . count($categories) . " catégorie(s) trouvée(s):</p>";
            echo "<ul>";
            foreach ($categories as $categorie) {
                echo "<li>ID: " . $categorie['id'] . " - Nom: " . $categorie['nom'] . "</li>";
            }
            echo "</ul>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Erreur table categories_pieces_achat: " . $e->getMessage() . "</p>";
    }
    
    // Test 3: Vérifier la table pieces_tresorerie
    echo "<h3>3. Test table pieces_tresorerie (enregistrements):</h3>";
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM pieces_tresorerie WHERE CleTypeDocument = 'facture_achat' AND cleetatdocument != 'supprime'");
        $total = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total enregistrements: " . $total['total'] . "</p>";
        
        if ($total['total'] > 0) {
            $stmtData = $pdo->query("
                SELECT p.cledocument, p.date, p.label, t.raison_sociale as fournisseur, p.cleetatdocument 
                FROM pieces_tresorerie p 
                LEFT JOIN tiers t ON p.CleTiers = t.id 
                WHERE p.CleTypeDocument = 'facture_achat' 
                    AND p.cleetatdocument != 'supprime' 
                ORDER BY p.date DESC 
                LIMIT 5
            ");
            $enregistrements = $stmtData->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<p>Derniers enregistrements:</p>";
            echo "<ul>";
            foreach ($enregistrements as $record) {
                echo "<li>" . $record['date'] . " - " . $record['label'] . " - " . ($record['fournisseur'] ?? 'Sans fournisseur') . "</li>";
            }
            echo "</ul>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Erreur table pieces_tresorerie: " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Erreur de connexion: " . $e->getMessage() . "</p>";
}

echo "<h3>🔧 Recommandations:</h3>";
echo "<ul>";
echo "<li>Si aucune donnée n'est trouvée, créez des données de test</li>";
echo "<li>Vérifiez que les tables existent et ont la bonne structure</li>";
echo "<li>Assurez-vous que les relations entre tables sont correctes</li>";
echo "</ul>";
?>