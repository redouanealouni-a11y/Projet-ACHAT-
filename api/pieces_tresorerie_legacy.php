<?php
/**
 * Adaptateur de compatibilité pour l'API pieces_tresorerie
 * Permet au frontend legacy d'utiliser le nouveau backend moderne
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 * 
 * Ce fichier doit être utilisé en remplacement de pieces_tresorerie.php
 * pour обеспеcer la compatibilité avec l'architecture moderne.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Gestion des requêtes OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';

// ✅ ADAPTATEUR: Intégrer le nouveau backend moderne
require_once __DIR__ . '/../src/Domain/Entities/Transaction.php';
require_once __DIR__ . '/../src/Domain/Entities/Account.php';
require_once __DIR__ . '/../src/Domain/Entities/ThirdParty.php';
require_once __DIR__ . '/../src/Application/Services/TransactionApplicationService.php';
require_once __DIR__ . '/../src/Application/Services/AccountApplicationService.php';
require_once __DIR__ . '/../src/Application/Services/ThirdPartyApplicationService.php';
require_once __DIR__ . '/../src/Infrastructure/Container/ServiceContainer.php';

try {
    $db = getConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    // ✅ NOUVEAU BACKEND: Utiliser l'architecture moderne
    $container = new \Yamo\Infrastructure\Container\ServiceContainer();
    $transactionService = $container->get('transactionApplicationService');
    $accountService = $container->get('accountApplicationService');
    $thirdPartyService = $container->get('thirdPartyApplicationService');

    switch ($method) {
        case 'GET':
            handleGet($db, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'POST':
            handlePost($db, $input, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'PUT':
            handlePut($db, $input, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'DELETE':
            handleDelete($db, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        default:
            throw new Exception('Méthode non supportée');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Gestion des requêtes GET - Version moderne
 */
function handleGet($db, $action, $transactionService, $accountService, $thirdPartyService) {
    switch ($action) {
        case 'list_achats':
            getAchatsModern($transactionService, $accountService, $thirdPartyService);
            break;
        case 'get_achat':
            $id = $_GET['id'] ?? null;
            getAchatModern($id, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'list_tiers':
            getTiersModern($thirdPartyService);
            break;
        case 'list_comptes':
            getComptesModern($accountService);
            break;
        default:
            throw new Exception('Action GET non reconnue');
    }
}

/**
 * Gestion des requêtes POST - Version moderne
 */
function handlePost($db, $input, $action, $transactionService, $accountService, $thirdPartyService) {
    switch ($action) {
        case 'create_achat':
            createAchatModern($db, $input, $transactionService, $accountService, $thirdPartyService);
            break;
        default:
            throw new Exception('Action POST non reconnue');
    }
}

/**
 * Gestion des requêtes PUT - Version moderne
 */
function handlePut($db, $input, $action, $transactionService, $accountService, $thirdPartyService) {
    switch ($action) {
        case 'update_achat':
            updateAchatModern($input, $transactionService, $accountService, $thirdPartyService);
            break;
        default:
            throw new Exception('Action PUT non reconnue');
    }
}

/**
 * Gestion des requêtes DELETE - Version moderne
 */
function handleDelete($db, $action, $transactionService, $accountService, $thirdPartyService) {
    $id = $_GET['id'] ?? null;
    
    switch ($action) {
        case 'delete_achat':
            deleteAchatModern($id, $transactionService);
            break;
        default:
            throw new Exception('Action DELETE non reconnue');
    }
}

/**
 * 🎯 CRÉATION D'ACHAT - Version moderne avec compatibilité legacy
 */
function createAchatModern($db, $input, $transactionService, $accountService, $thirdPartyService) {
    try {
        // ✅ ADAPTATION: Normaliser les données d'entrée
        $normalizedData = normalizeInputData($input);
        
        // Validation des données requises
        $requiredFields = ['label', 'montantttc'];
        foreach ($requiredFields as $field) {
            if (!isset($normalizedData[$field]) || empty($normalizedData[$field])) {
                throw new Exception("Le champ '$field' est requis");
            }
        }
        
        $db->beginTransaction();
        
        // 🎯 CRÉATION MODERNE: Utiliser l'architecture moderne
        // 1. Créer l'entité Transaction (nouveau format)
        $transaction = createModernTransaction($normalizedData, $transactionService, $accountService, $thirdPartyService);
        
        // 2. Créer aussi la pièce de trésorerie (compatibilité)
        $pieceId = createLegacyPiece($db, $normalizedData, $transaction);
        
        // 3. Lier la transaction à la pièce
        $db->execute(
            "UPDATE pieces_tresorerie SET document1 = ? WHERE cledocument = ?",
            [$transaction['id'], $pieceId]
        );
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Achat créé avec succès',
            'id' => $pieceId,
            'transaction_id' => $transaction['id'],
            'legacy_format' => true
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Erreur lors de la création de l\'achat: ' . $e->getMessage());
    }
}

/**
 * 📊 LISTE DES ACHATS - Version moderne
 */
function getAchatsModern($transactionService, $accountService, $thirdPartyService) {
    try {
        // ✅ REQUÊTE MODERNE: Utiliser le service moderne
        $filters = ['type' => 'expense', 'limit' => 50];
        $transactions = $transactionService->getTransactions($filters);
        
        // ✅ ADAPTATION: Convertir vers le format legacy
        $achats = array_map(function($transaction) {
            return [
                'CleDocument' => $transaction['id'],
                'CleTiers' => $transaction['tiers_id'] ?? null,
                'CleCompte' => $transaction['account_id'] ?? null,
                'Label' => $transaction['description'],
                'Date' => $transaction['date'],
                'DateEcheance' => null,
                'DatePaiement' => $transaction['value_date'] ?? $transaction['date'],
                'MontantHT' => $transaction['amount'],
                'TauxTVA' => 0,
                'TotalTVA' => 0,
                'MontantTTC' => $transaction['amount'],
                'Remise' => 0,
                'Timbre' => 0,
                'Payement' => $transaction['payment_method'] ?? 'especes',
                'TiersLibelle' => $transaction['tiers_name'] ?? null,
                'CompteLibelle' => $transaction['account_name'] ?? null,
                'Note' => $transaction['notes'] ?? null,
                'NoteInterne' => null,
                'Reference' => $transaction['reference'] ?? null,
                'MotsCles' => null,
                'CreatedAt' => $transaction['created_at'],
                'LastModifiedDate' => $transaction['updated_at'] ?? $transaction['created_at']
            ];
        }, $transactions);
        
        echo json_encode(['success' => true, 'data' => $achats]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la récupération des achats: ' . $e->getMessage());
    }
}

/**
 * 🔍 DÉTAIL D'UN ACHAT - Version moderne
 */
function getAchatModern($id, $transactionService, $accountService, $thirdPartyService) {
    try {
        if (!$id) {
            throw new Exception('ID de l\'achat requis');
        }
        
        // ✅ REQUÊTE MODERNE: Utiliser le service moderne
        $transaction = $transactionService->getTransactionById($id);
        
        if (!$transaction) {
            throw new Exception('Achat non trouvé');
        }
        
        // ✅ ADAPTATION: Convertir vers le format legacy
        $achat = [
            'CleDocument' => $transaction['id'],
            'CleTiers' => $transaction['tiers_id'] ?? null,
            'CleCompte' => $transaction['account_id'] ?? null,
            'Label' => $transaction['description'],
            'Date' => $transaction['date'],
            'DateEcheance' => null,
            'DatePaiement' => $transaction['value_date'] ?? $transaction['date'],
            'MontantHT' => $transaction['amount'],
            'TauxTVA' => 0,
            'TotalTVA' => 0,
            'MontantTTC' => $transaction['amount'],
            'Remise' => 0,
            'Timbre' => 0,
            'Payement' => $transaction['payment_method'] ?? 'especes',
            'TiersLibelle' => $transaction['tiers_name'] ?? null,
            'CompteLibelle' => $transaction['account_name'] ?? null,
            'Note' => $transaction['notes'] ?? null,
            'NoteInterne' => null,
            'Reference' => $transaction['reference'] ?? null,
            'MotsCles' => null,
            'CreatedAt' => $transaction['created_at'],
            'LastModifiedDate' => $transaction['updated_at'] ?? $transaction['created_at']
        ];
        
        echo json_encode(['success' => true, 'data' => $achat]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la récupération de l\'achat: ' . $e->getMessage());
    }
}

/**
 * 🏗️ MISE À JOUR D'UN ACHAT - Version moderne
 */
function updateAchatModern($input, $transactionService, $accountService, $thirdPartyService) {
    try {
        if (!isset($input['CleDocument'])) {
            throw new Exception('ID de l\'achat requis');
        }
        
        // ✅ ADAPTATION: Normaliser les données
        $normalizedData = normalizeInputData($input);
        
        // ✅ MISE À JOUR MODERNE: Utiliser le service moderne
        $updatedTransaction = $transactionService->updateTransaction(
            $input['CleDocument'],
            $normalizedData
        );
        
        // ✅ MISE À JOUR COMPTATIBILITÉ: Mettre à jour la pièce de trésorerie
        updateLegacyPiece($input['CleDocument'], $normalizedData);
        
        echo json_encode(['success' => true, 'message' => 'Achat mis à jour avec succès']);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la mise à jour: ' . $e->getMessage());
    }
}

/**
 * 🗑️ SUPPRESSION D'UN ACHAT - Version moderne
 */
function deleteAchatModern($id, $transactionService) {
    try {
        if (!$id) {
            throw new Exception('ID de l\'achat requis');
        }
        
        // ✅ SUPPRESSION MODERNE: Utiliser le service moderne
        $transactionService->deleteTransaction($id);
        
        echo json_encode(['success' => true, 'message' => 'Achat supprimé avec succès']);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la suppression: ' . $e->getMessage());
    }
}

/**
 * 📋 LISTE DES TIERS - Version moderne
 */
function getTiersModern($thirdPartyService) {
    try {
        $tiers = $thirdPartyService->getThirdParties();
        
        // ✅ ADAPTATION: Convertir vers le format legacy
        $tiersList = array_map(function($tier) {
            return [
                'id' => $tier['id'],
                'nom' => $tier['name'],
                'code' => $tier['code'] ?? $tier['id'],
                'raison_sociale' => $tier['name'],
                'type' => $tier['type'] ?? 'client'
            ];
        }, $tiers);
        
        echo json_encode(['success' => true, 'data' => $tiersList]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la récupération des tiers: ' . $e->getMessage());
    }
}

/**
 * 🏦 LISTE DES COMPTES - Version moderne
 */
function getComptesModern($accountService) {
    try {
        $comptes = $accountService->getAccounts();
        
        // ✅ ADAPTATION: Convertir vers le format legacy
        $comptesList = array_map(function($compte) {
            return [
                'id' => $compte['id'],
                'nom' => $compte['name'],
                'name' => $compte['name'],
                'type' => $compte['type'] ?? 'banque',
                'balance' => $compte['balance'] ?? 0,
                'is_active' => true
            ];
        }, $comptes);
        
        echo json_encode(['success' => true, 'data' => $comptesList]);
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la récupération des comptes: ' . $e->getMessage());
    }
}

/**
 * 🔄 NORMALISATION DES DONNÉES D'ENTRÉE
 */
function normalizeInputData($input) {
    $normalized = [];
    
    // ✅ MAPPING DES CHAMPS: Ancien -> Nouveau
    $fieldMapping = [
        'label' => 'Label',
        'montantttc' => 'MontantTTC',
        'montantht' => 'MontantHT',
        'tauxtva' => 'TauxTVA',
        'totaltva' => 'TotalTVA',
        'remise' => 'Remise',
        'timbre' => 'Timbre',
        'payement' => 'Payement',
        'note' => 'Note',
        'noteinterne' => 'NoteInterne',
        'reference' => 'Reference',
        'motscles' => 'MotsCles',
        'cletiers' => 'CleTiers',
        'clecompte' => 'CleCompte',
        'cleetatdocument' => 'CleEtatDocument',
        'date' => 'Date',
        'dateecheance' => 'DateEcheance',
        'datepaiement' => 'DatePaiement',
        'cletypedocument' => 'CleTypeDocument'
    ];
    
    foreach ($fieldMapping as $legacyField => $modernField) {
        if (isset($input[$legacyField])) {
            $normalized[$modernField] = $input[$legacyField];
        } elseif (isset($input[$modernField])) {
            $normalized[$modernField] = $input[$modernField];
        }
    }
    
    // ✅ VALEURS PAR DÉFAUT
    $normalized['CleTypeDocument'] = $normalized['CleTypeDocument'] ?? 'facture_achat';
    $normalized['CleEtatDocument'] = $normalized['CleEtatDocument'] ?? 'brouillon';
    $normalized['Date'] = $normalized['Date'] ?? date('Y-m-d');
    $normalized['Payement'] = $normalized['Payement'] ?? 'especes';
    $normalized['TauxTVA'] = $normalized['TauxTVA'] ?? 0;
    
    return $normalized;
}

/**
 * 🏗️ CRÉATION D'ENTITÉ TRANSACTION MODERNE
 */
function createModernTransaction($data, $transactionService, $accountService, $thirdPartyService) {
    try {
        // ✅ CONVERSION: Adapter les données pour le service moderne
        $transactionData = [
            'type' => 'expense',
            'description' => $data['Label'],
            'amount' => floatval($data['MontantTTC']),
            'date' => $data['Date'] ?? date('Y-m-d'),
            'account_id' => $data['CleCompte'] ?? null,
            'tiers_id' => $data['CleTiers'] ?? null,
            'reference' => $data['Reference'] ?? null,
            'notes' => $data['Note'] ?? null,
            'payment_method' => $data['Payement'] ?? 'cash',
            'value_date' => $data['DatePaiement'] ?? $data['Date'] ?? date('Y-m-d'),
            'effective_date' => $data['DatePaiement'] ?? $data['Date'] ?? date('Y-m-d')
        ];
        
        // ✅ CRÉATION MODERNE
        $transaction = $transactionService->createTransaction($transactionData);
        
        return $transaction;
        
    } catch (Exception $e) {
        throw new Exception('Erreur création transaction moderne: ' . $e->getMessage());
    }
}

/**
 * 🏗️ CRÉATION DE PIÈCE COMPTABILITÉ (compatibilité)
 */
function createLegacyPiece($db, $data, $transaction) {
    try {
        $sql = "INSERT INTO pieces_tresorerie (
            cletypedocument, cletiers, clecompte, 
            label, date, dateecheance, datepaiement,
            montantht, tauxtva, totaltva, montantttc, 
            remise, timbre, payement,
            note, noteinterne, reference, motscles
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        ) RETURNING cledocument";
        
        $stmt = $db->prepare($sql);
        
        $params = [
            $data['CleTypeDocument'] ?? 'facture_achat',
            $data['CleTiers'] ?? null,
            $data['CleCompte'] ?? null,
            $data['Label'],
            $data['Date'] ?? date('Y-m-d'),
            $data['DateEcheance'] ?? null,
            $data['DatePaiement'] ?? null,
            floatval($data['MontantHT'] ?? $data['MontantTTC'] ?? 0),
            floatval($data['TauxTVA'] ?? 0),
            floatval($data['TotalTVA'] ?? 0),
            floatval($data['MontantTTC'] ?? 0),
            floatval($data['Remise'] ?? 0),
            floatval($data['Timbre'] ?? 0),
            $data['Payement'] ?? 'especes',
            $data['Note'] ?? null,
            $data['NoteInterne'] ?? null,
            $data['Reference'] ?? null,
            $data['MotsCles'] ?? null
        ];
        
        $result = $stmt->execute($params);
        
        if (!$result) {
            throw new Exception('Erreur lors de l\'insertion de la pièce');
        }
        
        $pieceData = $stmt->fetch(PDO::FETCH_ASSOC);
        return $pieceData['cledocument'];
        
    } catch (Exception $e) {
        throw new Exception('Erreur création pièce legacy: ' . $e->getMessage());
    }
}

/**
 * 🔄 MISE À JOUR DE PIÈCE COMPTABILITÉ (compatibilité)
 */
function updateLegacyPiece($id, $data) {
    try {
        $db = getConnection();
        
        $sql = "UPDATE pieces_tresorerie SET 
                label = ?, date = ?, dateecheance = ?, montantht = ?, 
                tauxtva = ?, totaltva = ?, montantttc = ?, remise = ?, timbre = ?,
                payement = ?, note = ?, reference = ?, motscles = ?,
                lastmodifieddate = CURRENT_TIMESTAMP
                WHERE cledocument = ?";
        
        $stmt = $db->prepare($sql);
        
        $result = $stmt->execute([
            $data['Label'] ?? null,
            $data['Date'] ?? null,
            $data['DateEcheance'] ?? null,
            floatval($data['MontantHT'] ?? 0),
            floatval($data['TauxTVA'] ?? 0),
            floatval($data['TotalTVA'] ?? 0),
            floatval($data['MontantTTC'] ?? 0),
            floatval($data['Remise'] ?? 0),
            floatval($data['Timbre'] ?? 0),
            $data['Payement'] ?? 'especes',
            $data['Note'] ?? null,
            $data['Reference'] ?? null,
            $data['MotsCles'] ?? null,
            $id
        ]);
        
        if (!$result) {
            throw new Exception('Erreur lors de la mise à jour de la pièce');
        }
        
    } catch (Exception $e) {
        throw new Exception('Erreur mise à jour pièce legacy: ' . $e->getMessage());
    }
}

?>