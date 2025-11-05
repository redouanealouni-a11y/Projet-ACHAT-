<?php

declare(strict_types=1);

namespace Yamo\Shared\Exceptions;

/**
 * Exception pour les erreurs d'autorisation
 */
class AuthorizationException extends \Exception
{
    private string $permission;
    private array $userContext = [];
    
    public function __construct(
        string $message = 'Erreur d\'autorisation',
        string $permission = '',
        array $userContext = [],
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->permission = $permission;
        $this->userContext = $userContext;
    }
    
    /**
     * Obtenir la permission requise
     */
    public function getPermission(): string
    {
        return $this->permission;
    }
    
    /**
     * Obtenir le contexte utilisateur
     */
    public function getUserContext(): array
    {
        return $this->userContext;
    }
    
    /**
     * Créer une exception pour permission insuffisante
     */
    public static function insufficientPermission(string $permission, array $userContext = []): self
    {
        return new self(
            "Permission insuffisante: $permission",
            $permission,
            $userContext,
            2001
        );
    }
    
    /**
     * Créer une exception pour accès interdit
     */
    public static function accessDenied(string $resource = '', array $userContext = []): self
    {
        $message = 'Accès refusé';
        if ($resource) {
            $message .= " à la ressource: $resource";
        }
        
        return new self($message, '', $userContext, 2002);
    }
    
    /**
     * Créer une exception pour rôle insuffisant
     */
    public static function insufficientRole(string $requiredRole, string $userRole, array $userContext = []): self
    {
        return new self(
            "Rôle insuffisant. Requis: $requiredRole, Utilisateur: $userRole",
            '',
            array_merge($userContext, ['required_role' => $requiredRole, 'user_role' => $userRole]),
            2003
        );
    }
    
    /**
     * Créer une exception pour méthode non autorisée
     */
    public static function methodNotAllowed(string $method, string $resource): self
    {
        return new self(
            "Méthode $method non autorisée sur $resource",
            '',
            ['method' => $method, 'resource' => $resource],
            2004
        );
    }
}