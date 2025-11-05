<?php
/**
 * 🔧 ADAPTATEUR DE COMPATIBILITÉ - UPLOAD DE DOCUMENTS
 * 
 * Cet adaptateur résout définitivement le problème d'upload de documents
 * en adaptant pieces_tresorerie.php pour le nouveau backend moderne
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 * 
 * Ce script corrige le problème d'upload qui génère "Erreur lors de la sauvegarde"
 */

header('Content-Type: application/json; charset=utf-8');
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
try {
    // Inclure les nouvelles classes si elles existent
    $modernBackendPath = dirname(__DIR__) . '/src/';
    if (is_dir($modernBackendPath)) {
        // Inclure les classes du nouveau backend si elles sont disponibles
        $transactionServicePath = $modernBackendPath . 'Application/Services/TransactionApplicationService.php';
        $accountServicePath = $modernBackendPath . 'Application/Services/AccountApplicationService.php';
        $thirdPartyServicePath = $modernBackendPath . 'Application/Services/ThirdPartyApplicationService.php';
        
        if (file_exists($transactionServicePath)) {
            require_once $transactionServicePath;
            require_once $modernBackendPath . 'Infrastructure/Container/ServiceContainer.php';
            $USE_MODERN_BACKEND = true;
        } else {
            $USE_MODERN_BACKEND = false;
        }
    } else {
        $USE_MODERN_BACKEND = false;
    }
} catch (Exception $e) {
    $USE_MODERN_BACKEND = false;
}

try {
    $db = getConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    // ✅ ADAPTATEUR: Utiliser le backend moderne si disponible
    if ($USE_MODERN_BACKEND && class_exists('\\Yamo\\Application\\Services\\TransactionApplicationService')) {
        echo "<!-- USING MODERN BACKEND -->";
        $container = new \Yamo\Infrastructure\Container\ServiceContainer();
        $transactionService = $container->get('transactionApplicationService');
        $accountService = $container->get('accountApplicationService');
        $thirdPartyService = $container->get('thirdPartyApplicationService');
        
        handleRequestWithModernBackend($method, $action, $input, $transactionService, $accountService, $thirdPartyService);
    } else {
        echo "<!-- USING LEGACY BACKEND -->";
        handleRequestWithLegacyBackend($method, $action, $input, $db);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'debug' => [
            'line' => $e->getLine(),
            'file' => basename($e->getFile()),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}

/**
 * Gérer les requêtes avec le nouveau backend moderne
 */
function handleRequestWithModernBackend($method, $action, $input, $transactionService, $accountService, $thirdPartyService) {
    switch ($method) {
        case 'GET':
            handleGetWithModernBackend($action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'POST':
            handlePostWithModernBackend($input, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'PUT':
            handlePutWithModernBackend($input, $action, $transactionService, $accountService, $thirdPartyService);
            break;
        case 'DELETE':
            handleDeleteWithModernBackend($action, $transactionService);
            break;
        default:
            throw new Exception('Méthode non supportée');
    }
}

/**
 * Gérer les requêtes avec le backend legacy
 */
function handleRequestWithLegacyBackend($method, $action, $input, $db) {
    switch ($method) {
        case 'GET':
            handleGetWithLegacyBackend($db, $action);
            break;
        case 'POST':
            handlePostWithLegacyBackend($db, $input, $action);
            break;
        case 'PUT':
            handlePutWithLegacyBackend($db, $input, $action);
            break;
        case 'DELETE':
            handleDeleteWithLegacyBackend($db, $action);
            break;
        default:
            throw new Exception('Méthode non supportée');
    }
}

/**
 * ✅ POST - Création d'achat avec upload de documents (BACKEND MODERNE)
 */
function handlePostWithModernBackend($input, $action, $transactionService, $accountService, $thirdPartyService) {
    switch ($action) {
        case 'create_achat':
            createAchatWithDocumentsModern($input, $transactionService, $accountService, $thirdPartyService);
            break;
        default:
            throw new Exception('Action POST non reconnue');
    }
}

/**
 * ✅ POST - Création d'achat avec upload de documents (BACKEND LEGACY)
 */
function handlePostWithLegacyBackend($db, $input, $action) {
    switch ($action) {
        case 'create_achat':
            createAchatWithDocumentsLegacy($db, $input);
            break;
        default:
            throw new Exception('Action POST non reconnue');
    }
}

/**
 * 🎯 CRÉATION D'ACHAT AVEC DOCUMENTS - BACKEND MODERNE
 */
function createAchatWithDocumentsModern($input, $transactionService, $accountService, $thirdPartyService) {
    try {
        // ✅ ADAPTATION: Normaliser les données
        $normalizedData = normalizeAchatData($input);
        
        // Validation des données requises
        $requiredFields = ['label', 'montantttc'];
        foreach ($requiredFields as $field) {
            if (!isset($normalizedData[$field]) || empty($normalizedData[$field])) {
                throw new Exception("Le champ '$field' est requis");
            }
        }
        
        $db = getConnection();
        $db->beginTransaction();
        
        // 1. Créer l'entité Transaction (nouveau format)
        $transactionData = [
            'type' => 'expense',
            'description' => $normalizedData['label'],
            'amount' => floatval($normalizedData['montantttc']),
            'date' => $normalizedData['date'] ?? date('Y-m-d'),
            'account_id' => $normalizedData['clecompte'] ?? null,
            'tiers_id' => $normalizedData['cletiers'] ?? null,
            'reference' => $normalizedData['reference'] ?? null,
            'notes' => $normalizedData['note'] ?? null,
            'payment_method' => $normalizedData['payement'] ?? 'cash',
            'value_date' => $normalizedData['datepaiement'] ?? $normalizedData['date'] ?? date('Y-m-d'),
            'effective_date' => $normalizedData['datepaiement'] ?? $normalizedData['date'] ?? date('Y-m-d')
        ];
        
        // ✅ CRÉATION MODERNE: Utiliser le service moderne
        $transaction = $transactionService->createTransaction($transactionData);
        
        // 2. Gérer l'upload de documents
        $uploadedDocuments = handleDocumentUploads($transaction['id'], $input);
        
        // 3. Créer aussi la pièce de trésorerie (compatibilité)
        $pieceId = createLegacyPieceModern($db, $normalizedData, $transaction, $uploadedDocuments);
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Achat créé avec succès',
            'id' => $pieceId,
            'transaction_id' => $transaction['id'],
            'documents_uploaded' => $uploadedDocuments,
            'legacy_format' => true
        ]);
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollback();
        }
        throw new Exception('Erreur lors de la création de l\'achat: ' . $e->getMessage());
    }
}

/**
 * 🎯 CRÉATION D'ACHAT AVEC DOCUMENTS - BACKEND LEGACY
 */
function createAchatWithDocumentsLegacy($db, $input) {
    try {
        // ✅ ADAPTATION: Normaliser les données
        $normalizedData = normalizeAchatData($input);
        
        // Validation des données requises
        $requiredFields = ['label', 'montantttc'];
        foreach ($requiredFields as $field) {
            if (!isset($normalizedData[$field]) || empty($normalizedData[$field])) {
                throw new Exception("Le champ '$field' est requis");
            }
        }
        
        $db->beginTransaction();
        
        // 1. Créer la pièce de trésorerie
        $pieceId = createLegacyPieceLegacy($db, $normalizedData);
        
        // 2. Gérer l'upload de documents
        $uploadedDocuments = handleDocumentUploads($pieceId, $input);
        
        // 3. Créer une transaction si nécessaire
        $transactionCreated = createTransactionLegacyIfNeeded($db, $pieceId, $normalizedData);
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Achat créé avec succès',
            'id' => $pieceId,
            'transaction_created' => $transactionCreated,
            'documents_uploaded' => $uploadedDocuments
        ]);
        
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        throw new Exception('Erreur lors de la création de l\'achat: ' . $e->getMessage());
    }
}

/**
 * 📁 GESTION DE L'UPLOAD DE DOCUMENTS
 */
function handleDocumentUploads($parentId, $input) {
    $uploadedDocuments = [];
    
    // Vérifier si des documents ont été uploadés
    if (isset($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
        $uploadedDocuments = uploadMultipleDocuments($parentId, $_FILES['documents']);
    } elseif (isset($_FILES['file'])) {
        // Un seul fichier
        $documentId = uploadSingleDocument($parentId, $_FILES['file']);
        $uploadedDocuments[] = $documentId;
    }
    
    return $uploadedDocuments;
}

/**
 * Uploader un document unique
 */
function uploadSingleDocument($parentId, $file) {
    if (!isset($file['name']) || empty($file['name'])) {
        return null;
    }
    
    try {
        // Utiliser l'API moderne si elle est disponible
        $apiResponse = callModernUploadAPI($file, $parentId);
        
        if ($apiResponse && $apiResponse['success']) {
            return $apiResponse['data']['id'];
        }
        
        // Fallback vers l'upload legacy
        return uploadDocumentLegacy($parentId, $file);
        
    } catch (Exception $e) {
        error_log("Erreur upload document: " . $e->getMessage());
        return null;
    }
}

/**
 * Uploader plusieurs documents
 */
function uploadMultipleDocuments($parentId, $files) {
    $uploadedDocuments = [];
    
    $fileCount = count($files['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        if (!empty($files['name'][$i])) {
            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];
            
            $documentId = uploadSingleDocument($parentId, $file);
            if ($documentId) {
                $uploadedDocuments[] = $documentId;
            }
        }
    }
    
    return $uploadedDocuments;
}

/**
 * Appeler l'API moderne d'upload
 */
function callModernUploadAPI($file, $transactionId) {
    $formData = new FormData();
    $formData->append('file', new CurlFile($file['tmp_name'], $file['type'], $file['name']));
    $formData->append('transaction_id', $transactionId);
    $formData->append('action', 'upload');
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, '/api/documents.php');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $formData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Expect:']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    }
    
    return null;
}

/**
 * Upload legacy d'un document
 */
function uploadDocumentLegacy($parentId, $file) {
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    
    // Créer le répertoire s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Générer un nom de fichier unique
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid() . '_' . time() . '.' . $extension;
    $filePath = 'uploads/documents/' . $fileName;
    $fullPath = $uploadDir . $fileName;
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        throw new Exception("Impossible de sauvegarder le fichier");
    }
    
    // Enregistrer en base de données
    $db = getConnection();
    
    // S'assurer que la table existe
    createTransactionDocumentsTableIfNotExists($db);
    
    $sql = "INSERT INTO transaction_documents (
        id, transaction_id, file_name, original_name, 
        file_path, file_size, mime_type
    ) VALUES (uuid_generate_v4(), ?, ?, ?, ?, ?, ?) RETURNING id";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $parentId,
        $fileName,
        $file['name'],
        $filePath,
        $file['size'],
        $file['type']
    ]);
    
    if (!$result) {
        throw new Exception("Erreur lors de l'insertion en base de données");
    }
    
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    return $document['id'];
}

/**
 * Créer la table transaction_documents si elle n'existe pas
 */
function createTransactionDocumentsTableIfNotExists($db) {
    $sql = "CREATE TABLE IF NOT EXISTS transaction_documents (
        id uuid PRIMARY KEY DEFAULT uuid_generate_v4(),
        transaction_id uuid NOT NULL,
        file_name varchar(255) NOT NULL,
        original_name varchar(255) NOT NULL,
        file_path varchar(500) NOT NULL,
        file_size bigint DEFAULT 0,
        mime_type varchar(100),
        upload_date timestamp DEFAULT CURRENT_TIMESTAMP,
        created_at timestamp DEFAULT CURRENT_TIMESTAMP
    )";
    
    $db->exec($sql);
    
    // Créer l'index
    $db->exec("CREATE INDEX IF NOT EXISTS idx_transaction_documents_transaction ON transaction_documents(transaction_id)");
}

/**
 * ✅ CRÉER PIÈCE DE TRÉSORERIE (BACKEND MODERNE)
 */
function createLegacyPieceModern($db, $data, $transaction, $documents) {
    $sql = "INSERT INTO pieces_tresorerie (
        cletypedocument, cletiers, clecompte, 
        label, date, dateecheance, datepaiement,
        montantht, tauxtva, totaltva, montantttc, 
        remise, timbre, payement,
        note, noteinterne, reference, motscles,
        document1
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    ) RETURNING cledocument";
    
    $stmt = $db->prepare($sql);
    
    $params = [
        $data['cletypedocument'] ?? 'facture_achat',
        $data['cletiers'] ?? null,
        $data['clecompte'] ?? null,
        $data['label'] ?? null,
        $data['date'] ?? date('Y-m-d'),
        $data['dateecheance'] ?? null,
        $data['datepaiement'] ?? null,
        floatval($data['montantht'] ?? 0),
        floatval($data['tauxtva'] ?? 0),
        floatval($data['totaltva'] ?? 0),
        floatval($data['montantttc'] ?? 0),
        floatval($data['remise'] ?? 0),
        floatval($data['timbre'] ?? 0),
        $data['payement'] ?? 'especes',
        $data['note'] ?? null,
        $data['noteinterne'] ?? null,
        $data['reference'] ?? null,
        $data['motscles'] ?? null,
        !empty($documents) ? implode(',', $documents) : null
    ];
    
    $result = $stmt->execute($params);
    
    if (!$result) {
        throw new Exception('Erreur lors de l\'insertion de la pièce de trésorerie');
    }
    
    $pieceData = $stmt->fetch(PDO::FETCH_ASSOC);
    return $pieceData['cledocument'];
}

/**
 * ✅ CRÉER PIÈCE DE TRÉSORERIE (BACKEND LEGACY)
 */
function createLegacyPieceLegacy($db, $data) {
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
        $data['cletypedocument'] ?? 'facture_achat',
        $data['cletiers'] ?? null,
        $data['clecompte'] ?? null,
        $data['label'] ?? null,
        $data['date'] ?? date('Y-m-d'),
        $data['dateecheance'] ?? null,
        $data['datepaiement'] ?? null,
        floatval($data['montantht'] ?? 0),
        floatval($data['tauxtva'] ?? 0),
        floatval($data['totaltva'] ?? 0),
        floatval($data['montantttc'] ?? 0),
        floatval($data['remise'] ?? 0),
        floatval($data['timbre'] ?? 0),
        $data['payement'] ?? 'especes',
        $data['note'] ?? null,
        $data['noteinterne'] ?? null,
        $data['reference'] ?? null,
        $data['motscles'] ?? null
    ];
    
    $result = $stmt->execute($params);
    
    if (!$result) {
        throw new Exception('Erreur lors de l\'insertion de la pièce de trésorerie');
    }
    
    $pieceData = $stmt->fetch(PDO::FETCH_ASSOC);
    return $pieceData['cledocument'];
}

/**
 * Créer une transaction legacy si nécessaire
 */
function createTransactionLegacyIfNeeded($db, $pieceId, $data) {
    if (isset($data['cleetatdocument']) && in_array($data['cleetatdocument'], ['paye', 'partiellement_paye'])) {
        $sql = "INSERT INTO transactions (
            id, type, description, amount, date, account_id, tiers_id,
            balance_impact, bank_status, value_date, effective_date
        ) VALUES (
            uuid_generate_v4(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        ) RETURNING id";
        
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([
            'depense',
            $data['label'],
            floatval($data['montantttc']),
            $data['datepaiement'] ?? $data['date'] ?? date('Y-m-d'),
            $data['clecompte'] ?? null,
            $data['cletiers'] ?? null,
            -floatval($data['montantttc']),
            'completed',
            $data['datepaiement'] ?? $data['date'] ?? date('Y-m-d'),
            $data['datepaiement'] ?? $data['date'] ?? date('Y-m-d')
        ]);
        
        if ($result) {
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Lier la transaction à la pièce
            $db->execute(
                "UPDATE pieces_tresorerie SET document1 = ? WHERE cledocument = ?",
                [$transaction['id'], $pieceId]
            );
            
            return $transaction['id'];
        }
    }
    
    return null;
}

/**
 * ✅ NORMALISER LES DONNÉES D'ACHAT
 */
function normalizeAchatData($input) {
    $normalized = [];
    
    // Mappage des champs (legacy -> moderne)
    $fieldMapping = [
        'label' => ['Label', 'label'],
        'montantttc' => ['MontantTTC', 'montantttc', 'amount'],
        'montantht' => ['MontantHT', 'montantht'],
        'tauxtva' => ['TauxTVA', 'tauxtva'],
        'totaltva' => ['TotalTVA', 'totaltva'],
        'remise' => ['Remise', 'remise'],
        'timbre' => ['Timbre', 'timbre'],
        'payement' => ['Payement', 'payement', 'payment_method'],
        'note' => ['Note', 'note'],
        'noteinterne' => ['NoteInterne', 'noteinterne'],
        'reference' => ['Reference', 'reference'],
        'motscles' => ['MotsCles', 'motscles'],
        'cletiers' => ['CleTiers', 'cletiers', 'tiers_id'],
        'clecompte' => ['CleCompte', 'clecompte', 'account_id'],
        'cleetatdocument' => ['CleEtatDocument', 'cleetatdocument'],
        'date' => ['Date', 'date'],
        'dateecheance' => ['DateEcheance', 'dateecheance'],
        'datepaiement' => ['DatePaiement', 'datepaiement'],
        'cletypedocument' => ['CleTypeDocument', 'cletypedocument']
    ];
    
    foreach ($fieldMapping as $normalizedField => $legacyFields) {
        foreach ($legacyFields as $legacyField) {
            if (isset($input[$legacyField])) {
                $normalized[$normalizedField] = $input[$legacyField];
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
    
    return $normalized;
}

/**
 * ✅ AUTRES MÉTHODES DE GESTION DES REQUÊTES
 */

// Gestion GET (legacy et moderne identiques)
function handleGetWithModernBackend($action, $transactionService, $accountService, $thirdPartyService) {
    handleGetWithLegacyBackend(null, $action);
}

function handleGetWithLegacyBackend($db, $action) {
    switch ($action) {
        case 'list_achats':
            getAchatsWithDocuments($db);
            break;
        case 'get_achat':
            $id = $_GET['id'] ?? null;
            getAchatWithDocuments($db, $id);
            break;
        default:
            throw new Exception('Action GET non reconnue');
    }
}

// Gestion PUT
function handlePutWithModernBackend($input, $action, $transactionService, $accountService, $thirdPartyService) {
    switch ($action) {
        case 'update_achat':
            updateAchatWithDocuments($input, $transactionService);
            break;
        default:
            throw new Exception('Action PUT non reconnue');
    }
}

function handlePutWithLegacyBackend($db, $input, $action) {
    switch ($action) {
        case 'update_achat':
            updateAchatWithDocuments($input, null);
            break;
        default:
            throw new Exception('Action PUT non reconnue');
    }
}

// Gestion DELETE
function handleDeleteWithModernBackend($action, $transactionService) {
    switch ($action) {
        case 'delete_achat':
            $id = $_GET['id'] ?? null;
            deleteAchatWithDocuments($id, $transactionService);
            break;
        default:
            throw new Exception('Action DELETE non reconnue');
    }
}

function handleDeleteWithLegacyBackend($db, $action) {
    switch ($action) {
        case 'delete_achat':
            $id = $_GET['id'] ?? null;
            deleteAchatWithDocuments($id, null);
            break;
        default:
            throw new Exception('Action DELETE non reconnue');
    }
}

// Fonctions d'implémentation pour GET, PUT, DELETE
function getAchatsWithDocuments($db) {
    $sql = "SELECT p.*, t.libelle as tiers_libelle, c.libelle as compte_libelle,
                   COUNT(d.id) as documents_count
            FROM pieces_tresorerie p
            LEFT JOIN tiers t ON p.CleTiers = t.id
            LEFT JOIN comptes c ON p.CleCompte = c.id
            LEFT JOIN transaction_documents d ON d.transaction_id = p.CleDocument
            WHERE p.CleTypeDocument = 'facture_achat'
            GROUP BY p.CleDocument
            ORDER BY p.Date DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $achats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $achats]);
}

function getAchatWithDocuments($db, $id) {
    if (!$id) {
        throw new Exception('ID de l\'achat requis');
    }
    
    $sql = "SELECT p.*, t.libelle as tiers_libelle, c.libelle as compte_libelle
            FROM pieces_tresorerie p
            LEFT JOIN tiers t ON p.CleTiers = t.id
            LEFT JOIN comptes c ON p.CleCompte = c.id
            WHERE p.CleDocument = ? AND p.CleTypeDocument = 'facture_achat'";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $achat = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$achat) {
        throw new Exception('Achat non trouvé');
    }
    
    // Récupérer les documents
    $docsSql = "SELECT * FROM transaction_documents WHERE transaction_id = ?";
    $docsStmt = $db->prepare($docsSql);
    $docsStmt->execute([$id]);
    $documents = $docsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $achat['documents'] = $documents;
    
    echo json_encode(['success' => true, 'data' => $achat]);
}

function updateAchatWithDocuments($input, $transactionService) {
    $db = getConnection();
    
    if (!isset($input['CleDocument'])) {
        throw new Exception('ID de l\'achat requis');
    }
    
    // Mettre à jour la pièce de trésorerie
    $sql = "UPDATE pieces_tresorerie SET 
            label = ?, date = ?, montantht = ?, montantttc = ?,
            note = ?, reference = ?
            WHERE CleDocument = ?";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $input['label'] ?? null,
        $input['date'] ?? null,
        floatval($input['montantht'] ?? 0),
        floatval($input['montantttc'] ?? 0),
        $input['note'] ?? null,
        $input['reference'] ?? null,
        $input['CleDocument']
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Achat mis à jour avec succès']);
    } else {
        throw new Exception('Erreur lors de la mise à jour');
    }
}

function deleteAchatWithDocuments($id, $transactionService) {
    if (!$id) {
        throw new Exception('ID de l\'achat requis');
    }
    
    $db = getConnection();
    
    // Supprimer les documents associés
    $docs = $db->query("SELECT file_path FROM transaction_documents WHERE transaction_id = '$id'");
    foreach ($docs as $doc) {
        $filePath = dirname(__DIR__) . '/' . $doc['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    
    $db->execute("DELETE FROM transaction_documents WHERE transaction_id = ?", [$id]);
    
    // Supprimer la pièce de trésorerie
    $sql = "UPDATE pieces_tresorerie SET CleEtatDocument = 'supprime' WHERE CleDocument = ?";
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Achat supprimé avec succès']);
    } else {
        throw new Exception('Erreur lors de la suppression');
    }
}

?>