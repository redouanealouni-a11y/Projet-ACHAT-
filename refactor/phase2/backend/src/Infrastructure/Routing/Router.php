<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Routing;

use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Infrastructure\Logging\Logger;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;

/**
 * Router moderne pour les API REST
 * Gère le routing, la sécurité et les erreurs HTTP
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];
    private array $errorHandlers = [];
    private Logger $logger;
    private ServiceContainer $container;
    
    // Patterns de paramètres de route
    private const PARAM_PATTERN = '([a-zA-Z0-9\-]+)';
    private const INT_PATTERN = '(\d+)';
    
    // Configuration CORS
    private array $corsConfig = [
        'allowed_origins' => ['*'], // TODO: Configurer selon l'environnement
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],
        'max_age' => 86400
    ];
    
    public function __construct(?ServiceContainer $container = null)
    {
        $this->container = $container ?? ServiceContainer::getInstance();
        $this->logger = $this->container->get(Logger::class);
        $this->setupErrorHandlers();
        $this->setupDefaultMiddlewares();
    }
    
    /**
     * Ajouter une route GET
     */
    public function get(string $path, callable $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }
    
    /**
     * Ajouter une route POST
     */
    public function post(string $path, callable $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }
    
    /**
     * Ajouter une route PUT
     */
    public function put(string $path, callable $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }
    
    /**
     * Ajouter une route DELETE
     */
    public function delete(string $path, callable $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }
    
    /**
     * Ajouter une route PATCH
     */
    public function patch(string $path, callable $handler): self
    {
        return $this->addRoute('PATCH', $path, $handler);
    }
    
    /**
     * Ajouter une route générique
     */
    private function addRoute(string $method, string $path, callable $handler): self
    {
        $routePattern = $this->compileRoutePath($path);
        $this->routes[$method][] = [
            'pattern' => $routePattern,
            'original_path' => $path,
            'handler' => $handler
        ];
        return $this;
    }
    
    /**
     * Compiler le chemin de route en regex
     */
    private function compileRoutePath(string $path): string
    {
        // Convertir {id} en pattern de capture
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', self::PARAM_PATTERN, $path);
        return '#^' . rtrim($pattern, '/') . '$#i';
    }
    
    /**
     * Analyser la requête et exécuter la route correspondante
     */
    public function dispatch(): void
    {
        try {
            // Gérer les requêtes OPTIONS (CORS preflight)
            if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
                $this->handleCors();
                return;
            }
            
            // Gérer CORS pour toutes les requêtes
            $this->handleCors();
            
            $method = $_SERVER['REQUEST_METHOD'];
            $uri = $this->getCurrentUri();
            
            // Log de la requête
            $this->logger->info("API Request", [
                'method' => $method,
                'uri' => $uri,
                'ip' => $this->getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
            ]);
            
            // Chercher une route correspondante
            $matchedRoute = $this->findMatchingRoute($method, $uri);
            
            if (!$matchedRoute) {
                $this->handleNotFound($method, $uri);
                return;
            }
            
            // Extraire les paramètres
            $params = $this->extractRouteParams($matchedRoute['pattern'], $uri);
            
            // Exécuter les middlewares globaux
            $this->runMiddlewares();
            
            // Exécuter le handler
            $this->executeHandler($matchedRoute['handler'], $params);
            
        } catch (ValidationException $e) {
            $this->handleValidationError($e);
        } catch (BusinessRuleViolationException $e) {
            $this->handleBusinessRuleError($e);
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }
    
    /**
     * Trouver la route correspondante
     */
    private function findMatchingRoute(string $method, string $uri): ?array
    {
        if (!isset($this->routes[$method])) {
            return null;
        }
        
        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['pattern'], $uri, $matches)) {
                return $route;
            }
        }
        
        return null;
    }
    
    /**
     * Extraire les paramètres de la route
     */
    private function extractRouteParams(string $pattern, string $uri): array
    {
        $params = [];
        if (preg_match($pattern, $uri, $matches)) {
            // Ignorer le premier élément (match complet)
            array_shift($matches);
            $params[] = $matches;
        }
        return $params;
    }
    
    /**
     * Exécuter le handler avec gestion d'erreurs
     */
    private function executeHandler(callable $handler, array $params): void
    {
        try {
            ob_start();
            $handler(...$params);
            $output = ob_get_clean();
            
            // Si le controller n'a pas envoyé de réponse, afficher le buffer
            if (!headers_sent() && !empty($output)) {
                echo $output;
            }
            
        } catch (\Exception $e) {
            ob_end_clean();
            throw $e;
        }
    }
    
    /**
     * Gérer les requêtes OPTIONS (CORS)
     */
    private function handleCors(): void
    {
        header('Access-Control-Allow-Origin: ' . implode(',', $this->corsConfig['allowed_origins']));
        header('Access-Control-Allow-Methods: ' . implode(',', $this->corsConfig['allowed_methods']));
        header('Access-Control-Allow-Headers: ' . implode(',', $this->corsConfig['allowed_headers']));
        header('Access-Control-Max-Age: ' . $this->corsConfig['max_age']);
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit(0);
        }
    }
    
    /**
     * Gérer les erreurs 404
     */
    private function handleNotFound(string $method, string $uri): void
    {
        $this->logger->warning("Route not found", [
            'method' => $method,
            'uri' => $uri
        ]);
        
        $this->jsonResponse([
            'error' => true,
            'message' => "Route not found: $method $uri",
            'code' => 'ROUTE_NOT_FOUND'
        ], 404);
    }
    
    /**
     * Gérer les erreurs de validation
     */
    private function handleValidationError(ValidationException $e): void
    {
        $this->logger->warning("Validation error", [
            'message' => $e->getMessage(),
            'errors' => $e->getErrors()
        ]);
        
        $this->jsonResponse([
            'error' => true,
            'message' => $e->getMessage(),
            'errors' => $e->getErrors(),
            'code' => 'VALIDATION_ERROR'
        ], 422);
    }
    
    /**
     * Gérer les erreurs de règles métier
     */
    private function handleBusinessRuleError(BusinessRuleViolationException $e): void
    {
        $this->logger->warning("Business rule violation", [
            'message' => $e->getMessage(),
            'rule' => $e->getRule(),
            'context' => $e->getContext()
        ]);
        
        $this->jsonResponse([
            'error' => true,
            'message' => $e->getMessage(),
            'code' => $e->getRule(),
            'details' => $e->getContext()
        ], 400);
    }
    
    /**
     * Gérer les erreurs d'exception
     */
    private function handleException(\Exception $e): void
    {
        $this->logger->error("Unhandled exception", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        $this->jsonResponse([
            'error' => true,
            'message' => 'Internal server error',
            'code' => 'INTERNAL_ERROR'
        ], 500);
    }
    
    /**
     * Envoyer une réponse JSON
     */
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
    /**
     * Obtenir l'URI courante sans les paramètres de query
     */
    private function getCurrentUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'];
        
        // Enlever le query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
        
        return rtrim($uri, '/') ?: '/';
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
     * Configuration des handlers d'erreur
     */
    private function setupErrorHandlers(): void
    {
        // Handler pour les erreurs PHP
        set_error_handler(function ($errno, $errstr, $errfile, $errline) {
            $this->logger->error("PHP Error", [
                'errno' => $errno,
                'errstr' => $errstr,
                'errfile' => $errfile,
                'errline' => $errline
            ]);
            
            $this->jsonResponse([
                'error' => true,
                'message' => 'Internal server error',
                'code' => 'PHP_ERROR'
            ], 500);
            
            return true;
        });
        
        // Handler pour les exceptions non gérées
        set_exception_handler(function ($exception) {
            $this->logger->error("Uncaught exception", [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString()
            ]);
            
            $this->jsonResponse([
                'error' => true,
                'message' => 'Internal server error',
                'code' => 'UNCAUGHT_EXCEPTION'
            ], 500);
        });
    }
    
    /**
     * Configuration des middlewares par défaut
     */
    private function setupDefaultMiddlewares(): void
    {
        // TODO: Ajouter des middlewares pour l'authentification, la validation, etc.
    }
    
    /**
     * Exécuter les middlewares globaux
     */
    private function runMiddlewares(): void
    {
        foreach ($this->middlewares as $middleware) {
            if (is_callable($middleware)) {
                $middleware();
            }
        }
    }
    
    /**
     * Configurer les origins CORS
     */
    public function setAllowedOrigins(array $origins): self
    {
        $this->corsConfig['allowed_origins'] = $origins;
        return $this;
    }
    
    /**
     * Obtenir toutes les routes注册ées
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}