<?php

declare(strict_types=1);

namespace Yamo\Domain\Entities;

use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\AccountName;
use Yamo\Domain\ValueObjects\AccountType;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\ValueObjects\BankInfo;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use JsonSerializable;

/**
 * Entité Account - Représente un compte bancaire ou de caisse
 * Cœur du domaine pour la gestion des comptes financiers
 */
class Account implements JsonSerializable
{
    private AccountId $id;
    private AccountName $name;
    private AccountType $type;
    private Amount $balance;
    private BankInfo $bankInfo;
    private Description $description;
    private bool $isActive;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        AccountId $id,
        AccountName $name,
        AccountType $type,
        Amount $balance,
        BankInfo $bankInfo,
        Description $description
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->type = $type;
        $this->balance = $balance;
        $this->bankInfo = $bankInfo;
        $this->description = $description;
        $this->isActive = true;
        
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->validateBusinessRules();
    }

    /**
     * Crée un nouveau compte bancaire
     */
    public static function createBankAccount(
        AccountName $name,
        Amount $initialBalance,
        string $bank,
        string $iban,
        ?string $branch = null,
        ?string $bic = null,
        ?Description $description = null
    ): self {
        $bankInfo = BankInfo::createBankAccount($bank, $iban, $branch, $bic);
        $description = $description ?? Description::fromString("Compte bancaire {$name->getValue()}");
        
        return new self(
            AccountId::generate(),
            $name,
            AccountType::bank(),
            $initialBalance,
            $bankInfo,
            $description
        );
    }

    /**
     * Crée une nouvelle caisse
     */
    public static function createCashRegister(
        AccountName $name,
        ?Amount $initialBalance = null,
        ?Description $description = null
    ): self {
        $initialBalance = $initialBalance ?? Amount::fromFloat(0.0);
        $description = $description ?? Description::fromString("Caisse {$name->getValue()}");
        $bankInfo = BankInfo::createCashRegister();
        
        return new self(
            AccountId::generate(),
            $name,
            AccountType::cashRegister(),
            $initialBalance,
            $bankInfo,
            $description
        );
    }

    /**
     * Crée un compte d'épargne
     */
    public static function createSavingsAccount(
        AccountName $name,
        Amount $initialBalance,
        string $bank,
        string $iban,
        ?string $description = null
    ): self {
        $bankInfo = BankInfo::createBankAccount($bank, $iban);
        $description = $description ?? Description::fromString("Compte épargne {$name->getValue()}");
        
        return new self(
            AccountId::generate(),
            $name,
            AccountType::savings(),
            $initialBalance,
            $bankInfo,
            $description
        );
    }

    /**
     * Crée un compte de placement
     */
    public static function createInvestmentAccount(
        AccountName $name,
        Amount $initialBalance,
        string $bank,
        string $iban,
        ?string $description = null
    ): self {
        $bankInfo = BankInfo::createBankAccount($bank, $iban);
        $description = $description ?? Description::fromString("Compte placement {$name->getValue()}");
        
        return new self(
            AccountId::generate(),
            $name,
            AccountType::investment(),
            $initialBalance,
            $bankInfo,
            $description
        );
    }

    /**
     * Recrée un compte à partir de données persistées
     */
    public static function fromPersistence(
        AccountId $id,
        AccountName $name,
        AccountType $type,
        Amount $balance,
        BankInfo $bankInfo,
        Description $description,
        bool $isActive,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt
    ): self {
        $account = new self($id, $name, $type, $balance, $bankInfo, $description);
        $account->isActive = $isActive;
        $account->createdAt = $createdAt;
        $account->updatedAt = $updatedAt;
        
        return $account;
    }

    // === GETTERS ===

    public function getId(): AccountId
    {
        return $this->id;
    }

    public function getName(): AccountName
    {
        return $this->name;
    }

    public function getType(): AccountType
    {
        return $this->type;
    }

    public function getBalance(): Amount
    {
        return $this->balance;
    }

    public function getBankInfo(): BankInfo
    {
        return $this->bankInfo;
    }

    public function getDescription(): Description
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // === BUSINESS METHODS ===

    /**
     * Dépose un montant sur le compte
     */
    public function deposit(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('account', $this->id->getValue());
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'deposit',
                'Le montant du dépôt doit être strictement positif'
            );
        }

        $this->balance = $this->balance->add($amount);
        $this->touch();
    }

    /**
     * Retire un montant du compte
     */
    public function withdraw(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('account', $this->id->getValue());
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'withdraw',
                'Le montant du retrait doit être strictement positif'
            );
        }

        if ($this->balance->compareTo($amount) < 0) {
            throw BusinessRuleViolationException::insufficientBalance(
                $this->balance,
                $amount,
                'Solde insuffisant pour le retrait'
            );
        }

        $this->balance = $this->balance->subtract($amount);
        $this->touch();
    }

    /**
     * Effectue un virement vers un autre compte
     */
    public function transferTo(Account $recipient, Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('account', $this->id->getValue());
        }

        if (!$recipient->isActive()) {
            throw BusinessRuleViolationException::inactiveEntity('account', $recipient->getId()->getValue());
        }

        if ($this->equals($recipient)) {
            throw BusinessRuleViolationException::selfTransfer(
                'Impossible de faire un virement vers le même compte'
            );
        }

        // Effectuer le virement
        $this->withdraw($amount);
        $recipient->deposit($amount);
    }

    /**
     * Met à jour le nom du compte
     */
    public function updateName(AccountName $newName): void
    {
        if (!$this->name->equals($newName)) {
            $this->name = $newName;
            $this->touch();
        }
    }

    /**
     * Met à jour la description
     */
    public function updateDescription(Description $newDescription): void
    {
        if (!$this->description->equals($newDescription)) {
            $this->description = $newDescription;
            $this->touch();
        }
    }

    /**
     * Met à jour les informations bancaires
     */
    public function updateBankInfo(BankInfo $bankInfo): void
    {
        if (!$this->type->isBank()) {
            throw BusinessRuleViolationException::invalidOperation(
                'updateBankInfo',
                'Seuls les comptes bancaires peuvent avoir des informations bancaires'
            );
        }

        // Pour les comptes bancaires, vérifier la cohérence
        if ($bankInfo->isCashRegister()) {
            throw BusinessRuleViolationException::invalidBankInfo(
                'Les informations bancaires doivent être cohérentes avec le type de compte'
            );
        }

        $this->bankInfo = $bankInfo;
        $this->touch();
    }

    /**
     * Met à jour le solde manuellement (pour réconciliation)
     */
    public function updateBalance(Amount $newBalance): void
    {
        $this->balance = $newBalance;
        $this->touch();
    }

    /**
     * Active le compte
     */
    public function activate(): void
    {
        if (!$this->isActive) {
            $this->isActive = true;
            $this->touch();
        }
    }

    /**
     * Désactive le compte
     */
    public function deactivate(): void
    {
        if ($this->isActive) {
            $this->isActive = false;
            $this->touch();
        }
    }

    /**
     * Vérifie si le compte peut être supprimé
     */
    public function canBeDeleted(): bool
    {
        // Un compte peut être supprimé seulement s'il n'a pas de transactions
        // Cette vérification devra être feita dans les services du domaine
        return $this->isActive;
    }

    /**
     * Vérifie si deux comptes sont identiques
     */
    public function equals(Account $other): bool
    {
        return $this->id->equals($other->id);
    }

    /**
     * Obtient une représentation condensée pour les listes
     */
    public function getCompactInfo(): array
    {
        return [
            'id' => $this->id->getValue(),
            'name' => $this->name->getValue(),
            'type' => $this->type->getValue(),
            'balance' => $this->balance->getValue(),
            'isActive' => $this->isActive,
        ];
    }

    /**
     * Obtient toutes les informations formatées pour l'affichage
     */
    public function getDisplayInfo(): array
    {
        return [
            'id' => $this->id->getValue(),
            'name' => $this->name->getValue(),
            'type' => [
                'value' => $this->type->getValue(),
                'label' => $this->type->getLabel(),
                'icon' => $this->type->getIcon(),
            ],
            'balance' => [
                'value' => $this->balance->getValue(),
                'formatted' => number_format($this->balance->getValue(), 2, ',', ' ') . ' XAF',
            ],
            'bankInfo' => $this->bankInfo->getMaskedInfo(),
            'description' => $this->description->getValue(),
            'isActive' => $this->isActive,
            'createdAt' => $this->createdAt->format('d/m/Y'),
            'updatedAt' => $this->updatedAt->format('d/m/Y'),
        ];
    }

    /**
     * Valide les règles métier
     */
    private function validateBusinessRules(): void
    {
        // Règle 1: Les comptes bancaires doivent avoir des informations bancaires cohérentes
        if ($this->type->isBank() && $this->bankInfo->isCashRegister()) {
            throw BusinessRuleViolationException::invalidBankInfo(
                'Un compte bancaire doit avoir des informations bancaires'
            );
        }

        // Règle 2: Les caisse ne doivent pas avoir d'informations bancaires
        if ($this->type->isCashRegister() && $this->bankInfo->hasBankInfo()) {
            throw BusinessRuleViolationException::invalidBankInfo(
                'Une caisse ne doit pas avoir d\'informations bancaires'
            );
        }

        // Règle 3: Le solde doit être cohérent avec le type de compte
        if ($this->balance->isNegative() && $this->type->isCashRegister()) {
            throw BusinessRuleViolationException::negativeBalance(
                'Le solde d\'une caisse ne peut pas être négatif'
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
     * Sérialisation JSON
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id->getValue(),
            'name' => $this->name->getValue(),
            'type' => $this->type->getValue(),
            'balance' => $this->balance->getValue(),
            'bankInfo' => $this->bankInfo->getMaskedInfo(),
            'description' => $this->description->getValue(),
            'isActive' => $this->isActive,
            'createdAt' => $this->createdAt->format('c'),
            'updatedAt' => $this->updatedAt->format('c'),
        ];
    }

    public function __toString(): string
    {
        return sprintf(
            '%s (%s) - %s XAF',
            $this->name->getValue(),
            $this->type->getLabel(),
            number_format($this->balance->getValue(), 2, ',', ' ')
        );
    }
}