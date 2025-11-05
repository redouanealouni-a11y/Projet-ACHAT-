<?php

/**
 * YAMO Backend Bootstrap
 * Point d'entrée pour l'architecture moderne
 */

declare(strict_types=1);

// Chargement de l'autoloader Composer
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    // Autoloader PSR-4 custom si Composer n'est pas disponible
    spl_autoload_register(function ($class) {
        $prefix = 'Yamo\\';
        $base_dir = __DIR__ . '/src/';
        
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        
        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
        
        if (file_exists($file)) {
            require $file;
        }
    });
}

// Configuration de l'environnement
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Définition des constantes si non définies
if (!defined('YAMO_ROOT_PATH')) {
    define('YAMO_ROOT_PATH', dirname(__DIR__, 3));
}

if (!defined('YAMO_CONFIG_PATH')) {
    define('YAMO_CONFIG_PATH', YAMO_ROOT_PATH . '/config');
}

if (!defined('YAMO_LOGS_PATH')) {
    define('YAMO_LOGS_PATH', YAMO_ROOT_PATH . '/logs');
}

// Chargement de la configuration legacy si elle existe
$legacyConfigPath = YAMO_CONFIG_PATH . '/database.php';
if (file_exists($legacyConfigPath)) {
    require_once $legacyConfigPath;
}

// Timezone par défaut
date_default_timezone_set('Europe/Paris');

// Configuration de l'environnement
$environment = $_ENV['YAMO_ENV'] ?? 'production';
define('YAMO_ENV', $environment);
define('YAMO_DEBUG', $environment === 'development' || $environment === 'testing');

// Fonctions utilitaires globales rétrocompatibles
if (!function_exists('handleError')) {
    function handleError($message, $statusCode = 400) {
        if (ob_get_level()) ob_clean();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => true,
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        if (ob_get_level()) ob_clean();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('validateRequired')) {
    function validateRequired($data, $required) {
        $errors = [];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[] = "Le champ '$field' est requis";
            }
        }
        return $errors;
    }
}

if (!function_exists('validateEmail')) {
    function validateEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "L'adresse email n'est pas valide";
        }
        return null;
    }
}

// Initialisation des logs si le répertoire existe
if (is_dir(YAMO_LOGS_PATH)) {
    // Configuration des logs avec Monolog si disponible
    if (class_exists('Monolog\Logger')) {
        use Monolog\Logger;
        use Monolog\Handler\StreamHandler;
        
        $logger = new Logger('yamo');
        $logger->pushHandler(new StreamHandler(YAMO_LOGS_PATH . '/app.log', Logger::INFO));
        
        // Rendre le logger disponible globalement
        $GLOBALS['yamo_logger'] = $logger;
    }
}

// Configuration de gestion des erreurs
if (YAMO_DEBUG) {
    set_error_handler(function ($severity, $message, $file, $line) {
        if (isset($GLOBALS['yamo_logger'])) {
            $GLOBALS['yamo_logger']->error("PHP Error: $message in $file:$line");
        } else {
            error_log("PHP Error: $message in $file:$line");
        }
    });
    
    set_exception_handler(function ($exception) {
        if (isset($GLOBALS['yamo_logger'])) {
            $GLOBALS['yamo_logger']->error("Uncaught Exception: " . $exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString()
            ]);
        } else {
            error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine());
        }
        
        if (!headers_sent()) {
            handleError('Une erreur interne s\'est produite', 500);
        }
    });
}

// Message de confirmation du chargement
if (YAMO_DEBUG) {
    error_log("YAMO Backend Bootstrap chargé avec succès - Environnement: " . YAMO_ENV);
}