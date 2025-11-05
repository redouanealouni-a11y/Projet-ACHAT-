<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Container;

use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Infrastructure\Repositories\TransactionRepository;
use Yamo\Infrastructure\Repositories\AccountRepository;
use Yamo\Infrastructure\Repositories\ThirdPartyRepository;
use Yamo\Infrastructure\Logging\Logger;
use Yamo\Infrastructure\Security\JwtAuthentication;
use Yamo\Infrastructure\Middleware\SecurityMiddleware;
use Yamo\Infrastructure\Monitoring\HealthCheck;
use Yamo\Infrastructure\Routing\Router;
use Yamo\Domain\Repositories\TransactionRepositoryInterface;
use Yamo\Domain\Repositories\AccountRepositoryInterface;
use Yamo\Domain\Repositories\ThirdPartyRepositoryInterface;
use Yamo\Domain\Services\TransactionValidator;
use Yamo\Domain\Services\BalanceCalculator;
use Yamo\Domain\Services\TransferCoordinator;
use Yamo\Domain\Services\TransactionAggregator;
use Yamo\Application\Services\TransactionApplicationService;
use Yamo\Application\Services\AccountApplicationService;
use Yamo\Application\Services\ThirdPartyApplicationService;
use Yamo\Presentation\Controllers\TransactionController;
use Yamo\Presentation\Controllers\AccountController;
use Yamo\Presentation\Controllers\ThirdPartyController;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Conteneur d'injection de dépendances pour l'application YAMO
 * Gère l'assemblage et l'injection des dépendances entre les couches
 */
class ServiceContainer
{
    private static ?ServiceContainer $instance = null;
    private array $services = [];
    private array $singletons = [];
    private DatabaseManager $databaseManager;
    private LoggerInterface $logger;

    private function __construct(array $config = [], ?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
        $this->databaseManager = DatabaseManager::getInstance($config, $this->logger);
        $this->registerServices();
    }

    /**
     * Obtient l'instance singleton du conteneur
     */
    public static function getInstance(array $config = [], ?LoggerInterface $logger = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config, $logger);
        }
        return self::$instance;
    }

    /**
     * Enregistre tous les services dans le conteneur
     */
    private function registerServices(): void
    {
        // === DATABASE ===
        $this->singletons[DatabaseManager::class] = $this->databaseManager;

        // === REPOSITORIES ===
        $this->services[TransactionRepositoryInterface::class] = function () {
            return new TransactionRepository($this->get(DatabaseManager::class));
        };

        $this->services[AccountRepositoryInterface::class] = function () {
            return new AccountRepository($this->get(DatabaseManager::class));
        };

        $this->services[ThirdPartyRepositoryInterface::class] = function () {
            return new ThirdPartyRepository($this->get(DatabaseManager::class));
        };

        // === DOMAIN SERVICES ===
        $this->services[TransactionValidator::class] = function () {
            return new TransactionValidator(
                $this->get(AccountRepositoryInterface::class),
                $this->get(ThirdPartyRepositoryInterface::class)
            );
        };

        $this->services[BalanceCalculator::class] = function () {
            return new BalanceCalculator();
        };

        $this->services[TransferCoordinator::class] = function () {
            return new TransferCoordinator(
                $this->get(TransactionRepositoryInterface::class),
                $this->get(AccountRepositoryInterface::class),
                $this->get(BalanceCalculator::class)
            );
        };

        $this->services[TransactionAggregator::class] = function () {
            return new TransactionAggregator(
                $this->get(TransactionRepositoryInterface::class)
            );
        };

        // === APPLICATION SERVICES ===
        $this->services[TransactionApplicationService::class] = function () {
            return new TransactionApplicationService(
                $this->get(TransactionRepositoryInterface::class),
                $this->get(AccountRepositoryInterface::class),
                $this->get(TransactionValidator::class),
                $this->get(BalanceCalculator::class),
                $this->get(TransferCoordinator::class),
                $this->get(TransactionAggregator::class)
            );
        };

        $this->services[AccountApplicationService::class] = function () {
            return new AccountApplicationService(
                $this->get(AccountRepositoryInterface::class),
                $this->get(TransactionRepositoryInterface::class),
                $this->get(TransferCoordinator::class),
                $this->get(BalanceCalculator::class)
            );
        };

        $this->services[ThirdPartyApplicationService::class] = function () {
            return new ThirdPartyApplicationService(
                $this->get(ThirdPartyRepositoryInterface::class),
                $this->get(TransactionRepositoryInterface::class)
            );
        };

        // === LOGGING ===
        $this->services[Logger::class] = function () {
            return new Logger($this->logger, $this);
        };

        // === PRESENTATION CONTROLLERS ===
        $this->services[TransactionController::class] = function () {
            return new TransactionController($this);
        };

        $this->services[AccountController::class] = function () {
            return new AccountController($this);
        };

        $this->services[ThirdPartyController::class] = function () {
            return new ThirdPartyController($this);
        };

        // === SECURITY & MONITORING ===
        $this->services[JwtAuthentication::class] = function () {
            return new JwtAuthentication($this, $this->get(Logger::class));
        };

        $this->services[SecurityMiddleware::class] = function () {
            return new SecurityMiddleware(
                $this->get(JwtAuthentication::class),
                $this->get(Logger::class)
            );
        };

        $this->services[HealthCheck::class] = function () {
            return new HealthCheck(
                $this->get(DatabaseManager::class),
                $this,
                $this->get(Logger::class)
            );
        };

        $this->services[Router::class] = function () {
            return new Router($this);
        };
    }

    /**
     * Obtient un service du conteneur
     */
    public function get(string $serviceClass)
    {
        // Vérifier d'abord les singletons
        if (isset($this->singletons[$serviceClass])) {
            return $this->singletons[$serviceClass];
        }

        // Ensuite les services enregistrés
        if (isset($this->services[$serviceClass])) {
            $factory = $this->services[$serviceClass];
            return $factory();
        }

        throw new \InvalidArgumentException(
            "Service non trouvé: {$serviceClass}. Services disponibles: " . 
            implode(', ', array_merge(array_keys($this->services), array_keys($this->singletons)))
        );
    }

    /**
     * Enregistre un singleton dans le conteneur
     */
    public function singleton(string $serviceClass, $instance): void
    {
        $this->singletons[$serviceClass] = $instance;
    }

    /**
     * Enregistre un service factory dans le conteneur
     */
    public function register(string $serviceClass, callable $factory): void
    {
        $this->services[$serviceClass] = $factory;
    }

    /**
     * Vérifie si un service est enregistré
     */
    public function has(string $serviceClass): bool
    {
        return isset($this->services[$serviceClass]) || isset($this->singletons[$serviceClass]);
    }

    /**
     * Obtient le DatabaseManager
     */
    public function getDatabaseManager(): DatabaseManager
    {
        return $this->databaseManager;
    }

    /**
     * Obtient le logger
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Configure le logger
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
        $this->singletons[LoggerInterface::class] = $logger;
    }

    /**
     * Crée une nouvelle instance pour les tests
     */
    public static function createForTesting(array $config = [], ?LoggerInterface $logger = null): self
    {
        return new self($config, $logger);
    }

    /**
     * Réinitialise l'instance singleton (utilisé pour les tests)
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * Obtient tous les services disponibles
     */
    public function getAvailableServices(): array
    {
        return array_merge(array_keys($this->services), array_keys($this->singletons));
    }

    /**
     * Obtient des métriques sur le conteneur
     */
    public function getMetrics(): array
    {
        return [
            'registered_services' => count($this->services),
            'singleton_instances' => count($this->singletons),
            'total_services' => count($this->services) + count($this->singletons),
            'database_metrics' => $this->databaseManager->getMetrics(),
        ];
    }
}