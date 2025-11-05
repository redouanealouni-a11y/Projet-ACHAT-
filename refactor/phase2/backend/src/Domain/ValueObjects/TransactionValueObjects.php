<?php

declare(strict_types=1);

namespace Yamo\Domain\ValueObjects;

use Yamo\Shared\Exceptions\ValidationException;
use JsonSerializable;

/**
 * Value Object pour les types de transaction
 */
class TransactionType implements JsonSerializable
{
    public const RECEIPT = 'recette';
    public const EXPENSE = 'depense';
    public const PURCHASE = 'achat';
    public const TRANSFER_DEBIT = 'virement_debit';
    public const TRANSFER_CREDIT = 'virement_credit';

    public const VALID_TYPES = [
        self::RECEIPT,
        self::EXPENSE,
        self::PURCHASE,
        self::TRANSFER_DEBIT,
        self::TRANSFER_CREDIT,
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function receipt(): self
    {
        return new self(self::RECEIPT);
    }

    public static function expense(): self
    {
        return new self(self::EXPENSE);
    }

    public static function purchase(): self
    {
        return new self(self::PURCHASE);
    }

    public static function transferDebit(): self
    {
        return new self(self::TRANSFER_DEBIT);
    }

    public static function transferCredit(): self
    {
        return new self(self::TRANSFER_CREDIT);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Vérifie si c'est une recette
     */
    public function isReceipt(): bool
    {
        return $this->value === self::RECEIPT;
    }

    /**
     * Vérifie si c'est une dépense
     */
    public function isExpense(): bool
    {
        return $this->value === self::EXPENSE;
    }

    /**
     * Vérifie si c'est un achat
     */
    public function isPurchase(): bool
    {
        return $this->value === self::PURCHASE;
    }

    /**
     * Vérifie si c'est un virement
     */
    public function isTransfer(): bool
    {
        return in_array($this->value, [self::TRANSFER_DEBIT, self::TRANSFER_CREDIT]);
    }

    /**
     * Vérifie si le type affecte positivement le solde
     */
    public function isPositiveImpact(): bool
    {
        return in_array($this->value, [self::RECEIPT, self::TRANSFER_CREDIT]);
    }

    /**
     * Vérifie si le type affecte négativement le solde
     */
    public function isNegativeImpact(): bool
    {
        return in_array($this->value, [self::EXPENSE, self::TRANSFER_DEBIT]);
    }

    /**
     * Vérifie si le type nécessite un compte
     */
    public function requiresAccount(): bool
    {
        return $this->value !== self::PURCHASE;
    }

    /**
     * Obtient le libellé pour affichage
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::RECEIPT => 'Recette',
            self::EXPENSE => 'Dépense',
            self::PURCHASE => 'Achat',
            self::TRANSFER_DEBIT => 'Virement (Débit)',
            self::TRANSFER_CREDIT => 'Virement (Crédit)',
            default => $this->value,
        };
    }

    /**
     * Obtient la couleur CSS associée
     */
    public function getColor(): string
    {
        return match ($this->value) {
            self::RECEIPT => 'green',
            self::EXPENSE => 'red',
            self::PURCHASE => 'blue',
            self::TRANSFER_DEBIT => 'orange',
            self::TRANSFER_CREDIT => 'purple',
            default => 'gray',
        };
    }

    public function equals(TransactionType $other): bool
    {
        return $this->value === $other->value;
    }

    private function validate(string $value): void
    {
        if (!in_array($value, self::VALID_TYPES)) {
            throw ValidationException::invalidField(
                'transaction_type',
                'Type invalide. Types valides: ' . implode(', ', self::VALID_TYPES)
            );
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
 * Value Object pour l'ID de transaction
 */
class TransactionId extends Uuid
{
    public static function generate(): self
    {
        $uuid = parent::generate();
        return new self($uuid->getValue());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

/**
 * Value Object pour l'ID de compte
 */
class AccountId extends Uuid
{
    public static function generate(): self
    {
        $uuid = parent::generate();
        return new self($uuid->getValue());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

/**
 * Value Object pour l'ID de tiers
 */
class ThirdPartyId extends Uuid
{
    public static function generate(): self
    {
        $uuid = parent::generate();
        return new self($uuid->getValue());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

/**
 * Value Object pour les références de virement
 */
class TransferReference extends Uuid
{
    public static function generate(): self
    {
        $uuid = parent::generate();
        return new self($uuid->getValue());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

/**
 * Value Object pour les méthodes de paiement
 */
class PaymentMethod implements JsonSerializable
{
    public const CASH = 'especes';
    public const CHECK = 'cheque';
    public const BANK_TRANSFER = 'virement';
    public const CARD = 'carte';
    public const DIRECT_DEBIT = 'prelevement';
    public const OTHER = 'autre';

    public const VALID_METHODS = [
        self::CASH,
        self::CHECK,
        self::BANK_TRANSFER,
        self::CARD,
        self::DIRECT_DEBIT,
        self::OTHER,
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function cash(): self
    {
        return new self(self::CASH);
    }

    public static function check(): self
    {
        return new self(self::CHECK);
    }

    public static function bankTransfer(): self
    {
        return new self(self::BANK_TRANSFER);
    }

    public static function card(): self
    {
        return new self(self::CARD);
    }

    public static function directDebit(): self
    {
        return new self(self::DIRECT_DEBIT);
    }

    public static function other(): self
    {
        return new self(self::OTHER);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Obtient le libellé pour affichage
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::CASH => 'Espèces',
            self::CHECK => 'Chèque',
            self::BANK_TRANSFER => 'Virement bancaire',
            self::CARD => 'Carte bancaire',
            self::DIRECT_DEBIT => 'Prélèvement',
            self::OTHER => 'Autre',
            default => $this->value,
        };
    }

    /**
     * Vérifie si c'est un paiement électronique
     */
    public function isElectronic(): bool
    {
        return in_array($this->value, [self::BANK_TRANSFER, self::CARD, self::DIRECT_DEBIT]);
    }

    /**
     * Vérifie si c'est un paiement physique
     */
    public function isPhysical(): bool
    {
        return in_array($this->value, [self::CASH, self::CHECK]);
    }

    public function equals(PaymentMethod $other): bool
    {
        return $this->value === $other->value;
    }

    private function validate(string $value): void
    {
        if (!in_array($value, self::VALID_METHODS)) {
            throw ValidationException::invalidField(
                'payment_method',
                'Méthode de paiement invalide. Méthodes valides: ' . implode(', ', self::VALID_METHODS)
            );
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
 * Value Object pour les statuts bancaires
 */
class BankStatus implements JsonSerializable
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';

    public const VALID_STATUSES = [
        self::PENDING,
        self::PROCESSING,
        self::COMPLETED,
        self::FAILED,
        self::CANCELLED,
    ];

    private readonly string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    public static function processing(): self
    {
        return new self(self::PROCESSING);
    }

    public static function completed(): self
    {
        return new self(self::COMPLETED);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    public static function cancelled(): self
    {
        return new self(self::CANCELLED);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Obtient le libellé pour affichage
     */
    public function getLabel(): string
    {
        return match ($this->value) {
            self::PENDING => 'En attente',
            self::PROCESSING => 'En cours',
            self::COMPLETED => 'Terminé',
            self::FAILED => 'Échec',
            self::CANCELLED => 'Annulé',
            default => $this->value,
        };
    }

    /**
     * Vérifie si le statut est final
     */
    public function isFinal(): bool
    {
        return in_array($this->value, [self::COMPLETED, self::FAILED, self::CANCELLED]);
    }

    /**
     * Vérifie si le statut indique un succès
     */
    public function isSuccessful(): bool
    {
        return $this->value === self::COMPLETED;
    }

    /**
     * Vérifie si le statut indique un échec
     */
    public function isFailure(): bool
    {
        return in_array($this->value, [self::FAILED, self::CANCELLED]);
    }

    /**
     * Obtient la couleur CSS associée
     */
    public function getColor(): string
    {
        return match ($this->value) {
            self::PENDING => 'yellow',
            self::PROCESSING => 'blue',
            self::COMPLETED => 'green',
            self::FAILED => 'red',
            self::CANCELLED => 'gray',
            default => 'gray',
        };
    }

    public function equals(BankStatus $other): bool
    {
        return $this->value === $other->value;
    }

    private function validate(string $value): void
    {
        if (!in_array($value, self::VALID_STATUSES)) {
            throw ValidationException::invalidField(
                'bank_status',
                'Statut bancaire invalide. Statuts valides: ' . implode(', ', self::VALID_STATUSES)
            );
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