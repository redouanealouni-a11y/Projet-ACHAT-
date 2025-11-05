<?php

declare(strict_types=1);

namespace Yamo\Domain\ValueObjects;

use Yamo\Shared\Exceptions\ValidationException;
use JsonSerializable;

/**
 * Value Object pour les identifiants UUID
 */
class Uuid implements JsonSerializable
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    /**
     * Génère un nouvel UUID v4
     */
    public static function generate(): self
    {
        if (function_exists('uuid_create')) {
            return new self(uuid_create(UUID_TYPE_RANDOM));
        }
        
        // Fallback manuel si uuid_create n'est pas disponible
        return new self(sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        ));
    }

    /**
     * Crée à partir d'un string existant
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Obtient la valeur string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Obtient la valeur string (alias)
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Vérifie l'égalité avec un autre UUID
     */
    public function equals(Uuid $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Valide le format UUID
     */
    private function validate(string $value): void
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value)) {
            throw ValidationException::invalidField('uuid', 'Format UUID invalide');
        }
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

/**
 * Value Object pour les montants
 */
class Amount implements JsonSerializable
{
    private readonly float $value;
    private readonly int $precision;

    public function __construct(float $value, int $precision = 2)
    {
        $this->validate($value, $precision);
        $this->value = round($value, $precision);
        $this->precision = $precision;
    }

    /**
     * Crée un montant à partir d'un string
     */
    public static function fromString(string $value, int $precision = 2): self
    {
        $floatValue = (float) str_replace(',', '.', $value);
        return new self($floatValue, $precision);
    }

    /**
     * Crée un montant zéro
     */
    public static function zero(int $precision = 2): self
    {
        return new self(0.0, $precision);
    }

    public function getValue(): float
    {
        return $this->value;
    }

    public function getPrecision(): int
    {
        return $this->precision;
    }

    /**
     * Additionne deux montants
     */
    public function add(Amount $other): self
    {
        $maxPrecision = max($this->precision, $other->precision);
        return new self($this->value + $other->value, $maxPrecision);
    }

    /**
     * Soustrait un montant
     */
    public function subtract(Amount $other): self
    {
        $maxPrecision = max($this->precision, $other->precision);
        return new self($this->value - $other->value, $maxPrecision);
    }

    /**
     * Multiplie par un facteur
     */
    public function multiply(float $factor): self
    {
        return new self($this->value * $factor, $this->precision);
    }

    /**
     * Vérifie si le montant est positif
     */
    public function isPositive(): bool
    {
        return $this->value > 0;
    }

    /**
     * Vérifie si le montant est négatif
     */
    public function isNegative(): bool
    {
        return $this->value < 0;
    }

    /**
     * Vérifie si le montant est zéro
     */
    public function isZero(): bool
    {
        return abs($this->value) < (1 / pow(10, $this->precision));
    }

    /**
     * Compare avec un autre montant
     */
    public function equals(Amount $other): bool
    {
        $precision = max($this->precision, $other->precision);
        return round($this->value, $precision) === round($other->value, $precision);
    }

    /**
     * Vérifie si supérieur à un autre montant
     */
    public function isGreaterThan(Amount $other): bool
    {
        return $this->value > $other->value;
    }

    /**
     * Vérifie si inférieur à un autre montant
     */
    public function isLessThan(Amount $other): bool
    {
        return $this->value < $other->value;
    }

    /**
     * Formate le montant pour affichage
     */
    public function format(string $currency = '€', string $locale = 'fr_FR'): string
    {
        return number_format($this->value, $this->precision, ',', ' ') . ' ' . $currency;
    }

    private function validate(float $value, int $precision): void
    {
        if ($precision < 0 || $precision > 8) {
            throw ValidationException::invalidField('amount.precision', 'La précision doit être entre 0 et 8');
        }
        
        if (!is_finite($value)) {
            throw ValidationException::invalidField('amount', 'Le montant doit être un nombre fini');
        }
    }

    public function jsonSerialize(): float
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}

/**
 * Value Object pour les descriptions
 */
class Description implements JsonSerializable
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = trim($value);
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(Description $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Vérifie si la description contient un terme
     */
    public function contains(string $term, bool $caseSensitive = false): bool
    {
        $haystack = $caseSensitive ? $this->value : strtolower($this->value);
        $needle = $caseSensitive ? $term : strtolower($term);
        
        return str_contains($haystack, $needle);
    }

    /**
     * Tronque la description
     */
    public function truncate(int $length, string $suffix = '...'): self
    {
        if (strlen($this->value) <= $length) {
            return $this;
        }
        
        return new self(substr($this->value, 0, $length - strlen($suffix)) . $suffix);
    }

    private function validate(string $value): void
    {
        $trimmed = trim($value);
        
        if (empty($trimmed)) {
            throw ValidationException::requiredField('description');
        }
        
        if (strlen($trimmed) < 3) {
            throw ValidationException::invalidField('description', 'Doit contenir au moins 3 caractères');
        }
        
        if (strlen($trimmed) > 500) {
            throw ValidationException::invalidField('description', 'Ne peut pas dépasser 500 caractères');
        }
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

/**
 * Value Object pour les dates
 */
class TransactionDate implements JsonSerializable
{
    private readonly \DateTimeImmutable $value;

    public function __construct(\DateTimeImmutable $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    /**
     * Crée à partir d'un string
     */
    public static function fromString(string $date, string $format = 'Y-m-d'): self
    {
        $dateTime = \DateTimeImmutable::createFromFormat($format, $date);
        
        if ($dateTime === false) {
            throw ValidationException::invalidField('date', "Format de date invalide: {$date}");
        }
        
        return new self($dateTime);
    }

    /**
     * Crée la date du jour
     */
    public static function today(): self
    {
        return new self(new \DateTimeImmutable());
    }

    /**
     * Crée à partir d'un timestamp
     */
    public static function fromTimestamp(int $timestamp): self
    {
        return new self((new \DateTimeImmutable())->setTimestamp($timestamp));
    }

    public function getValue(): \DateTimeImmutable
    {
        return $this->value;
    }

    /**
     * Formate la date
     */
    public function format(string $format = 'Y-m-d'): string
    {
        return $this->value->format($format);
    }

    /**
     * Vérifie l'égalité
     */
    public function equals(TransactionDate $other): bool
    {
        return $this->value->format('Y-m-d') === $other->value->format('Y-m-d');
    }

    /**
     * Vérifie si c'est après une autre date
     */
    public function isAfter(TransactionDate $other): bool
    {
        return $this->value > $other->value;
    }

    /**
     * Vérifie si c'est avant une autre date
     */
    public function isBefore(TransactionDate $other): bool
    {
        return $this->value < $other->value;
    }

    /**
     * Vérifie si c'est aujourd'hui
     */
    public function isToday(): bool
    {
        return $this->format() === (new \DateTimeImmutable())->format('Y-m-d');
    }

    /**
     * Ajoute des jours
     */
    public function addDays(int $days): self
    {
        return new self($this->value->add(new \DateInterval("P{$days}D")));
    }

    /**
     * Soustrait des jours
     */
    public function subtractDays(int $days): self
    {
        return new self($this->value->sub(new \DateInterval("P{$days}D")));
    }

    private function validate(\DateTimeImmutable $value): void
    {
        $minDate = new \DateTimeImmutable('1900-01-01');
        $maxDate = new \DateTimeImmutable('+1 year');
        
        if ($value < $minDate) {
            throw ValidationException::invalidField('date', 'Date trop ancienne (avant 1900)');
        }
        
        if ($value > $maxDate) {
            throw ValidationException::invalidField('date', 'Date trop future (plus d\'un an)');
        }
    }

    public function jsonSerialize(): string
    {
        return $this->format('Y-m-d');
    }

    public function __toString(): string
    {
        return $this->format('Y-m-d');
    }
}