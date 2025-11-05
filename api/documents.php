<?php
/**
 * API Améliorée pour la Gestion des Documents
 * Version moderne avec le nouveau backend et compatibilité legacy
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';
require_once '../includes/helpers.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $uploadDir = __DIR__ . '/../uploads/documents/';
    
    // ✅ SÉCURITÉ: Créer le répertoire avec permissions appropriées
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception("Impossible de créer le répertoire d'upload");
        }
    }
    
    // ✅ SÉCURITÉ: Vérifier les permissions d'écriture
    if (!is_writable($uploadDir)) {
        throw new Exception("Le répertoire d'upload n'est pas accessible en écriture");
    }

    switch ($method) {
        case 'POST':
            handlePostDocument($uploadDir, $action);
            break;
        case 'DELETE':
            handleDeleteDocument($action);
            break;
        case 'GET':
            handleGetDocument($action);
            break;
        default:
            throw new Exception('Méthode non supportée');
    }
    
} catch (Exception $e) {
    error_log("Erreur API documents: " . $e->getMessage());
    http_response_code(500);
    jsonResponse([
        'success' => false,
        'message' => $e->getMessage(),
        'debug_info' => [
            'php_version' => PHP_VERSION,
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_execution_time' => ini_get('max_execution_time')
        ]
    ]);
}

/**
 * POST - Upload d'un document
 */
function handlePostDocument($uploadDir, $action) {
    if ($action !== 'upload') {
        throw new Exception('Action non supportée');
    }
    
    if (!isset($_FILES['file']) || !isset($_POST['transaction_id'])) {
        throw new Exception("Éléments requis manquants: file et transaction_id");
    }
    
    $transactionId = $_POST['transaction_id'];
    $file = $_FILES['file'];
    
    // ✅ VALIDATION COMPLÈTE
    validateUploadedFile($file, $uploadDir);
    
    // ✅ SÉCURITÉ: Générer un nom unique et sécurisé
    $fileInfo = generateSecureFileName($file);
    $fileName = $fileInfo['name'];
    $fullPath = $uploadDir . $fileName;
    $relativePath = 'uploads/documents/' . $fileName;
    
    // ✅ UPLOAD SÉCURISÉ
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        throw new Exception("Impossible de sauvegarder le fichier");
    }
    
    // ✅ CHMOD pour la sécurité
    chmod($fullPath, 0644);
    
    // ✅ BASE DE DONNÉES: Enregistrer le document
    $documentData = [
        'file_name' => $fileName,
        'original_name' => $file['name'],
        'file_path' => $relativePath,
        'file_size' => $file['size'],
        'mime_type' => $file['type'],
        'upload_date' => date('Y-m-d H:i:s')
    ];
    
    try {
        $documentId = saveDocumentToDatabase($transactionId, $documentData);
    } catch (Exception $e) {
        // Supprimer le fichier en cas d'erreur de base
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        throw new Exception("Erreur base de données: " . $e->getMessage());
    }
    
    // ✅ RÉPONSE SUCCÈS
    jsonResponse([
        'success' => true,
        'message' => 'Document uploadé avec succès',
        'data' => [
            'id' => $documentId,
            'file_name' => $file['name'],
            'file_path' => $relativePath,
            'file_size' => $file['size'],
            'mime_type' => $file['type'],
            'upload_date' => $documentData['upload_date']
        ]
    ], 201);
}

/**
 * GET - Récupération d'un document
 */
function handleGetDocument($action) {
    $documentId = $_GET['id'] ?? null;
    
    switch ($action) {
        case 'list':
            return listDocuments();
        case 'download':
            return downloadDocument($documentId);
        case 'info':
            return getDocumentInfo($documentId);
        default:
            throw new Exception('Action GET non supportée');
    }
}

/**
 * DELETE - Suppression d'un document
 */
function handleDeleteDocument($action) {
    if ($action !== 'delete') {
        throw new Exception('Action non supportée');
    }
    
    $documentId = $_GET['id'] ?? null;
    if (!$documentId) {
        throw new Exception("ID du document manquant");
    }
    
    try {
        $result = deleteDocument($documentId);
        if ($result) {
            jsonResponse([
                'success' => true,
                'message' => 'Document supprimé avec succès'
            ]);
        } else {
            throw new Exception("Document non trouvé");
        }
    } catch (Exception $e) {
        throw new Exception("Erreur suppression: " . $e->getMessage());
    }
}

/**
 * ✅ VALIDATION COMPLÈTE DU FICHIER UPLOADÉ
 */
function validateUploadedFile($file, $uploadDir) {
    // Vérifier les erreurs d'upload
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale du serveur',
        UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale du formulaire',
        UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement uploadé',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été uploadé',
        UPLOAD_ERR_NO_TMP_DIR => 'Répertoire temporaire manquant',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire le fichier',
        UPLOAD_ERR_EXTENSION => 'Upload bloqué par une extension PHP'
    ];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = $errorMessages[$file['error']] ?? "Erreur d'upload inconnue (code {$file['error']})";
        throw new Exception($errorMsg);
    }
    
    // Vérifier que le fichier a été uploadé via HTTP POST
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception("Fichier non valide - n'a pas été uploadé");
    }
    
    // Vérifier la taille (configurable)
    $maxSize = 20 * 1024 * 1024; // 20 MB
    if ($file['size'] > $maxSize) {
        throw new Exception("Le fichier est trop volumineux. Taille maximale: " . formatBytes($maxSize));
    }
    
    // Vérifier l'extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'odt', 'ods'];
    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception("Type de fichier non autorisé. Extensions: " . implode(', ', $allowedExtensions));
    }
    
    // Vérifier le type MIME
    $allowedMimes = [
        'application/pdf',
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain', 'application/zip',
        'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet'
    ];
    
    if (!in_array($file['type'], $allowedMimes)) {
        // Les images peuvent avoir différents types MIME
        if (!str_starts_with($file['type'], 'image/')) {
            throw new Exception("Type MIME non autorisé: " . $file['type']);
        }
    }
    
    // Vérifier le contenu du fichier (éviter les fichiers malveillants)
    if (isMaliciousFile($file['tmp_name'])) {
        throw new Exception("Fichier suspect détecté");
    }
}

/**
 * ✅ GÉNÉRATION DE NOM DE FICHIER SÉCURISÉ
 */
function generateSecureFileName($file) {
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Générer un nom unique avec timestamp
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    $cleanOriginal = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $cleanOriginal = substr($cleanOriginal, 0, 50); // Limiter la longueur
    
    $fileName = $timestamp . '_' . $random . '_' . $cleanOriginal . '.' . $extension;
    
    return [
        'name' => $fileName,
        'clean_name' => $cleanOriginal,
        'extension' => $extension
    ];
}

/**
 * ✅ DÉTECTION DE FICHIERS MALVEILLANTS
 */
function isMaliciousFile($filePath) {
    // Vérifier les extensions dangereuses dans le contenu
    $content = file_get_contents($filePath, false, null, 0, 1024); // Lire les 1ers KB
    
    // Signatures malveillantes
    $maliciousPatterns = [
        'php', '<?php', '<%', '<script', 'eval(', 'base64_decode', 'system(', 'exec('
    ];
    
    foreach ($maliciousPatterns as $pattern) {
        if (stripos($content, $pattern) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * ✅ SAUVEGARDE EN BASE DE DONNÉES
 */
function saveDocumentToDatabase($transactionId, $documentData) {
    $db = getConnection();
    
    // Vérifier que la table existe et créer si nécessaire
    ensureTransactionDocumentsTable($db);
    
    $sql = "INSERT INTO transaction_documents (
        id, transaction_id, file_name, original_name, 
        file_path, file_size, mime_type, upload_date
    ) VALUES (uuid_generate_v4(), ?, ?, ?, ?, ?, ?, ?) RETURNING id";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $transactionId,
        $documentData['file_name'],
        $documentData['original_name'],
        $documentData['file_path'],
        $documentData['file_size'],
        $documentData['mime_type'],
        $documentData['upload_date']
    ]);
    
    if (!$result) {
        throw new Exception("Erreur lors de l'insertion");
    }
    
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    return $document['id'];
}

/**
 * ✅ CRÉATION DE LA TABLE SI NÉCESSAIRE
 */
function ensureTransactionDocumentsTable($db) {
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
    
    // Index sur transaction_id pour performance
    $db->exec("CREATE INDEX IF NOT EXISTS idx_transaction_documents_transaction ON transaction_documents(transaction_id)");
}

/**
 * ✅ LISTE DES DOCUMENTS
 */
function listDocuments() {
    $db = getConnection();
    $transactionId = $_GET['transaction_id'] ?? null;
    
    if (!$transactionId) {
        throw new Exception("transaction_id requis");
    }
    
    $sql = "SELECT id, file_name, original_name, file_path, file_size, mime_type, upload_date 
            FROM transaction_documents 
            WHERE transaction_id = ? 
            ORDER BY upload_date DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$transactionId]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ajouter les URLs de téléchargement
    foreach ($documents as &$doc) {
        $doc['download_url'] = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . 
                               dirname($_SERVER['REQUEST_URI']) . '/documents.php?action=download&id=' . $doc['id'];
        $doc['preview_url'] = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . 
                              dirname($_SERVER['REQUEST_URI']) . '/documents.php?action=download&id=' . $doc['id'] . '&mode=preview';
    }
    
    jsonResponse(['success' => true, 'data' => $documents]);
}

/**
 * ✅ TÉLÉCHARGEMENT DE DOCUMENT
 */
function downloadDocument($documentId) {
    if (!$documentId) {
        throw new Exception("ID du document requis");
    }
    
    $db = getConnection();
    $document = $db->fetchOne(
        "SELECT file_path, original_name, mime_type, file_size FROM transaction_documents WHERE id = ?",
        [$documentId]
    );
    
    if (!$document) {
        throw new Exception("Document non trouvé");
    }
    
    $filePath = __DIR__ . '/../' . $document['file_path'];
    
    if (!file_exists($filePath)) {
        throw new Exception("Fichier non trouvé sur le serveur");
    }
    
    $mode = $_GET['mode'] ?? 'download';
    $disposition = $mode === 'preview' ? 'inline' : 'attachment';
    
    // Envoyer les headers
    header('Content-Type: ' . ($document['mime_type'] ?? 'application/octet-stream'));
    header('Content-Disposition: ' . $disposition . '; filename="' . basename($document['original_name']) . '"');
    header('Content-Length: ' . $document['file_size']);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: public');
    
    // Envoyer le fichier
    readfile($filePath);
    exit;
}

/**
 * ✅ INFORMATIONS D'UN DOCUMENT
 */
function getDocumentInfo($documentId) {
    if (!$documentId) {
        throw new Exception("ID du document requis");
    }
    
    $db = getConnection();
    $document = $db->fetchOne(
        "SELECT * FROM transaction_documents WHERE id = ?",
        [$documentId]
    );
    
    if (!$document) {
        throw new Exception("Document non trouvé");
    }
    
    jsonResponse(['success' => true, 'data' => $document]);
}

/**
 * ✅ SUPPRESSION DE DOCUMENT
 */
function deleteDocument($documentId) {
    $db = getConnection();
    
    // Récupérer les infos avant suppression
    $document = $db->fetchOne(
        "SELECT file_path FROM transaction_documents WHERE id = ?",
        [$documentId]
    );
    
    if (!$document) {
        return false;
    }
    
    // Supprimer de la base
    $db->execute("DELETE FROM transaction_documents WHERE id = ?", [$documentId]);
    
    // Supprimer le fichier physique
    $filePath = __DIR__ . '/../' . $document['file_path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    return true;
}

/**
 * ✅ UTILITAIRES
 */
function formatBytes($size, $precision = 2) {
    $base = log($size, 1024);
    $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
}

?>