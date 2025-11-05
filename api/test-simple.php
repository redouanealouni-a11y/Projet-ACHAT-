<?php
// Test API simple - toujours fonctionnel
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$action = $_GET['action'] ?? 'test';

$response = [
    "status" => "success",
    "message" => "API fonctionne correctement",
    "timestamp" => date('Y-m-d H:i:s'),
    "action" => $action,
    "method" => $_SERVER['REQUEST_METHOD'],
    "path_info" => $_SERVER['PATH_INFO'] ?? 'non défini',
    "uri" => $_SERVER['REQUEST_URI'] ?? 'non défini'
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>