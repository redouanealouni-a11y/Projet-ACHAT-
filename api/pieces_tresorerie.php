<?php
/**
 * API CORRIGÉE - Gestion des pièces de trésorerie
 * Compatible avec l'interface existante et upload de documents
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-05
 * 
 * ✅ CORRECTION: Suppression des doublons de fonctions
 * ✅ CORRECTION: Résout le problème "Erreur lors de la sauvegarde"
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Gestion des requêtes OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';
require_once '../includes/helpers.php';

try {
    $db = getConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    // ✅ CORRECTION: Assurer que la table pieces_tresorerie existe
    ensurePiecesTresorerieTable($db);

    switch ($method) {
        case 'GET':
            handleGet($db, $action);
            break;
        case 'POST':
            handlePost($db, $input, $action);
            break;
        case 'PUT':
            handlePut($db, $input, $action);
            break;
        case 'DELETE':
            handleDelete($db, $action);
            break;
        default:
            throw new Exception('Méthode non supportée');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Gestion des requêtes GET
 */
function handleGet($db, $action) {
    switch ($action) {
        case 'list_achats':
            getAchats($db);
            break;
        case 'get_enregistrements':
            getEnregistrements($db);
            break;
        case 'get_achat':
            $id = $_GET['id'] ?? null;
            getAchat($db, $id);
            break;
        case 'get_fournisseurs':
            getFournisseurs($db);
            break;
        case 'get_categories':
            getCategories($db);
            break;
        default:
            throw new Exception('Action GET non reconnue');
    }
}

/**
 * Gestion des requêtes POST
 */
function handlePost($db, $input, $action) {
    // ✅ CORRECTION: Log de debug des données reçues
    error_log("🔍 [HANDLE_POST] Action: $action");
    error_log("🔍 [HANDLE_POST] Données reçues: " . json_encode($input));
    error_log("🔍 [HANDLE_POST] idcategorie dans input: " . ($input['idcategorie'] ?? 'NON TROUVÉ'));
    
    switch ($action) {
        case 'create_achat':
            createAchat($db, $input);
            break;
        default:
            throw new Exception('Action POST non reconnue');
    }
}

/**
 * Gestion des requêtes PUT
 */
function handlePut($db, $input, $action) {
    switch ($action) {
        case 'update_achat':
            updateAchat($db, $input);
            break;
        default:
            throw new Exception('Action PUT non reconnue');
    }
}

/**
 * Gestion des requêtes DELETE
 */
function handleDelete($db, $action) {
    $id = $_GET['id'] ?? null;
    
    switch ($action) {
        case 'delete_achat':
            deleteAchat($db, $id);
            break;
        default:
            throw new Exception('Action DELETE non reconnue');
    }
}

/**
 * Créer un nouvel achat - VERSION CORRIGÉE
 */
function createAchat($db, $data) {
    try {
        // ✅ CORRECTION: Normaliser d'abord les données d'entrée
        $data = normalizeAchatData($data);
        
        // ✅ CORRECTION: Validation flexible des données requises (après normalisation)
        $requiredFields = ['label', 'montantttc'];
        $missingFields = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field]) || $data[$field] === null) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            throw new Exception("Champs requis manquants: " . implode(', ', $missingFields) . ". Données reçues: " . json_encode($data));
        }
        
        // Début de la transaction
        $db->beginTransaction();
        
        try {
            // 1. Créer la pièce de trésorerie
            $pieceId = createPiece($db, $data);
            
            // 2. ✅ CORRECTION: Gérer l'upload de documents
            $uploadedDocuments = handleDocumentUploads($pieceId);
            
            // 3. Si l'achat est payé, créer une transaction
            if (in_array($data['cleetatdocument'] ?? $data['CleEtatDocument'] ?? '', ['paye', 'partiellement_paye'])) {
                createTransactionFromAchat($db, $pieceId, $data);
            }
            
            // Validation de la transaction
            $db->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Achat créé avec succès',
                'id' => $pieceId,
                'documents_uploaded' => count($uploadedDocuments)
            ]);
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            throw new Exception('Erreur lors de la création de l\'achat: ' . $e->getMessage());
        }
        
    } catch (Exception $e) {
        throw new Exception('Erreur lors de la création de l\'achat: ' . $e->getMessage());
    }
}

/**
 * Créer la pièce de trésorerie
 */
function createPiece($db, $data) {
    // ✅ CORRECTION: Validation renforcée de toutes les données
    $validationErrors = [];
    
    // Validation label
    if (empty($data['label'])) {
        $validationErrors[] = "Le champ 'label' est obligatoire";
    }
    
    // Validation montant
    $montantttc = floatval($data['montantttc'] ?? 0);
    if ($montantttc <= 0) {
        $validationErrors[] = "Le champ 'montantttc' doit être supérieur à 0";
    }
    
    // ✅ CORRECTION: Validation stricte de idcategorie
    $idcategorie = $data['idcategorie'] ?? null;
    
    if (!empty($idcategorie)) {
        // Vérifier si c'est une valeur hardcodée (problème fréquent)
        $valeursHardcodees = ['FOURNITURE', 'EQUIPEMENT', 'MAINTENANCE', 'SERVICES', 'TRAVAUX', 'CONSOMMABLE', 'AUTRES'];
        
        if (in_array($idcategorie, $valeursHardcodees)) {
            $validationErrors[] = "❌ ERREUR: Valeur de catégorie invalide ('$idcategorie') - Cette valeur n'existe pas dans la base de données";
            error_log("❌ [CORRECTION PHP] Valeur hardcodée détectée: $idcategorie");
            $idcategorie = null; // Forcer à NULL pour éviter l'erreur SQL
        }
        
        // Vérifier si l'ID existe réellement dans la base (ID numérique ou UUID)
        if ($idcategorie && !empty($idcategorie)) {
            try {
                $stmt = $db->prepare("SELECT id FROM categories_pieces_achat WHERE id = ? AND actif = true");
                $stmt->execute([$idcategorie]);
                $exists = $stmt->fetchColumn();
                
                if (!$exists) {
                    $validationErrors[] = "❌ ERREUR: Catégorie '$idcategorie' n'existe pas dans la base ou n'est pas active";
                    error_log("❌ [CORRECTION PHP] Catégorie non existante: $idcategorie");
                    $idcategorie = null; // Forcer à NULL
                } else {
                    error_log("✅ [CORRECTION PHP] Catégorie validée: $idcategorie");
                }
            } catch (Exception $e) {
                error_log("⚠️ [CORRECTION PHP] Erreur lors de la validation de catégorie: " . $e->getMessage());
                $idcategorie = null; // En cas d'erreur, forcer à NULL
            }
        }
    }
    
    // Lancer exception s'il y a des erreurs critiques
    if (!empty($validationErrors)) {
        $errorMessage = implode('; ', $validationErrors);
        error_log("❌ [CORRECTION PHP] Erreurs de validation: " . $errorMessage);
        throw new Exception($errorMessage);
    }
    
    // ✅ CORRECTION: Logs détaillés pour debug
    error_log("🔍 [CORRECTION PHP] === DÉBUT CREATE PIECE ===");
    error_log("🔍 [CORRECTION PHP] Données reçues: " . json_encode($data));
    error_log("🔍 [CORRECTION PHP] idcategorie final: " . ($idcategorie ?: 'NULL'));
    error_log("🔍 [CORRECTION PHP] Montant TTC: " . $montantttc);
    
    // ✅ CORRECTION: SQL avec validation de idcategorie
    $sql = "INSERT INTO pieces_tresorerie (
        cletypedocument, cletiers, clecompte, idcategorie, label, date, dateecheance, datepaiement,
        montantht, tauxtva, totaltva, montantttc, remise, timbre,
        payement, note, noteinterne, reference, motscles, cleetatdocument
    ) VALUES (:cletypedocument, :cletiers, :clecompte, :idcategorie, :label, :date, :dateecheance, :datepaiement,
              :montantht, :tauxtva, :totaltva, :montantttc, :remise, :timbre,
              :payement, :note, :noteinterne, :reference, :motscles, :cleetatdocument) 
              RETURNING cledocument";
    
    error_log("🔍 [CORRECTION PHP] Requête SQL: " . $sql);
    
    $stmt = $db->prepare($sql);
    
    // ✅ CORRECTION: Paramètres avec idcategorie validée
    $params = [
        ':cletypedocument' => $data['cletypedocument'] ?? 'facture_achat',
        ':cletiers' => $data['cletiers'] ?? null,
        ':clecompte' => $data['clecompte'] ?? null,
        ':idcategorie' => $idcategorie, // ✅ Utiliser la version validée
        ':label' => $data['label'],
        ':date' => $data['date'] ?? date('Y-m-d'),
        ':dateecheance' => $data['dateecheance'] ?? null,
        ':datepaiement' => $data['datepaiement'] ?? null,
        ':montantht' => floatval($data['montantht'] ?? 0),
        ':tauxtva' => floatval($data['tauxtva'] ?? 19),
        ':totaltva' => floatval($data['totaltva'] ?? 0),
        ':montantttc' => $montantttc,
        ':remise' => floatval($data['remise'] ?? 0),
        ':timbre' => floatval($data['timbre'] ?? 0),
        ':payement' => $data['payement'] ?? 'especes',
        ':note' => $data['note'] ?? null,
        ':noteinterne' => $data['noteinterne'] ?? null,
        ':reference' => $data['reference'] ?? null,
        ':motscles' => $data['motscles'] ?? null,
        ':cleetatdocument' => $data['cleetatdocument'] ?? 'brouillon'
    ];
    
    error_log("🔍 [CORRECTION PHP] Paramètres: " . json_encode($params));
    
    try {
        $result = $stmt->execute($params);
        
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            error_log("❌ [CORRECTION PHP] Erreur SQL: " . json_encode($errorInfo));
            throw new Exception('Erreur lors de l\'insertion de la pièce: ' . $errorInfo[2]);
        }
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("✅ [CORRECTION PHP] Insertion réussie, ID: " . ($row['cledocument'] ?? 'INCONNU'));
        error_log("🔍 [CORRECTION PHP] === FIN CREATE PIECE ===");
        
        if (!$row || !isset($row['cledocument'])) {
            throw new Exception('Impossible de récupérer l\'ID de la pièce créée');
        }
        
        return $row['cledocument'];
        
    } catch (Exception $e) {
        error_log("❌ [CORRECTION PHP] Exception dans createPiece: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Créer une transaction à partir d'un achat
 */
function createTransactionFromAchat($db, $pieceId, $data) {
    // ✅ CORRECTION: Insérer directement dans la table transactions si elle existe
    try {
        // Vérifier si la table transactions existe
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transactions'")->fetchColumn();
        
        if ($tableExists) {
            $sql = "INSERT INTO transactions (
                id, type, description, amount, date, account_id, tiers_id,
                balance_impact, bank_status, value_date, effective_date
            ) VALUES (
                uuid_generate_v4(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            ) RETURNING id";
            
            $stmt = $db->prepare($sql);
            $result = $stmt->execute([
                'depense',
                $data['label'] ?? $data['Label'] ?? '',
                floatval($data['montantttc'] ?? $data['MontantTTC'] ?? 0),
                $data['datepaiement'] ?? $data['date'] ?? $data['Date'] ?? date('Y-m-d'),
                $data['clecompte'] ?? $data['CleCompte'] ?? null,
                $data['cletiers'] ?? $data['CleTiers'] ?? null,
                -floatval($data['montantttc'] ?? $data['MontantTTC'] ?? 0),
                'completed',
                $data['datepaiement'] ?? $data['date'] ?? $data['Date'] ?? date('Y-m-d'),
                $data['datepaiement'] ?? $data['date'] ?? $data['Date'] ?? date('Y-m-d')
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
    } catch (Exception $e) {
        // Ignorer les erreurs de transaction - pas critique
        error_log("Erreur création transaction: " . $e->getMessage());
    }
    
    return null;
}

/**
 * Récupérer la liste des achats
 */
function getAchats($db) {
    $sql = "SELECT p.*, t.raison_sociale as tiers_libelle, c.name as compte_libelle
            FROM pieces_tresorerie p
            LEFT JOIN tiers t ON p.CleTiers = t.id
            LEFT JOIN comptes c ON p.CleCompte = c.id
            WHERE p.CleTypeDocument = 'facture_achat'
            ORDER BY p.Date DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $achats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $achats]);
}

/**
 * Récupérer la liste des enregistrements pour affichage tableau
 */
function getEnregistrements($db) {
    $sql = "SELECT 
                p.cledocument as id,
                p.date,
                p.label as description,
                t.raison_sociale as fournisseur,
                NULL AS categorie,
                c.name as compte,
                p.montantttc,
                p.payement as mode_paiement,
                p.cleetatdocument as statut,
                p.reference,
                p.note,
                p.createdat
            FROM pieces_tresorerie p
            LEFT JOIN tiers t ON p.CleTiers = t.id
            LEFT JOIN comptes c ON p.CleCompte = c.id
            WHERE p.CleTypeDocument = 'facture_achat' 
                AND p.cleetatdocument != 'supprime'
            ORDER BY p.date DESC, p.createdat DESC
            LIMIT 100";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $enregistrements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $enregistrements]);
}

/**
 * Récupérer un achat par ID (VERSION ROBUSTE)
 */
function getAchat($db, $id) {
    if (!$id) {
        throw new Exception('ID de l\'achat requis');
    }
    
    try {
        // Version 1: Requête standard (si les types correspondent)
        $sql = "SELECT p.*, t.raison_sociale as tiers_libelle, c.name as compte_libelle,
                       cat.id as idcategorie, cat.nom as categorie_libelle
                FROM pieces_tresorerie p
                LEFT JOIN tiers t ON p.CleTiers = t.id
                LEFT JOIN comptes c ON p.CleCompte = c.id
                LEFT JOIN categories_pieces_achat cat ON p.idcategorie = cat.id
                WHERE p.CleDocument = ? AND p.CleTypeDocument = 'facture_achat'";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$id]);
        $achat = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$achat) {
            throw new Exception('Achat non trouvé');
        }
        
        echo json_encode(['success' => true, 'data' => $achat]);
        return;
        
    } catch (Exception $e) {
        // Version 2: Avec CAST explicite si erreur de type
        if (strpos($e->getMessage(), 'operator does not exist') !== false) {
            error_log("🔄 [getAchat] Tentative avec CAST explicite en raison de l'erreur de type");
            
            try {
                $sql = "SELECT p.*, t.raison_sociale as tiers_libelle, c.name as compte_libelle,
                               cat.id as idcategorie, cat.nom as categorie_libelle
                        FROM pieces_tresorerie p
                        LEFT JOIN tiers t ON p.CleTiers = t.id
                        LEFT JOIN comptes c ON p.CleCompte = c.id
                        LEFT JOIN categories_pieces_achat cat ON p.idcategorie::text = cat.id::text
                        WHERE p.CleDocument = ? AND p.CleTypeDocument = 'facture_achat'";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([$id]);
                $achat = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$achat) {
                    throw new Exception('Achat non trouvé');
                }
                
                // Ajouter un avertissement dans la réponse
                $achat['_warning'] = 'Type cast appliqué - vérifier la cohérence des types de données';
                
                echo json_encode(['success' => true, 'data' => $achat]);
                return;
                
            } catch (Exception $e2) {
                error_log("❌ [getAchat] Échec même avec CAST: " . $e2->getMessage());
                throw new Exception('Erreur lors de la récupération des données: ' . $e2->getMessage());
            }
        } else {
            // Autre type d'erreur
            throw $e;
        }
    }
}

/**
 * Mettre à jour un achat
 */
function updateAchat($db, $data) {
    // ✅ CORRECTION: Debug complet au début
    error_log("🔍 [UPDATE_ACHAT] Données reçues: " . json_encode($data));
    
    // ✅ CORRECTION: Normaliser d'abord les données d'entrée (comme createAchat)
    $data = normalizeAchatData($data);
    
    error_log("🔍 [UPDATE_ACHAT] Données normalisées: " . json_encode($data));
    
    // ✅ CORRECTION: Vérification ID élargie
    $id = $data['cledocument'] ?? $data['CleDocument'] ?? $data['id'] ?? null;
    
    error_log("🔑 [UPDATE_ACHAT] ID extrait: " . ($id ?? 'NULL'));
    
    // Vérifier que l'ID est présent (après normalisation)
    if (!$id) {
        $errorMsg = "ID de l'achat requis. Données disponibles: " . json_encode($data);
        error_log("❌ [UPDATE_ACHAT] " . $errorMsg);
        throw new Exception($errorMsg);
    }
    
    try {
        error_log("🔄 [UPDATE_ACHAT] Données normalisées: " . json_encode($data));
        error_log("🔄 [UPDATE_ACHAT] ID pour mise à jour: $id");
        
        $sql = "UPDATE pieces_tresorerie SET 
                label = ?, date = ?, dateecheance = ?, montantht = ?, 
                tauxtva = ?, totaltva = ?, montantttc = ?, remise = ?, timbre = ?,
                payement = ?, note = ?, reference = ?, noteinterne = ?,
                clecompte = ?, cletiers = ?, idcategorie = ?, lastmodifieddate = CURRENT_TIMESTAMP
                WHERE cledocument = ? AND cletypedocument = 'facture_achat'";
        
        $stmt = $db->prepare($sql);
        
        $result = $stmt->execute([
            $data['label'],
            $data['date'],
            $data['dateecheance'],
            $data['montantht'],
            $data['tauxtva'],
            $data['totaltva'],
            $data['montantttc'],
            $data['remise'],
            $data['timbre'],
            $data['payement'],
            $data['note'],
            $data['reference'],
            $data['noteinterne'],
            $data['clecompte'],
            $data['cletiers'],
            $data['idcategorie'], // Catégorie de l'achat
            $id
        ]);
        
        if ($result && $stmt->rowCount() > 0) {
            error_log("✅ [UPDATE_ACHAT] Mise à jour réussie pour ID: $id");
            echo json_encode(['success' => true, 'message' => 'Achat mis à jour avec succès']);
        } else {
            error_log("⚠️ [UPDATE_ACHAT] Aucune ligne mise à jour pour ID: $id");
            throw new Exception('Aucun achat trouvé avec cet ID ou aucune modification effectuée');
        }
        
    } catch (Exception $e) {
        error_log("❌ [UPDATE_ACHAT] Erreur: " . $e->getMessage());
        throw new Exception('Erreur lors de la mise à jour: ' . $e->getMessage());
    }
}

/**
 * Supprimer un achat (soft delete)
 */
function deleteAchat($db, $id) {
    if (!$id) {
        throw new Exception('ID de l\'achat requis');
    }
    
    try {
        $sql = "UPDATE pieces_tresorerie SET CleEtatDocument = 'supprime'
                WHERE CleDocument = ? AND CleTypeDocument = 'facture_achat'";
        
        $stmt = $db->prepare($sql);
        $result = $stmt->execute([$id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Achat supprimé avec succès']);
        } else {
            throw new Exception('Erreur lors de la suppression');
        }
        
    } catch (Exception $e) {
        throw new Exception('Erreur: ' . $e->getMessage());
    }
}

/**
 * ✅ CORRECTION: Gérer l'upload de documents
 */
function handleDocumentUploads($parentId) {
    $uploadedDocuments = [];
    
    // Vérifier si des documents ont été uploadés
    if (isset($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
        // Plusieurs fichiers
        $uploadedDocuments = uploadMultipleDocuments($parentId, $_FILES['documents']);
    } elseif (isset($_FILES['file'])) {
        // Un seul fichier
        $documentId = uploadSingleDocument($parentId, $_FILES['file']);
        if ($documentId) {
            $uploadedDocuments[] = $documentId;
        }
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
        $uploadDir = dirname(__DIR__) . '/uploads/documents/';
        
        // Créer le répertoire s'il n'existe pas
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Générer un nom de fichier unique et sécurisé
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception("Type de fichier non autorisé: $extension");
        }
        
        $fileName = uniqid() . '_' . time() . '.' . $extension;
        $filePath = 'uploads/documents/' . $fileName;
        $fullPath = $uploadDir . $fileName;
        
        // Limite de taille: 10MB
        if ($file['size'] > 10 * 1024 * 1024) {
            throw new Exception("Le fichier est trop volumineux. Taille maximale: 10MB");
        }
        
        // Déplacer le fichier
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new Exception("Impossible de sauvegarder le fichier");
        }
        
        // Enregistrer en base de données
        $db = getConnection();
        
        // Créer la table si elle n'existe pas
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
            $file['type'] ?? 'application/octet-stream'
        ]);
        
        if (!$result) {
            throw new Exception("Erreur lors de l'insertion en base de données");
        }
        
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        return $document['id'];
        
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
                'type' => $files['type'][$i] ?? 'application/octet-stream',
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
 * ✅ CORRECTION: Normaliser les données d'achat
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
        // ✅ CORRECTION: Ajout du mapping pour idcategorie
        'idcategorie' => ['idcategorie', 'categorie_id', 'categorie_text'],
        // ✅ CORRECTION: Ajout du mapping pour cledocument (CRITIQUE)
        'cledocument' => ['cledocument', 'ClDocument', 'CleDocument', 'id'],
        'id' => ['id', 'cledocument', 'ClDocument', 'CleDocument']
    ];
    
    foreach ($fieldMapping as $normalizedField => $legacyFields) {
        foreach ($legacyFields as $legacyField) {
            if (isset($input[$legacyField]) && !empty($input[$legacyField])) {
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
    
    // ✅ CORRECTION: Log de debug pour idcategorie
    error_log("🔍 [NORMALIZE] idcategorie reçu: " . ($input['idcategorie'] ?? 'NON TROUVÉ'));
    error_log("🔍 [NORMALIZE] idcategorie normalisé: " . ($normalized['idcategorie'] ?? 'NULL'));
    
    return $normalized;
}

/**
 * ✅ CORRECTION: Assurer que la table pieces_tresorerie existe
 */
function ensurePiecesTresorerieTable($db) {
    $sql = "CREATE TABLE IF NOT EXISTS pieces_tresorerie (
        cledocument uuid NOT NULL DEFAULT uuid_generate_v4(),
        cletiers uuid,
        clecompte uuid,
        cletypedocument character varying(50) DEFAULT 'facture_achat',
        cleetatdocument character varying(50) DEFAULT 'brouillon',
        label text,
        date date DEFAULT CURRENT_DATE,
        dateecheance date,
        datepaiement date,
        montantht numeric(15,2) DEFAULT 0,
        tauxtva numeric(5,2) DEFAULT 0,
        totaltva numeric(15,2) DEFAULT 0,
        montantttc numeric(15,2) NOT NULL DEFAULT 0,
        remise numeric(15,2) DEFAULT 0,
        timbre numeric(15,2) DEFAULT 0,
        payement character varying(50) DEFAULT 'especes',
        note text,
        noteinterne text,
        reference character varying(255),
        motscles text,
        document1 varchar(255),
        document2 varchar(255),
        document3 varchar(255),
        document4 varchar(255),
        document5 varchar(255),
        idcategorie uuid,
        createdat timestamp DEFAULT CURRENT_TIMESTAMP,
        lastmodifieddate timestamp DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT pieces_tresorerie_pkey PRIMARY KEY (cledocument),
        CONSTRAINT pieces_tresorerie_clecompte_fkey FOREIGN KEY (clecompte)
            REFERENCES comptes (id) MATCH SIMPLE
            ON UPDATE NO ACTION
            ON DELETE NO ACTION,
        CONSTRAINT pieces_tresorerie_cletiers_fkey FOREIGN KEY (cletiers)
            REFERENCES tiers (id) MATCH SIMPLE
            ON UPDATE NO ACTION
            ON DELETE NO ACTION,
        CONSTRAINT pieces_tresorerie_idcategorie_fkey FOREIGN KEY (idcategorie)
            REFERENCES categories_pieces_achat (id) MATCH SIMPLE
            ON UPDATE NO ACTION
            ON DELETE NO ACTION,
        CONSTRAINT pieces_tresorerie_montants_positifs CHECK (montantht >= 0::numeric AND totaltva >= 0::numeric AND montantttc >= 0::numeric),
        CONSTRAINT pieces_tresorerie_taux_tva_check CHECK (tauxtva >= 0::numeric AND tauxtva <= 100::numeric)
    )";
    
    $db->exec($sql);
}

/**
 * Récupérer la liste des fournisseurs depuis la table tiers
 */
function getFournisseurs($db) {
    $sql = "SELECT id, raison_sociale as nom, type 
            FROM tiers 
            WHERE type = 'fournisseur' 
            ORDER BY raison_sociale ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $fournisseurs]);
}

/**
 * Récupérer la liste des catégories depuis la table categories_pieces_achat
 */
function getCategories($db) {
    // Vérifier si la table existe
    $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'categories_pieces_achat'")->fetchColumn();
    
    if (!$tableExists) {
        echo json_encode(['success' => true, 'data' => []]);
        return;
    }
    
    $sql = "SELECT id, nom as categorie, description 
            FROM categories_pieces_achat 
            ORDER BY nom ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $categories]);
}

// ✅ CORRECTION: Fonction utilitaire pour vérifier l'état des catégories
function checkCategoriesStatus($db) {
    try {
        $stmt = $db->query("SELECT COUNT(*) as total, COUNT(CASE WHEN actif = true THEN 1 END) as actives FROM categories_pieces_achat");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $status = [
            'total_categories' => $result['total'],
            'categories_actives' => $result['actives'],
            'status' => $result['actives'] > 0 ? 'OK' : 'PROBLEME'
        ];
        
        error_log("🔍 [CORRECTION PHP] Status catégories: " . json_encode($status));
        
        return $status;
    } catch (Exception $e) {
        error_log("❌ [CORRECTION PHP] Erreur lors du check catégories: " . $e->getMessage());
        return ['status' => 'ERREUR', 'error' => $e->getMessage()];
    }
}
?>