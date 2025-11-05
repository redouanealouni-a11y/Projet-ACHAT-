<?php
/**
 * 🔧 SCRIPT DE RÉPARATION ET INTÉGRATION AUTOMATIQUE
 * 
 * Ce script répare automatiquement tous les problèmes d'upload
 * et assure la compatibilité avec l'interface existante
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/database.php';
require_once '../includes/helpers.php';

// Actions disponibles
$action = $_GET['action'] ?? 'repair';

switch ($action) {
    case 'repair':
        performFullRepair();
        break;
    case 'test':
        testRepair();
        break;
    case 'rollback':
        performRollback();
        break;
    case 'status':
        getSystemStatus();
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Action non supportée']);
}

/**
 * Réparation complète du système d'upload
 */
function performFullRepair() {
    $results = [
        'timestamp' => date('Y-m-d H:i:s'),
        'steps' => [],
        'success' => true,
        'errors' => []
    ];
    
    try {
        // Étape 1: Créer le répertoire d'upload
        $results['steps'][] = createUploadDirectory();
        
        // Étape 2: Créer les fichiers de sécurité
        $results['steps'][] = createSecurityFiles();
        
        // Étape 3: Réparer la base de données
        $results['steps'][] = repairDatabase();
        
        // Étape 4: Remplacer l'API legacy
        $results['steps'][] = replaceLegacyAPI();
        
        // Étape 5: Intégrer le JavaScript
        $results['steps'][] = integrateJavaScript();
        
        // Étape 6: Tester le système
        $results['steps'][] = testSystem();
        
        // Vérifier le succès global
        foreach ($results['steps'] as $step) {
            if (!$step['success']) {
                $results['success'] = false;
                $results['errors'][] = $step['error'];
            }
        }
        
    } catch (Exception $e) {
        $results['success'] = false;
        $results['errors'][] = $e->getMessage();
    }
    
    echo json_encode($results, JSON_PRETTY_PRINT);
}

/**
 * Créer le répertoire d'upload
 */
function createUploadDirectory() {
    $baseDir = dirname(__DIR__);
    $uploadDir = $baseDir . '/uploads/documents/';
    $webroot = $baseDir . '/webroot/';
    $uploadsWeb = $webroot . 'uploads/documents/';
    
    $step = [
        'name' => 'Création des répertoires d\'upload',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Créer le répertoire principal
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception("Impossible de créer le répertoire uploads/documents/");
            }
            $step['actions'][] = "✅ Répertoire uploads/documents/ créé";
        } else {
            $step['actions'][] = "ℹ️ Répertoire uploads/documents/ existe déjà";
        }
        
        // Créer le répertoire webroot si nécessaire
        if (!is_dir($webroot)) {
            mkdir($webroot, 0755, true);
            $step['actions'][] = "✅ Répertoire webroot/ créé";
        }
        
        // Créer le lien symbolique pour le web
        if (!is_dir($uploadsWeb)) {
            if (symlink($uploadDir, $uploadsWeb)) {
                $step['actions'][] = "✅ Lien symbolique uploads/webroot/ créé";
            } else {
                $step['actions'][] = "⚠️ Impossible de créer le lien symbolique - utilisation directe";
            }
        }
        
        // Vérifier les permissions
        if (is_writable($uploadDir)) {
            $step['actions'][] = "✅ Permissions d'écriture vérifiées";
        } else {
            if (chmod($uploadDir, 0755)) {
                $step['actions'][] = "✅ Permissions corrigées à 0755";
            } else {
                throw new Exception("Impossible de corriger les permissions");
            }
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Créer les fichiers de sécurité
 */
function createSecurityFiles() {
    $baseDir = dirname(__DIR__);
    $uploadDir = $baseDir . '/uploads/documents/';
    
    $step = [
        'name' => 'Création des fichiers de sécurité',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Créer le .htaccess pour interdire l'exécution
        $htaccess = $uploadDir . '.htaccess';
        if (!file_exists($htaccess)) {
            $htaccessContent = <<<HTACCESS
# Sécurité - Interdiction d'exécution de scripts
Options -Indexes
Options -ExecCGI
AddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi
DirectoryIndex index.html
HTACCESS;
            
            if (file_put_contents($htaccess, $htaccessContent)) {
                $step['actions'][] = "✅ Fichier .htaccess créé";
            } else {
                throw new Exception("Impossible de créer le fichier .htaccess");
            }
        } else {
            $step['actions'][] = "ℹ️ Fichier .htaccess existe déjà";
        }
        
        // Créer un index.html pour interdire le browsing
        $indexFile = $uploadDir . 'index.html';
        if (!file_exists($indexFile)) {
            $indexContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Accès Interdit</title>
</head>
<body>
    <h1>Accès Interdit</h1>
    <p>Ce répertoire ne peut pas être accédé directement.</p>
</body>
</html>
HTML;
            
            if (file_put_contents($indexFile, $indexContent)) {
                $step['actions'][] = "✅ Fichier index.html créé";
            }
        }
        
        // Créer un fichier .gitkeep pour préserver le répertoire
        $gitkeep = $uploadDir . '.gitkeep';
        if (!file_exists($gitkeep)) {
            file_put_contents($gitkeep, '');
            $step['actions'][] = "✅ Fichier .gitkeep créé";
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Réparer la base de données
 */
function repairDatabase() {
    $step = [
        'name' => 'Réparation de la base de données',
        'success' => true,
        'actions' => []
    ];
    
    try {
        $db = getConnection();
        
        // Vérifier si la table existe
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        
        if (!$tableExists) {
            // Créer la table
            $sql = "CREATE TABLE transaction_documents (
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
            $step['actions'][] = "✅ Table transaction_documents créée";
            
            // Créer les index
            $db->exec("CREATE INDEX idx_transaction_documents_transaction ON transaction_documents(transaction_id)");
            $step['actions'][] = "✅ Index de performance créé";
            
        } else {
            $step['actions'][] = "ℹ️ Table transaction_documents existe déjà";
            
            // Vérifier la structure
            $columns = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'transaction_documents'")->fetchAll(PDO::FETCH_COLUMN);
            $requiredColumns = ['id', 'transaction_id', 'file_name', 'original_name', 'file_path', 'file_size', 'upload_date'];
            
            $missingColumns = array_diff($requiredColumns, $columns);
            if (!empty($missingColumns)) {
                foreach ($missingColumns as $column) {
                    $definition = getColumnDefinition($column);
                    $db->exec("ALTER TABLE transaction_documents ADD COLUMN $column $definition");
                    $step['actions'][] = "✅ Colonne '$column' ajoutée";
                }
            }
        }
        
        // Test d'insertion/suppression
        try {
            $testId = 'test-' . uniqid();
            $stmt = $db->prepare("INSERT INTO transaction_documents (id, transaction_id, file_name, original_name, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$testId, $testId, 'test.txt', 'test.txt', 'uploads/test.txt', 100]);
            
            $db->execute("DELETE FROM transaction_documents WHERE id = ?", [$testId]);
            $step['actions'][] = "✅ Test d'insertion/suppression réussi";
        } catch (Exception $e) {
            throw new Exception("Erreur de test base de données: " . $e->getMessage());
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Remplacer l'API legacy
 */
function replaceLegacyAPI() {
    $apiDir = __DIR__;
    $legacyAPI = $apiDir . '/upload_document.php';
    $modernAPI = $apiDir . '/documents.php';
    
    $step = [
        'name' => 'Remplacement de l\'API legacy',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Sauvegarder l'ancienne API
        $backupFile = $legacyAPI . '.backup';
        if (file_exists($legacyAPI) && !file_exists($backupFile)) {
            copy($legacyAPI, $backupFile);
            $step['actions'][] = "✅ API legacy sauvegardée vers upload_document.php.backup";
        }
        
        // Vérifier que l'API moderne existe
        if (file_exists($modernAPI)) {
            $step['actions'][] = "✅ API moderne documents.php disponible";
        } else {
            throw new Exception("API moderne documents.php non trouvée");
        }
        
        // Créer un fichier de redirection
        $redirectContent = <<<PHP
<?php
/**
 * Redirection automatique vers la nouvelle API
 * Créé automatiquement par le script de réparation
 */
header('Location: /api/documents.php', true, 301);
exit;
?>
PHP;
        
        file_put_contents($legacyAPI, $redirectContent);
        $step['actions'][] = "✅ Redirection automatique configurée";
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Intégrer le JavaScript
 */
function integrateJavaScript() {
    $jsDir = dirname(__DIR__) . '/js/purchases/';
    $jsFile = $jsDir . 'document-upload.js';
    $indexFile = dirname(__DIR__) . '/index.php';
    
    $step = [
        'name' => 'Intégration du JavaScript',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Vérifier que le fichier JavaScript existe
        if (file_exists($jsFile)) {
            $step['actions'][] = "✅ Fichier JavaScript document-upload.js trouvé";
        } else {
            throw new Exception("Fichier JavaScript document-upload.js non trouvé");
        }
        
        // Vérifier l'inclusion dans index.php
        $indexContent = file_get_contents($indexFile);
        if (strpos($indexContent, 'document-upload.js') === false) {
            $inclusion = '<script src="js/purchases/document-upload.js"></script>';
            $indexContent = str_replace('</head>', $inclusion . "\n</head>", $indexContent);
            
            if (file_put_contents($indexFile, $indexContent)) {
                $step['actions'][] = "✅ Inclusion JavaScript ajoutée à index.php";
            }
        } else {
            $step['actions'][] = "ℹ️ JavaScript déjà inclus dans index.php";
        }
        
        // Vérifier la présence des zones d'upload dans le HTML
        $modalContent = checkModalContent();
        if ($modalContent['hasUploadZone']) {
            $step['actions'][] = "✅ Zone d'upload détectée dans le modal";
        } else {
            $step['actions'][] = "⚠️ Zone d'upload non détectée - intégration manuelle nécessaire";
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Tester le système
 */
function testSystem() {
    $step = [
        'name' => 'Test du système',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Test 1: Vérifier l'API
        $apiTest = testAPI();
        $step['actions'][] = $apiTest;
        
        // Test 2: Vérifier le répertoire
        $uploadDir = dirname(__DIR__) . '/uploads/documents/';
        if (is_dir($uploadDir) && is_writable($uploadDir)) {
            $step['actions'][] = "✅ Répertoire d'upload accessible en écriture";
        } else {
            throw new Exception("Répertoire d'upload non accessible");
        }
        
        // Test 3: Vérifier la base de données
        $db = getConnection();
        $count = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        if ($count) {
            $step['actions'][] = "✅ Base de données accessible";
        } else {
            throw new Exception("Table transaction_documents non accessible");
        }
        
        // Test 4: Test d'upload factice
        $uploadTest = testFakeUpload();
        $step['actions'][] = $uploadTest;
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Obtenir les définitions de colonnes
 */
function getColumnDefinition($column) {
    $definitions = [
        'upload_date' => 'timestamp DEFAULT CURRENT_TIMESTAMP',
        'created_at' => 'timestamp DEFAULT CURRENT_TIMESTAMP'
    ];
    
    return $definitions[$column] ?? 'text';
}

/**
 * Vérifier le contenu du modal
 */
function checkModalContent() {
    $indexFile = dirname(__DIR__) . '/index.php';
    $content = file_get_contents($indexFile);
    
    return [
        'hasUploadZone' => strpos($content, 'upload-zone') !== false,
        'hasFileInput' => strpos($content, 'file-input') !== false
    ];
}

/**
 * Tester l'API
 */
function testAPI() {
    $url = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/documents.php?action=test';
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response !== false) {
        return "✅ API documents.php accessible";
    } else {
        return "❌ API documents.php non accessible";
    }
}

/**
 * Test d'upload factice
 */
function testFakeUpload() {
    // Créer un fichier temporaire de test
    $testFile = tempnam(sys_get_temp_dir(), 'upload_test_');
    file_put_contents($testFile, 'Test content for upload');
    
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    $testDest = $uploadDir . 'test_' . uniqid() . '.txt';
    
    if (copy($testFile, $testDest)) {
        unlink($testFile);
        unlink($testDest);
        return "✅ Test d'upload/réussit";
    } else {
        unlink($testFile);
        throw new Exception("Test d'upload échoué");
    }
}

/**
 * Tester la réparation
 */
function testRepair() {
    $tests = [
        'api_accessible' => false,
        'database_ok' => false,
        'directory_ok' => false,
        'javascript_loaded' => false
    ];
    
    // Test API
    try {
        $apiUrl = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/documents.php?action=test';
        $response = @file_get_contents($apiUrl, false, stream_context_create(['http' => ['timeout' => 5]]));
        $tests['api_accessible'] = $response !== false;
    } catch (Exception $e) {
        $tests['api_accessible'] = false;
    }
    
    // Test base de données
    try {
        $db = getConnection();
        $tests['database_ok'] = true;
    } catch (Exception $e) {
        $tests['database_ok'] = false;
    }
    
    // Test répertoire
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    $tests['directory_ok'] = is_dir($uploadDir) && is_writable($uploadDir);
    
    // Test JavaScript
    $tests['javascript_loaded'] = file_exists(dirname(__DIR__) . '/js/purchases/document-upload.js');
    
    echo json_encode([
        'success' => !in_array(false, $tests),
        'tests' => $tests
    ], JSON_PRETTY_PRINT);
}

/**
 * Annuler la réparation
 */
function performRollback() {
    $apiDir = __DIR__;
    $legacyAPI = $apiDir . '/upload_document.php';
    $backupFile = $legacyAPI . '.backup';
    
    $result = [
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Restaurer l'ancienne API
        if (file_exists($backupFile)) {
            copy($backupFile, $legacyAPI);
            unlink($backupFile);
            $result['actions'][] = "API legacy restaurée";
        }
        
        // Supprimer les fichiers créés
        $uploadsDir = dirname(__DIR__) . '/uploads/documents/';
        if (is_dir($uploadsDir)) {
            $files = glob($uploadsDir . '*');
            foreach ($files as $file) {
                if (is_file($file) && !in_array(basename($file), ['.htaccess', 'index.html', '.gitkeep'])) {
                    unlink($file);
                }
            }
            $result['actions'][] = "Fichiers de test supprimés";
        }
        
    } catch (Exception $e) {
        $result['success'] = false;
        $result['error'] = $e->getMessage();
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
}

/**
 * Obtenir le statut du système
 */
function getSystemStatus() {
    $status = [
        'php_config' => [
            'file_uploads' => ini_get('file_uploads'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size')
        ],
        'directories' => [
            'upload_dir_exists' => is_dir(dirname(__DIR__) . '/uploads/documents/'),
            'upload_dir_writable' => is_writable(dirname(__DIR__) . '/uploads/documents/')
        ],
        'database' => [
            'connected' => false,
            'table_exists' => false
        ],
        'api' => [
            'modern_exists' => file_exists(__DIR__ . '/documents.php'),
            'legacy_redirected' => file_exists(__DIR__ . '/upload_document.php.backup')
        ]
    ];
    
    try {
        $db = getConnection();
        $status['database']['connected'] = true;
        $status['database']['table_exists'] = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
    } catch (Exception $e) {
        // Erreur de connexion
    }
    
    echo json_encode($status, JSON_PRETTY_PRINT);
}

?>