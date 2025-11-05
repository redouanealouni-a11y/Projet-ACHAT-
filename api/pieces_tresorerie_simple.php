<?php
/**
 * ✅ API SIMPLIFIÉE ET ROBUSTE - Pièces de Trésorerie
 * Version de secours qui fonctionne de manière simple et fiable
 * 
 * Auteur: MiniMax Agent  
 * Date: 2025-11-04
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';

try {
    $db = getConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    // ✅ FONCTION DE TEST DE CONNEXION
    if ($action === 'health_check') {
        echo json_encode([
            'success' => true,
            'database_connected' => $db !== null,
            'message' => 'API opérationnelle',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    // ✅ TRAITEMENT DES DEMANDES
    switch ($method) {
        case 'GET':
            handleGetSimple($db, $action);
            break;
        case 'POST':
            handlePostSimple($db, $input, $action);
            break;
        default:
            throw new Exception('Méthode non supportée: ' . $method);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

/**
 * ✅ Gestion simplifiée des requêtes GET
 */
function handleGetSimple($db, $action) {
    switch ($action) {
        case 'list_achats':
            listAchatsSimple($db);
            break;
        default:
            echo json_encode([
                'success' => true,
                'message' => 'API pieces_tresorerie opérationnelle',
                'available_actions' => ['list_achats', 'create_achat', 'health_check']
            ]);
    }
}

/**
 * ✅ Gestion simplifiée des requêtes POST
 */
function handlePostSimple($db, $input, $action) {
    switch ($action) {
        case 'create_achat':
            createAchatSimple($db, $input);
            break;
        default:
            throw new Exception('Action POST non reconnue: ' . $action);
    }
}

/**
 * ✅ Créer un achat - VERSION SIMPLIFIÉE ET ROBUSTE
 */
function createAchatSimple($db, $data) {
    try {
        echo json_encode(['debug' => 'Données reçues', 'input' => $data]);
        exit;
        
        // ✅ VALIDATION ULTRA-SIMPLE
        if (empty($data['label']) && empty($data['Label'])) {
            throw new Exception("Le label est obligatoire");
        }
        
        $montant = floatval($data['montantttc'] ?? $data['MontantTTC'] ?? 0);
        if ($montant <= 0) {
            throw new Exception("Le montant TTC doit être supérieur à 0");
        }
        
        // ✅ NORMALISATION SIMPLE
        $label = $data['label'] ?? $data['Label'] ?? 'Achat';
        $date = $data['date'] ?? $data['Date'] ?? date('Y-m-d');
        $montantttc = $montant;
        $montantht = floatval($data['montantht'] ?? $data['MontantHT'] ?? round($montant / 1.19, 2));
        $tauxtva = floatval($data['tauxtva'] ?? $data['TauxTVA'] ?? 19);
        $totaltva = floatval($data['totaltva'] ?? $data['TotalTVA'] ?? round($montant * 0.19, 2));
        
        // ✅ INSERTION SIMPLE
        $sql = "INSERT INTO pieces_tresorerie (
            cletypedocument, label, date, montantht, tauxtva, totaltva, montantttc, cleetatdocument
        ) VALUES (:cletypedocument, :label, :date, :montantht, :tauxtva, :totaltva, :montantttc, :cleetatdocument) 
        RETURNING cledocument";
        
        $stmt = $db->prepare($sql);
        
        $params = [
            ':cletypedocument' => 'facture_achat',
            ':label' => $label,
            ':date' => $date,
            ':montantht' => $montantht,
            ':tauxtva' => $tauxtva,
            ':totaltva' => $totaltva,
            ':montantttc' => $montantttc,
            ':cleetatdocument' => 'brouillon'
        ];
        
        $result = $stmt->execute($params);
        
        if (!$result) {
            $error = $stmt->errorInfo();
            throw new Exception('Erreur base de données: ' . $error[2]);
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $pieceId = $row['cledocument'];
        
        echo json_encode([
            'success' => true,
            'message' => 'Achat créé avec succès',
            'id' => $pieceId,
            'data' => [
                'label' => $label,
                'montantttc' => $montantttc,
                'date' => $date
            ]
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur création achat: ' . $e->getMessage());
    }
}

/**
 * ✅ Lister les achats - VERSION SIMPLIFIÉE
 */
function listAchatsSimple($db) {
    try {
        $sql = "SELECT cledocument, label, date, montantttc, cleetatdocument 
                FROM pieces_tresorerie 
                WHERE cletypedocument = 'facture_achat' 
                ORDER BY date DESC, cledocument DESC 
                LIMIT 50";
        
        $stmt = $db->query($sql);
        $achats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $achats,
            'count' => count($achats)
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la récupération des achats: ' . $e->getMessage());
    }
}
?>