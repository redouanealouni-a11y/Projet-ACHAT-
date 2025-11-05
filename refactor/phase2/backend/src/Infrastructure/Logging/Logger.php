<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Logging;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Yamo\Infrastructure\Container\ServiceContainer;

/**
 * Logger centralisé pour l'application YAMO
 * Interface vers différents systèmes de logging
 */
class Logger implements LoggerInterface
{
    private LoggerInterface $logger;
    private ServiceContainer $container;
    
    public function __construct(?LoggerInterface $logger = null, ?ServiceContainer $container = null)
    {
        $this->container = $container ?? ServiceContainer::getInstance();
        
        // Utiliser le logger fourni ou créer un NullLogger par défaut
        if ($logger) {
            $this->logger = $logger;
        } else {
            // TODO: Dans un environnement de production, utiliser un vrai logger (Monolog, etc.)
            $this->logger = new \Psr\Log\NullLogger();
        }
    }
    
    /**
     * Log emergency situation
     */
    public function emergency(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }
    
    /**
     * Log action must be taken immediately
     */
    public function alert(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }
    
    /**
     * Log critical conditions
     */
    public function critical(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }
    
    /**
     * Log error conditions
     */
    public function error(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }
    
    /**
     * Log warning conditions
     */
    public function warning(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }
    
    /**
     * Log normal but significant condition
     */
    public function notice(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }
    
    /**
     * Log interesting events
     */
    public function info(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }
    
    /**
     * Log debug messages
     */
    public function debug(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }
    
    /**
     * Generic log method
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        // Enrichir le contexte avec des informations système
        $enrichedContext = array_merge($context, [
            'timestamp' => date('Y-m-d H:i:s'),
            'memory_usage' => memory_get_usage(true),
            'php_version' => PHP_VERSION,
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
        ]);
        
        // Déléguer au logger sous-jacent
        $this->logger->log($level, $message, $enrichedContext);
        
        // TODO: Dans un environnement de production, ajouter:
        // - Fichier de logs avec rotation
        // - Émission d'événements si des erreurs critiques
        // - Alertes si certaines conditions sont remplies
    }
    
    /**
     * Log API requests specifically
     */
    public function apiRequest(string $method, string $uri, array $context = []): void
    {
        $this->info("API Request", array_merge($context, [
            'type' => 'api_request',
            'method' => $method,
            'uri' => $uri,
            'client_ip' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]));
    }
    
    /**
     * Log domain events
     */
    public function domainEvent(string $eventName, array $data = []): void
    {
        $this->info("Domain Event: $eventName", array_merge($data, [
            'type' => 'domain_event',
            'event' => $eventName
        ]));
    }
    
    /**
     * Log business rule violations
     */
    public function businessRuleViolation(string $rule, string $message, array $context = []): void
    {
        $this->warning("Business Rule Violation: $rule", array_merge($context, [
            'type' => 'business_rule_violation',
            'rule' => $rule,
            'message' => $message
        ]));
    }
    
    /**
     * Log validation errors
     */
    public function validationError(string $message, array $errors = []): void
    {
        $this->warning("Validation Error: $message", [
            'type' => 'validation_error',
            'message' => $message,
            'errors' => $errors
        ]);
    }
    
    /**
     * Log database operations
     */
    public function databaseOperation(string $operation, string $table, array $context = []): void
    {
        $this->debug("Database Operation: $operation", array_merge($context, [
            'type' => 'database_operation',
            'operation' => $operation,
            'table' => $table
        ]));
    }
    
    /**
     * Log security events
     */
    public function securityEvent(string $event, array $context = []): void
    {
        $this->alert("Security Event: $event", array_merge($context, [
            'type' => 'security_event',
            'event' => $event,
            'client_ip' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]));
    }
    
    /**
     * Obtenir l'IP du client
     */
    private function getClientIp(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
               $_SERVER['HTTP_CLIENT_IP'] ?? 
               $_SERVER['REMOTE_ADDR'] ?? 
               'Unknown';
    }
    
    /**
     * Obtenir le logger sous-jacent pour les cas avancés
     */
    public function getUnderlyingLogger(): LoggerInterface
    {
        return $this->logger;
    }
    
    /**
     * Configuration pour utiliser un logger spécifique
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}