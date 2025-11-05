<?php
/**
 * ✅ CODE PHP SERVEUR - DIAGNOSTIC COMPLET UPLOAD
 * 
 * Ce code gère les actions AJAX du diagnostic complet
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

require_once '../config/database.php';

// Gestion des actions AJAX
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'check_database':
        checkDatabase();
        break;
    case 'check_directories':
        checkDirectories();
        break;
    case 'apply_fixes':
        applyFixes();
        break;
    case 'create_directories':
        createDirectories();
        break;
    case 'fix_database':
        fixDatabase();
        break;
    case 'fix_apis':
        fixAPIs();
        break;
    case 'system_status':
        getSystemStatus();
        break;
    default:
        // Le code HTML est dans le fichier principal
        break;
}

/**
 * Vérifier la configuration de la base de données
 */
function checkDatabase() {
    $checks = [
        'connection' => false,
        'pieces_table' => false,
        'transaction_docs_table' => false,
        'permissions' => false
    ];
    
    $issues = [];
    
    try {
        $db = getConnection();
        $checks['connection'] = true;
        
        // Vérifier la table pieces_tresorerie
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'pieces_tresorerie'")->fetchColumn();
        $checks['pieces_table'] = (bool)$tableExists;
        if (!$tableExists) {
            $issues[] = "Table pieces_tresorerie n'existe pas";
        }
        
        // Vérifier la table transaction_documents
        $docsExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        $checks['transaction_docs_table'] = (bool)$docsExists;
        if (!$docsExists) {
            $issues[] = "Table transaction_documents n'existe pas";
        }
        
        // Test d'insertion/suppression
        try {
            $testId = 'test-' . uniqid();
            $stmt = $db->prepare("INSERT INTO transaction_documents (id, transaction_id, file_name, original_name, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$testId, $testId, 'test.txt', 'test.txt', 'uploads/test.txt', 100]);
            $db->execute("DELETE FROM transaction_documents WHERE id = ?", [$testId]);
            $checks['permissions'] = true;
        } catch (Exception $e) {
            $issues[] = "Erreur permissions base de données: " . $e->getMessage();
        }
        
    } catch (Exception $e) {
        $issues[] = "Connexion base de données: " . $e->getMessage();
    }
    
    echo json_encode([
        'overall' => !in_array(false, $checks),
        'details' => $checks,
        'issues' => $issues
    ]);
}

/**
 * Vérifier les répertoires d'upload
 */
function checkDirectories() {
    $baseDir = dirname(__DIR__);
    $uploadDir = $baseDir . '/uploads/documents/';
    
    $checks = [
        'upload_dir_exists' => is_dir($uploadDir),
        'upload_dir_writable' => is_writable($uploadDir),
        'htaccess_exists' => file_exists($uploadDir . '.htaccess'),
        'index_exists' => file_exists($uploadDir . 'index.html')
    ];
    
    $issues = [];
    
    if (!$checks['upload_dir_exists']) {
        $issues[] = "Répertoire uploads/documents/ n'existe pas";
    }
    
    if ($checks['upload_dir_exists'] && !$checks['upload_dir_writable']) {
        $issues[] = "Répertoire uploads/documents/ non accessible en écriture";
    }
    
    if (!$checks['htaccess_exists']) {
        $issues[] = "Fichier .htaccess de sécurité manquant";
    }
    
    echo json_encode([
        'overall' => $checks['upload_dir_exists'] && $checks['upload_dir_writable'],
        'details' => $checks,
        'issues' => $issues
    ]);
}

/**
 * Appliquer les corrections automatiques
 */
function applyFixes() {
    $results = [
        'success' => true,
        'fixes_applied' => [],
        'errors' => []
    ];
    
    try {
        // 1. Créer les répertoires
        $dirResult = createDirectories();
        if ($dirResult['success']) {
            $results['fixes_applied'] = array_merge($results['fixes_applied'], $dirResult['fixes_applied']);
        } else {
            $results['errors'] = array_merge($results['errors'], $dirResult['errors']);
        }
        
        // 2. Corriger la base de données
        $dbResult = fixDatabase();
        if ($dbResult['success']) {
            $results['fixes_applied'] = array_merge($results['fixes_applied'], $dbResult['fixes_applied']);
        } else {
            $results['errors'] = array_merge($results['errors'], $dbResult['errors']);
        }
        
        // 3. Corriger les APIs
        $apiResult = fixAPIs();
        if ($apiResult['success']) {
            $results['fixes_applied'] = array_merge($results['fixes_applied'], $apiResult['fixes_applied']);
        } else {
            $results['errors'] = array_merge($results['errors'], $apiResult['errors']);
        }
        
    } catch (Exception $e) {
        $results['success'] = false;
        $results['errors'][] = $e->getMessage();
    }
    
    echo json_encode($results);
}

/**
 * Créer les répertoires d'upload
 */
function createDirectories() {
    $baseDir = dirname(__DIR__);
    $results = [
        'success' => true,
        'fixes_applied' => [],
        'errors' => []
    ];
    
    $dirs = [
        $baseDir . '/uploads/',
        $baseDir . '/uploads/documents/'
    ];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            if (mkdir($dir, 0755, true)) {
                $results['fixes_applied'][] = "Répertoire créé: " . basename($dir);
            } else {
                $results['success'] = false;
                $results['errors'][] = "Impossible de créer: " . basename($dir);
            }
        } else {
            $results['fixes_applied'][] = "Répertoire existe déjà: " . basename($dir);
        }
        
        // Corriger les permissions
        if (is_dir($dir) && !is_writable($dir)) {
            if (chmod($dir, 0755)) {
                $results['fixes_applied'][] = "Permissions corrigées: " . basename($dir);
            }
        }
    }
    
    // Créer les fichiers de sécurité
    $securityDir = $baseDir . '/uploads/documents/';
    if (is_dir($securityDir)) {
        $htaccess = $securityDir . '.htaccess';
        if (!file_exists($htaccess)) {
            $htaccessContent = "Options -Indexes\nOptions -ExecCGI\n";
            if (file_put_contents($htaccess, $htaccessContent)) {
                $results['fixes_applied'][] = "Fichier .htaccess créé";
            }
        }
        
        $index = $securityDir . 'index.html';
        if (!file_exists($index)) {
            $indexContent = "<!DOCTYPE html><html><head><title>Accès Interdit</title></head><body><h1>Accès Interdit</h1><p>Ce répertoire ne peut pas être accédé directement.</p></body></html>";
            if (file_put_contents($index, $indexContent)) {
                $results['fixes_applied'][] = "Fichier index.html créé";
            }
        }
    }
    
    return $results;
}

/**
 * Corriger la base de données
 */
function fixDatabase() {
    $db = getConnection();
    $results = [
        'success' => true,
        'fixes_applied' => [],
        'errors' => []
    ];
    
    try {
        // Créer la table pieces_tresorerie si elle n'existe pas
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
            createdat timestamp DEFAULT CURRENT_TIMESTAMP,
            lastmodifieddate timestamp DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT pieces_tresorerie_pkey PRIMARY KEY (cledocument)
        )";
        
        $db->exec($sql);
        $results['fixes_applied'][] = "Table pieces_tresorerie vérifiée";
        
        // Créer la table transaction_documents
        $docsSQL = "CREATE TABLE IF NOT EXISTS transaction_documents (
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
        
        $db->exec($docsSQL);
        $db->exec("CREATE INDEX IF NOT EXISTS idx_transaction_documents_transaction ON transaction_documents(transaction_id)");
        $results['fixes_applied'][] = "Table transaction_documents vérifiée";
        
    } catch (Exception $e) {
        $results['success'] = false;
        $results['errors'][] = "Erreur base de données: " . $e->getMessage();
    }
    
    return $results;
}

/**
 * Corriger les APIs
 */
function fixAPIs() {
    $results = [
        'success' => true,
        'fixes_applied' => [],
        'errors' => []
    ];
    
    try {
        // Vérifier que l'API corrigée existe
        $apiDir = __DIR__;
        $piecesAPI = $apiDir . '/pieces_tresorerie.php';
        
        if (file_exists($piecesAPI)) {
            $results['fixes_applied'][] = "API pieces_tresorerie.php disponible";
        } else {
            $results['errors'][] = "API pieces_tresorerie.php non trouvée";
        }
        
        // Vérifier l'API d'upload moderne
        $uploadAPI = $apiDir . '/documents.php';
        if (file_exists($uploadAPI)) {
            $results['fixes_applied'][] = "API documents.php disponible";
        } else {
            $results['fixes_applied'][] = "API documents.php non trouvée (optionnelle)";
        }
        
    } catch (Exception $e) {
        $results['success'] = false;
        $results['errors'][] = "Erreur API: " . $e->getMessage();
    }
    
    return $results;
}

/**
 * Obtenir le statut du système
 */
function getSystemStatus() {
    $status = [
        'php' => [
            'version' => PHP_VERSION,
            'file_uploads' => ini_get('file_uploads'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size')
        ],
        'upload_dir' => is_dir(dirname(__DIR__) . '/uploads/documents/'),
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu'
    ];
    
    echo json_encode($status);
}

?>