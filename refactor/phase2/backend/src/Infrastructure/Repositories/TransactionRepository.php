<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Repositories;

use Yamo\Domain\Entities\Transaction;
use Yamo\Domain\Repositories\TransactionRepositoryInterface;
use Yamo\Domain\Repositories\TransactionFilters;
use Yamo\Domain\ValueObjects\TransactionId;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\TransferReference;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\ValueObjects\TransactionDate;
use Yamo\Domain\ValueObjects\TransactionType;
use Yamo\Domain\ValueObjects\PaymentMethod;
use Yamo\Domain\ValueObjects\BankStatus;
use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Shared\Exceptions\EntityNotFoundException;
use Yamo\Shared\Exceptions\RepositoryException;
use Yamo\Shared\Exceptions\DatabaseException;
use PDOException;
use ReflectionClass;

/**
 * Repository concret pour les transactions
 * Implémente la persistance PostgreSQL pour les entités Transaction
 */
class TransactionRepository implements TransactionRepositoryInterface
{
    private DatabaseManager $db;

    public function __construct(DatabaseManager $db)
    {
        $this->db = $db;
    }

    /**
     * Sauvegarde une transaction en base de données
     */
    public function save(Transaction $transaction): void
    {
        try {
            $this->db->beginTransaction();

            if ($this->exists($transaction->getId())) {
                $this->updateTransaction($transaction);
            } else {
                $this->insertTransaction($transaction);
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la sauvegarde de la transaction: ' . $e->getMessage(),
                ['transaction_id' => $transaction->getId()->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw new RepositoryException(
                'Erreur lors de la sauvegarde de la transaction: ' . $e->getMessage(),
                ['transaction_id' => $transaction->getId()->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve une transaction par son ID
     */
    public function findById(TransactionId $id): ?Transaction
    {
        try {
            $sql = "SELECT * FROM transactions WHERE id = ?";
            $row = $this->db->fetchOne($sql, [$id->getValue()]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche de la transaction: ' . $e->getMessage(),
                ['transaction_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve toutes les transactions d'un compte
     */
    public function findByAccountId(AccountId $accountId, int $limit = 50, int $offset = 0): array
    {
        try {
            $sql = "SELECT * FROM transactions 
                    WHERE account_id = ? 
                    ORDER BY date DESC, created_at DESC 
                    LIMIT ? OFFSET ?";
            
            $rows = $this->db->fetchAll($sql, [$accountId->getValue(), $limit, $offset]);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des transactions par compte: ' . $e->getMessage(),
                ['account_id' => $accountId->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve toutes les transactions d'un tiers
     */
    public function findByThirdPartyId(ThirdPartyId $thirdPartyId, int $limit = 50, int $offset = 0): array
    {
        try {
            $sql = "SELECT * FROM transactions 
                    WHERE tiers_id = ? 
                    ORDER BY date DESC, created_at DESC 
                    LIMIT ? OFFSET ?";
            
            $rows = $this->db->fetchAll($sql, [$thirdPartyId->getValue(), $limit, $offset]);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des transactions par tiers: ' . $e->getMessage(),
                ['third_party_id' => $thirdPartyId->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve les transactions d'un virement
     */
    public function findByTransferReference(TransferReference $transferReference): array
    {
        try {
            $sql = "SELECT * FROM transactions 
                    WHERE transfer_ref = ? 
                    ORDER BY created_at";
            
            $rows = $this->db->fetchAll($sql, [$transferReference->getValue()]);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des transactions par référence de virement: ' . $e->getMessage(),
                ['transfer_reference' => $transferReference->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve les transactions avec filtres
     */
    public function findWithFilters(TransactionFilters $filters): array
    {
        try {
            $whereClauses = [];
            $params = [];

            // Construction dynamique de la requête WHERE
            if ($filters->getSearch()) {
                $whereClauses[] = "(description ILIKE ? OR notes ILIKE ? OR reference ILIKE ?)";
                $searchPattern = '%' . $filters->getSearch() . '%';
                $params[] = $searchPattern;
                $params[] = $searchPattern;
                $params[] = $searchPattern;
            }

            if ($filters->getType()) {
                $whereClauses[] = "type = ?";
                $params[] = $filters->getType();
            }

            if ($filters->getAccountId()) {
                $whereClauses[] = "account_id = ?";
                $params[] = $filters->getAccountId()->getValue();
            }

            if ($filters->getThirdPartyId()) {
                $whereClauses[] = "tiers_id = ?";
                $params[] = $filters->getThirdPartyId()->getValue();
            }

            if ($filters->getDateFrom()) {
                $whereClauses[] = "date >= ?";
                $params[] = $filters->getDateFrom()->format('Y-m-d');
            }

            if ($filters->getDateTo()) {
                $whereClauses[] = "date <= ?";
                $params[] = $filters->getDateTo()->format('Y-m-d');
            }

            $whereClause = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);
            
            $orderBy = sprintf(
                'ORDER BY %s %s',
                $filters->getSortBy() ?? 'date',
                $filters->getSortDirection() ?? 'DESC'
            );

            $sql = "SELECT * FROM transactions {$whereClause} {$orderBy}";
            
            if ($filters->getLimit()) {
                $sql .= " LIMIT ?";
                $params[] = $filters->getLimit();
                
                if ($filters->getOffset()) {
                    $sql .= " OFFSET ?";
                    $params[] = $filters->getOffset();
                }
            }

            $rows = $this->db->fetchAll($sql, $params);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche avec filtres: ' . $e->getMessage(),
                ['filters' => $filters->toArray()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Supprime une transaction
     */
    public function delete(TransactionId $id): void
    {
        try {
            $this->db->beginTransaction();

            // Vérifier que la transaction existe
            if (!$this->exists($id)) {
                throw new EntityNotFoundException(
                    'Transaction non trouvée',
                    ['transaction_id' => $id->getValue()]
                );
            }

            $sql = "DELETE FROM transactions WHERE id = ?";
            $affectedRows = $this->db->execute($sql, [$id->getValue()]);

            if ($affectedRows === 0) {
                throw new RepositoryException(
                    'Aucune transaction supprimée',
                    ['transaction_id' => $id->getValue()]
                );
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la suppression de la transaction: ' . $e->getMessage(),
                ['transaction_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Compte le nombre total de transactions
     */
    public function count(?TransactionFilters $filters = null): int
    {
        try {
            if ($filters === null) {
                $sql = "SELECT COUNT(*) as count FROM transactions";
                $result = $this->db->fetchOne($sql);
                return (int) $result['count'];
            }

            $whereClauses = [];
            $params = [];

            if ($filters->getSearch()) {
                $whereClauses[] = "(description ILIKE ? OR notes ILIKE ? OR reference ILIKE ?)";
                $searchPattern = '%' . $filters->getSearch() . '%';
                $params[] = $searchPattern;
                $params[] = $searchPattern;
                $params[] = $searchPattern;
            }

            if ($filters->getType()) {
                $whereClauses[] = "type = ?";
                $params[] = $filters->getType();
            }

            if ($filters->getAccountId()) {
                $whereClauses[] = "account_id = ?";
                $params[] = $filters->getAccountId()->getValue();
            }

            if ($filters->getThirdPartyId()) {
                $whereClauses[] = "tiers_id = ?";
                $params[] = $filters->getThirdPartyId()->getValue();
            }

            if ($filters->getDateFrom()) {
                $whereClauses[] = "date >= ?";
                $params[] = $filters->getDateFrom()->format('Y-m-d');
            }

            if ($filters->getDateTo()) {
                $whereClauses[] = "date <= ?";
                $params[] = $filters->getDateTo()->format('Y-m-d');
            }

            $whereClause = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);
            $sql = "SELECT COUNT(*) as count FROM transactions {$whereClause}";

            $result = $this->db->fetchOne($sql, $params);
            return (int) $result['count'];
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors du comptage des transactions: ' . $e->getMessage(),
                ['filters' => $filters?->toArray()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Vérifie si une transaction existe
     */
    public function exists(TransactionId $id): bool
    {
        try {
            $sql = "SELECT 1 FROM transactions WHERE id = ? LIMIT 1";
            $result = $this->db->fetchOne($sql, [$id->getValue()]);
            return $result !== null;
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la vérification d\'existence de la transaction: ' . $e->getMessage(),
                ['transaction_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve la dernière transaction d'un compte
     */
    public function findLastByAccountId(AccountId $accountId): ?Transaction
    {
        try {
            $sql = "SELECT * FROM transactions 
                    WHERE account_id = ? 
                    ORDER BY date DESC, created_at DESC 
                    LIMIT 1";
            
            $row = $this->db->fetchOne($sql, [$accountId->getValue()]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche de la dernière transaction: ' . $e->getMessage(),
                ['account_id' => $accountId->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve les transactions par période
     */
    public function findByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        try {
            $sql = "SELECT * FROM transactions 
                    WHERE date >= ? AND date <= ? 
                    ORDER BY date DESC, created_at DESC";
            
            $params = [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ];
            
            $rows = $this->db->fetchAll($sql, $params);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des transactions par période: ' . $e->getMessage(),
                [
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d')
                ],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Insère une nouvelle transaction
     */
    private function insertTransaction(Transaction $transaction): void
    {
        $sql = "
            INSERT INTO transactions (
                id, type, description, amount, date, account_id, tiers_id, 
                balance_after, transfer_ref, notes, reference, payment_method, 
                bank_status, value_date, effective_date, bank_notes, 
                general_comments, created_at, updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $params = [
            $transaction->getId()->getValue(),
            $transaction->getType()->getValue(),
            $transaction->getDescription()->getValue(),
            $transaction->getAmount()->getValue(),
            $transaction->getDate()->getValue()->format('Y-m-d'),
            $transaction->getAccountId()?->getValue(),
            $transaction->getThirdPartyId()?->getValue(),
            $transaction->getBalanceAfter()?->getValue(),
            $transaction->getTransferReference()?->getValue(),
            $transaction->getNotes(),
            $transaction->getReference(),
            $transaction->getPaymentMethod()?->getValue(),
            $transaction->getBankStatus()?->getValue(),
            $transaction->getValueDate()?->getValue()->format('Y-m-d'),
            $transaction->getEffectiveDate()?->getValue()->format('Y-m-d'),
            $transaction->getBankNotes(),
            $transaction->getGeneralComments(),
            $transaction->getCreatedAt()->format('Y-m-d H:i:s'),
            $transaction->getUpdatedAt()->format('Y-m-d H:i:s')
        ];

        $this->db->execute($sql, $params);
    }

    /**
     * Met à jour une transaction existante
     */
    private function updateTransaction(Transaction $transaction): void
    {
        $sql = "
            UPDATE transactions SET 
                type = ?, description = ?, amount = ?, date = ?, account_id = ?, 
                tiers_id = ?, balance_after = ?, transfer_ref = ?, notes = ?, 
                reference = ?, payment_method = ?, bank_status = ?, value_date = ?, 
                effective_date = ?, bank_notes = ?, general_comments = ?, updated_at = ?
            WHERE id = ?
        ";

        $params = [
            $transaction->getType()->getValue(),
            $transaction->getDescription()->getValue(),
            $transaction->getAmount()->getValue(),
            $transaction->getDate()->getValue()->format('Y-m-d'),
            $transaction->getAccountId()?->getValue(),
            $transaction->getThirdPartyId()?->getValue(),
            $transaction->getBalanceAfter()?->getValue(),
            $transaction->getTransferReference()?->getValue(),
            $transaction->getNotes(),
            $transaction->getReference(),
            $transaction->getPaymentMethod()?->getValue(),
            $transaction->getBankStatus()?->getValue(),
            $transaction->getValueDate()?->getValue()->format('Y-m-d'),
            $transaction->getEffectiveDate()?->getValue()->format('Y-m-d'),
            $transaction->getBankNotes(),
            $transaction->getGeneralComments(),
            $transaction->getUpdatedAt()->format('Y-m-d H:i:s'),
            $transaction->getId()->getValue()
        ];

        $affectedRows = $this->db->execute($sql, $params);

        if ($affectedRows === 0) {
            throw new RepositoryException(
                'Aucune transaction mise à jour',
                ['transaction_id' => $transaction->getId()->getValue()]
            );
        }
    }

    /**
     * Mappe une ligne de base de données vers une entité Transaction
     */
    private function mapRowToEntity(array $row): Transaction
    {
        try {
            // Reconstruction des Value Objects depuis les données de la DB
            $id = TransactionId::fromString($row['id']);
            $amount = Amount::fromFloat((float) $row['amount']);
            $description = Description::fromString($row['description']);
            $type = new TransactionType($row['type']);
            $date = TransactionDate::fromString($row['date']);
            
            $createdAt = new \DateTimeImmutable($row['created_at'] ?? 'now');
            $updatedAt = new \DateTimeImmutable($row['updated_at'] ?? 'now');
            
            // Propriétés optionnelles
            $accountId = $row['account_id'] ? AccountId::fromString($row['account_id']) : null;
            $thirdPartyId = $row['tiers_id'] ? ThirdPartyId::fromString($row['tiers_id']) : null;
            $balanceAfter = $row['balance_after'] ? Amount::fromFloat((float) $row['balance_after']) : null;

            // Création de l'entité de base avec fromPersistence
            $transaction = Transaction::fromPersistence(
                $id,
                $amount,
                $description,
                $type,
                $date,
                $createdAt,
                $updatedAt,
                $accountId,
                $thirdPartyId,
                $balanceAfter
            );

            // Configuration des propriétés optionnelles via les setters
            if ($row['payment_method']) {
                $transaction->setPaymentMethod(new PaymentMethod($row['payment_method']));
            }

            // Configuration des informations bancaires
            $transaction->setBankingInfo(
                $row['reference'] ?: null,
                $row['value_date'] ? TransactionDate::fromString($row['value_date']) : null,
                $row['effective_date'] ? TransactionDate::fromString($row['effective_date']) : null,
                $row['bank_notes'] ?: null
            );

            // Pour les propriétés qui n'ont pas de setters publics, 
            // nous devrons utiliser la réflection ou étendre l'entité
            if ($row['bank_status']) {
                $this->setPrivateProperty($transaction, 'bankStatus', new BankStatus($row['bank_status']));
            }

            if ($row['transfer_ref']) {
                $this->setPrivateProperty($transaction, 'transferReference', TransferReference::fromString($row['transfer_ref']));
            }

            if ($row['general_comments']) {
                $this->setPrivateProperty($transaction, 'generalComments', $row['general_comments']);
            }

            return $transaction;

        } catch (\Exception $e) {
            throw new RepositoryException(
                'Erreur lors du mapping de la ligne vers l\'entité Transaction: ' . $e->getMessage(),
                ['row' => $row],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Utilise la réflection pour définir des propriétés privées
     * Solution temporaire en attendant des setters appropriés sur l'entité
     */
    private function setPrivateProperty(Transaction $transaction, string $propertyName, $value): void
    {
        $reflection = new \ReflectionClass($transaction);
        $property = $reflection->getProperty($propertyName);
        $property->setAccessible(true);
        $property->setValue($transaction, $value);
    }
}