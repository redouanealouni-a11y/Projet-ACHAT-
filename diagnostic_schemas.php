<?php
/**
 * =====================================================
 * 🔍 DIAGNOSTIC SCHÉMA BASE DE DONNÉES
 * =====================================================
 * 
 * Ce script vérifie la structure exacte des tables
 * pieces_tresorerie et categories_pieces_achat
 * pour identifier le problème de type UUID/integer
 */

header('Content-Type: text/html; charset=utf-8');
echo "<h1>🔍 DIAGNOSTIC SCHÉMA - ERREUR UUID/INTEGER</h1>";

try {
    // Connexion à la base de données
    require_once '../config/database.php';
    $db = getConnection();
    
    echo "<h2>📊 VÉRIFICATION DES TABLES</h2>";
    
    // 1. Vérifier si la table categories_pieces_achat existe
    echo "<h3>1. Table categories_pieces_achat</h3>";
    $tablesCheck = $db->query("
        SELECT table_name, table_schema 
        FROM information_schema.tables 
        WHERE table_name IN ('categories_pieces_achat', 'categories')
        AND table_schema = 'public'
    ")->fetchAll();
    
    if (empty($tablesCheck)) {
        echo "<p style='color: red;'>❌ Aucune table de catégorie trouvée !</p>";
    } else {
        echo "<p style='color: green;'>✅ Tables trouvées :</p>";
        foreach ($tablesCheck as $table) {
            echo "<p>&nbsp;&nbsp;&nbsp;- {$table['table_schema']}.{$table['table_name']}</p>";
        }
    }
    
    // 2. Vérifier la structure de categories_pieces_achat
    echo "<h3>2. Structure de categories_pieces_achat</h3>";
    $categoriesTableExists = $db->query("
        SELECT COUNT(*) 
        FROM information_schema.tables 
        WHERE table_name = 'categories_pieces_achat'
    ")->fetchColumn() > 0;
    
    if ($categoriesTableExists) {
        $categoriesColumns = $db->query("
            SELECT column_name, data_type, udt_name, is_nullable
            FROM information_schema.columns 
            WHERE table_name = 'categories_pieces_achat'
            AND column_name IN ('id', 'nom', 'code')
            ORDER BY column_name
        ")->fetchAll();
        
        echo "<p><strong>Colonnes de categories_pieces_achat :</strong></p>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>UDT</th><th>Nullable</th></tr>";
        foreach ($categoriesColumns as $col) {
            echo "<tr>";
            echo "<td>{$col['column_name']}</td>";
            echo "<td>{$col['data_type']}</td>";
            echo "<td>{$col['udt_name']}</td>";
            echo "<td>{$col['is_nullable']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ Table categories_pieces_achat n'existe pas !</p>";
    }
    
    // 3. Vérifier la structure de pieces_tresorerie
    echo "<h3>3. Structure de pieces_tresorerie</h3>";
    $piecesColumns = $db->query("
        SELECT column_name, data_type, udt_name, is_nullable
        FROM information_schema.columns 
        WHERE table_name = 'pieces_tresorerie'
        AND column_name IN ('idcategorie', 'cledocument', 'cletiers')
        ORDER BY column_name
    ")->fetchAll();
    
    echo "<p><strong>Colonnes de pieces_tresorerie :</strong></p>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Colonne</th><th>Type</th><th>UDT</th><th>Nullable</th></tr>";
    foreach ($piecesColumns as $col) {
        echo "<tr>";
        echo "<td>{$col['column_name']}</td>";
        echo "<td>{$col['data_type']}</td>";
        echo "<td>{$col['udt_name']}</td>";
        echo "<td>{$col['is_nullable']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 4. Test de la requête problématique
    echo "<h3>4. Test de la requête JOIN problématique</h3>";
    try {
        $testQuery = "
            SELECT p.cleDocument, p.idcategorie, cat.id as cat_id, cat.nom
            FROM pieces_tresorerie p
            LEFT JOIN categories_pieces_achat cat ON p.idcategorie = cat.id
            LIMIT 1
        ";
        
        $result = $db->query($testQuery);
        echo "<p style='color: green;'>✅ Test de JOIN réussi !</p>";
        
        // Afficher un exemple de donnée
        $sample = $result->fetch(PDO::FETCH_ASSOC);
        if ($sample) {
            echo "<p><strong>Exemple de données :</strong></p>";
            echo "<pre>" . print_r($sample, true) . "</pre>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Erreur de JOIN : " . $e->getMessage() . "</p>";
        
        // Test plus spécifique pour identifier le problème
        echo "<h4>🔍 Test de compatibilité de types :</h4>";
        
        // Vérifier types exacts
        $idcategorieType = $db->query("
            SELECT udt_name 
            FROM information_schema.columns 
            WHERE table_name = 'pieces_tresorerie' AND column_name = 'idcategorie'
        ")->fetchColumn();
        
        $catIdType = $db->query("
            SELECT udt_name 
            FROM information_schema.columns 
            WHERE table_name = 'categories_pieces_achat' AND column_name = 'id'
        ")->fetchColumn();
        
        echo "<p>Type de pieces_tresorerie.idcategorie : <strong>{$idcategorieType}</strong></p>";
        echo "<p>Type de categories_pieces_achat.id : <strong>{$catIdType}</strong></p>";
        
        if ($idcategorieType !== $catIdType) {
            echo "<p style='color: red;'>❌ INCOMPATIBILITÉ DE TYPES DÉTECTÉE !</p>";
            echo "<p>Les types ne correspondent pas : {$idcategorieType} vs {$catIdType}</p>";
        }
    }
    
    // 5. Proposer la correction
    echo "<h3>5. 💡 CORRECTION RECOMMANDÉE</h3>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #007bff; margin: 10px 0;'>";
    echo "<h4>Si les types ne correspondent pas :</h4>";
    echo "<p><strong>Solution 1 :</strong> Aligner les types de données</p>";
    echo "<p><strong>Solution 2 :</strong> Utiliser un CAST explicite dans la requête</p>";
    echo "<p><strong>Solution 3 :</strong> Corriger la structure de la table problématique</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur de diagnostic : " . $e->getMessage() . "</p>";
}

echo "<h3>6. 🔧 SCRIPT DE CORRECTION PROPOSÉ</h3>";
echo "<textarea rows='20' cols='100' readonly>";
echo "-- =====================================================\n";
echo "-- 🔧 CORRECTION ERREUR UUID/INTEGER\n";
echo "-- =====================================================\n\n";

echo "-- Option 1 : Si categories_pieces_achat.id est INTEGER\n";
echo "-- ALTER TABLE categories_pieces_achat ALTER COLUMN id TYPE uuid USING id::text::uuid;\n\n";

echo "-- Option 2 : Si pieces_tresorerie.idcategorie est INTEGER  \n";
echo "-- ALTER TABLE pieces_tresorerie ALTER COLUMN idcategorie TYPE uuid USING idcategorie::text::uuid;\n\n";

echo "-- Option 3 : Requête JOIN avec CAST explicite (temporaire)\n";
echo "-- SELECT p.*, cat.id::text as idcategorie_text, cat.nom\n";
echo "-- FROM pieces_tresorerie p\n";
echo "-- LEFT JOIN categories_pieces_achat cat ON p.idcategorie::text = cat.id::text\n";
echo "-- WHERE p.CleDocument = ? AND p.CleTypeDocument = 'facture_achat'\n\n";

echo "-- Option 4 : Vérifier et créer la contrainte si manquante\n";
echo "-- ALTER TABLE pieces_tresorerie \n";
echo "-- ADD CONSTRAINT pieces_tresorerie_idcategorie_fkey \n";
echo "-- FOREIGN KEY (idcategorie) REFERENCES categories_pieces_achat(id) \n";
echo "-- ON UPDATE NO ACTION ON DELETE NO ACTION;\n";
echo "</textarea>";

?>