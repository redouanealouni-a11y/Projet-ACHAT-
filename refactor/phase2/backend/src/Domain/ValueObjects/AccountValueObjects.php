<?php

declare(strict_types=1);

namespace Yamo\Domain\ValueObjects;

use Yamo\Shared\Exceptions\ValidationException;
use JsonSerializable;

/**
 * Value Object pour les noms de comptes
 */
class AccountName implements JsonSerializable
{
    private readonly string $value;
    private const MAX_LENGTH = 100;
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
            throw ValidationException::invalidField('account_name', 'Le nom du compte ne peut pas être vide');
        }
        return new self($value);
    }

    /**
     * Valide le nom du compte
     */
    private function validate(string $value): void
    {
        // Longueur
        if (strlen($value) < self::MIN_LENGTH) {
            throw ValidationException::invalidField(
                'account_name',
                "Le nom du compte doit faire au moins " . self::MIN_LENGTH . " caractères"
            );
        }

        if (strlen($value) > self::MAX_LENGTH) {
            throw ValidationException::invalidField(
                'account_name',
                "Le nom du compte ne peut pas dépasser " . self::MAX_LENGTH . " caractères"
            );
        }

        // Caractères interdits
        $invalidChars = ['<', '>', '"', "'", '&', '`'];
        foreach ($invalidChars as $char) {
            if (strpos($value, $char) !== false) {
                throw ValidationException::invalidField(
                    'account_name',
                    "Le nom du compte contient des caractères interdits"
                );
            }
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
     * Vérifie l'égalité avec un autre AccountName
     */
    public function equals(AccountName $other): bool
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
 * Value Object pour les types de comptes
 */
class AccountType implements JsonSerializable
{
    public const BANK_ACCOUNT = 'banque';
    public const CASH_REGISTER = 'caisse';
    public const SAVINGS_ACCOUNT = 'epargne';
    public const INVESTMENT_ACCOUNT = 'placement';

    public const VALID_TYPES = [
        self::BANK_ACCOUNT,
        self::CASH_REGISTER,
        self::SAVINGS_ACCOUNT,
        self::INVESTMENT_ACCOUNT,
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function bank(): self
    {
        return new self(self::BANK_ACCOUNT);
    }

    public static function cashRegister(): self
    {
        return new self(self::CASH_REGISTER);
    }

    public static function savings(): self
    {
        return new self(self::SAVINGS_ACCOUNT);
    }

    public static function investment(): self
    {
        return new self(self::INVESTMENT_ACCOUNT);
    }

    private function validate(string $value): void
    {
        if (!in_array($value, self::VALID_TYPES)) {
            throw ValidationException::invalidField(
                'account_type',
                'Type de compte invalide. Types valides: ' . implode(', ', self::VALID_TYPES)
            );
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Vérifie si c'est un compte bancaire
     */
    public function isBank(): bool
    {
        return $this->value === self::BANK_ACCOUNT;
    }

    /**
     * Vérifie si c'est une caisse
     */
    public function isCashRegister(): bool
    {
        return $this->value === self::CASH_REGISTER;
    }

    /**
     * Vérifie si c'est un compte d'épargne
     */
    public function isSavings(): bool
    {
        return $this->value === self::SAVINGS_ACCOUNT;
    }

    /**
     * Vérifie si c'est un compte de placement
     */
    public function isInvestment(): bool
    {
        return $this->value === self::INVESTMENT_ACCOUNT;
    }

    /**
     * Obtient le libellé pour affichage
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::BANK_ACCOUNT => 'Compte Bancaire',
            self::CASH_REGISTER => 'Caisse',
            self::SAVINGS_ACCOUNT => 'Épargne',
            self::INVESTMENT_ACCOUNT => 'Placement',
            default => $this->value,
        };
    }

    /**
     * Obtient l'icône associée
     */
    public function getIcon(): string
    {
        return match ($this->value) {
            self::BANK_ACCOUNT => '🏦',
            self::CASH_REGISTER => '💰',
            self::SAVINGS_ACCOUNT => '🏠',
            self::INVESTMENT_ACCOUNT => '📈',
            default => '💳',
        };
    }

    public function equals(AccountType $other): bool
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
 * Value Object pour les informations bancaires
 */
class BankInfo implements JsonSerializable
{
    private readonly ?string $bank;
    private readonly ?string $branch;
    private readonly ?string $iban;
    private readonly ?string $bic;

    public function __construct(
        ?string $bank = null,
        ?string $branch = null,
        ?string $iban = null,
        ?string $bic = null
    ) {
        $this->bank = $bank ? trim($bank) : null;
        $this->branch = $branch ? trim($branch) : null;
        $this->iban = $iban ? $this->validateIBAN($iban) : null;
        $this->bic = $bic ? $this->validateBIC($bic) : null;
    }

    /**
     * Crée avec toutes les informations bancaires
     */
    public static function createBankAccount(string $bank, string $iban, ?string $branch = null, ?string $bic = null): self
    {
        return new self($bank, $branch, $iban, $bic);
    }

    /**
     * Crée une caisse (pas d'info bancaire)
     */
    public static function createCashRegister(): self
    {
        return new self();
    }

    private function validateIBAN(string $iban): string
    {
        // Validation basique IBAN
        $iban = strtoupper(str_replace(' ', '', $iban));
        
        if (strlen($iban) < 15 || strlen($iban) > 34) {
            throw ValidationException::invalidField('iban', 'IBAN invalide (longueur incorrecte)');
        }

        // Format FR XX XXXX XXXX XXXX XXXX XXX XX
        if (preg_match('/^[A-Z]{2}[0-9A-Z]{13,31}$/', $iban)) {
            return $iban;
        }

        throw ValidationException::invalidField('iban', 'Format IBAN invalide');
    }

    private function validateBIC(string $bic): string
    {
        // Validation BIC (8 ou 11 caractères)
        $bic = strtoupper(str_replace(' ', '', $bic));
        
        if (preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic)) {
            return $bic;
        }

        throw ValidationException::invalidField('bic', 'Format BIC invalide');
    }

    /**
     * Vérifie si des informations bancaires sont présentes
     */
    public function hasBankInfo(): bool
    {
        return $this->iban !== null || $this->bank !== null;
    }

    /**
     * Vérifie si c'est un compte bancaire (a un IBAN)
     */
    public function isBankAccount(): bool
    {
        return $this->iban !== null;
    }

    /**
     * Vérifie si c'est une caisse
     */
    public function isCashRegister(): bool
    {
        return $this->iban === null;
    }

    /**
     * Obtient les informations en format masqué pour sécurité
     */
    public function getMaskedInfo(): array
    {
        return [
            'bank' => $this->bank,
            'iban' => $this->iban ? $this->maskIBAN($this->iban) : null,
            'bic' => $this->bic,
            'branch' => $this->branch,
        ];
    }

    private function maskIBAN(string $iban): string
    {
        return substr($iban, 0, 4) . str_repeat('*', strlen($iban) - 8) . substr($iban, -4);
    }

    public function jsonSerialize(): array
    {
        return $this->getMaskedInfo();
    }

    public function getValue(): string
    {
        return $this->iban ?? $this->bank ?? '';
    }

    public function __toString(): string
    {
        return $this->getValue();
    }
}