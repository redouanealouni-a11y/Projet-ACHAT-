<?php

declare(strict_types=1);

namespace Yamo\Domain\Repositories;

use Yamo\Domain\Entities\Transaction;
use Yamo\Domain\ValueObjects\TransactionId;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\TransferReference;

/**
 * Interface du repository pour les transactions
 * Définit le contrat pour la persistance des transactions
 */
interface TransactionRepositoryInterface
{
    /**
     * Sauvegarde une transaction
     */
    public function save(Transaction $transaction): void;

    /**
     * Trouve une transaction par son ID
     */
    public function findById(TransactionId $id): ?Transaction;

    /**
     * Trouve toutes les transactions d'un compte
     */
    public function findByAccountId(AccountId $accountId, int $limit = 50, int $offset = 0): array;

    /**
     * Trouve toutes les transactions d'un tiers
     */
    public function findByThirdPartyId(ThirdPartyId $thirdPartyId, int $limit = 50, int $offset = 0): array;

    /**
     * Trouve les transactions d'un virement
     */
    public function findByTransferReference(TransferReference $transferReference): array;

    /**
     * Trouve les transactions avec filtres
     */
    public function findWithFilters(TransactionFilters $filters): array;

    /**
     * Supprime une transaction
     */
    public function delete(TransactionId $id): void;

    /**
     * Compte le nombre total de transactions
     */
    public function count(?TransactionFilters $filters = null): int;

    /**
     * Vérifie si une transaction existe
     */
    public function exists(TransactionId $id): bool;

    /**
     * Trouve la dernière transaction d'un compte
     */
    public function findLastByAccountId(AccountId $accountId): ?Transaction;

    /**
     * Trouve les transactions par période
     */
    public function findByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array;
}

/**
 * Interface du repository pour les comptes
 */
interface AccountRepositoryInterface
{
    /**
     * Sauvegarde un compte
     */
    public function save(Account $account): void;

    /**
     * Trouve un compte par son ID
     */
    public function findById(AccountId $id): ?Account;

    /**
     * Trouve tous les comptes actifs
     */
    public function findAllActive(): array;

    /**
     * Trouve les comptes par type
     */
    public function findByType(string $type): array;

    /**
     * Trouve un compte par son nom
     */
    public function findByName(string $name): ?Account;

    /**
     * Supprime un compte (soft delete)
     */
    public function delete(AccountId $id): void;

    /**
     * Vérifie si un compte existe
     */
    public function exists(AccountId $id): bool;

    /**
     * Recherche de comptes par texte
     */
    public function search(string $query, ?string $type = null): array;
}

/**
 * Interface du repository pour les tiers
 */
interface ThirdPartyRepositoryInterface
{
    /**
     * Sauvegarde un tiers
     */
    public function save(ThirdParty $thirdParty): void;

    /**
     * Trouve un tiers par son ID
     */
    public function findById(ThirdPartyId $id): ?ThirdParty;

    /**
     * Trouve tous les tiers actifs
     */
    public function findAllActive(): array;

    /**
     * Trouve les tiers par type
     */
    public function findByType(string $type): array;

    /**
     * Trouve un tiers par son code
     */
    public function findByCode(string $code): ?ThirdParty;

    /**
     * Supprime un tiers (soft delete)
     */
    public function delete(ThirdPartyId $id): void;

    /**
     * Vérifie si un tiers existe
     */
    public function exists(ThirdPartyId $id): bool;

    /**
     * Recherche de tiers par texte
     */
    public function search(string $query, ?string $type = null): array;

    /**
     * Génère un code unique pour un nouveau tiers
     */
    public function generateUniqueCode(string $type, string $raisonSociale): string;
}

/**
 * Classe pour les filtres de recherche de transactions
 */
class TransactionFilters
{
    private ?string $search = null;
    private ?string $type = null;
    private ?AccountId $accountId = null;
    private ?ThirdPartyId $thirdPartyId = null;
    private ?\DateTimeInterface $dateFrom = null;
    private ?\DateTimeInterface $dateTo = null;
    private ?int $limit = null;
    private ?int $offset = null;
    private ?string $sortBy = null;
    private ?string $sortDirection = null;

    public function __construct()
    {
        $this->limit = 50;
        $this->offset = 0;
        $this->sortBy = 'date';
        $this->sortDirection = 'DESC';
    }

    public function setSearch(?string $search): self
    {
        $this->search = $search;
        return $this;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function setAccountId(?AccountId $accountId): self
    {
        $this->accountId = $accountId;
        return $this;
    }

    public function setThirdPartyId(?ThirdPartyId $thirdPartyId): self
    {
        $this->thirdPartyId = $thirdPartyId;
        return $this;
    }

    public function setDateFrom(?\DateTimeInterface $dateFrom): self
    {
        $this->dateFrom = $dateFrom;
        return $this;
    }

    public function setDateTo(?\DateTimeInterface $dateTo): self
    {
        $this->dateTo = $dateTo;
        return $this;
    }

    public function setLimit(?int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function setOffset(?int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function setSorting(string $sortBy, string $direction = 'DESC'): self
    {
        $this->sortBy = $sortBy;
        $this->sortDirection = strtoupper($direction);
        return $this;
    }

    // Getters
    public function getSearch(): ?string { return $this->search; }
    public function getType(): ?string { return $this->type; }
    public function getAccountId(): ?AccountId { return $this->accountId; }
    public function getThirdPartyId(): ?ThirdPartyId { return $this->thirdPartyId; }
    public function getDateFrom(): ?\DateTimeInterface { return $this->dateFrom; }
    public function getDateTo(): ?\DateTimeInterface { return $this->dateTo; }
    public function getLimit(): ?int { return $this->limit; }
    public function getOffset(): ?int { return $this->offset; }
    public function getSortBy(): ?string { return $this->sortBy; }
    public function getSortDirection(): ?string { return $this->sortDirection; }

    /**
     * Convertit en tableau pour les requêtes
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'type' => $this->type,
            'account_id' => $this->accountId?->getValue(),
            'third_party_id' => $this->thirdPartyId?->getValue(),
            'date_from' => $this->dateFrom?->format('Y-m-d'),
            'date_to' => $this->dateTo?->format('Y-m-d'),
            'limit' => $this->limit,
            'offset' => $this->offset,
            'sort_by' => $this->sortBy,
            'sort_direction' => $this->sortDirection,
        ];
    }
}