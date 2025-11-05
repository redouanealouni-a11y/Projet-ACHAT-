<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Monitoring;

use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Infrastructure\Logging\Logger;
use Redis;

/**
 * Système de monitoring et health checks pour YAMO
 * Surveille la santé de l'application en temps réel
 */
class HealthCheck
{
    private DatabaseManager $databaseManager;
    private ServiceContainer $container;
    private Logger $logger;
    private array $config;
    
    public function __construct(
        DatabaseManager $databaseManager,
        ServiceContainer $container,
        Logger $logger,
        array $config = []
    ) {
        $this->databaseManager = $databaseManager;
        $this->container = $container;
        $this->logger = $logger;
        $this->config = array_merge($this->getDefaultConfig(), $config);
    }
    
    /**
     * Vérifier l'état de santé complet de l'application
     */
    public function check(): array
    {
        $startTime = microtime(true);
        $checks = [];
        
        try {
            // Vérifications système
            $checks['database'] = $this->checkDatabase();
            $checks['cache'] = $this->checkCache();
            $checks['disk_space'] = $this->checkDiskSpace();
            $checks['memory'] = $this->checkMemory();
            $checks['php_version'] = $this->checkPhpVersion();
            $checks['extensions'] = $this->checkPhpExtensions();
            
            // Vérifications application
            $checks['services'] = $this->checkServices();
            $checks['dependencies'] = $this->checkDependencies();
            
            // Calculer le statut global
            $overallStatus = $this->calculateOverallStatus($checks);
            
            $result = [
                'status' => $overallStatus,
                'timestamp' => date('Y-m-d H:i:s'),
                'uptime' => $this->getUptime(),
                'response_time_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'version' => $this->config['app_version'] ?? '2.0.0',
                'environment' => $this->config['environment'] ?? 'production',
                'checks' => $checks
            ];
            
            // Log de l'état de santé
            if ($overallStatus === 'healthy') {
                $this->logger->info("Health check passed", [
                    'response_time_ms' => $result['response_time_ms'],
                    'checks' => count(array_filter($checks, fn($check) => $check['status'] === 'healthy'))
                ]);
            } else {
                $this->logger->warning("Health check failed", [
                    'response_time_ms' => $result['response_time_ms'],
                    'failed_checks' => array_filter($checks, fn($check) => $check['status'] !== 'healthy')
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            $this->logger->error("Health check error", [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return [
                'status' => 'unhealthy',
                'timestamp' => date('Y-m-d H:i:s'),
                'error' => $e->getMessage(),
                'checks' => []
            ];
        }
    }
    
    /**
     * Vérifier la base de données
     */
    private function checkDatabase(): array
    {
        try {
            $startTime = microtime(true);
            
            // Test de connexion
            $pdo = $this->databaseManager->getConnection();
            $stmt = $pdo->query("SELECT 1");
            
            // Vérifier les tables principales
            $tables = ['transactions', 'comptes', 'tiers'];
            $existingTables = [];
            
            foreach ($tables as $table) {
                try {
                    $result = $pdo->query("SELECT COUNT(*) FROM $table LIMIT 1");
                    $existingTables[] = $table;
                } catch (\Exception $e) {
                    // Table n'existe pas ou problème de permission
                }
            }
            
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);
            
            return [
                'status' => count($existingTables) === count($tables) ? 'healthy' : 'degraded',
                'response_time_ms' => $responseTime,
                'tables_checked' => count($tables),
                'tables_found' => count($existingTables),
                'connection' => 'active'
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
                'connection' => 'failed'
            ];
        }
    }
    
    /**
     * Vérifier le cache (Redis/Memcached)
     */
    private function checkCache(): array
    {
        try {
            $startTime = microtime(true);
            
            // Test Redis si disponible
            if (class_exists('Redis')) {
                $redis = new Redis();
                $redis->connect($this->config['cache']['host'] ?? '127.0.0.1', $this->config['cache']['port'] ?? 6379);
                
                if (isset($this->config['cache']['password']) && !empty($this->config['cache']['password'])) {
                    $redis->auth($this->config['cache']['password']);
                }
                
                $redis->setex('health_check', 10, 'test');
                $value = $redis->get('health_check');
                $redis->del('health_check');
                
                $responseTime = round((microtime(true) - $startTime) * 1000, 2);
                
                return [
                    'status' => $value === 'test' ? 'healthy' : 'degraded',
                    'response_time_ms' => $responseTime,
                    'driver' => 'redis',
                    'version' => $redis->info()['redis_version'] ?? 'unknown'
                ];
            }
            
            return [
                'status' => 'disabled',
                'message' => 'Cache non configuré'
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Vérifier l'espace disque
     */
    private function checkDiskSpace(): array
    {
        try {
            $diskTotal = disk_total_space('/');
            $diskFree = disk_free_space('/');
            $diskUsed = $diskTotal - $diskFree;
            $usagePercent = round(($diskUsed / $diskTotal) * 100, 2);
            
            $status = 'healthy';
            if ($usagePercent > 85) {
                $status = 'degraded';
            }
            if ($usagePercent > 95) {
                $status = 'unhealthy';
            }
            
            return [
                'status' => $status,
                'total_gb' => round($diskTotal / (1024*1024*1024), 2),
                'used_gb' => round($diskUsed / (1024*1024*1024), 2),
                'free_gb' => round($diskFree / (1024*1024*1024), 2),
                'usage_percent' => $usagePercent
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'degraded',
                'error' => 'Impossible de vérifier l\'espace disque'
            ];
        }
    }
    
    /**
     * Vérifier l'utilisation mémoire
     */
    private function checkMemory(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        
        $usagePercent = $memoryLimit > 0 ? round(($memoryPeak / $memoryLimit) * 100, 2) : 0;
        
        $status = 'healthy';
        if ($usagePercent > 75) {
            $status = 'degraded';
        }
        if ($usagePercent > 90) {
            $status = 'unhealthy';
        }
        
        return [
            'status' => $status,
            'current_mb' => round($memoryUsage / (1024*1024), 2),
            'peak_mb' => round($memoryPeak / (1024*1024), 2),
            'limit_mb' => round($memoryLimit / (1024*1024), 2),
            'usage_percent' => $usagePercent
        ];
    }
    
    /**
     * Vérifier la version PHP
     */
    private function checkPhpVersion(): array
    {
        $currentVersion = PHP_VERSION;
        $minVersion = '8.1.0';
        
        return [
            'status' => version_compare($currentVersion, $minVersion, '>=') ? 'healthy' : 'unhealthy',
            'current' => $currentVersion,
            'minimum' => $minVersion,
            'recommended' => '8.2+'
        ];
    }
    
    /**
     * Vérifier les extensions PHP requises
     */
    private function checkPhpExtensions(): array
    {
        $requiredExtensions = ['pdo', 'pdo_pgsql', 'json', 'mbstring', 'openssl', 'curl'];
        $loadedExtensions = get_loaded_extensions();
        $missingExtensions = [];
        
        foreach ($requiredExtensions as $extension) {
            if (!in_array($extension, $loadedExtensions)) {
                $missingExtensions[] = $extension;
            }
        }
        
        return [
            'status' => empty($missingExtensions) ? 'healthy' : 'unhealthy',
            'required' => $requiredExtensions,
            'loaded' => array_intersect($requiredExtensions, $loadedExtensions),
            'missing' => $missingExtensions,
            'count' => count($loadedExtensions)
        ];
    }
    
    /**
     * Vérifier les services applicatifs
     */
    private function checkServices(): array
    {
        $services = [
            'DatabaseManager' => $this->container->has(\Yamo\Infrastructure\Database\DatabaseManager::class),
            'TransactionRepository' => $this->container->has(\Yamo\Domain\Repositories\TransactionRepositoryInterface::class),
            'AccountRepository' => $this->container->has(\Yamo\Domain\Repositories\AccountRepositoryInterface::class),
            'ThirdPartyRepository' => $this->container->has(\Yamo\Domain\Repositories\ThirdPartyRepositoryInterface::class),
            'Logger' => $this->container->has(\Yamo\Infrastructure\Logging\Logger::class)
        ];
        
        $availableServices = array_filter($services);
        $unavailableServices = array_diff_key($services, $availableServices);
        
        return [
            'status' => empty($unavailableServices) ? 'healthy' : 'degraded',
            'total' => count($services),
            'available' => count($availableServices),
            'missing' => array_keys($unavailableServices)
        ];
    }
    
    /**
     * Vérifier les dépendances externes
     */
    private function checkDependencies(): array
    {
        $dependencies = [
            'Composer autoload' => file_exists(__DIR__ . '/../../vendor/autoload.php'),
            'Configuration' => file_exists(__DIR__ . '/../../config'),
            'Logs directory' => is_writable(__DIR__ . '/../../logs'),
            'Tmp directory' => is_writable(__DIR__ . '/../../tmp')
        ];
        
        $allGood = array_reduce($dependencies, function($carry, $item) {
            return $carry && $item;
        }, true);
        
        return [
            'status' => $allGood ? 'healthy' : 'degraded',
            'dependencies' => $dependencies
        ];
    }
    
    /**
     * Calculer le statut global
     */
    private function calculateOverallStatus(array $checks): string
    {
        $statuses = array_column($checks, 'status');
        
        if (in_array('unhealthy', $statuses)) {
            return 'unhealthy';
        }
        
        if (in_array('degraded', $statuses)) {
            return 'degraded';
        }
        
        return 'healthy';
    }
    
    /**
     * Obtenir le temps de fonctionnement du serveur
     */
    private function getUptime(): string
    {
        if (file_exists('/proc/uptime')) {
            $uptime = file_get_contents('/proc/uptime');
            $uptimeSeconds = floatval(explode(' ', $uptime)[0]);
            
            $days = floor($uptimeSeconds / 86400);
            $hours = floor(($uptimeSeconds % 86400) / 3600);
            $minutes = floor(($uptimeSeconds % 3600) / 60);
            
            return sprintf('%d jours, %d heures, %d minutes', $days, $hours, $minutes);
        }
        
        return 'Inconnu';
    }
    
    /**
     * Parser les limites mémoire
     */
    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);
        
        switch ($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }
    
    /**
     * Configuration par défaut
     */
    private function getDefaultConfig(): array
    {
        return [
            'app_version' => '2.0.0',
            'environment' => 'production',
            'cache' => [
                'host' => '127.0.0.1',
                'port' => 6379,
                'password' => ''
            ]
        ];
    }
    
    /**
     * Vérifier l'état de santé et générer un code de statut HTTP
     */
    public function getHttpStatus(): int
    {
        $health = $this->check();
        
        return match ($health['status']) {
            'healthy' => 200,
            'degraded' => 200,
            'unhealthy' => 503,
            default => 503
        };
    }
}