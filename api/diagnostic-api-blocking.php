<?php
// Diagnostic complet pour identifier pourquoi l'application est bloquée
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test de base de données
$dbStatus = [];
try {
    $pdo = new PDO("pgsql:host=localhost;dbname=yamo_db", "postgres", "postgres");
    $dbStatus = ["status" => "success", "message" => "Connexion base de données OK"];
} catch (Exception $e) {
    $dbStatus = ["status" => "error", "message" => $e->getMessage()];
}

// Test structure des fichiers
$fileStatus = [];
$requiredFiles = [
    'pieces_tresorerie.php',
    'categories.php', 
    'tiers.php',
    'comptes.php'
];

foreach ($requiredFiles as $file) {
    $filePath = __DIR__ . '/' . $file;
    $fileStatus[$file] = [
        "exists" => file_exists($filePath),
        "readable" => is_readable($filePath),
        "size" => file_exists($filePath) ? filesize($filePath) : 0
    ];
}

// Test de la configuration
$configStatus = [
    "server" => $_SERVER['SERVER_SOFTWARE'] ?? 'Non défini',
    "php_version" => phpversion(),
    "current_path" => __DIR__,
    "document_root" => $_SERVER['DOCUMENT_ROOT'] ?? 'Non défini',
    "request_uri" => $_SERVER['REQUEST_URI'] ?? 'Non défini'
];

$response = [
    "timestamp" => date('Y-m-d H:i:s'),
    "diagnostic_type" => "API_BLOCKING",
    "database" => $dbStatus,
    "files" => $fileStatus,
    "config" => $configStatus,
    "message" => "Diagnostic complet de l'état de l'API"
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>