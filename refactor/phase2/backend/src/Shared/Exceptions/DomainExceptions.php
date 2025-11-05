<?php

declare(strict_types=1);

namespace Yamo\Shared\Exceptions;

/**
 * Exception pour les erreurs de base de données
 */
class DatabaseException extends YamoException
{
    public static function connectionFailed(string $details = ''): self
    {
        return new self(
            "Échec de la connexion à la base de données" . ($details ? ": {$details}" : ""),
            503
        );
    }

    public static function queryFailed(string $query, string $error): self
    {
        return new self(
            "Échec de l'exécution de la requête: {$error}",
            500,
            null,
            ['query' => $query, 'error' => $error]
        );
    }

    public static function transactionFailed(string $reason): self
    {
        return new self(
            "Échec de la transaction: {$reason}",
            500,
            null,
            ['reason' => $reason]
        );
    }
}

/**
 * Exception pour les erreurs de validation
 */
class ValidationException extends YamoException
{
    private array $errors = [];

    public static function withErrors(array $errors): self
    {
        $instance = new self("Erreurs de validation détectées");
        $instance->errors = $errors;
        $instance->addContext(['validation_errors' => $errors]);
        return $instance;
    }

    public static function invalidField(string $field, string $reason): self
    {
        return new self(
            "Champ '{$field}' invalide: {$reason}",
            400,
            null,
            ['field' => $field, 'reason' => $reason]
        );
    }

    public static function requiredField(string $field): self
    {
        return new self(
            "Le champ '{$field}' est requis",
            400,
            null,
            ['field' => $field]
        );
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

/**
 * Exception pour les erreurs métier
 */
class DomainException extends YamoException
{
    public static function entityNotFound(string $entityType, string $identifier): self
    {
        return new self(
            "{$entityType} avec l'identifiant '{$identifier}' non trouvé",
            404,
            null,
            ['entity_type' => $entityType, 'identifier' => $identifier]
        );
    }

    public static function businessRuleViolation(string $rule, string $details = ''): self
    {
        return new self(
            "Violation de règle métier '{$rule}'" . ($details ? ": {$details}" : ""),
            422,
            null,
            ['rule' => $rule, 'details' => $details]
        );
    }

    public static function insufficientBalance(float $required, float $available): self
    {
        return new self(
            "Solde insuffisant. Requis: {$required}, Disponible: {$available}",
            422,
            null,
            ['required' => $required, 'available' => $available]
        );
    }
}

/**
 * Exception pour les erreurs d'autorisation
 */
class AuthorizationException extends YamoException
{
    public static function accessDenied(string $resource, string $action): self
    {
        return new self(
            "Accès refusé pour l'action '{$action}' sur la ressource '{$resource}'",
            403,
            null,
            ['resource' => $resource, 'action' => $action]
        );
    }

    public static function invalidCredentials(): self
    {
        return new self("Identifiants invalides", 401);
    }

    public static function tokenExpired(): self
    {
        return new self("Token d'authentification expiré", 401);
    }
}

/**
 * Exception pour les erreurs de configuration
 */
class ConfigurationException extends YamoException
{
    public static function missingConfig(string $key): self
    {
        return new self(
            "Configuration manquante: {$key}",
            500,
            null,
            ['config_key' => $key]
        );
    }

    public static function invalidConfig(string $key, string $reason): self
    {
        return new self(
            "Configuration invalide pour '{$key}': {$reason}",
            500,
            null,
            ['config_key' => $key, 'reason' => $reason]
        );
    }
}