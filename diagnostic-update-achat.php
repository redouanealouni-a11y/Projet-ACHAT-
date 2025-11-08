<?php
/**
 * 🔍 DIAGNOSTIC ERREUR SAUVEGARDE UPDATE_ACHAT
 * 
 * Ce script permet de diagnostiquer précisément l'erreur "Erreur lors de la sauvegarde"
 * en analysant chaque étape du processus de mise à jour.
 * 
 * UTILISATION:
 * 1. Uploader ce fichier sur votre serveur
 * 2. Lancer via navigateur: http://votre-serveur/diagnostic-update-achat.php
 * 3. Effectuer une modification d'achat dans l'interface
 * 4. Observer les logs d'erreur
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Charger la configuration
require_once '../config/database.php';
require_once '../includes/helpers.php';

echo "<!DOCTYPE html>
<html><head><meta charset='UTF-8'><title>🔍 Diagnostic Update Achat</title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
.log { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 10px 0; border-left: 4px solid #007bff; }
.error { border-left-color: #dc3545; background: #f8d7da; }
.success { border-left-color: #28a745; background: #d4edda; }
.warning { border-left-color: #ffc107; background: #fff3cd; }
pre { background: #f1f1f1; padding: 10px; border-radius: 4px; overflow-x: auto; }
.step { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 6px; }
</style></head><body>";

echo "<h1>🔍 DIAGNOSTIC UPDATE ACHAT - ERREUR SAUVEGARDE</h1>";

try {
    $db = getConnection();
    echo "<div class='log success'>✅ Connexion base de données établie</div>";
    
    // 1. DIAGNOSTIC DES DONNÉES REÇUES
    echo "<div class='step'><h2>📥 ÉTAPE 1: Analyse des données reçues</h2>";
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo "<div class='log error'>❌ Aucune donnée reçue via POST/PUT</div>";
        
        // Simuler un appel update_achat pour test
        echo "<div class='log warning'>⚠️ Simulation d'un appel update_achat pour test...</div>";
        
        // Chercher un ID d'achat existant pour test
        $stmt = $db->prepare("SELECT cledocument FROM pieces_tresorerie WHERE cletypedocument = 'facture_achat' LIMIT 1");
        $stmt->execute();
        $testRow = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($testRow) {
            $testId = $testRow['cledocument'];
            echo "<div class='log success'>✅ Test avec ID: $testId</div>";
            $input = [
                'cledocument' => $testId,
                'label' => 'TEST MODIFICATION',
                'montantttc' => 100.00,
                'date' => date('Y-m-d'),
                'cletiers' => '550e8400-e29b-41d4-a716-446655440000', // ID factice
                'idcategorie' => '550e8400-e29b-41d4-a716-446655440000' // ID factice
            ];
        } else {
            throw new Exception('Aucun achat trouvé dans la base pour test');
        }
    } else {
        echo "<div class='log success'>✅ Données reçues: " . json_encode($input, JSON_PRETTY_PRINT) . "</div>";
    }
    echo "</div>";
    
    // 2. DIAGNOSTIC NORMALISATION
    echo "<div class='step'><h2>🔄 ÉTAPE 2: Diagnostic normalisation</h2>";
    
    // Copier la fonction normalizeAchatData avec debug
    function debugNormalizeAchatData($input) {
        echo "<div class='log'>🔍 Début normalisation...</div>";
        
        $normalized = [];
        
        // Mappage des champs
        $fieldMapping = [
            'label' => ['Label', 'label'],
            'montantttc' => ['MontantTTC', 'montantttc', 'amount'],
            'montantht' => ['MontantHT', 'montantht'],
            'tauxtva' => ['TauxTVA', 'tauxtva'],
            'totaltva' => ['TotalTVA', 'totaltva'],
            'remise' => ['Remise', 'remise'],
            'timbre' => ['Timbre', 'timbre'],
            'payement' => ['Payement', 'payement'],
            'note' => ['Note', 'note'],
            'noteinterne' => ['NoteInterne', 'noteinterne'],
            'reference' => ['Reference', 'reference'],
            'motscles' => ['MotsCles', 'motscles'],
            'cletiers' => ['CleTiers', 'cletiers'],
            'clecompte' => ['CleCompte', 'clecompte'],
            'cleetatdocument' => ['CleEtatDocument', 'cleetatdocument'],
            'date' => ['Date', 'date'],
            'dateecheance' => ['DateEcheance', 'dateecheance'],
            'datepaiement' => ['DatePaiement', 'datepaiement'],
            'cletypedocument' => ['CleTypeDocument', 'cletypedocument'],
            'idcategorie' => ['idcategorie', 'categorie_id', 'categorie_text']
        ];
        
        // ✅ CORRECTION: Ajouter cledocument au mapping
        $fieldMapping['cledocument'] = ['cledocument', 'ClDocument', 'CleDocument', 'id'];
        
        foreach ($fieldMapping as $normalizedField => $legacyFields) {
            foreach ($legacyFields as $legacyField) {
                if (isset($input[$legacyField]) && !empty($input[$legacyField])) {
                    $normalized[$normalizedField] = $input[$legacyField];
                    echo "<div class='log success'>✅ Normalisé: $normalizedField = " . $input[$legacyField] . "</div>";
                    break;
                }
            }
        }
        
        // Valeurs par défaut
        $normalized['cletypedocument'] = $normalized['cletypedocument'] ?? 'facture_achat';
        $normalized['cleetatdocument'] = $normalized['cleetatdocument'] ?? 'brouillon';
        $normalized['date'] = $normalized['date'] ?? date('Y-m-d');
        $normalized['payement'] = $normalized['payement'] ?? 'especes';
        $normalized['tauxtva'] = $normalized['tauxtva'] ?? 0;
        
        echo "<div class='log success'>✅ Normalisation terminée: " . json_encode($normalized, JSON_PRETTY_PRINT) . "</div>";
        return $normalized;
    }
    
    $normalizedData = debugNormalizeAchatData($input);
    echo "</div>";
    
    // 3. DIAGNOSTIC ID ET VÉRIFICATIONS
    echo "<div class='step'><h2>🔑 ÉTAPE 3: Vérification ID et contraintes</h2>";
    
    $id = $normalizedData['cledocument'] ?? $normalizedData['CleDocument'] ?? null;
    echo "<div class='log'>🔑 ID extrait: " . ($id ?? 'NULL') . "</div>";
    
    if (!$id) {
        echo "<div class='log error'>❌ ERREUR: Aucun ID trouvé dans les données normalisées</div>";
        echo "<div class='log warning'>⚠️ Vérifiez que le JavaScript envoie bien 'cledocument' ou 'id'</div>";
    } else {
        echo "<div class='log success'>✅ ID trouvé: $id</div>";
        
        // Vérifier si l'achat existe
        $stmt = $db->prepare("SELECT cledocument, cletypedocument, label FROM pieces_tresorerie WHERE cledocument = ?");
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            echo "<div class='log success'>✅ Achat trouvé en base: " . $existing['label'] . "</div>";
        } else {
            echo "<div class='log error'>❌ ERREUR: Aucun achat trouvé avec ID: $id</div>";
        }
    }
    echo "</div>";
    
    // 4. DIAGNOSTIC FOREIGN KEYS
    echo "<div class='step'><h2>🔗 ÉTAPE 4: Vérification contraintes foreign key</h2>";
    
    // Vérifier tiers
    if (isset($normalizedData['cletiers']) && !empty($normalizedData['cletiers'])) {
        $stmt = $db->prepare("SELECT id, nom FROM tiers WHERE id = ?");
        $stmt->execute([$normalizedData['cletiers']]);
        $tiers = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($tiers) {
            echo "<div class='log success'>✅ Tiers OK: " . $tiers['nom'] . "</div>";
        } else {
            echo "<div class='log error'>❌ ERREUR: Tiers ID " . $normalizedData['cletiers'] . " n'existe pas</div>";
        }
    }
    
    // Vérifier catégorie
    if (isset($normalizedData['idcategorie']) && !empty($normalizedData['idcategorie'])) {
        $stmt = $db->prepare("SELECT id, nom FROM categories_pieces_achat WHERE id = ?");
        $stmt->execute([$normalizedData['idcategorie']]);
        $categorie = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($categorie) {
            echo "<div class='log success'>✅ Catégorie OK: " . $categorie['nom'] . "</div>";
        } else {
            echo "<div class='log error'>❌ ERREUR: Catégorie ID " . $normalizedData['idcategorie'] . " n'existe pas</div>";
        }
    }
    echo "</div>";
    
    // 5. DIAGNOSTIC SQL
    echo "<div class='step'><h2>💾 ÉTAPE 5: Test requête SQL</h2>";
    
    if ($id) {
        $sql = "UPDATE pieces_tresorerie SET 
                label = ?, date = ?, montantttc = ?, 
                cletiers = ?, idcategorie = ?, lastmodifieddate = CURRENT_TIMESTAMP
                WHERE cledocument = ? AND cletypedocument = 'facture_achat'";
        
        echo "<div class='log'>📝 SQL Query:</div>";
        echo "<pre>$sql</pre>";
        
        $params = [
            $normalizedData['label'] ?? null,
            $normalizedData['date'] ?? null,
            $normalizedData['montantttc'] ?? 0,
            $normalizedData['cletiers'] ?? null,
            $normalizedData['idcategorie'] ?? null,
            $id
        ];
        
        echo "<div class='log'>📋 Params: " . json_encode($params, JSON_PRETTY_PRINT) . "</div>";
        
        try {
            $stmt = $db->prepare($sql);
            $result = $stmt->execute($params);
            $rowCount = $stmt->rowCount();
            
            if ($result && $rowCount > 0) {
                echo "<div class='log success'>✅ SQL EXÉCUTÉ AVEC SUCCÈS! ($rowCount ligne mise à jour)</div>";
                echo "<div class='log success'>🎉 Le problème n'est PAS dans la requête SQL</div>";
            } else {
                echo "<div class='log error'>❌ ERREUR SQL: Aucune ligne mise à jour</div>";
                echo "<div class='log warning'>⚠️ Vérifiez que l'ID existe et que des données ont changé</div>";
            }
        } catch (Exception $e) {
            echo "<div class='log error'>❌ ERREUR SQL EXCEPTION: " . $e->getMessage() . "</div>";
            echo "<div class='log error'>🔍 Code erreur: " . $e->getCode() . "</div>";
        }
    }
    echo "</div>";
    
    // 6. RÉSUMÉ DIAGNOSTIC
    echo "<div class='step'><h2>📊 RÉSUMÉ DIAGNOSTIC</h2>";
    echo "<div class='log success'>✅ Diagnostique terminé - Vérifiez les erreurs ci-dessus</div>";
    echo "<div class='log warning'>🔧 Actions recommandées selon les erreurs trouvées:</div>";
    echo "<ul>";
    echo "<li>Si 'Aucun ID trouvé': Vérifier le JavaScript qui envoie les données</li>";
    echo "<li>Si 'Tiers/Catégorie n'existe pas': Corriger les IDs dans la base de données</li>";
    echo "<li>Si 'Erreur SQL Exception': Vérifier la structure de la base de données</li>";
    echo "<li>Si 'Aucune ligne mise à jour': Vérifier que l'ID existe et que des données changent</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div class='log error'>❌ ERREUR GÉNÉRALE: " . $e->getMessage() . "</div>";
    echo "<div class='log error'>📍 Fichier: " . $e->getFile() . " Ligne: " . $e->getLine() . "</div>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr><h3>🔍 Test en temps réel:</h3>";
echo "<p><strong>1.</strong> Effectuez une modification d'achat dans l'interface</p>";
echo "<p><strong>2.</strong> Observez les logs d'erreur en temps réel</p>";
echo "<p><strong>3.</strong> Identifiez l'étape qui échoue</p>";

echo "</div></body></html>";
?>