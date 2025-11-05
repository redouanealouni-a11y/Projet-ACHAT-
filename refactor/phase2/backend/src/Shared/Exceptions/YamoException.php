<?php

declare(strict_types=1);

namespace Yamo\Shared\Exceptions;

use Exception;
use Throwable;

/**
 * Exception de base pour toutes les exceptions YAMO
 */
abstract class YamoException extends Exception
{
    protected array $context = [];

    public function __construct(
        string $message = "",
        int $code = 0,
        ?Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    /**
     * Obtient le contexte de l'exception
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Ajoute du contexte à l'exception
     */
    public function addContext(array $context): self
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    /**
     * Convertit l'exception en tableau pour les logs
     */
    public function toArray(): array
    {
        return [
            'type' => static::class,
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'context' => $this->getContext(),
            'trace' => $this->getTraceAsString()
        ];
    }
}