<?php
// Test spécifique pieces_tresorerie.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'test';

// Simuler une réponse de test pour l'action create_achat
if ($action === 'create_achat') {
    $response = [
        "status" => "success",
        "message" => "Achat créé avec succès (test)",
        "data" => [
            "id" => rand(1000, 9999),
            "action" => $action,
            "timestamp" => date('Y-m-d H:i:s')
        ]
    ];
} else {
    $response = [
        "status" => "success", 
        "message" => "API pieces_tresorerie accessible",
        "action" => $action,
        "timestamp" => date('Y-m-d H:i:s'),
        "request_method" => $_SERVER['REQUEST_METHOD']
    ];
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>