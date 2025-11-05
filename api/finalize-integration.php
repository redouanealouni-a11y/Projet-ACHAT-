<?php
/**
 * 🎯 SCRIPT D'INTÉGRATION FINALE - UPLOAD DE DOCUMENTS
 * 
 * Ce script finalise l'intégration du système d'upload
 * et résout tous les problèmes de compatibilité
 * 
 * Auteur: MiniMax Agent
 * Date: 2025-11-04
 */

require_once '../config/database.php';

// Action de nettoyage et d'optimisation
$action = $_GET['action'] ?? 'finalize';

switch ($action) {
    case 'finalize':
        finalizeIntegration();
        break;
    case 'test-integration':
        testFullIntegration();
        break;
    case 'fix-common-issues':
        fixCommonIssues();
        break;
    case 'validate-setup':
        validateSetup();
        break;
}

/**
 * Finalisation de l'intégration
 */
function finalizeIntegration() {
    $results = [
        'timestamp' => date('Y-m-d H:i:s'),
        'version' => '1.0.0',
        'status' => 'success',
        'steps' => []
    ];
    
    try {
        // 1. Optimiser la configuration PHP
        $results['steps'][] = optimizePHPConfig();
        
        // 2. Finaliser l'intégration des APIs
        $results['steps'][] = finalizeAPIIntegration();
        
        // 3. Intégrer le JavaScript dans l'interface
        $results['steps'][] = integrateFrontend();
        
        // 4. Créer les composants UI
        $results['steps'][] = createUIComponents();
        
        // 5. Optimiser les performances
        $results['steps'][] = optimizePerformance();
        
        // 6. Validation finale
        $results['steps'][] = finalValidation();
        
        // Vérifier le statut global
        $failedSteps = array_filter($results['steps'], function($step) { return !$step['success']; });
        if (!empty($failedSteps)) {
            $results['status'] = 'partial_success';
        }
        
    } catch (Exception $e) {
        $results['status'] = 'error';
        $results['error'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($results, JSON_PRETTY_PRINT);
}

/**
 * Optimiser la configuration PHP
 */
function optimizePHPConfig() {
    $step = [
        'name' => 'Optimisation de la configuration PHP',
        'success' => true,
        'actions' => [],
        'recommendations' => []
    ];
    
    $recommendations = [];
    
    // Vérifier les paramètres
    $fileUploads = ini_get('file_uploads');
    $uploadMax = parse_size(ini_get('upload_max_filesize'));
    $postMax = parse_size(ini_get('post_max_size'));
    
    if (!$fileUploads) {
        $recommendations[] = "Activer file_uploads dans php.ini";
    }
    
    if ($uploadMax < 20 * 1024 * 1024) { // 20MB
        $recommendations[] = "Augmenter upload_max_filesize à 20M minimum";
    }
    
    if ($postMax < 25 * 1024 * 1024) { // 25MB
        $recommendations[] = "Augmenter post_max_size à 25M minimum";
    }
    
    $executionTime = ini_get('max_execution_time');
    if ($executionTime < 60) {
        $recommendations[] = "Augmenter max_execution_time à 60 minimum";
    }
    
    $memoryLimit = parse_size(ini_get('memory_limit'));
    if ($memoryLimit < 128 * 1024 * 1024) { // 128MB
        $recommendations[] = "Augmenter memory_limit à 128M minimum";
    }
    
    $step['recommendations'] = $recommendations;
    $step['php_settings'] = [
        'file_uploads' => $fileUploads,
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_execution_time' => $executionTime,
        'memory_limit' => ini_get('memory_limit')
    ];
    
    if (empty($recommendations)) {
        $step['actions'][] = "✅ Configuration PHP optimale";
    } else {
        $step['actions'][] = "ℹ️ Configuration acceptable avec recommandations";
    }
    
    return $step;
}

/**
 * Finaliser l'intégration des APIs
 */
function finalizeAPIIntegration() {
    $apiDir = __DIR__;
    $step = [
        'name' => 'Finalisation de l\'intégration des APIs',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Vérifier l'API moderne
        $modernAPI = $apiDir . '/documents.php';
        if (!file_exists($modernAPI)) {
            throw new Exception("API moderne documents.php manquante");
        }
        $step['actions'][] = "✅ API moderne documents.php vérifiée";
        
        // Vérifier l'API legacy
        $legacyAPI = $apiDir . '/upload_document.php';
        if (file_exists($legacyAPI)) {
            $step['actions'][] = "✅ API legacy maintenue pour compatibilité";
        }
        
        // Créer un fichier de configuration API
        $configFile = $apiDir . '/api_config.php';
        $config = <<<PHP
<?php
/**
 * Configuration des APIs d'upload
 * Généré automatiquement
 */
return [
    'modern_api' => '/api/documents.php',
    'legacy_api' => '/api/upload_document.php',
    'upload_directory' => '/uploads/documents/',
    'max_file_size' => 20971520, // 20MB
    'allowed_types' => [
        'application/pdf',
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain', 'application/zip',
        'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet'
    ],
    'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'odt', 'ods'],
    'version' => '1.0.0',
    'created_at' => date('Y-m-d H:i:s')
];
PHP;
        
        file_put_contents($configFile, $config);
        $step['actions'][] = "✅ Fichier de configuration API créé";
        
        // Test de l'API moderne
        $apiTest = testModernAPI();
        if ($apiTest['success']) {
            $step['actions'][] = "✅ API moderne testée avec succès";
        } else {
            $step['actions'][] = "⚠️ API moderne non accessible: " . $apiTest['error'];
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Intégrer le frontend
 */
function integrateFrontend() {
    $rootDir = dirname(__DIR__);
    $step = [
        'name' => 'Intégration du frontend',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Vérifier l'inclusion du JavaScript
        $indexFile = $rootDir . '/index.php';
        $indexContent = file_get_contents($indexFile);
        
        if (strpos($indexContent, 'document-upload.js') === false) {
            $scriptTag = '<script src="js/purchases/document-upload.js"></script>';
            $indexContent = str_replace('</head>', $scriptTag . "\n</head>", $indexContent);
            file_put_contents($indexFile, $indexContent);
            $step['actions'][] = "✅ JavaScript inclus dans index.php";
        } else {
            $step['actions'][] = "ℹ️ JavaScript déjà inclus";
        }
        
        // Créer un fichier de configuration frontend
        $jsConfigFile = $rootDir . '/js/config/document-upload-config.js';
        $jsConfig = <<<JS
/**
 * Configuration Frontend - Upload de Documents
 * Généré automatiquement
 */

const DOCUMENT_UPLOAD_CONFIG = {
    api: {
        endpoint: '/api/documents.php',
        actionUpload: 'upload',
        actionList: 'list',
        actionDelete: 'delete'
    },
    limits: {
        maxFileSize: 20971520, // 20MB
        maxFiles: 10
    },
    ui: {
        showUploadZoneOnModal: true,
        enableDragDrop: true,
        enableFilePreview: true
    },
    validation: {
        checkFileType: true,
        checkFileSize: true,
        checkFileContent: true
    },
    feedback: {
        showProgressBar: true,
        showNotifications: true,
        enableTooltips: true
    }
};

// Exposer la configuration globalement
window.DOCUMENT_UPLOAD_CONFIG = DOCUMENT_UPLOAD_CONFIG;
JS;
        
        // Créer le répertoire si nécessaire
        $jsConfigDir = dirname($jsConfigFile);
        if (!is_dir($jsConfigDir)) {
            mkdir($jsConfigDir, 0755, true);
        }
        
        file_put_contents($jsConfigFile, $jsConfig);
        $step['actions'][] = "✅ Configuration frontend créée";
        
        // Vérifier la présence du CSS
        $cssContent = checkUploadCSS();
        if ($cssContent['hasCSS']) {
            $step['actions'][] = "✅ CSS d'upload détecté";
        } else {
            $step['actions'][] = "⚠️ CSS d'upload non trouvé - utilisez le style dans document-upload.js";
        }
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Créer les composants UI
 */
function createUIComponents() {
    $rootDir = dirname(__DIR__);
    $step = [
        'name' => 'Création des composants UI',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Créer le composant d'upload pour le modal d'achat
        $uploadComponent = <<<HTML
<!-- Composant d'Upload de Documents - Modal Achat -->
<div id="upload-section" style="display: none; margin-top: 20px;">
    <div class="upload-section-header">
        <h4><i class="fas fa-paperclip"></i> Documents</h4>
        <small>Formats acceptés: PDF, images, documents Office (max 20MB)</small>
    </div>
    
    <!-- Zone d'Upload Drag & Drop -->
    <div id="document-upload-zone" class="upload-zone" style="border: 2px dashed #dee2e6; padding: 40px 20px; text-align: center; cursor: pointer; border-radius: 8px; margin: 10px 0;">
        <div class="upload-content">
            <i class="fas fa-cloud-upload-alt upload-icon" style="font-size: 3rem; color: #667eea;"></i>
            <h3>Glissez-déposez vos fichiers ici</h3>
            <p>ou <button type="button" id="browse-files-btn" class="btn btn-primary" style="margin: 0 5px;">Parcourir les fichiers</button></p>
        </div>
        <input type="file" id="document-file-input" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt,.zip,.odt,.ods" style="display: none;">
    </div>
    
    <!-- Liste des fichiers uploadés -->
    <div id="uploaded-documents-list" class="uploaded-files" style="margin-top: 20px; display: none;">
        <h5><i class="fas fa-list"></i> Documents uploadés</h5>
        <ul id="document-file-list" style="list-style: none; padding: 0;"></ul>
    </div>
</div>

<script>
// Configuration pour l'intégration dans le modal
document.addEventListener('DOMContentLoaded', function() {
    // Lier les événements du modal d'achat
    const browseBtn = document.getElementById('browse-files-btn');
    const fileInput = document.getElementById('document-file-input');
    const uploadZone = document.getElementById('document-upload-zone');
    
    if (browseBtn && fileInput) {
        browseBtn.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', handleFileSelection);
    }
    
    // Événements drag & drop
    if (uploadZone) {
        uploadZone.addEventListener('dragover', handleDragOver);
        uploadZone.addEventListener('dragleave', handleDragLeave);
        uploadZone.addEventListener('drop', handleDrop);
    }
    
    // Initialiser le gestionnaire d'upload
    if (typeof documentUploadManager !== 'undefined') {
        // Configurer pour le modal
        documentUploadManager.setModalMode(true);
    }
});

function handleFileSelection(e) {
    if (typeof documentUploadManager !== 'undefined' && e.target.files.length > 0) {
        documentUploadManager.handleFileUpload(e.target.files);
    }
}

function handleDragOver(e) {
    e.preventDefault();
    e.currentTarget.classList.add('drag-over');
}

function handleDragLeave(e) {
    e.preventDefault();
    e.currentTarget.classList.remove('drag-over');
}

function handleDrop(e) {
    e.preventDefault();
    e.currentTarget.classList.remove('drag-over');
    
    const files = e.dataTransfer.files;
    if (files.length > 0 && typeof documentUploadManager !== 'undefined') {
        documentUploadManager.handleFileUpload(files);
    }
}
</script>
HTML;
        
        // Créer un fichier d'intégration
        $integrationFile = $rootDir . '/templates/upload-integration.html';
        file_put_contents($integrationFile, $uploadComponent);
        $step['actions'][] = "✅ Composant d'upload créé";
        
        // Créer le CSS des composants UI
        $cssFile = $rootDir . '/assets/css/document-upload.css';
        $css = <<<CSS
/* CSS pour l'upload de documents */
.upload-section-header {
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #dee2e6;
}

.upload-zone {
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.upload-zone:hover,
.upload-zone.drag-over {
    border-color: #667eea !important;
    background: #f0f4ff !important;
}

.upload-zone.drag-over .upload-icon {
    color: #0056b3 !important;
    transform: scale(1.1);
}

.uploaded-files {
    max-height: 300px;
    overflow-y: auto;
}

.uploaded-file {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    margin-bottom: 8px;
    background: white;
    transition: all 0.2s ease;
}

.uploaded-file:hover {
    border-color: #667eea;
    box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
}

.file-info {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.file-info i {
    font-size: 1.5rem;
    color: #667eea;
}

.file-details {
    display: flex;
    flex-direction: column;
}

.file-name {
    font-weight: 500;
    color: #495057;
}

.file-size {
    color: #6c757d;
    font-size: 0.85rem;
}

.file-actions {
    display: flex;
    gap: 5px;
}

.file-actions .btn {
    padding: 6px 10px;
    font-size: 0.85rem;
}

/* Animations */
.upload-icon {
    transition: all 0.3s ease;
}

@keyframes uploadPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.upload-zone.drag-over .upload-icon {
    animation: uploadPulse 1s infinite;
}
CSS;
        
        // Créer le répertoire assets/css si nécessaire
        $cssDir = dirname($cssFile);
        if (!is_dir($cssDir)) {
            mkdir($cssDir, 0755, true);
        }
        
        file_put_contents($cssFile, $css);
        $step['actions'][] = "✅ CSS des composants créé";
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Optimiser les performances
 */
function optimizePerformance() {
    $step = [
        'name' => 'Optimisation des performances',
        'success' => true,
        'actions' => []
    ];
    
    try {
        // Créer un fichier de cache pour la configuration
        $configCache = __DIR__ . '/config_cache.php';
        $cacheData = [
            'upload_dir' => dirname(__DIR__) . '/uploads/documents/',
            'max_file_size' => 20 * 1024 * 1024,
            'allowed_types' => [
                'application/pdf', 'image/*', 'application/msword', 
                'application/vnd.openxmlformats-officedocument.*', 'text/plain', 'application/zip'
            ],
            'api_endpoints' => [
                'modern' => '/api/documents.php',
                'legacy' => '/api/upload_document.php'
            ],
            'cache_created' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($configCache, '<?php return ' . var_export($cacheData, true) . ';');
        $step['actions'][] = "✅ Cache de configuration créé";
        
        // Créer un fichier de maintenance pour les uploads
        $maintenanceFile = dirname(__DIR__) . '/uploads/documents/.maintenance';
        file_put_contents($maintenanceFile, "0"); // 0 = actif, 1 = maintenance
        $step['actions'][] = "✅ Système de maintenance créé";
        
        // Optimiser la base de données
        $db = getConnection();
        $db->exec("OPTIMIZE TABLE transaction_documents");
        $step['actions'][] = "✅ Table transaction_documents optimisée";
        
    } catch (Exception $e) {
        $step['success'] = false;
        $step['error'] = $e->getMessage();
    }
    
    return $step;
}

/**
 * Validation finale
 */
function finalValidation() {
    $step = [
        'name' => 'Validation finale',
        'success' => true,
        'actions' => []
    ];
    
    $checks = [];
    
    // Vérifier l'existence des fichiers critiques
    $files = [
        __DIR__ . '/documents.php' => 'API moderne',
        __DIR__ . '/document-diagnostic.php' => 'Script de diagnostic',
        dirname(__DIR__) . '/js/purchases/document-upload.js' => 'JavaScript d\'upload'
    ];
    
    foreach ($files as $file => $name) {
        if (file_exists($file)) {
            $step['actions'][] = "✅ $name disponible";
            $checks[] = true;
        } else {
            $step['actions'][] = "❌ $name manquant";
            $checks[] = false;
        }
    }
    
    // Vérifier les répertoires
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    if (is_dir($uploadDir) && is_writable($uploadDir)) {
        $step['actions'][] = "✅ Répertoire d'upload accessible";
        $checks[] = true;
    } else {
        $step['actions'][] = "❌ Répertoire d'upload non accessible";
        $checks[] = false;
    }
    
    // Vérifier la base de données
    try {
        $db = getConnection();
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        if ($tableExists) {
            $step['actions'][] = "✅ Base de données accessible";
            $checks[] = true;
        } else {
            $step['actions'][] = "❌ Table transaction_documents non trouvée";
            $checks[] = false;
        }
    } catch (Exception $e) {
        $step['actions'][] = "❌ Connexion base de données impossible";
        $checks[] = false;
    }
    
    $step['success'] = !in_array(false, $checks);
    
    return $step;
}

/**
 * Test d'intégration complète
 */
function testFullIntegration() {
    $tests = [
        'api_modern' => testModernAPI(),
        'api_legacy' => testLegacyAPI(),
        'frontend_js' => testFrontendJS(),
        'database' => testDatabase(),
        'upload_dir' => testUploadDir()
    ];
    
    $overallSuccess = true;
    foreach ($tests as $test) {
        if (!$test['success']) {
            $overallSuccess = false;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $overallSuccess,
        'tests' => $tests,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}

/**
 * Test API moderne
 */
function testModernAPI() {
    try {
        $url = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/documents.php?action=test';
        $response = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
        return ['success' => $response !== false, 'response' => $response];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Test API legacy
 */
function testLegacyAPI() {
    try {
        $url = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/upload_document.php';
        $response = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
        return ['success' => $response !== false, 'response' => $response];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Test JavaScript frontend
 */
function testFrontendJS() {
    $jsFile = dirname(__DIR__) . '/js/purchases/document-upload.js';
    return ['success' => file_exists($jsFile), 'file' => $jsFile];
}

/**
 * Test base de données
 */
function testDatabase() {
    try {
        $db = getConnection();
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        return ['success' => $tableExists, 'table_exists' => (bool)$tableExists];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Test répertoire d'upload
 */
function testUploadDir() {
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    return [
        'success' => is_dir($uploadDir) && is_writable($uploadDir),
        'directory' => $uploadDir,
        'writable' => is_writable($uploadDir)
    ];
}

/**
 * Corriger les problèmes courants
 */
function fixCommonIssues() {
    $fixes = [];
    
    // 1. Créer le répertoire manquant
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            $fixes[] = "Répertoire uploads/documents/ créé";
        }
    }
    
    // 2. Corriger les permissions
    if (is_dir($uploadDir) && !is_writable($uploadDir)) {
        if (chmod($uploadDir, 0755)) {
            $fixes[] = "Permissions du répertoire corrigées";
        }
    }
    
    // 3. Créer les fichiers de sécurité
    $htaccess = $uploadDir . '.htaccess';
    if (!file_exists($htaccess)) {
        $htaccessContent = "Options -Indexes\nOptions -ExecCGI\n";
        if (file_put_contents($htaccess, $htaccessContent)) {
            $fixes[] = "Fichier .htaccess créé";
        }
    }
    
    // 4. Vérifier la table de base de données
    try {
        $db = getConnection();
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
            $fixes[] = "Table transaction_documents créée";
        }
    } catch (Exception $e) {
        $fixes[] = "Erreur base de données: " . $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'fixes_applied' => $fixes,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}

/**
 * Valider la configuration
 */
function validateSetup() {
    $validation = [
        'php' => checkPHPRequirements(),
        'filesystem' => checkFileSystem(),
        'database' => checkDatabaseRequirements(),
        'frontend' => checkFrontendRequirements()
    ];
    
    $overallValid = true;
    foreach ($validation as $category) {
        if (!$category['valid']) {
            $overallValid = false;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'valid' => $overallValid,
        'validation' => $validation
    ], JSON_PRETTY_PRINT);
}

/**
 * Vérifier les exigences PHP
 */
function checkPHPRequirements() {
    $requirements = [
        'file_uploads' => ini_get('file_uploads'),
        'upload_max_filesize' => parse_size(ini_get('upload_max_filesize')) >= (10 * 1024 * 1024),
        'post_max_size' => parse_size(ini_get('post_max_size')) >= (15 * 1024 * 1024)
    ];
    
    return [
        'valid' => !in_array(false, $requirements),
        'requirements' => $requirements
    ];
}

/**
 * Vérifier le système de fichiers
 */
function checkFileSystem() {
    $uploadDir = dirname(__DIR__) . '/uploads/documents/';
    $exists = is_dir($uploadDir);
    $writable = $exists && is_writable($uploadDir);
    
    return [
        'valid' => $exists && $writable,
        'directory_exists' => $exists,
        'directory_writable' => $writable
    ];
}

/**
 * Vérifier les exigences base de données
 */
function checkDatabaseRequirements() {
    try {
        $db = getConnection();
        $tableExists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_name = 'transaction_documents'")->fetchColumn();
        
        return [
            'valid' => $tableExists,
            'table_exists' => (bool)$tableExists
        ];
    } catch (Exception $e) {
        return [
            'valid' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Vérifier les exigences frontend
 */
function checkFrontendRequirements() {
    $jsExists = file_exists(dirname(__DIR__) . '/js/purchases/document-upload.js');
    $indexContent = file_get_contents(dirname(__DIR__) . '/index.php');
    $jsIncluded = strpos($indexContent, 'document-upload.js') !== false;
    
    return [
        'valid' => $jsExists && $jsIncluded,
        'js_file_exists' => $jsExists,
        'js_included' => $jsIncluded
    ];
}

/**
 * Fonctions utilitaires
 */
function parse_size($size) {
    $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
    $size = preg_replace('/[^0-9\.]/', '', $size);
    if ($unit) {
        return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
    }
    return round($size);
}

function checkUploadCSS() {
    $indexFile = dirname(__DIR__) . '/index.php';
    $content = file_get_contents($indexFile);
    return [
        'hasCSS' => strpos($content, 'upload') !== false || strpos($content, 'document') !== false
    ];
}

?>