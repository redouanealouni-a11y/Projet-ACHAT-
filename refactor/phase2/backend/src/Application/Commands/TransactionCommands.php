<?php

declare(strict_types=1);

namespace Yamo\Application\Commands;

/**
 * Commande pour créer une transaction standard
 */
class CreateTransactionCommand
{
    public function __construct(
        public readonly float $amount,
        public readonly string $description,
        public readonly string $type,
        public readonly string $date,
        public readonly ?string $accountId = null,
        public readonly ?string $thirdPartyId = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $reference = null,
        public readonly ?string $valueDate = null,
        public readonly ?string $effectiveDate = null,
        public readonly ?string $bankNotes = null,
        public readonly ?string $generalComments = null
    ) {}

    /**
     * Crée à partir d'un tableau de données
     */
    public static function fromArray(array $data): self
    {
        return new self(
            amount: (float) ($data['amount'] ?? 0),
            description: (string) ($data['description'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            date: (string) ($data['date'] ?? date('Y-m-d')),
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
            thirdPartyId: isset($data['third_party_id']) ? (string) $data['third_party_id'] : null,
            paymentMethod: isset($data['payment_method']) ? (string) $data['payment_method'] : null,
            reference: isset($data['reference']) ? (string) $data['reference'] : null,
            valueDate: isset($data['value_date']) ? (string) $data['value_date'] : null,
            effectiveDate: isset($data['effective_date']) ? (string) $data['effective_date'] : null,
            bankNotes: isset($data['bank_notes']) ? (string) $data['bank_notes'] : null,
            generalComments: isset($data['general_comments']) ? (string) $data['general_comments'] : null
        );
    }

    /**
     * Valide les données de base
     */
    public function validate(): array
    {
        $errors = [];

        if ($this->amount <= 0) {
            $errors[] = 'Le montant doit être positif';
        }

        if (empty(trim($this->description))) {
            $errors[] = 'La description est obligatoire';
        }

        if (empty(trim($this->type))) {
            $errors[] = 'Le type de transaction est obligatoire';
        }

        if (empty(trim($this->date))) {
            $errors[] = 'La date est obligatoire';
        }

        return $errors;
    }
}

/**
 * Commande pour créer un virement
 */
class CreateTransferCommand
{
    public function __construct(
        public readonly string $fromAccountId,
        public readonly string $toAccountId,
        public readonly float $amount,
        public readonly string $description,
        public readonly string $date,
        public readonly ?string $reference = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $valueDate = null,
        public readonly ?string $effectiveDate = null,
        public readonly ?string $bankNotes = null,
        public readonly ?string $generalComments = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fromAccountId: (string) ($data['from_account_id'] ?? ''),
            toAccountId: (string) ($data['to_account_id'] ?? ''),
            amount: (float) ($data['amount'] ?? 0),
            description: (string) ($data['description'] ?? ''),
            date: (string) ($data['date'] ?? date('Y-m-d')),
            reference: isset($data['reference']) ? (string) $data['reference'] : null,
            paymentMethod: isset($data['payment_method']) ? (string) $data['payment_method'] : null,
            valueDate: isset($data['value_date']) ? (string) $data['value_date'] : null,
            effectiveDate: isset($data['effective_date']) ? (string) $data['effective_date'] : null,
            bankNotes: isset($data['bank_notes']) ? (string) $data['bank_notes'] : null,
            generalComments: isset($data['general_comments']) ? (string) $data['general_comments'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->fromAccountId))) {
            $errors[] = 'Le compte source est obligatoire';
        }

        if (empty(trim($this->toAccountId))) {
            $errors[] = 'Le compte destination est obligatoire';
        }

        if ($this->fromAccountId === $this->toAccountId) {
            $errors[] = 'Le compte source et destination doivent être différents';
        }

        if ($this->amount <= 0) {
            $errors[] = 'Le montant doit être positif';
        }

        if (empty(trim($this->description))) {
            $errors[] = 'La description est obligatoire';
        }

        return $errors;
    }
}

/**
 * Commande pour mettre à jour une transaction
 */
class UpdateTransactionCommand
{
    public function __construct(
        public readonly string $transactionId,
        public readonly ?float $amount = null,
        public readonly ?string $description = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $reference = null,
        public readonly ?string $valueDate = null,
        public readonly ?string $effectiveDate = null,
        public readonly ?string $bankNotes = null,
        public readonly ?string $generalComments = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            transactionId: (string) ($data['transaction_id'] ?? ''),
            amount: isset($data['amount']) ? (float) $data['amount'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            paymentMethod: isset($data['payment_method']) ? (string) $data['payment_method'] : null,
            reference: isset($data['reference']) ? (string) $data['reference'] : null,
            valueDate: isset($data['value_date']) ? (string) $data['value_date'] : null,
            effectiveDate: isset($data['effective_date']) ? (string) $data['effective_date'] : null,
            bankNotes: isset($data['bank_notes']) ? (string) $data['bank_notes'] : null,
            generalComments: isset($data['general_comments']) ? (string) $data['general_comments'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->transactionId))) {
            $errors[] = 'L\'ID de transaction est obligatoire';
        }

        if ($this->amount !== null && $this->amount <= 0) {
            $errors[] = 'Le montant doit être positif';
        }

        if ($this->description !== null && empty(trim($this->description))) {
            $errors[] = 'La description ne peut pas être vide';
        }

        return $errors;
    }

    /**
     * Vérifie si la commande contient des modifications
     */
    public function hasChanges(): bool
    {
        return $this->amount !== null ||
               $this->description !== null ||
               $this->paymentMethod !== null ||
               $this->reference !== null ||
               $this->valueDate !== null ||
               $this->effectiveDate !== null ||
               $this->bankNotes !== null ||
               $this->generalComments !== null;
    }
}

/**
 * Commande pour supprimer une transaction
 */
class DeleteTransactionCommand
{
    public function __construct(
        public readonly string $transactionId,
        public readonly bool $forceDelete = false
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            transactionId: (string) ($data['transaction_id'] ?? ''),
            forceDelete: (bool) ($data['force_delete'] ?? false)
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->transactionId))) {
            $errors[] = 'L\'ID de transaction est obligatoire';
        }

        return $errors;
    }
}