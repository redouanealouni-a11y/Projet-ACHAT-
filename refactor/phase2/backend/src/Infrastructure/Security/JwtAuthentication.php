<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Security;

use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Infrastructure\Logging\Logger;
use Yamo\Shared\Exceptions\AuthenticationException;
use Yamo\Shared\Exceptions\AuthorizationException;

/**
 * Système d'authentification JWT pour YAMO Backend
 * Gère l'authentification des utilisateurs via tokens JWT
 */
class JwtAuthentication
{
    private ServiceContainer $container;
    private Logger $logger;
    private array $config;
    private string $secretKey;
    private int $tokenExpiry;
    private int $refreshTokenExpiry;
    
    public function __construct(
        ServiceContainer $container,
        Logger $logger,
        array $config = []
    ) {
        $this->container = $container;
        $this->logger = $logger;
        $this->config = array_merge($this->getDefaultConfig(), $config);
        $this->secretKey = $this->config['secret_key'] ?? 'yamo_secure_key_2025';
        $this->tokenExpiry = $this->config['token_expiry'] ?? 3600; // 1 hour
        $this->refreshTokenExpiry = $this->config['refresh_token_expiry'] ?? 2592000; // 30 days
    }
    
    /**
     * Générer un token JWT pour un utilisateur
     */
    public function generateToken(array $userData): array
    {
        $now = time();
        $tokenId = bin2hex(random_bytes(16));
        
        // Payload du token
        $payload = [
            'jti' => $tokenId,
            'iss' => 'yamo-backend',
            'aud' => 'yamo-api',
            'iat' => $now,
            'exp' => $now + $this->tokenExpiry,
            'sub' => $userData['id'] ?? 'unknown',
            'username' => $userData['username'] ?? '',
            'role' => $userData['role'] ?? 'user',
            'permissions' => $userData['permissions'] ?? [],
            'ip' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
        
        // Générer le token JWT
        $jwt = $this->encode($payload);
        
        // Générer le refresh token
        $refreshPayload = [
            'jti' => bin2hex(random_bytes(16)),
            'sub' => $payload['sub'],
            'type' => 'refresh',
            'iat' => $now,
            'exp' => $now + $this->refreshTokenExpiry
        ];
        
        $refreshToken = $this->encode($refreshPayload);
        
        // Log de génération de token
        $this->logger->info("JWT token generated", [
            'user_id' => $payload['sub'],
            'username' => $payload['username'],
            'role' => $payload['role'],
            'token_id' => $tokenId
        ]);
        
        return [
            'access_token' => $jwt,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->tokenExpiry,
            'expires_at' => date('Y-m-d H:i:s', $now + $this->tokenExpiry)
        ];
    }
    
    /**
     * Valider et décoder un token JWT
     */
    public function validateToken(string $token): array
    {
        try {
            $payload = $this->decode($token);
            
            // Vérifications de sécurité
            $this->validateTokenSecurity($payload);
            
            return $payload;
            
        } catch (\Exception $e) {
            $this->logger->warning("JWT token validation failed", [
                'error' => $e->getMessage(),
                'token' => substr($token, 0, 50) . '...'
            ]);
            
            throw new AuthenticationException('Token invalide ou expiré');
        }
    }
    
    /**
     * Rafraîchir un token
     */
    public function refreshToken(string $refreshToken): array
    {
        try {
            $payload = $this->decode($refreshToken);
            
            // Vérifier que c'est un refresh token
            if (($payload['type'] ?? '') !== 'refresh') {
                throw new AuthenticationException('Token invalide');
            }
            
            // Vérifier la date d'expiration
            if (($payload['exp'] ?? 0) < time()) {
                throw new AuthenticationException('Refresh token expiré');
            }
            
            // Récupérer les données utilisateur
            $userData = $this->getUserData($payload['sub'] ?? '');
            
            if (!$userData) {
                throw new AuthenticationException('Utilisateur non trouvé');
            }
            
            // Générer un nouveau token
            return $this->generateToken($userData);
            
        } catch (\Exception $e) {
            $this->logger->warning("Token refresh failed", [
                'error' => $e->getMessage()
            ]);
            
            throw new AuthenticationException('Impossible de rafraîchir le token');
        }
    }
    
    /**
     * Révoquer un token (blacklist)
     */
    public function revokeToken(string $token): void
    {
        try {
            $payload = $this->decode($token);
            $this->addToBlacklist($payload['jti'], $payload['exp'] ?? time() + 3600);
            
            $this->logger->info("Token revoked", [
                'token_id' => $payload['jti'],
                'user_id' => $payload['sub'] ?? 'unknown'
            ]);
            
        } catch (\Exception $e) {
            $this->logger->warning("Token revocation failed", [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Encoder un payload en JWT
     */
    private function encode(array $payload): string
    {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $this->secretKey, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Décoder un token JWT
     */
    private function decode(string $token): array
    {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            throw new \InvalidArgumentException('Format de token invalide');
        }
        
        $header = $parts[0];
        $payload = $parts[1];
        $signature = $parts[2];
        
        // Vérifier la signature
        $validSignature = hash_hmac('sha256', $header . "." . $payload, $this->secretKey, true);
        $validBase64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($validSignature));
        
        if (!hash_equals($signature, $validBase64Signature)) {
            throw new \InvalidArgumentException('Signature invalide');
        }
        
        // Vérifier la blacklist
        $payloadData = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $payload)), true);
        $this->checkBlacklist($payloadData['jti'] ?? '');
        
        return $payloadData;
    }
    
    /**
     * Valider la sécurité du token
     */
    private function validateTokenSecurity(array $payload): void
    {
        // Vérifier l'expiration
        if (($payload['exp'] ?? 0) < time()) {
            throw new AuthenticationException('Token expiré');
        }
        
        // Vérifier le issuer
        if (($payload['iss'] ?? '') !== 'yamo-backend') {
            throw new AuthenticationException('Issuer invalide');
        }
        
        // Vérifier l'audience
        if (($payload['aud'] ?? '') !== 'yamo-api') {
            throw new AuthenticationException('Audience invalide');
        }
        
        // Vérifier l'IP si configurée
        if (isset($payload['ip']) && $payload['ip'] !== '') {
            $clientIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
            if ($clientIp !== $payload['ip'] && !$this->isTrustedProxy($clientIp)) {
                throw new AuthenticationException('Adresse IP non autorisée');
            }
        }
        
        // Vérifier l'user agent si configuré
        if (isset($payload['user_agent']) && $payload['user_agent'] !== '') {
            $clientUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            if ($clientUserAgent !== $payload['user_agent']) {
                throw new AuthenticationException('User agent non autorisé');
            }
        }
    }
    
    /**
     * Ajouter un token à la blacklist
     */
    private function addToBlacklist(string $tokenId, int $expiresAt): void
    {
        // Dans une implémentation de production, utiliser Redis ou base de données
        $cacheKey = "blacklisted_token:" . $tokenId;
        
        // Pour l'instant, stocker en session (à remplacer par Redis en production)
        if (!isset($_SESSION['blacklisted_tokens'])) {
            $_SESSION['blacklisted_tokens'] = [];
        }
        
        $_SESSION['blacklisted_tokens'][$tokenId] = $expiresAt;
        
        // Nettoyer les tokens expirés
        $this->cleanupBlacklist();
    }
    
    /**
     * Vérifier si un token est dans la blacklist
     */
    private function checkBlacklist(string $tokenId): void
    {
        if (isset($_SESSION['blacklisted_tokens'][$tokenId])) {
            if ($_SESSION['blacklisted_tokens'][$tokenId] > time()) {
                throw new AuthenticationException('Token révoqué');
            } else {
                unset($_SESSION['blacklisted_tokens'][$tokenId]);
            }
        }
    }
    
    /**
     * Nettoyer la blacklist
     */
    private function cleanupBlacklist(): void
    {
        if (isset($_SESSION['blacklisted_tokens'])) {
            $_SESSION['blacklisted_tokens'] = array_filter(
                $_SESSION['blacklisted_tokens'],
                fn($expiresAt) => $expiresAt > time()
            );
        }
    }
    
    /**
     * Vérifier si une IP est un proxy de confiance
     */
    private function isTrustedProxy(string $ip): bool
    {
        $trustedProxies = $this->config['trusted_proxies'] ?? ['127.0.0.1', '::1'];
        return in_array($ip, $trustedProxies, true);
    }
    
    /**
     * Récupérer les données utilisateur
     */
    private function getUserData(string $userId): ?array
    {
        // Dans une implémentation réelle, récupérer depuis la base de données
        // Pour la démo, utiliser des données fictives
        
        if ($userId === 'admin') {
            return [
                'id' => 'admin',
                'username' => 'admin',
                'role' => 'admin',
                'permissions' => ['read', 'write', 'delete', 'admin']
            ];
        }
        
        if ($userId === 'user') {
            return [
                'id' => 'user',
                'username' => 'user',
                'role' => 'user',
                'permissions' => ['read', 'write']
            ];
        }
        
        return null;
    }
    
    /**
     * Configuration par défaut
     */
    private function getDefaultConfig(): array
    {
        return [
            'secret_key' => 'yamo_secure_key_2025',
            'token_expiry' => 3600,
            'refresh_token_expiry' => 2592000,
            'trusted_proxies' => ['127.0.0.1', '::1']
        ];
    }
    
    /**
     * Middleware d'authentification
     */
    public function authenticate(): array
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (empty($authHeader)) {
            throw new AuthenticationException('Token d\'authentification requis');
        }
        
        if (!str_starts_with($authHeader, 'Bearer ')) {
            throw new AuthenticationException('Format de token invalide');
        }
        
        $token = substr($authHeader, 7);
        
        return $this->validateToken($token);
    }
    
    /**
     * Vérifier les permissions
     */
    public function checkPermission(array $userData, string $permission): void
    {
        $userPermissions = $userData['permissions'] ?? [];
        
        if (!in_array($permission, $userPermissions, true) && !in_array('admin', $userPermissions, true)) {
            $this->logger->warning("Permission denied", [
                'user_id' => $userData['sub'] ?? 'unknown',
                'permission' => $permission,
                'user_permissions' => $userPermissions
            ]);
            
            throw new AuthorizationException("Permission $permission non accordée");
        }
    }
}