<?php

declare(strict_types=1);

namespace Yamo\Shared\Exceptions;

/**
 * Exception pour les erreurs d'authentification
 */
class AuthenticationException extends \Exception
{
    private array $context = [];
    
    public function __construct(
        string $message = 'Erreur d\'authentification',
        int $code = 0,
        \Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }
    
    /**
     * Obtenir le contexte de l'erreur
     */
    public function getContext(): array
    {
        return $this->context;
    }
    
    /**
     * Créer une exception pour token invalide
     */
    public static function invalidToken(string $reason = 'Token invalide'): self
    {
        return new self(
            "Token d'authentification invalide: $reason",
            1001
        );
    }
    
    /**
     * Créer une exception pour token expiré
     */
    public static function tokenExpired(): self
    {
        return new self(
            'Le token d\'authentification a expiré',
            1002
        );
    }
    
    /**
     * Créer une exception pour token manquant
     */
    public static function missingToken(): self
    {
        return new self(
            'Token d\'authentification requis',
            1003
        );
    }
    
    /**
     * Créer une exception pour token révoqué
     */
    public static function revokedToken(): self
    {
        return new self(
            'Le token d\'authentification a été révoqué',
            1004
        );
    }
}