<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Middleware;

use Yamo\Infrastructure\Security\JwtAuthentication;
use Yamo\Infrastructure\Logging\Logger;
use Yamo\Shared\Exceptions\AuthenticationException;
use Yamo\Shared\Exceptions\AuthorizationException;

/**
 * Middleware de sécurité pour YAMO Backend
 * Gère l'authentification, l'autorisation et le rate limiting
 */
class SecurityMiddleware
{
    private JwtAuthentication $jwtAuth;
    private Logger $logger;
    private array $config;
    private array $rateLimits = [];
    
    public function __construct(
        JwtAuthentication $jwtAuth,
        Logger $logger,
        array $config = []
    ) {
        $this->jwtAuth = $jwtAuth;
        $this->logger = $logger;
        $this->config = array_merge($this->getDefaultConfig(), $config);
    }
    
    /**
     * Exécuter le middleware de sécurité
     */
    public function __invoke(\Closure $next): \Closure
    {
        return function() use ($next) {
            try {
                // CORS handling
                $this->handleCors();
                
                // Rate limiting
                $this->checkRateLimit();
                
                // Authentication (si requise)
                if ($this->requiresAuthentication()) {
                    $userData = $this->authenticate();
                    
                    // Authorization (si requise)
                    if ($this->requiresAuthorization()) {
                        $this->authorize($userData);
                    }
                    
                    // Ajouter les données utilisateur au contexte
                    $GLOBALS['CURRENT_USER'] = $userData;
                }
                
                // Vérifications de sécurité supplémentaires
                $this->performSecurityChecks();
                
                // Exécuter la requête
                $response = $next();
                
                // Ajouter les headers de sécurité
                $this->addSecurityHeaders();
                
                return $response;
                
            } catch (AuthenticationException $e) {
                return $this->handleAuthenticationError($e);
            } catch (AuthorizationException $e) {
                return $this->handleAuthorizationError($e);
            } catch (\Exception $e) {
                return $this->handleSecurityError($e);
            }
        };
    }
    
    /**
     * Gérer les requêtes CORS
     */
    private function handleCors(): void
    {
        // Gestion des requêtes preflight
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('Access-Control-Allow-Origin: ' . implode(',', $this->config['cors']['allowed_origins']));
            header('Access-Control-Allow-Methods: ' . implode(',', $this->config['cors']['allowed_methods']));
            header('Access-Control-Allow-Headers: ' . implode(',', $this->config['cors']['allowed_headers']));
            header('Access-Control-Max-Age: ' . $this->config['cors']['max_age']);
            exit(0);
        }
        
        // Ajouter les headers CORS pour les réponses
        header('Access-Control-Allow-Origin: ' . implode(',', $this->config['cors']['allowed_origins']));
        header('Access-Control-Allow-Credentials: ' . ($this->config['cors']['credentials'] ? 'true' : 'false'));
    }
    
    /**
     * Vérifier le rate limiting
     */
    private function checkRateLimit(): void
    {
        $clientIp = $this->getClientIp();
        $currentTime = time();
        
        // Nettoyer les anciens compteurs
        $this->cleanupRateLimits($currentTime);
        
        // Vérifier les limites
        foreach ($this->config['rate_limiting'] as $period => $limit) {
            if ($period === 'enabled') continue;
            
            $key = $this->getRateLimitKey($clientIp, $period);
            $windowStart = $this->getWindowStart($currentTime, $period);
            
            if (!isset($this->rateLimits[$key])) {
                $this->rateLimits[$key] = ['count' => 0, 'window_start' => $windowStart];
            }
            
            $limitData = &$this->rateLimits[$key];
            
            // Réinitialiser le compteur si nous sommes dans une nouvelle fenêtre
            if ($limitData['window_start'] !== $windowStart) {
                $limitData = ['count' => 0, 'window_start' => $windowStart];
            }
            
            $limitData['count']++;
            
            if ($limitData['count'] > $limit) {
                $this->logger->warning("Rate limit exceeded", [
                    'client_ip' => $clientIp,
                    'period' => $period,
                    'limit' => $limit,
                    'count' => $limitData['count']
                ]);
                
                http_response_code(429);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'error' => true,
                    'message' => 'Limite de taux dépassée',
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'retry_after' => $this->getRetryAfter($currentTime, $windowStart, $period)
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
    
    /**
     * Authentifier l'utilisateur
     */
    private function authenticate(): array
    {
        try {
            $userData = $this->jwtAuth->authenticate();
            
            $this->logger->info("User authenticated", [
                'user_id' => $userData['sub'] ?? 'unknown',
                'username' => $userData['username'] ?? '',
                'role' => $userData['role'] ?? '',
                'ip' => $this->getClientIp()
            ]);
            
            return $userData;
            
        } catch (AuthenticationException $e) {
            $this->logger->warning("Authentication failed", [
                'ip' => $this->getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Vérifier l'autorisation
     */
    private function authorize(array $userData): void
    {
        $requiredPermission = $this->getRequiredPermission();
        
        if ($requiredPermission) {
            $this->jwtAuth->checkPermission($userData, $requiredPermission);
        }
    }
    
    /**
     * Effectuer des vérifications de sécurité supplémentaires
     */
    private function performSecurityChecks(): void
    {
        $clientIp = $this->getClientIp();
        
        // Vérifier les IPs bloquées
        if ($this->isBlockedIp($clientIp)) {
            $this->logger->warning("Blocked IP attempt", [
                'ip' => $clientIp,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => 'Accès refusé',
                'code' => 'IP_BLOCKED'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Vérifier les User-Agents suspects
        if ($this->isSuspiciousUserAgent()) {
            $this->logger->warning("Suspicious user agent", [
                'ip' => $clientIp,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'path' => $_SERVER['REQUEST_URI'] ?? ''
            ]);
            
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => 'User agent non autorisé',
                'code' => 'SUSPICIOUS_USER_AGENT'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Vérifier les tentatives d'injection
        if ($this->containsInjectionAttempt()) {
            $this->logger->critical("Injection attempt detected", [
                'ip' => $clientIp,
                'payload' => $this->getRequestData()
            ]);
            
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => 'Requête invalide',
                'code' => 'SECURITY_VIOLATION'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    /**
     * Ajouter les headers de sécurité
     */
    private function addSecurityHeaders(): void
    {
        $headers = $this->config['security_headers'];
        
        foreach ($headers as $header => $value) {
            header("$header: $value");
        }
    }
    
    /**
     * Gestion des erreurs d'authentification
     */
    private function handleAuthenticationError(AuthenticationException $e): void
    {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('WWW-Authenticate: Bearer');
        
        echo json_encode([
            'error' => true,
            'message' => $e->getMessage(),
            'code' => 'AUTHENTICATION_FAILED'
        ], JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Gestion des erreurs d'autorisation
     */
    private function handleAuthorizationError(AuthorizationException $e): void
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        
        echo json_encode([
            'error' => true,
            'message' => $e->getMessage(),
            'code' => 'AUTHORIZATION_FAILED'
        ], JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Gestion des erreurs de sécurité
     */
    private function handleSecurityError(\Exception $e): void
    {
        $this->logger->error("Security middleware error", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'ip' => $this->getClientIp()
        ]);
        
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        
        echo json_encode([
            'error' => true,
            'message' => 'Erreur de sécurité interne',
            'code' => 'SECURITY_ERROR'
        ], JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Vérifier si l'authentification est requise
     */
    private function requiresAuthentication(): bool
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $protectedPaths = $this->config['protected_paths'] ?? [];
        
        foreach ($protectedPaths as $path) {
            if (str_starts_with($uri, $path)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Vérifier si l'autorisation est requise
     */
    private function requiresAuthorization(): bool
    {
        // L'autorisation est toujours requise si l'authentification est requise
        return $this->requiresAuthentication();
    }
    
    /**
     * Obtenir la permission requise pour la route actuelle
     */
    private function getRequiredPermission(): ?string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Mapping des routes vers les permissions
        $routePermissions = $this->config['route_permissions'] ?? [
            '/api/transactions' => 'write',
            '/api/accounts' => 'write',
            '/api/third-parties' => 'write',
            '/api/admin' => 'admin'
        ];
        
        foreach ($routePermissions as $path => $permission) {
            if (str_starts_with($uri, $path)) {
                return $permission;
            }
        }
        
        return null;
    }
    
    /**
     * Obtenir l'IP du client
     */
    private function getClientIp(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
               $_SERVER['HTTP_CLIENT_IP'] ?? 
               $_SERVER['REMOTE_ADDR'] ?? 
               '127.0.0.1';
    }
    
    /**
     * Vérifier si une IP est bloquée
     */
    private function isBlockedIp(string $ip): bool
    {
        $blockedIps = $this->config['blocked_ips'] ?? [];
        return in_array($ip, $blockedIps, true);
    }
    
    /**
     * Vérifier si le User-Agent est suspect
     */
    private function isSuspiciousUserAgent(): bool
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $suspiciousPatterns = $this->config['suspicious_user_agents'] ?? [
            'sqlmap', 'nikto', 'nmap', 'masscan', 'zap', 'burp', 'scanner'
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Vérifier si la requête contient une tentative d'injection
     */
    private function containsInjectionAttempt(): bool
    {
        $injectionPatterns = $this->config['injection_patterns'] ?? [
            '/\b(union|select|insert|update|delete|drop|create|alter)\b/i',
            '/[\'";].*[\'";]/i',
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i'
        ];
        
        $requestData = $this->getRequestData();
        
        foreach ($injectionPatterns as $pattern) {
            if (preg_match($pattern, $requestData)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Obtenir les données de la requête pour l'analyse de sécurité
     */
    private function getRequestData(): string
    {
        $data = '';
        
        // GET parameters
        if (!empty($_GET)) {
            $data .= http_build_query($_GET);
        }
        
        // POST data
        if (!empty($_POST)) {
            $data .= http_build_query($_POST);
        }
        
        // Raw input
        $rawInput = file_get_contents('php://input') ?? '';
        if (!empty($rawInput)) {
            $data .= $rawInput;
        }
        
        return $data;
    }
    
    /**
     * Obtenir la clé de rate limiting
     */
    private function getRateLimitKey(string $ip, string $period): string
    {
        $clientIp = $this->getClientIp();
        $userId = $GLOBALS['CURRENT_USER']['sub'] ?? 'anonymous';
        return "rate_limit:{$ip}:{$userId}:{$period}";
    }
    
    /**
     * Obtenir le début de la fenêtre temporelle
     */
    private function getWindowStart(int $currentTime, string $period): int
    {
        return match ($period) {
            'minute' => $currentTime - ($currentTime % 60),
            'hour' => $currentTime - ($currentTime % 3600),
            'day' => $currentTime - ($currentTime % 86400),
            default => $currentTime
        };
    }
    
    /**
     * Obtenir le délai avant nouvelle tentative
     */
    private function getRetryAfter(int $currentTime, int $windowStart, string $period): int
    {
        return match ($period) {
            'minute' => 60 - ($currentTime - $windowStart),
            'hour' => 3600 - ($currentTime - $windowStart),
            'day' => 86400 - ($currentTime - $windowStart),
            default => 60
        };
    }
    
    /**
     * Nettoyer les anciens compteurs de rate limiting
     */
    private function cleanupRateLimits(int $currentTime): void
    {
        foreach ($this->rateLimits as $key => $data) {
            if ($data['window_start'] < $currentTime - 86400) { // 24h
                unset($this->rateLimits[$key]);
            }
        }
    }
    
    /**
     * Configuration par défaut
     */
    private function getDefaultConfig(): array
    {
        return [
            'cors' => [
                'allowed_origins' => ['*'], // TODO: Configurer selon l'environnement
                'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'],
                'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],
                'max_age' => 86400,
                'credentials' => true
            ],
            'rate_limiting' => [
                'enabled' => true,
                'minute' => 60,
                'hour' => 1000,
                'day' => 10000
            ],
            'blocked_ips' => [],
            'suspicious_user_agents' => [],
            'injection_patterns' => [],
            'protected_paths' => ['/api/'],
            'route_permissions' => [
                '/api/transactions' => 'write',
                '/api/accounts' => 'write',
                '/api/third-parties' => 'write',
                '/api/admin' => 'admin'
            ],
            'security_headers' => [
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'DENY',
                'X-XSS-Protection' => '1; mode=block',
                'Referrer-Policy' => 'strict-origin-when-cross-origin',
                'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'"
            ]
        ];
    }
}