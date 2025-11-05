<?php

declare(strict_types=1);

namespace Yamo\Domain\ValueObjects;

use Yamo\Shared\Exceptions\ValidationException;
use JsonSerializable;

/**
 * Value Object pour la raison sociale d'un tiers
 */
class ThirdPartyName implements JsonSerializable
{
    private readonly string $value;
    private const MAX_LENGTH = 200;
    private const MIN_LENGTH = 2;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = trim($value);
    }

    /**
     * Crée à partir d'une chaîne avec validation complète
     */
    public static function fromString(string $value): self
    {
        if (empty(trim($value))) {
            throw ValidationException::invalidField('third_party_name', 'La raison sociale ne peut pas être vide');
        }
        return new self($value);
    }

    /**
     * Valide la raison sociale
     */
    private function validate(string $value): void
    {
        // Longueur
        if (strlen($value) < self::MIN_LENGTH) {
            throw ValidationException::invalidField(
                'third_party_name',
                "La raison sociale doit faire au moins " . self::MIN_LENGTH . " caractères"
            );
        }

        if (strlen($value) > self::MAX_LENGTH) {
            throw ValidationException::invalidField(
                'third_party_name',
                "La raison sociale ne peut pas dépasser " . self::MAX_LENGTH . " caractères"
            );
        }

        // Caractères de base interdits
        if (preg_match('/[<>&`]/', $value)) {
            throw ValidationException::invalidField(
                'third_party_name',
                "La raison sociale contient des caractères interdits"
            );
        }
    }

    /**
     * Obtient la valeur string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Vérifie l'égalité avec une autre ThirdPartyName
     */
    public function equals(ThirdPartyName $other): bool
    {
        return strtolower($this->value) === strtolower($other->value);
    }

    /**
     * Vérifie si le nom commence par un terme donné
     */
    public function startsWith(string $prefix): bool
    {
        return stripos($this->value, $prefix) === 0;
    }

    /**
     * Vérifie si le nom contient un terme
     */
    public function contains(string $term): bool
    {
        return stripos($this->value, $term) !== false;
    }

    /**
     * Extrait les initiales de la raison sociale
     */
    public function getInitials(): string
    {
        $words = explode(' ', $this->value);
        $initials = '';
        
        foreach (array_slice($words, 0, 3) as $word) {
            if (!empty(trim($word))) {
                $initials .= strtoupper(substr(trim($word), 0, 1));
            }
        }
        
        return $initials ?: 'XXX';
    }

    /**
     * Obtient une version tronquée pour l'affichage
     */
    public function getTruncated(int $maxLength = 50): string
    {
        if (strlen($this->value) <= $maxLength) {
            return $this->value;
        }

        return substr($this->value, 0, $maxLength - 3) . '...';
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
 * Value Object pour le code d'un tiers
 */
class ThirdPartyCode implements JsonSerializable
{
    private readonly string $value;
    private const PATTERN = '/^[A-Z0-9]{3,20}$/';

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = strtoupper(trim($value));
    }

    /**
     * Crée à partir d'une chaîne avec validation
     */
    public static function fromString(string $value): self
    {
        if (empty(trim($value))) {
            throw ValidationException::invalidField('third_party_code', 'Le code ne peut pas être vide');
        }
        return new self($value);
    }

    /**
     * Génère un code basé sur le type et les initiales
     */
    public static function generateFrom(string $type, string $initials, int $counter = 1): self
    {
        $prefix = strtoupper(substr($type, 0, 3));
        $initials = strtoupper(substr($initials, 0, 3));
        $code = $prefix . '-' . $initials . '-' . str_pad((string)$counter, 3, '0', STR_PAD_LEFT);
        
        return new self($code);
    }

    private function validate(string $value): void
    {
        $value = trim($value);
        
        if (empty($value)) {
            throw ValidationException::invalidField('third_party_code', 'Le code ne peut pas être vide');
        }

        if (!preg_match(self::PATTERN, $value)) {
            throw ValidationException::invalidField(
                'third_party_code',
                'Le code doit contenir uniquement des lettres et chiffres (3-20 caractères)'
            );
        }
    }

    /**
     * Obtient la valeur string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Extrait le préfixe du type
     */
    public function getTypePrefix(): string
    {
        return substr($this->value, 0, 3);
    }

    /**
     * Extrait les initiales
     */
    public function getInitials(): string
    {
        if (strpos($this->value, '-') !== false) {
            $parts = explode('-', $this->value);
            return $parts[1] ?? '';
        }
        return substr($this->value, 3, 3);
    }

    /**
     * Extrait le compteur
     */
    public function getCounter(): ?int
    {
        if (strpos($this->value, '-') !== false) {
            $parts = explode('-', $this->value);
            if (isset($parts[2])) {
                return (int) $parts[2];
            }
        }
        return null;
    }

    public function equals(ThirdPartyCode $other): bool
    {
        return $this->value === $other->value;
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
 * Value Object pour le type de tiers
 */
class ThirdPartyType implements JsonSerializable
{
    public const CLIENT = 'client';
    public const SUPPLIER = 'fournisseur';
    public const BOTH = 'les_deux';

    public const VALID_TYPES = [
        self::CLIENT,
        self::SUPPLIER,
        self::BOTH,
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function client(): self
    {
        return new self(self::CLIENT);
    }

    public static function supplier(): self
    {
        return new self(self::SUPPLIER);
    }

    public static function both(): self
    {
        return new self(self::BOTH);
    }

    private function validate(string $value): void
    {
        if (!in_array($value, self::VALID_TYPES)) {
            throw ValidationException::invalidField(
                'third_party_type',
                'Type de tiers invalide. Types valides: ' . implode(', ', self::VALID_TYPES)
            );
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Vérifie si c'est un client
     */
    public function isClient(): bool
    {
        return $this->value === self::CLIENT;
    }

    /**
     * Vérifie si c'est un fournisseur
     */
    public function isSupplier(): bool
    {
        return $this->value === self::SUPPLIER;
    }

    /**
     * Vérifie si c'est les deux
     */
    public function isBoth(): bool
    {
        return $this->value === self::BOTH;
    }

    /**
     * Obtient le libellé pour affichage
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::CLIENT => 'Client',
            self::SUPPLIER => 'Fournisseur',
            self::BOTH => 'Client & Fournisseur',
            default => $this->value,
        };
    }

    /**
     * Obtient l'icône associée
     */
    public function getIcon(): string
    {
        return match ($this->value) {
            self::CLIENT => '👥',
            self::SUPPLIER => '🏢',
            self::BOTH => '🔄',
            default => '🏷️',
        };
    }

    /**
     * Obtient la couleur CSS
     */
    public function getColor(): string
    {
        return match ($this->value) {
            self::CLIENT => 'blue',
            self::SUPPLIER => 'green',
            self::BOTH => 'purple',
            default => 'gray',
        };
    }

    public function equals(ThirdPartyType $other): bool
    {
        return $this->value === $other->value;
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
 * Value Object pour l'adresse
 */
class Address implements JsonSerializable
{
    private readonly ?string $line1;
    private readonly ?string $line2;
    private readonly ?string $postalCode;
    private readonly ?string $city;
    private readonly ?string $country;
    private readonly ?string $region; // pour wilaya/région

    public function __construct(
        ?string $line1 = null,
        ?string $line2 = null,
        ?string $postalCode = null,
        ?string $city = null,
        ?string $country = null,
        ?string $region = null
    ) {
        $this->line1 = $line1 ? trim($line1) : null;
        $this->line2 = $line2 ? trim($line2) : null;
        $this->postalCode = $postalCode ? trim($postalCode) : null;
        $this->city = $city ? trim($city) : null;
        $this->country = $country ?: 'France';
        $this->region = $region ? trim($region) : null;
    }

    /**
     * Crée une adresse complète
     */
    public static function create(
        string $line1,
        ?string $line2 = null,
        ?string $postalCode = null,
        ?string $city = null,
        ?string $country = 'France',
        ?string $region = null
    ): self {
        return new self($line1, $line2, $postalCode, $city, $country, $region);
    }

    /**
     * Crée une adresse vide
     */
    public static function createEmpty(): self
    {
        return new self();
    }

    /**
     * Vérifie si l'adresse a des informations
     */
    public function hasInfo(): bool
    {
        return $this->line1 !== null || $this->city !== null;
    }

    /**
     * Obtient l'adresse formatée pour affichage
     */
    public function getFormatted(): string
    {
        $lines = [];
        
        if ($this->line1) $lines[] = $this->line1;
        if ($this->line2) $lines[] = $this->line2;
        
        $cityLine = '';
        if ($this->postalCode) $cityLine .= $this->postalCode . ' ';
        if ($this->city) $cityLine .= $this->city;
        
        if ($cityLine) $lines[] = trim($cityLine);
        
        if ($this->region && $this->country === 'France') {
            $lines[] = $this->region;
        } elseif ($this->country && $this->country !== 'France') {
            $lines[] = $this->country;
        }

        return implode("\n", $lines);
    }

    /**
     * Obtient une version compacte pour liste
     */
    public function getCompact(): string
    {
        $parts = [];
        
        if ($this->line1) $parts[] = $this->line1;
        if ($this->city) {
            $cityPart = $this->city;
            if ($this->postalCode) {
                $cityPart = $this->postalCode . ' ' . $cityPart;
            }
            $parts[] = $cityPart;
        }

        return implode(' • ', $parts);
    }

    /**
     * Vérifie si c'est une adresse française
     */
    public function isFrench(): bool
    {
        return $this->country === 'France';
    }

    public function getLine1(): ?string { return $this->line1; }
    public function getLine2(): ?string { return $this->line2; }
    public function getPostalCode(): ?string { return $this->postalCode; }
    public function getCity(): ?string { return $this->city; }
    public function getCountry(): ?string { return $this->country; }
    public function getRegion(): ?string { return $this->region; }

    public function equals(Address $other): bool
    {
        return $this->line1 === $other->line1 &&
               $this->line2 === $other->line2 &&
               $this->postalCode === $other->postalCode &&
               $this->city === $other->city &&
               $this->country === $other->country &&
               $this->region === $other->region;
    }

    public function jsonSerialize(): array
    {
        return [
            'line1' => $this->line1,
            'line2' => $this->line2,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'region' => $this->region,
        ];
    }

    public function __toString(): string
    {
        return $this->getFormatted();
    }
}

/**
 * Value Object pour les informations de contact
 */
class ContactInfo implements JsonSerializable
{
    private readonly ?string $name; // nom de contact
    private readonly ?string $firstName; // prénom de contact
    private readonly ?string $position; // fonction/poste
    private readonly ?string $phone; // téléphone
    private readonly ?string $mobile; // mobile
    private readonly ?string $email; // email
    private readonly ?string $website; // site web

    public function __construct(
        ?string $name = null,
        ?string $firstName = null,
        ?string $position = null,
        ?string $phone = null,
        ?string $mobile = null,
        ?string $email = null,
        ?string $website = null
    ) {
        $this->name = $name ? trim($name) : null;
        $this->firstName = $firstName ? trim($firstName) : null;
        $this->position = $position ? trim($position) : null;
        $this->phone = $phone ? self::formatPhone($phone) : null;
        $this->mobile = $mobile ? self::formatPhone($mobile) : null;
        $this->email = $email ? self::validateEmail($email) : null;
        $this->website = $website ? self::formatWebsite($website) : null;
    }

    /**
     * Crée avec toutes les informations de contact
     */
    public static function create(
        ?string $name = null,
        ?string $firstName = null,
        ?string $position = null,
        ?string $phone = null,
        ?string $mobile = null,
        ?string $email = null,
        ?string $website = null
    ): self {
        return new self($name, $firstName, $position, $phone, $mobile, $email, $website);
    }

    /**
     * Crée un contact vide
     */
    public static function createEmpty(): self
    {
        return new self();
    }

    private static function formatPhone(string $phone): string
    {
        // Enlève tous les caractères non numériques sauf + au début
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        // Format français basique
        if (preg_match('/^(\+33|0)[1-9](\d{8})$/', $phone, $matches)) {
            if ($matches[1] === '+33') {
                return '+33 ' . substr($matches[2], 0, 1) . ' ' . 
                       substr($matches[2], 1, 2) . ' ' . 
                       substr($matches[2], 3, 2) . ' ' . 
                       substr($matches[2], 5, 2) . ' ' . 
                       substr($matches[2], 7, 2);
            } else {
                return '0' . substr($matches[2], 0, 1) . ' ' . 
                       substr($matches[2], 1, 2) . ' ' . 
                       substr($matches[2], 3, 2) . ' ' . 
                       substr($matches[2], 5, 2) . ' ' . 
                       substr($matches[2], 7, 2);
            }
        }

        return $phone;
    }

    private static function validateEmail(string $email): string
    {
        $email = trim($email);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::invalidField('email', 'Format d\'email invalide');
        }

        return strtolower($email);
    }

    private static function formatWebsite(string $website): string
    {
        $website = trim($website);
        
        if (!preg_match('/^https?:\/\//', $website)) {
            $website = 'https://' . $website;
        }

        return $website;
    }

    /**
     * Vérifie si des informations de contact sont présentes
     */
    public function hasInfo(): bool
    {
        return $this->phone !== null || $this->email !== null || $this->name !== null;
    }

    /**
     * Obtient le nom complet de contact
     */
    public function getFullName(): ?string
    {
        if (!$this->name && !$this->firstName) {
            return null;
        }
        
        if ($this->firstName && $this->name) {
            return $this->firstName . ' ' . $this->name;
        }
        
        return $this->firstName ?: $this->name;
    }

    /**
     * Obtient les informations formatées pour affichage
     */
    public function getFormatted(): array
    {
        return [
            'name' => $this->getFullName(),
            'position' => $this->position,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'website' => $this->website,
        ];
    }

    public function getName(): ?string { return $this->name; }
    public function getFirstName(): ?string { return $this->firstName; }
    public function getPosition(): ?string { return $this->position; }
    public function getPhone(): ?string { return $this->phone; }
    public function getMobile(): ?string { return $this->mobile; }
    public function getEmail(): ?string { return $this->email; }
    public function getWebsite(): ?string { return $this->website; }

    public function equals(ContactInfo $other): bool
    {
        return $this->name === $other->name &&
               $this->firstName === $other->firstName &&
               $this->position === $other->position &&
               $this->phone === $other->phone &&
               $this->mobile === $other->mobile &&
               $this->email === $other->email &&
               $this->website === $other->website;
    }

    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'firstName' => $this->firstName,
            'position' => $this->position,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'website' => $this->website,
        ];
    }

    public function __toString(): string
    {
        $parts = [];
        if ($this->name) $parts[] = $this->name;
        if ($this->email) $parts[] = $this->email;
        if ($this->phone) $parts[] = $this->phone;
        
        return implode(' • ', $parts);
    }
}