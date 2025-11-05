<?php
/**
 * 🔧 SCRIPT DE DIAGNOSTIC - PARTIE SERVEUR
 * 
 * Fonctions PHP pour diagnostiquer et corriger les problèmes d'upload
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

require_once '../config/database.php';
require_once '../includes/helpers.php';

$action = $_GET['action'] ?? 'display';

switch ($action) {
    case 'check_php_config':
        checkPHPConfig();
        break;
    case 'check_directories':
        checkDirectories();
        break;
    case 'check_database':
        checkDatabase();
        break;
    case 'auto_fix':
        autoFix();
        break;
    default:
        displayDiagnosticPage();
        break;
}

/**
 * Vérifier la configuration PHP
 */
function checkPHPConfig() {
    $checks = [
        'file_uploads' => ini_get('file_uploads') ? 'Activé' : 'Désactivé',
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_execution_time' => ini_get('max_execution_time'),
        'max_input_time' => ini_get('max_input_time'),
        'memory_limit' => ini_get('memory_limit'),
        'tmp_dir' => sys_get_temp_dir()
    ];
    
    $overall = true;
    $issues = [];
    
    // Vérifications
    if (!ini_get('file_uploads')) {
        $issues[] = "file_uploads est désactivé";
        $overall = false;
    }
    
    $maxFileSize = parseSize(ini_get('upload_max_filesize'));
    if ($maxFileSize < 10 * 1024 * 1024) { // 10MB minimum
        $issues[] = "upload_max_filesize trop petit: " . ini_get('upload_max_filesize');
        $overall = false;
    }
    
    $postMaxSize = parseSize(ini_get('post_max_size'));
    if ($postMaxSize < 20 * 1024 * 1024) { // 20MB minimum
        $issues[] = "post_max_size trop petit: " . ini_get('post_max_size');
        $overall = false;
    }
    
    $response = [
        'success' => true,
        'overall' => $overall,
        'details' => $checks,
        'issues' => $issues
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
}

/**
 * Vérifier les répertoires et permissions
 */
function checkDirectories() {
    $baseDir = dirname(__DIR__);
    $uploadDir = $baseDir . '/uploads/documents/';
    
    $checks = [
        'upload_dir_exists' => is_dir($uploadDir),
        'upload_dir_writable' => is_writable($uploadDir),
        'upload_dir_permissions' => fileperms($uploadDir) & 0777,
        'upload_dir_status' => is_dir($uploadDir) ? 'Existe' : 'N\'existe pas'
    ];
    
    $overall = true;
    $issues = [];
    
    // Créer le répertoire s'il n'existe pas
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            $issues[] = "Impossible de créer le répertoire uploads/documents/";
            $overall = false;
        } else {
            $checks['upload_dir_created'] = true;
        }
    }
    
    // Vérifier les permissions
    if (is_dir($uploadDir) && !is_writable($uploadDir)) {
        if (!chmod($uploadDir, 0755)) {
            $issues[] = "Impossible de modifier les permissions du répertoire uploads/documents/";
            $overall = false;
        } else {
            $checks['upload_dir_permissions_fixed'] = true;
        }
    }
    
    // Vérifier la sécurité (créer un .htaccess)
    $htaccess = $uploadDir . '.htaccess';
    if (file_exists($htaccess)) {
        $checks['security_htaccess_exists'] = true;
    } else {
        $htaccessContent = "Options -Indexes\nOptions -ExecCGI\n";
        if (file_put_contents($htaccess, $htaccessContent)) {
            $checks['security_htaccess_created'] = true;
        }
    }
    
    $response = [
        'success' => true,
        'overall' => $overall,
        'details' => $checks,
        'issues' => $issues
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
}

/**
 * Vérifier la base de données
 */
function checkDatabase() {
    $checks = [
        'connection_status' => 'unknown',
        'transaction_documents_table_exists' => false,
        'table_structure_ok' => false,
        'permissions_ok' => false
    ];
    
    $issues = [];
    $overall = true;
    
    try {
        $db = getConnection();
        $checks['connection_status'] = 'OK';
        
        // Vérifier si la table transaction_documents existe
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        $checks['transaction_documents_table_exists'] = (bool)$tableExists;
        
        if (!$tableExists) {
            $issues[] = "Table transaction_documents n'existe pas";
            $overall = false;
        } else {
            // Vérifier la structure de la table
            $columns = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'transaction_documents'")->fetchAll(PDO::FETCH_COLUMN);
            $requiredColumns = ['id', 'transaction_id', 'file_name', 'original_name', 'file_path', 'file_size', 'upload_date'];
            
            $missingColumns = array_diff($requiredColumns, $columns);
            if (empty($missingColumns)) {
                $checks['table_structure_ok'] = true;
            } else {
                $issues[] = "Colonnes manquantes: " . implode(', ', $missingColumns);
                $overall = false;
            }
            
            // Test d'insertion/suppression
            try {
                $testId = 'test-' . uniqid();
                $stmt = $db->prepare("INSERT INTO transaction_documents (id, transaction_id, file_name, original_name, file_path, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$testId, $testId, 'test.txt', 'test.txt', 'uploads/test.txt', 100]);
                
                $db->execute("DELETE FROM transaction_documents WHERE id = ?", [$testId]);
                $checks['permissions_ok'] = true;
            } catch (Exception $e) {
                $issues[] = "Erreur d'insertion/suppression: " . $e->getMessage();
                $overall = false;
            }
        }
        
    } catch (Exception $e) {
        $checks['connection_status'] = 'ERROR: ' . $e->getMessage();
        $issues[] = "Connexion à la base de données impossible: " . $e->getMessage();
        $overall = false;
    }
    
    $response = [
        'success' => true,
        'overall' => $overall,
        'details' => $checks,
        'issues' => $issues
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
}

/**
 * Correction automatique
 */
function autoFix() {
    $results = [
        'php' => [],
        'directories' => [],
        'database' => [],
        'overall' => true
    ];
    
    try {
        // 1. Corrections PHP (conseils)
        $results['php'][] = "Configuration PHP vérifiée - aucune correction automatique possible pour les paramètres PHP";
        
        // 2. Corrections répertoires
        $baseDir = dirname(__DIR__);
        $uploadDir = $baseDir . '/uploads/documents/';
        
        if (!is_dir($uploadDir)) {
            if (mkdir($uploadDir, 0755, true)) {
                $results['directories'][] = "Répertoire uploads/documents/ créé avec succès";
            } else {
                $results['directories'][] = "ERREUR: Impossible de créer le répertoire uploads/documents/";
                $results['overall'] = false;
            }
        }
        
        if (is_dir($uploadDir) && !is_writable($uploadDir)) {
            if (chmod($uploadDir, 0755)) {
                $results['directories'][] = "Permissions du répertoire uploads/documents/ corrigées";
            } else {
                $results['directories'][] = "ERREUR: Impossible de modifier les permissions";
                $results['overall'] = false;
            }
        }
        
        // Créer le fichier .htaccess de sécurité
        $htaccess = $uploadDir . '.htaccess';
        if (!file_exists($htaccess)) {
            $htaccessContent = "Options -Indexes\nOptions -ExecCGI\n";
            if (file_put_contents($htaccess, $htaccessContent)) {
                $results['directories'][] = "Fichier .htaccess de sécurité créé";
            }
        }
        
        // 3. Corrections base de données
        $db = getConnection();
        
        // Créer la table si elle n'existe pas
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        
        if (!$tableExists) {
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
            $results['database'][] = "Table transaction_documents créée avec succès";
            
            // Créer les index
            $db->exec("CREATE INDEX idx_transaction_documents_transaction ON transaction_documents(transaction_id)");
            $results['database'][] = "Index de performance créé";
        } else {
            // Vérifier et ajouter les colonnes manquantes
            $columns = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'transaction_documents'")->fetchAll(PDO::FETCH_COLUMN);
            $requiredColumns = [
                'upload_date' => 'timestamp DEFAULT CURRENT_TIMESTAMP',
                'created_at' => 'timestamp DEFAULT CURRENT_TIMESTAMP'
            ];
            
            foreach ($requiredColumns as $column => $definition) {
                if (!in_array($column, $columns)) {
                    try {
                        $db->exec("ALTER TABLE transaction_documents ADD COLUMN $column $definition");
                        $results['database'][] = "Colonne '$column' ajoutée à la table";
                    } catch (Exception $e) {
                        $results['database'][] = "ERREUR: Impossible d'ajouter la colonne '$column': " . $e->getMessage();
                    }
                }
            }
        }
        
        $message = $results['overall'] 
            ? "Toutes les corrections ont été appliquées avec succès"
            : " Certaines corrections ont échoué. Consultez les détails ci-dessous.";
            
    } catch (Exception $e) {
        $results['overall'] = false;
        $message = "Erreur lors de la correction automatique: " . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $results['overall'],
        'message' => $message,
        'details' => $results
    ], JSON_PRETTY_PRINT);
}

/**
 * Fonction utilitaire pour parser les tailles
 */
function parseSize($size) {
    $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
    $size = preg_replace('/[^0-9\.]/', '', $size);
    if ($unit) {
        return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
    } else {
        return round($size);
    }
}

?>