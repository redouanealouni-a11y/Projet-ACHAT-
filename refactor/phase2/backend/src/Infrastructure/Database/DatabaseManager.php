<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Database;

use PDO;
use PDOException;
use PDOStatement;
use Yamo\Shared\Exceptions\DatabaseException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Gestionnaire de connexion de base de données moderne
 * Version améliorée avec logging, métriques et fonctionnalités avancées
 */
class DatabaseManager
{
    private static ?DatabaseManager $instance = null;
    private ?PDO $connection = null;
    private LoggerInterface $logger;
    private array $config;
    private array $metrics = [];
    private bool $debugMode;

    /**
     * Configuration par défaut
     */
    private array $defaultConfig = [
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'yamo',
        'username' => 'postgres',
        'password' => '',
        'charset' => 'utf8',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 30,
        ]
    ];

    private function __construct(array $config = [], ?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
        $this->debugMode = defined('YAMO_DEBUG') ? YAMO_DEBUG : false;
        
        // Merge avec la configuration legacy si disponible
        $legacyConfig = $this->loadLegacyConfig();
        $this->config = array_merge($this->defaultConfig, $legacyConfig, $config);
        
        $this->initializeMetrics();
        $this->connect();
    }

    /**
     * Obtient l'instance singleton
     */
    public static function getInstance(array $config = [], ?LoggerInterface $logger = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config, $logger);
        }
        return self::$instance;
    }

    /**
     * Charge la configuration legacy pour compatibilité
     */
    private function loadLegacyConfig(): array
    {
        $config = [];
        
        if (defined('DB_HOST')) $config['host'] = DB_HOST;
        if (defined('DB_PORT')) $config['port'] = DB_PORT;
        if (defined('DB_NAME')) $config['database'] = DB_NAME;
        if (defined('DB_USER')) $config['username'] = DB_USER;
        if (defined('DB_PASS')) $config['password'] = DB_PASS;
        
        return $config;
    }

    /**
     * Initialise les métriques
     */
    private function initializeMetrics(): void
    {
        $this->metrics = [
            'queries_executed' => 0,
            'total_execution_time' => 0.0,
            'failed_queries' => 0,
            'connections_created' => 0,
            'transactions_started' => 0,
            'transactions_committed' => 0,
            'transactions_rolled_back' => 0,
        ];
    }

    /**
     * Établit la connexion à la base de données
     */
    private function connect(): void
    {
        try {
            $dsn = sprintf(
                "pgsql:host=%s;port=%d;dbname=%s",
                $this->config['host'],
                $this->config['port'],
                $this->config['database']
            );

            $this->connection = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );

            // Configuration PostgreSQL
            $this->connection->exec("SET search_path TO public");
            $this->connection->exec("SET timezone TO 'Europe/Paris'");
            
            $this->metrics['connections_created']++;
            
            $this->logger->info('Connexion à la base de données établie', [
                'host' => $this->config['host'],
                'database' => $this->config['database'],
                'connection_id' => $this->getConnectionId()
            ]);

        } catch (PDOException $e) {
            $this->logger->critical('Échec de la connexion à la base de données', [
                'error' => $e->getMessage(),
                'host' => $this->config['host'],
                'database' => $this->config['database']
            ]);
            
            throw new DatabaseException(
                'Erreur de connexion à la base de données : ' . $e->getMessage(),
                503,
                $e
            );
        }
    }

    /**
     * Obtient la connexion PDO
     */
    public function getConnection(): PDO
    {
        if (!$this->isConnected()) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Prépare et exécute une requête avec logging et métriques
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $startTime = microtime(true);
        $queryId = $this->generateQueryId();
        
        try {
            $this->validateQuery($sql, $params);
            
            if ($this->debugMode) {
                $this->logger->debug('Exécution de requête SQL', [
                    'query_id' => $queryId,
                    'sql' => $sql,
                    'params' => $this->sanitizeParamsForLog($params)
                ]);
            }

            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            
            $executionTime = microtime(true) - $startTime;
            $this->updateMetrics($executionTime, true);
            
            if ($this->debugMode && $executionTime > 1.0) {
                $this->logger->warning('Requête lente détectée', [
                    'query_id' => $queryId,
                    'execution_time' => $executionTime,
                    'sql' => $sql
                ]);
            }
            
            return $stmt;

        } catch (PDOException $e) {
            $executionTime = microtime(true) - $startTime;
            $this->updateMetrics($executionTime, false);
            
            $this->logger->error('Erreur lors de l\'exécution de la requête SQL', [
                'query_id' => $queryId,
                'sql' => $sql,
                'params' => $this->sanitizeParamsForLog($params),
                'error' => $e->getMessage(),
                'execution_time' => $executionTime
            ]);
            
            throw new DatabaseException(
                $this->debugMode ? 
                    "Erreur SQL : {$e->getMessage()} | Query: {$sql}" : 
                    'Erreur de base de données',
                0,
                $e
            );
        }
    }

    /**
     * Récupère tous les résultats
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Récupère un seul résultat
     */
    public function fetchOne(string $sql, array $params = []): array|false
    {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Exécute une requête et retourne le nombre de lignes affectées
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Obtient l'ID de la dernière insertion
     */
    public function lastInsertId(?string $sequence = null): string
    {
        return $this->connection->lastInsertId($sequence);
    }

    /**
     * Commence une transaction avec logging
     */
    public function beginTransaction(): bool
    {
        $result = $this->connection->beginTransaction();
        if ($result) {
            $this->metrics['transactions_started']++;
            $this->logger->debug('Transaction démarrée', [
                'connection_id' => $this->getConnectionId()
            ]);
        }
        return $result;
    }

    /**
     * Valide une transaction avec logging
     */
    public function commit(): bool
    {
        $result = $this->connection->commit();
        if ($result) {
            $this->metrics['transactions_committed']++;
            $this->logger->debug('Transaction validée', [
                'connection_id' => $this->getConnectionId()
            ]);
        }
        return $result;
    }

    /**
     * Annule une transaction avec logging
     */
    public function rollback(): bool
    {
        $result = $this->connection->rollback();
        if ($result) {
            $this->metrics['transactions_rolled_back']++;
            $this->logger->debug('Transaction annulée', [
                'connection_id' => $this->getConnectionId()
            ]);
        }
        return $result;
    }

    /**
     * Vérifie si la connexion est active
     */
    public function isConnected(): bool
    {
        if ($this->connection === null) {
            return false;
        }

        try {
            $this->connection->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            $this->logger->warning('Connexion à la base de données perdue', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Vérifie si une transaction est en cours
     */
    public function inTransaction(): bool
    {
        return $this->connection->inTransaction();
    }

    /**
     * Obtient les métriques de performance
     */
    public function getMetrics(): array
    {
        return array_merge($this->metrics, [
            'average_execution_time' => $this->metrics['queries_executed'] > 0 
                ? $this->metrics['total_execution_time'] / $this->metrics['queries_executed'] 
                : 0,
            'success_rate' => $this->metrics['queries_executed'] > 0 
                ? (($this->metrics['queries_executed'] - $this->metrics['failed_queries']) / $this->metrics['queries_executed']) * 100 
                : 100,
            'connection_status' => $this->isConnected() ? 'connected' : 'disconnected',
            'in_transaction' => $this->inTransaction()
        ]);
    }

    /**
     * Réinitialise les métriques
     */
    public function resetMetrics(): void
    {
        $this->initializeMetrics();
        $this->logger->info('Métriques réinitialisées');
    }

    /**
     * Exécute une requête dans une transaction
     */
    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Valide une requête SQL et ses paramètres
     */
    private function validateQuery(string $sql, array $params): void
    {
        if (empty(trim($sql))) {
            throw new DatabaseException("La requête SQL ne peut pas être vide");
        }

        if (!is_array($params)) {
            throw new DatabaseException("Les paramètres doivent être un tableau");
        }

        // Détection de requêtes potentiellement dangereuses en production
        if (!$this->debugMode) {
            $dangerousPatterns = [
                '/DROP\s+TABLE/i',
                '/TRUNCATE\s+TABLE/i',
                '/DELETE\s+FROM\s+\w+\s*$/i', // DELETE sans WHERE
                '/UPDATE\s+\w+\s+SET\s+.*\s*$/i' // UPDATE sans WHERE
            ];

            foreach ($dangerousPatterns as $pattern) {
                if (preg_match($pattern, $sql)) {
                    $this->logger->critical('Requête potentiellement dangereuse bloquée', [
                        'sql' => $sql,
                        'pattern' => $pattern
                    ]);
                    throw new DatabaseException("Requête potentiellement dangereuse détectée");
                }
            }
        }
    }

    /**
     * Met à jour les métriques
     */
    private function updateMetrics(float $executionTime, bool $success): void
    {
        $this->metrics['queries_executed']++;
        $this->metrics['total_execution_time'] += $executionTime;
        
        if (!$success) {
            $this->metrics['failed_queries']++;
        }
    }

    /**
     * Génère un ID unique pour la requête
     */
    private function generateQueryId(): string
    {
        return uniqid('query_', true);
    }

    /**
     * Obtient l'ID de connexion
     */
    private function getConnectionId(): string
    {
        return spl_object_hash($this->connection);
    }

    /**
     * Sanitize les paramètres pour les logs
     */
    private function sanitizeParamsForLog(array $params): array
    {
        return array_map(function ($param) {
            if (is_string($param) && strlen($param) > 100) {
                return substr($param, 0, 97) . '...';
            }
            return $param;
        }, $params);
    }

    /**
     * Ferme la connexion
     */
    public function disconnect(): void
    {
        if ($this->connection) {
            $this->connection = null;
            $this->logger->info('Connexion à la base de données fermée');
        }
    }

    /**
     * Empêche le clonage
     */
    private function __clone() {}

    /**
     * Empêche la désérialisation
     */
    public function __wakeup(): void
    {
        throw new \Exception("Cannot unserialize DatabaseManager singleton");
    }

    /**
     * Nettoyage lors de la destruction
     */
    public function __destruct()
    {
        if ($this->debugMode && !empty($this->metrics['queries_executed'])) {
            $this->logger->info('Statistiques de session de base de données', $this->getMetrics());
        }
    }
}