<?php

declare(strict_types=1);

/**
 * Bootstrap pour les tests YAMO
 * Configuration de l'environnement de test et autoloading
 */

// Configuration de base pour l'environnement de test
define('APP_ENV', 'testing');
define('APP_DEBUG', false);
define('LOG_LEVEL', 'error');

// Configuration des erreurs pour les tests
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('default_mimetype', 'application/json');

// Bufferiser la sortie
ob_start();

// Démarrer les sessions si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Charger l'autoloader principal
require_once __DIR__ . '/bootstrap.php';

use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Infrastructure\Logging\Logger;
use Psr\Log\NullLogger;

/**
 * Configuration spécifique pour les tests
 */
class TestBootstrap
{
    /**
     * Configuration pour les tests
     */
    public static function configureTestEnvironment(): void
    {
        // Configuration de la base de données de test
        $testConfig = [
            'database' => [
                'driver' => 'pdo',
                'dsn' => 'sqlite::memory:',
                'charset' => 'utf8mb4',
                'options' => [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            ],
            'logging' => [
                'level' => 'error',
                'handler' => 'null'
            ]
        ];
        
        // Configuration du conteneur de services pour les tests
        $container = ServiceContainer::createForTesting($testConfig, new NullLogger());
        
        // Configuration des mocks si nécessaire
        self::setupTestMocks();
        
        // Variables globales pour les tests
        $GLOBALS['YAMO_TEST_CONFIG'] = $testConfig;
        $GLOBALS['YAMO_TEST_CONTAINER'] = $container;
    }
    
    /**
     * Configuration des mocks pour les tests
     */
    private static function setupTestMocks(): void
    {
        // Mock pour php://input dans les tests
        if (!isset($GLOBALS['php_input'])) {
            $GLOBALS['php_input'] = '';
        }
        
        // Mock pour les requêtes HTTP dans les tests
        if (!isset($_SERVER['REQUEST_METHOD'])) {
            $_SERVER['REQUEST_METHOD'] = 'GET';
        }
        
        if (!isset($_SERVER['HTTP_ACCEPT'])) {
            $_SERVER['HTTP_ACCEPT'] = 'application/json';
        }
        
        if (!isset($_SERVER['CONTENT_TYPE'])) {
            $_SERVER['CONTENT_TYPE'] = 'application/json';
        }
    }
    
    /**
     * Helper pour créer des données de test
     */
    public static function createTestData(): array
    {
        return [
            'account' => [
                'name' => 'Compte Test ' . uniqid(),
                'type' => 'CHECKING',
                'initial_balance' => '1000.00'
            ],
            'transaction' => [
                'type' => 'DEBIT',
                'amount' => '150.00',
                'description' => 'Test transaction'
            ],
            'thirdParty' => [
                'name' => 'Tier Test ' . uniqid(),
                'type' => 'CLIENT',
                'email' => 'test@' . uniqid() . '.com',
                'phone' => '+33123456789'
            ]
        ];
    }
    
    /**
     * Nettoyage après les tests
     */
    public static function cleanupAfterTests(): void
    {
        // Reset des variables globales
        unset($GLOBALS['YAMO_TEST_CONFIG']);
        unset($GLOBALS['YAMO_TEST_CONTAINER']);
        unset($GLOBALS['php_input']);
        
        // Reset du container singleton
        ServiceContainer::reset();
        
        // Vider le buffer
        ob_end_clean();
    }
}

// Configuration automatique de l'environnement de test
TestBootstrap::configureTestEnvironment();

/**
 * Helper functions pour les tests
 */

/**
 * Créer un identifiant UUID de test
 */
function createTestUuid(): string
{
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

/**
 * Créer un montant de test
 */
function createTestAmount(string $value = '100.00'): float
{
    return (float) $value;
}

/**
 * Simuler une requête HTTP pour les tests
 */
function simulateHttpRequest(string $method, string $uri, array $data = []): void
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    
    if (!empty($data)) {
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $GLOBALS['php_input'] = json_encode($data);
    }
}

/**
 * Créer un objet de test avec propriétés aléatoires
 */
function createTestObject(string $type, array $customData = []): array
{
    $testData = TestBootstrap::createTestData();
    
    switch ($type) {
        case 'account':
            return array_merge($testData['account'], $customData);
            
        case 'transaction':
            return array_merge($testData['transaction'], $customData);
            
        case 'thirdparty':
            return array_merge($testData['thirdParty'], $customData);
            
        default:
            throw new \InvalidArgumentException("Type d'objet de test inconnu: $type");
    }
}

/**
 * Logger personnalisé pour les tests
 */
class TestLogger
{
    private array $logs = [];
    
    public function log(string $level, string $message, array $context = []): void
    {
        $this->logs[] = [
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'timestamp' => microtime(true)
        ];
    }
    
    public function getLogs(): array
    {
        return $this->logs;
    }
    
    public function clearLogs(): void
    {
        $this->logs = [];
    }
    
    public function hasMessage(string $message): bool
    {
        foreach ($this->logs as $log) {
            if (strpos($log['message'], $message) !== false) {
                return true;
            }
        }
        return false;
    }
}

/**
 * Configuration PHPUnit
 */

// Configuration des assertions personnalisées
\PHPUnit\Util\Assert::registerComparator(\PHPUnit\Util\Comparator\ArrayComparator::class);

/**
 * Fonctions d'assertion personnalisées pour YAMO
 */
class YamoAssertions
{
    /**
     * Assert que deux montants sont égaux
     */
    public static function assertAmountEquals(float $expected, float $actual, string $message = ''): void
    {
        $epsilon = 0.01; // Précision de 1 centime
        self::assertTrue(
            abs($expected - $actual) < $epsilon,
            $message ?: "Montant attendu: $expected, obtenu: $actual"
        );
    }
    
    /**
     * Assert qu'un objet a les propriétés requises
     */
    public static function assertObjectHasProperties(object $object, array $properties, string $message = ''): void
    {
        foreach ($properties as $property) {
            self::assertTrue(
                property_exists($object, $property),
                $message ?: "L'objet ne possède pas la propriété: $property"
            );
        }
    }
    
    /**
     * Assert qu'un UUID est valide
     */
    public static function assertValidUuid(string $uuid, string $message = ''): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $uuid,
            $message ?: "UUID invalide: $uuid"
        );
    }
    
    /**
     * Assert qu'une réponse API a le bon format
     */
    public static function assertApiResponseFormat(string $json, string $message = ''): void
    {
        $data = json_decode($json, true);
        self::assertIsArray($data, $message ?: 'La réponse doit être un JSON valide');
        self::assertArrayHasKey('error', $data);
        self::assertArrayHasKey('message', $data);
        self::assertIsBool($data['error']);
        self::assertIsString($data['message']);
    }
}

// Register la configuration globale
$GLOBALS['YAMO_TEST_BOOTSTRAP'] = new TestBootstrap();