<?php
/**
 * API CORRIGÉE - Gestion des pièces de trésorerie
 * Version sécurisée avec gestion complète des erreurs
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-08
 * 
 * ✅ CORRECTION: Gestion complète des erreurs pour éviter "Unexpected token '<'"
 * ✅ CORRECTION: handler d'erreur personnalisé
 * ✅ CORRECTION: Retour JSON garanti même en cas d'erreur
 */

// 🚨 CORRECTION CRITIQUE: Configuration sécurisée dès le début
error_reporting(E_ALL);
ini_set('display_errors', 0);  // NE PAS afficher les erreurs HTML
ini_set('log_errors', 1);      // Logger les erreurs
ini_set('error_log', 'php_error.log');

// 🔧 CORRECTION: Handler d'erreur personnalisé pour capturer TOUT
set_error_handler(function($severity, $message, $file, $line) {
    // Convertir toutes les erreurs en exceptions pour une gestion uniforme
    $errorMessage = "Erreur PHP: $message (Ligne $line, Fichier: $file)";
    error_log("🚨 [ERROR_HANDLER] $errorMessage");
    
    // Envoyer réponse JSON même en cas d'erreur
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false, 
            'message' => 'Erreur interne du serveur',
            'error_type' => 'PHP_ERROR',
            'debug_info' => 'Erreur capturée par le handler personnalisé'
        ]);
    }
    exit; // Arrêter l'exécution
});

// 🔧 CORRECTION: Handler pour les exceptions non catchées
set_exception_handler(function($exception) {
    $errorMessage = "Exception non catchée: " . $exception->getMessage();
    error_log("🚨 [EXCEPTION_HANDLER] $errorMessage");
    
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false, 
            'message' => 'Erreur interne du serveur',
            'error_type' => 'UNCAUGHT_EXCEPTION',
            'details' => $exception->getMessage()
        ]);
    }
    exit;
});

// 🛡️ CORRECTION: Désactiver output buffering et nettoyer toutes les sorties
ob_start();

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
    
    // 🔍 Log de debug sécurisé
    error_log("🔍 [API] Méthode: $method, Action: $action");
    error_log("🔍 [API] Input: " . json_encode($input));

    // ✅ CORRECTION: Assurer que la table pieces_tresorerie existe
    ensurePiecesTresorerieTable($db);

    // 🛡️ CORRECTION: Gestion d'erreur pour chaque méthode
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
    // 🛡️ CORRECTION: Gestion d'erreur globale - JAMAIS d'HTML
    $errorMessage = $e->getMessage();
    error_log("❌ [GLOBAL_ERROR] " . $errorMessage);
    
    // Nettoyer toute sortie HTML avant d'envoyer le JSON
    ob_clean();
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $errorMessage,
        'error_type' => 'EXCEPTION',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Error $e) {
    // 🛡️ CORRECTION: Capturer les erreurs fatales
    $errorMessage = "Erreur fatale: " . $e->getMessage();
    error_log("💥 [FATAL_ERROR] " . $errorMessage);
    
    ob_clean();
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur fatale du serveur',
        'error_type' => 'FATAL_ERROR',
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}

/**
 * 🎯 CORRECTION: Gestion des requêtes PUT avec gestion d'erreur renforcée
 */
function handlePut($db, $input, $action) {
    try {
        error_log("🔍 [HANDLE_PUT] Action: $action");
        error_log("🔍 [HANDLE_PUT] Input: " . json_encode($input));
        
        switch ($action) {
            case 'update_achat':
                // 🛡️ CORRECTION: Encapsuler updateAchat dans un try-catch
                try {
                    updateAchat($db, $input);
                    // Si on arrive ici, la mise à jour a réussi
                    echo json_encode(['success' => true, 'message' => 'Achat mis à jour avec succès']);
                } catch (Exception $e) {
                    error_log("❌ [HANDLE_PUT] Erreur dans updateAchat: " . $e->getMessage());
                    ob_clean(); // Nettoyer toute sortie HTML
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage(),
                        'error_type' => 'UPDATE_ERROR'
                    ]);
                }
                break;
            default:
                throw new Exception('Action PUT non reconnue: ' . $action);
        }
    } catch (Exception $e) {
        error_log("❌ [HANDLE_PUT] Erreur générale: " . $e->getMessage());
        ob_clean();
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage(),
            'error_type' => 'HANDLE_PUT_ERROR'
        ]);
    }
}

/**
 * Gestion des requêtes GET
 */
function handleGet($db, $action) {
    try {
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
                throw new Exception('Action GET non reconnue: ' . $action);
        }
    } catch (Exception $e) {
        error_log("❌ [HANDLE_GET] Erreur: " . $e->getMessage());
        ob_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * 🎯 CORRECTION: Gestion des requêtes POST avec gestion d'erreur
 */
function handlePost($db, $input, $action) {
    try {
        error_log("🔍 [HANDLE_POST] Action: $action");
        error_log("🔍 [HANDLE_POST] Données reçues: " . json_encode($input));
        
        switch ($action) {
            case 'create_achat':
                try {
                    createAchat($db, $input);
                    echo json_encode(['success' => true, 'message' => 'Achat créé avec succès']);
                } catch (Exception $e) {
                    error_log("❌ [HANDLE_POST] Erreur dans createAchat: " . $e->getMessage());
                    ob_clean();
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Erreur lors de la création: ' . $e->getMessage(),
                        'error_type' => 'CREATE_ERROR'
                    ]);
                }
                break;
            default:
                throw new Exception('Action POST non reconnue: ' . $action);
        }
    } catch (Exception $e) {
        error_log("❌ [HANDLE_POST] Erreur générale: " . $e->getMessage());
        ob_clean();
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage(),
            'error_type' => 'HANDLE_POST_ERROR'
        ]);
    }
}

/**
 * Gestion des requêtes DELETE
 */
function handleDelete($db, $action) {
    $id = $_GET['id'] ?? null;
    
    try {
        switch ($action) {
            case 'delete_achat':
                deleteAchat($db, $id);
                echo json_encode(['success' => true, 'message' => 'Achat supprimé avec succès']);
                break;
            default:
                throw new Exception('Action DELETE non reconnue: ' . $action);
        }
    } catch (Exception $e) {
        error_log("❌ [HANDLE_DELETE] Erreur: " . $e->getMessage());
        ob_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * 🎯 CORRECTION: updateAchat avec gestion d'erreur renforcée
 */
function updateAchat($db, $data) {
    // 🛡️ CORRECTION: Nettoyer toute sortie précédente
    ob_clean();
    
    try {
        error_log("🔍 [UPDATE_ACHAT] Début - Données: " . json_encode($data));
        
        // ✅ CORRECTION: Normaliser d'abord les données d'entrée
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
        
        error_log("🔄 [UPDATE_ACHAT] Données normalisées: " . json_encode($data));
        error_log("🔄 [UPDATE_ACHAT] ID pour mise à jour: $id");
        
        // 🛡️ CORRECTION: Requête SQL sécurisée
        $sql = "UPDATE pieces_tresorerie SET 
                label = ?, date = ?, dateecheance = ?, montantht = ?, 
                tauxtva = ?, totaltva = ?, montantttc = ?, remise = ?, timbre = ?,
                payement = ?, note = ?, reference = ?, noteinterne = ?,
                clecompte = ?, cletiers = ?, idcategorie = ?, lastmodifieddate = CURRENT_TIMESTAMP
                WHERE cledocument = ? AND cletypedocument = 'facture_achat'";
        
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new Exception("Erreur de préparation SQL");
        }
        
        $result = $stmt->execute([
            $data['label'] ?? '',
            $data['date'] ?? null,
            $data['dateecheance'] ?? null,
            $data['montantht'] ?? 0,
            $data['tauxtva'] ?? 0,
            $data['totaltva'] ?? 0,
            $data['montantttc'] ?? 0,
            $data['remise'] ?? 0,
            $data['timbre'] ?? 0,
            $data['payement'] ?? 'especes',
            $data['note'] ?? '',
            $data['reference'] ?? '',
            $data['noteinterne'] ?? '',
            $data['clecompte'] ?? null,
            $data['cletiers'] ?? null,
            $data['idcategorie'] ?? null,
            $id
        ]);
        
        if ($result && $stmt->rowCount() > 0) {
            error_log("✅ [UPDATE_ACHAT] Mise à jour réussie pour ID: $id");
            // Le résultat sera géré par handlePut()
        } else {
            error_log("⚠️ [UPDATE_ACHAT] Aucune ligne mise à jour pour ID: $id");
            throw new Exception('Aucun achat trouvé avec cet ID ou aucune modification effectuée');
        }
        
    } catch (Exception $e) {
        error_log("❌ [UPDATE_ACHAT] Erreur: " . $e->getMessage());
        throw new Exception('Erreur lors de la mise à jour: ' . $e->getMessage());
    } catch (PDOException $e) {
        error_log("❌ [UPDATE_ACHAT] Erreur Base de données: " . $e->getMessage());
        throw new Exception('Erreur base de données: ' . $e->getMessage());
    }
}

/**
 * ✅ CORRECTION: createAchat avec gestion d'erreur renforcée
 */
function createAchat($db, $input) {
    ob_clean(); // Nettoyer toute sortie
    
    try {
        error_log("🔍 [CREATE_ACHAT] Début - Données: " . json_encode($input));
        
        // Validation et normalisation des données
        $data = normalizeAchatData($input);
        error_log("🔍 [CREATE_ACHAT] Données normalisées: " . json_encode($data));
        
        // Validation des données obligatoires
        $validationErrors = [];
        
        if (empty($data['label'])) {
            $validationErrors[] = "Le champ 'label' est obligatoire";
        }
        
        $montantttc = floatval($data['montantttc'] ?? 0);
        if ($montantttc <= 0) {
            $validationErrors[] = "Le champ 'montantttc' doit être supérieur à 0";
        }
        
        // Validation de idcategorie si fourni
        $idcategorie = $data['idcategorie'] ?? null;
        if (!empty($idcategorie)) {
            $valeursHardcodees = ['FOURNITURE', 'EQUIPEMENT', 'MAINTENANCE', 'SERVICES', 'TRAVAUX', 'CONSOMMABLE', 'AUTRES'];
            
            if (in_array($idcategorie, $valeursHardcodees)) {
                $validationErrors[] = "❌ ERREUR: Valeur de catégorie invalide ('$idcategorie') - Cette valeur n'existe pas dans la base de données";
                error_log("❌ [CORRECTION PHP] Valeur hardcodée détectée: $idcategorie");
                $idcategorie = null;
            }
        }
        
        if (!empty($validationErrors)) {
            $errorMessage = implode('; ', $validationErrors);
            error_log("❌ [CORRECTION PHP] Erreurs de validation: " . $errorMessage);
            throw new Exception($errorMessage);
        }
        
        // Insertion en base
        $sql = "INSERT INTO pieces_tresorerie (
            cledocument, cletiers, clecompte, cletypedocument, cleetatdocument,
            label, date, dateecheance, montantht, tauxtva, totaltva, montantttc,
            remise, timbre, payement, note, reference, noteinterne, idcategorie
        ) VALUES (uuid_generate_v4(), ?, ?, 'facture_achat', 'brouillon', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new Exception("Erreur de préparation SQL");
        }
        
        $result = $stmt->execute([
            $data['cletiers'] ?? null,
            $data['clecompte'] ?? null,
            $data['label'],
            $data['date'] ?? date('Y-m-d'),
            $data['dateecheance'] ?? null,
            $data['montantht'] ?? 0,
            $data['tauxtva'] ?? 0,
            $data['totaltva'] ?? 0,
            $data['montantttc'],
            $data['remise'] ?? 0,
            $data['timbre'] ?? 0,
            $data['payement'] ?? 'especes',
            $data['note'] ?? '',
            $data['reference'] ?? '',
            $data['noteinterne'] ?? '',
            $idcategorie ?? null
        ]);
        
        if ($result) {
            $newId = $db->lastInsertId();
            error_log("✅ [CREATE_ACHAT] Achat créé avec succès, ID: $newId");
        } else {
            throw new Exception("Erreur lors de l'insertion en base");
        }
        
    } catch (Exception $e) {
        error_log("❌ [CREATE_ACHAT] Erreur: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Récupérer un achat par ID
 */
function getAchat($db, $id) {
    ob_clean();
    
    if (!$id) {
        throw new Exception('ID de l\'achat requis');
    }
    
    try {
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
        error_log("❌ [GET_ACHAT] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Supprimer un achat (soft delete)
 */
function deleteAchat($db, $id) {
    ob_clean();
    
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
        error_log("❌ [DELETE_ACHAT] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Récupérer tous les achats
 */
function getAchats($db) {
    ob_clean();
    
    try {
        $sql = "SELECT p.*, t.raison_sociale as tiers_libelle, c.name as compte_libelle,
                       cat.nom as categorie_libelle
                FROM pieces_tresorerie p
                LEFT JOIN tiers t ON p.CleTiers = t.id
                LEFT JOIN comptes c ON p.CleCompte = c.id
                LEFT JOIN categories_pieces_achat cat ON p.idcategorie = cat.id
                WHERE p.CleTypeDocument = 'facture_achat' AND p.CleEtatDocument != 'supprime'
                ORDER BY p.date DESC, p.createdat DESC
                LIMIT 100";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $achats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $achats]);
        
    } catch (Exception $e) {
        error_log("❌ [GET_ACHATS] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Récupérer les fournisseurs
 */
function getFournisseurs($db) {
    ob_clean();
    
    try {
        $sql = "SELECT id, raison_sociale FROM tiers WHERE actif = true ORDER BY raison_sociale";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $fournisseurs]);
        
    } catch (Exception $e) {
        error_log("❌ [GET_FOURNISSEURS] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Récupérer les catégories
 */
function getCategories($db) {
    ob_clean();
    
    try {
        $sql = "SELECT id, nom FROM categories_pieces_achat WHERE actif = true ORDER BY nom";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $categories]);
        
    } catch (Exception $e) {
        error_log("❌ [GET_CATEGORIES] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Récupérer les enregistrements avec filtres
 */
function getEnregistrements($db) {
    ob_clean();
    
    try {
        $sql = "SELECT p.label, p.date, p.montantttc, p.reference, p.note,
                t.raison_sociale as tiers_libelle, c.name as compte_libelle,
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
        
    } catch (Exception $e) {
        error_log("❌ [GET_ENREGISTREMENTS] Erreur: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * ✅ CORRECTION: normalizeAchatData avec gestion d'erreur
 */
function normalizeAchatData($input) {
    $normalized = [];
    
    try {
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
            'idcategorie' => ['idcategorie', 'categorie_id', 'categorie_text'],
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
        
        error_log("🔍 [NORMALIZE] Normalisation réussie: " . json_encode($normalized));
        return $normalized;
        
    } catch (Exception $e) {
        error_log("❌ [NORMALIZE] Erreur: " . $e->getMessage());
        throw new Exception('Erreur lors de la normalisation des données: ' . $e->getMessage());
    }
}

/**
 * Assurer que la table pieces_tresorerie existe
 */
function ensurePiecesTresorerieTable($db) {
    try {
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
            montantttc numeric(15,2) DEFAULT 0,
            remise numeric(15,2) DEFAULT 0,
            timbre numeric(15,2) DEFAULT 0,
            payement character varying(50) DEFAULT 'especes',
            note text,
            noteinterne text,
            reference character varying(255),
            motscles text,
            idcategorie uuid,
            createdat timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
            lastmodifieddate timestamp with time zone DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (cledocument)
        )";
        
        $db->exec($sql);
        error_log("✅ [ENSURE_TABLE] Table pieces_tresorerie vérifiée/créée");
        
    } catch (Exception $e) {
        error_log("❌ [ENSURE_TABLE] Erreur: " . $e->getMessage());
        throw new Exception('Erreur lors de la vérification/création de la table: ' . $e->getMessage());
    }
}