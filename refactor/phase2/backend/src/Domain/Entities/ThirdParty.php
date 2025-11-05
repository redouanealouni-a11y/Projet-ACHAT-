<?php

declare(strict_types=1);

namespace Yamo\Domain\Entities;

use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\ThirdPartyName;
use Yamo\Domain\ValueObjects\ThirdPartyCode;
use Yamo\Domain\ValueObjects\ThirdPartyType;
use Yamo\Domain\ValueObjects\Address;
use Yamo\Domain\ValueObjects\ContactInfo;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use JsonSerializable;

/**
 * Entité ThirdParty - Représente un tiers (client, fournisseur)
 * Cœur du domaine pour la gestion des relations commerciales
 */
class ThirdParty implements JsonSerializable
{
    private ThirdPartyId $id;
    private ThirdPartyName $name;
    private ThirdPartyCode $code;
    private ThirdPartyType $type;
    private Address $address;
    private ContactInfo $contactInfo;
    private ?Description $description;
    private Amount $balance;
    private bool $isActive;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        ThirdPartyId $id,
        ThirdPartyName $name,
        ThirdPartyCode $code,
        ThirdPartyType $type,
        Address $address,
        ContactInfo $contactInfo,
        ?Description $description = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->code = $code;
        $this->type = $type;
        $this->address = $address;
        $this->contactInfo = $contactInfo;
        $this->description = $description;
        $this->balance = Amount::fromFloat(0.0);
        $this->isActive = true;
        
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->validateBusinessRules();
    }

    /**
     * Crée un nouveau client
     */
    public static function createClient(
        ThirdPartyName $name,
        ThirdPartyCode $code,
        Address $address,
        ContactInfo $contactInfo,
        ?Description $description = null
    ): self {
        return new self(
            ThirdPartyId::generate(),
            $name,
            $code,
            ThirdPartyType::client(),
            $address,
            $contactInfo,
            $description
        );
    }

    /**
     * Crée un nouveau fournisseur
     */
    public static function createSupplier(
        ThirdPartyName $name,
        ThirdPartyCode $code,
        Address $address,
        ContactInfo $contactInfo,
        ?Description $description = null
    ): self {
        return new self(
            ThirdPartyId::generate(),
            $name,
            $code,
            ThirdPartyType::supplier(),
            $address,
            $contactInfo,
            $description
        );
    }

    /**
     * Crée un tiers client ET fournisseur
     */
    public static function createBoth(
        ThirdPartyName $name,
        ThirdPartyCode $code,
        Address $address,
        ContactInfo $contactInfo,
        ?Description $description = null
    ): self {
        return new self(
            ThirdPartyId::generate(),
            $name,
            $code,
            ThirdPartyType::both(),
            $address,
            $contactInfo,
            $description
        );
    }

    /**
     * Génère un code automatique pour un nouveau tiers
     */
    public static function generateCode(string $type, string $raisonSociale, int $counter = 1): ThirdPartyCode
    {
        return ThirdPartyCode::generateFrom($type, $raisonSociale, $counter);
    }

    /**
     * Recrée un tiers à partir de données persistées
     */
    public static function fromPersistence(
        ThirdPartyId $id,
        ThirdPartyName $name,
        ThirdPartyCode $code,
        ThirdPartyType $type,
        Address $address,
        ContactInfo $contactInfo,
        ?Description $description,
        Amount $balance,
        bool $isActive,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt
    ): self {
        $thirdParty = new self($id, $name, $code, $type, $address, $contactInfo, $description);
        $thirdParty->balance = $balance;
        $thirdParty->isActive = $isActive;
        $thirdParty->createdAt = $createdAt;
        $thirdParty->updatedAt = $updatedAt;
        
        return $thirdParty;
    }

    // === GETTERS ===

    public function getId(): ThirdPartyId
    {
        return $this->id;
    }

    public function getName(): ThirdPartyName
    {
        return $this->name;
    }

    public function getCode(): ThirdPartyCode
    {
        return $this->code;
    }

    public function getType(): ThirdPartyType
    {
        return $this->type;
    }

    public function getAddress(): Address
    {
        return $this->address;
    }

    public function getContactInfo(): ContactInfo
    {
        return $this->contactInfo;
    }

    public function getDescription(): ?Description
    {
        return $this->description;
    }

    public function getBalance(): Amount
    {
        return $this->balance;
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
     * Met à jour le nom
     */
    public function updateName(ThirdPartyName $newName): void
    {
        if (!$this->name->equals($newName)) {
            $this->name = $newName;
            $this->touch();
        }
    }

    /**
     * Met à jour l'adresse
     */
    public function updateAddress(Address $newAddress): void
    {
        if (!$this->address->equals($newAddress)) {
            $this->address = $newAddress;
            $this->touch();
        }
    }

    /**
     * Met à jour les informations de contact
     */
    public function updateContactInfo(ContactInfo $newContactInfo): void
    {
        if (!$this->contactInfo->equals($newContactInfo)) {
            $this->contactInfo = $newContactInfo;
            $this->touch();
        }
    }

    /**
     * Met à jour la description
     */
    public function updateDescription(?Description $newDescription): void
    {
        if ($this->description?->equals($newDescription) === false) {
            $this->description = $newDescription;
            $this->touch();
        }
    }

    /**
     * Ajoute du crédit au solde du tiers (pour les clients)
     */
    public function addCredit(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('third_party', $this->id->getValue());
        }

        if (!$this->type->isClient()) {
            throw BusinessRuleViolationException::invalidOperation(
                'addCredit',
                'Seuls les clients peuvent avoir du crédit'
            );
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'addCredit',
                'Le montant du crédit doit être strictement positif'
            );
        }

        $this->balance = $this->balance->add($amount);
        $this->touch();
    }

    /**
     * Enlève du crédit du solde du tiers
     */
    public function removeCredit(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('third_party', $this->id->getValue());
        }

        if (!$this->type->isClient()) {
            throw BusinessRuleViolationException::invalidOperation(
                'removeCredit',
                'Seuls les clients peuvent avoir du crédit'
            );
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'removeCredit',
                'Le montant du crédit doit être strictement positif'
            );
        }

        if ($this->balance->compareTo($amount) < 0) {
            throw BusinessRuleViolationException::insufficientBalance(
                $this->balance,
                $amount,
                'Crédit insuffisant'
            );
        }

        $this->balance = $this->balance->subtract($amount);
        $this->touch();
    }

    /**
     * Ajoute de la dette au solde du tiers (pour les fournisseurs)
     */
    public function addDebt(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('third_party', $this->id->getValue());
        }

        if (!$this->type->isSupplier()) {
            throw BusinessRuleViolationException::invalidOperation(
                'addDebt',
                'Seuls les fournisseurs peuvent avoir de la dette'
            );
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'addDebt',
                'Le montant de la dette doit être strictement positif'
            );
        }

        // Pour la dette, on ajoute le montant au solde négatif
        $this->balance = $this->balance->subtract($amount);
        $this->touch();
    }

    /**
     * Règle une partie de la dette du tiers
     */
    public function payDebt(Amount $amount): void
    {
        if (!$this->isActive) {
            throw BusinessRuleViolationException::inactiveEntity('third_party', $this->id->getValue());
        }

        if (!$this->type->isSupplier()) {
            throw BusinessRuleViolationException::invalidOperation(
                'payDebt',
                'Seuls les fournisseurs peuvent avoir de la dette'
            );
        }

        if ($amount->isZero() || $amount->isNegative()) {
            throw BusinessRuleViolationException::invalidAmount(
                'payDebt',
                'Le montant du paiement doit être strictement positif'
            );
        }

        // Pour payer la dette, on réduit le solde négatif
        $this->balance = $this->balance->add($amount);
        $this->touch();
    }

    /**
     * Met à jour manuellement le solde (pour réconciliation)
     */
    public function updateBalance(Amount $newBalance): void
    {
        $this->balance = $newBalance;
        $this->touch();
    }

    /**
     * Active le tiers
     */
    public function activate(): void
    {
        if (!$this->isActive) {
            $this->isActive = true;
            $this->touch();
        }
    }

    /**
     * Désactive le tiers
     */
    public function deactivate(): void
    {
        if ($this->isActive) {
            $this->isActive = false;
            $this->touch();
        }
    }

    /**
     * Vérifie si le tiers peut être supprimé
     */
    public function canBeDeleted(): bool
    {
        // Un tiers peut être supprimé seulement s'il n'a pas de transactions
        // Cette vérification devra être feita dans les services du domaine
        return $this->isActive;
    }

    /**
     * Vérifie si deux tiers sont identiques
     */
    public function equals(ThirdParty $other): bool
    {
        return $this->id->equals($other->id);
    }

    /**
     * Vérifie si le tiers a des informations de contact
     */
    public function hasContactInfo(): bool
    {
        return $this->contactInfo->hasInfo();
    }

    /**
     * Vérifie si le tiers a une adresse
     */
    public function hasAddress(): bool
    {
        return $this->address->hasInfo();
    }

    /**
     * Obtient le solde formaté pour l'affichage
     */
    public function getFormattedBalance(): string
    {
        $amount = $this->balance->getValue();
        $formatted = number_format(abs($amount), 2, ',', ' ') . ' XAF';
        
        if ($amount > 0) {
            return '+ ' . $formatted;
        } elseif ($amount < 0) {
            return '- ' . $formatted;
        } else {
            return $formatted;
        }
    }

    /**
     * Obtient une représentation condensée pour les listes
     */
    public function getCompactInfo(): array
    {
        return [
            'id' => $this->id->getValue(),
            'code' => $this->code->getValue(),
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
            'code' => $this->code->getValue(),
            'name' => $this->name->getValue(),
            'type' => [
                'value' => $this->type->getValue(),
                'label' => $this->type->getLabel(),
                'icon' => $this->type->getIcon(),
                'color' => $this->type->getColor(),
            ],
            'address' => [
                'formatted' => $this->address->getFormatted(),
                'compact' => $this->address->getCompact(),
            ],
            'contactInfo' => [
                'formatted' => $this->contactInfo->getFormatted(),
                'name' => $this->contactInfo->getFullName(),
            ],
            'description' => $this->description?->getValue(),
            'balance' => [
                'value' => $this->balance->getValue(),
                'formatted' => $this->getFormattedBalance(),
            ],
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
        // Règle 1: Les clients doivent avoir au minimum un nom et un code
        if ($this->type->isClient() && (empty($this->name->getValue()) || empty($this->code->getValue()))) {
            throw BusinessRuleViolationException::requiredField(
                'client',
                'Les clients doivent avoir un nom et un code'
            );
        }

        // Règle 2: Les fournisseurs doivent avoir au minimum un nom et un code
        if ($this->type->isSupplier() && (empty($this->name->getValue()) || empty($this->code->getValue()))) {
            throw BusinessRuleViolationException::requiredField(
                'supplier',
                'Les fournisseurs doivent avoir un nom et un code'
            );
        }

        // Règle 3: Le type "les_deux" doit être cohérent avec le nom
        if ($this->type->isBoth() && !$this->name->contains('&') && !$this->name->contains('et')) {
            throw BusinessRuleViolationException::coherenceCheck(
                'Un tiers "client & fournisseur" devrait normalement avoir un nom reflétant cette dualité'
            );
        }

        // Règle 4: Vérifier la cohérence des informations de contact
        if (!$this->contactInfo->hasInfo() && !$this->address->hasInfo()) {
            throw BusinessRuleViolationException::insufficientInfo(
                'Le tiers doit avoir au minimum des informations de contact ou une adresse'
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
            'code' => $this->code->getValue(),
            'name' => $this->name->getValue(),
            'type' => $this->type->getValue(),
            'address' => $this->address->jsonSerialize(),
            'contactInfo' => $this->contactInfo->jsonSerialize(),
            'description' => $this->description?->getValue(),
            'balance' => $this->balance->getValue(),
            'isActive' => $this->isActive,
            'createdAt' => $this->createdAt->format('c'),
            'updatedAt' => $this->updatedAt->format('c'),
        ];
    }

    public function __toString(): string
    {
        return sprintf(
            '%s (%s) - %s',
            $this->name->getValue(),
            $this->code->getValue(),
            $this->type->getLabel()
        );
    }
}