<?php

declare(strict_types=1);

namespace Yamo\Domain\Entities;

use Yamo\Domain\ValueObjects\TransactionId;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\ValueObjects\TransactionDate;
use Yamo\Domain\ValueObjects\TransactionType;
use Yamo\Domain\ValueObjects\PaymentMethod;
use Yamo\Domain\ValueObjects\BankStatus;
use Yamo\Domain\ValueObjects\TransferReference;
use Yamo\Shared\Exceptions\DomainException;
use JsonSerializable;

/**
 * Entité Transaction - Cœur du domaine métier
 * Représente une transaction financière avec toutes ses règles métier
 */
class Transaction implements JsonSerializable
{
    private TransactionId $id;
    private Amount $amount;
    private Description $description;
    private TransactionType $type;
    private TransactionDate $date;
    private ?AccountId $accountId;
    private ?ThirdPartyId $thirdPartyId;
    private ?Amount $balanceAfter;
    private ?PaymentMethod $paymentMethod;
    private ?BankStatus $bankStatus;
    private ?TransferReference $transferReference;
    private ?TransactionId $linkedTransactionId;
    private ?string $reference;
    private ?TransactionDate $valueDate;
    private ?TransactionDate $effectiveDate;
    private ?string $bankNotes;
    private ?string $generalComments;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        TransactionId $id,
        Amount $amount,
        Description $description,
        TransactionType $type,
        TransactionDate $date,
        ?AccountId $accountId = null,
        ?ThirdPartyId $thirdPartyId = null
    ) {
        $this->id = $id;
        $this->amount = $amount;
        $this->description = $description;
        $this->type = $type;
        $this->date = $date;
        $this->accountId = $accountId;
        $this->thirdPartyId = $thirdPartyId;
        
        $this->balanceAfter = null;
        $this->paymentMethod = null;
        $this->bankStatus = BankStatus::pending();
        $this->transferReference = null;
        $this->linkedTransactionId = null;
        $this->reference = null;
        $this->valueDate = null;
        $this->effectiveDate = null;
        $this->bankNotes = null;
        $this->generalComments = null;
        
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->validateBusinessRules();
    }

    /**
     * Crée une nouvelle transaction standard
     */
    public static function createStandard(
        Amount $amount,
        Description $description,
        TransactionType $type,
        TransactionDate $date,
        ?AccountId $accountId = null,
        ?ThirdPartyId $thirdPartyId = null
    ): self {
        $id = TransactionId::generate();
        return new self($id, $amount, $description, $type, $date, $accountId, $thirdPartyId);
    }

    /**
     * Crée une transaction de virement
     */
    public static function createTransfer(
        Amount $amount,
        Description $description,
        TransactionType $type,
        TransactionDate $date,
        AccountId $accountId,
        TransferReference $transferReference
    ): self {
        if (!$type->isTransfer()) {
            throw DomainException::businessRuleViolation(
                'transfer_type_required',
                'Le type doit être un type de virement'
            );
        }

        $transaction = new self(
            TransactionId::generate(),
            $amount,
            $description,
            $type,
            $date,
            $accountId
        );
        
        $transaction->transferReference = $transferReference;
        return $transaction;
    }

    /**
     * Recrée une transaction à partir de données existantes (pour la persistance)
     */
    public static function fromPersistence(
        TransactionId $id,
        Amount $amount,
        Description $description,
        TransactionType $type,
        TransactionDate $date,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt,
        ?AccountId $accountId = null,
        ?ThirdPartyId $thirdPartyId = null,
        ?Amount $balanceAfter = null
    ): self {
        $transaction = new self($id, $amount, $description, $type, $date, $accountId, $thirdPartyId);
        $transaction->createdAt = $createdAt;
        $transaction->updatedAt = $updatedAt;
        $transaction->balanceAfter = $balanceAfter;
        
        return $transaction;
    }

    // === GETTERS ===

    public function getId(): TransactionId
    {
        return $this->id;
    }

    public function getAmount(): Amount
    {
        return $this->amount;
    }

    public function getDescription(): Description
    {
        return $this->description;
    }

    public function getType(): TransactionType
    {
        return $this->type;
    }

    public function getDate(): TransactionDate
    {
        return $this->date;
    }

    public function getAccountId(): ?AccountId
    {
        return $this->accountId;
    }

    public function getThirdPartyId(): ?ThirdPartyId
    {
        return $this->thirdPartyId;
    }

    public function getBalanceAfter(): ?Amount
    {
        return $this->balanceAfter;
    }

    public function getPaymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function getBankStatus(): ?BankStatus
    {
        return $this->bankStatus;
    }

    public function getTransferReference(): ?TransferReference
    {
        return $this->transferReference;
    }

    public function getLinkedTransactionId(): ?TransactionId
    {
        return $this->linkedTransactionId;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getValueDate(): ?TransactionDate
    {
        return $this->valueDate;
    }

    public function getEffectiveDate(): ?TransactionDate
    {
        return $this->effectiveDate;
    }

    public function getBankNotes(): ?string
    {
        return $this->bankNotes;
    }

    public function getGeneralComments(): ?string
    {
        return $this->generalComments;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // === MÉTHODES MÉTIER ===

    /**
     * Modifie la description
     */
    public function changeDescription(Description $description): void
    {
        $this->description = $description;
        $this->touch();
    }

    /**
     * Modifie le montant
     */
    public function changeAmount(Amount $amount): void
    {
        if ($amount->isZero() || $amount->isNegative()) {
            throw DomainException::businessRuleViolation(
                'positive_amount_required',
                'Le montant doit être positif'
            );
        }

        $this->amount = $amount;
        $this->touch();
    }

    /**
     * Définit le solde après transaction
     */
    public function setBalanceAfter(Amount $balance): void
    {
        $this->balanceAfter = $balance;
        $this->touch();
    }

    /**
     * Définit la méthode de paiement
     */
    public function setPaymentMethod(PaymentMethod $paymentMethod): void
    {
        $this->paymentMethod = $paymentMethod;
        $this->touch();
    }

    /**
     * Met à jour le statut bancaire
     */
    public function updateBankStatus(BankStatus $status): void
    {
        // Règle métier: ne peut pas revenir d'un statut final
        if ($this->bankStatus && $this->bankStatus->isFinal() && !$status->isFinal()) {
            throw DomainException::businessRuleViolation(
                'final_status_immutable',
                'Impossible de modifier un statut final'
            );
        }

        $this->bankStatus = $status;
        $this->touch();
    }

    /**
     * Lie à une autre transaction (pour les virements)
     */
    public function linkToTransaction(TransactionId $linkedTransactionId): void
    {
        if (!$this->type->isTransfer()) {
            throw DomainException::businessRuleViolation(
                'transfer_only_linking',
                'Seules les transactions de virement peuvent être liées'
            );
        }

        $this->linkedTransactionId = $linkedTransactionId;
        $this->touch();
    }

    /**
     * Définit les informations bancaires
     */
    public function setBankingInfo(
        ?string $reference = null,
        ?TransactionDate $valueDate = null,
        ?TransactionDate $effectiveDate = null,
        ?string $bankNotes = null
    ): void {
        $this->reference = $reference;
        $this->valueDate = $valueDate;
        $this->effectiveDate = $effectiveDate;
        $this->bankNotes = $bankNotes;
        $this->touch();
    }

    /**
     * Ajoute des commentaires généraux
     */
    public function addGeneralComments(string $comments): void
    {
        $this->generalComments = $comments;
        $this->touch();
    }

    /**
     * Vérifie si la transaction est un virement
     */
    public function isTransfer(): bool
    {
        return $this->type->isTransfer();
    }

    /**
     * Vérifie si la transaction est liée à un compte
     */
    public function hasAccount(): bool
    {
        return $this->accountId !== null;
    }

    /**
     * Vérifie si la transaction est liée à un tiers
     */
    public function hasThirdParty(): bool
    {
        return $this->thirdPartyId !== null;
    }

    /**
     * Calcule l'impact sur le solde du compte
     */
    public function getBalanceImpact(): Amount
    {
        if ($this->type->isPositiveImpact()) {
            return $this->amount;
        }
        
        if ($this->type->isNegativeImpact()) {
            return Amount::zero()->subtract($this->amount);
        }
        
        return Amount::zero();
    }

    /**
     * Vérifie si la transaction peut être modifiée
     */
    public function canBeModified(): bool
    {
        return $this->bankStatus === null || !$this->bankStatus->isFinal();
    }

    /**
     * Vérifie si la transaction peut être supprimée
     */
    public function canBeDeleted(): bool
    {
        return $this->canBeModified() && !$this->isTransfer();
    }

    /**
     * Valide les règles métier
     */
    private function validateBusinessRules(): void
    {
        // Règle 1: Un type qui nécessite un compte doit en avoir un
        if ($this->type->requiresAccount() && $this->accountId === null) {
            throw DomainException::businessRuleViolation(
                'account_required',
                "Le type '{$this->type->getValue()}' nécessite un compte"
            );
        }

        // Règle 2: Les achats ne doivent pas avoir de compte
        if ($this->type->isPurchase() && $this->accountId !== null) {
            throw DomainException::businessRuleViolation(
                'purchase_no_account',
                'Les achats ne doivent pas être liés à un compte'
            );
        }

        // Règle 3: Le montant doit être positif
        if ($this->amount->isZero() || $this->amount->isNegative()) {
            throw DomainException::businessRuleViolation(
                'positive_amount_required',
                'Le montant doit être strictement positif'
            );
        }

        // Règle 4: La date ne peut pas être trop future
        $maxFutureDate = TransactionDate::today()->addDays(365);
        if ($this->date->isAfter($maxFutureDate)) {
            throw DomainException::businessRuleViolation(
                'future_date_limit',
                'La date ne peut pas être plus d\'un an dans le futur'
            );
        }
    }

    /**
     * Met à jour la timestamp de modification
     */
    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Vérifie l'égalité avec une autre transaction
     */
    public function equals(Transaction $other): bool
    {
        return $this->id->equals($other->id);
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'description' => $this->description,
            'type' => $this->type,
            'date' => $this->date,
            'account_id' => $this->accountId,
            'third_party_id' => $this->thirdPartyId,
            'balance_after' => $this->balanceAfter,
            'payment_method' => $this->paymentMethod,
            'bank_status' => $this->bankStatus,
            'transfer_reference' => $this->transferReference,
            'linked_transaction_id' => $this->linkedTransactionId,
            'reference' => $this->reference,
            'value_date' => $this->valueDate,
            'effective_date' => $this->effectiveDate,
            'bank_notes' => $this->bankNotes,
            'general_comments' => $this->generalComments,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }

    public function __toString(): string
    {
        return sprintf(
            'Transaction[%s]: %s %s (%s)',
            $this->id->getValue(),
            $this->amount->format(),
            $this->description->getValue(),
            $this->type->getLabel()
        );
    }
}