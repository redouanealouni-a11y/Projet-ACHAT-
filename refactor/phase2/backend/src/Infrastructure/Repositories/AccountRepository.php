<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Repositories;

use Yamo\Domain\Entities\Account;
use Yamo\Domain\Repositories\AccountRepositoryInterface;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\AccountName;
use Yamo\Domain\ValueObjects\AccountType;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\ValueObjects\BankInfo;
use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Shared\Exceptions\EntityNotFoundException;
use Yamo\Shared\Exceptions\RepositoryException;
use Yamo\Shared\Exceptions\DatabaseException;
use PDOException;
use ReflectionClass;

/**
 * Repository concret pour les comptes
 * Implémente la persistance PostgreSQL pour les entités Account
 */
class AccountRepository implements AccountRepositoryInterface
{
    private DatabaseManager $db;

    public function __construct(DatabaseManager $db)
    {
        $this->db = $db;
    }

    /**
     * Sauvegarde un compte en base de données
     */
    public function save(Account $account): void
    {
        try {
            $this->db->beginTransaction();

            if ($this->exists($account->getId())) {
                $this->updateAccount($account);
            } else {
                $this->insertAccount($account);
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la sauvegarde du compte: ' . $e->getMessage(),
                ['account_id' => $account->getId()->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw new RepositoryException(
                'Erreur lors de la sauvegarde du compte: ' . $e->getMessage(),
                ['account_id' => $account->getId()->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve un compte par son ID
     */
    public function findById(AccountId $id): ?Account
    {
        try {
            $sql = "SELECT * FROM comptes WHERE id = ? AND is_active = TRUE";
            $row = $this->db->fetchOne($sql, [$id->getValue()]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche du compte: ' . $e->getMessage(),
                ['account_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve tous les comptes actifs
     */
    public function findAllActive(): array
    {
        try {
            $sql = "SELECT * FROM comptes WHERE is_active = TRUE ORDER BY name";
            $rows = $this->db->fetchAll($sql);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des comptes actifs: ' . $e->getMessage(),
                [],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve les comptes par type
     */
    public function findByType(string $type): array
    {
        try {
            $sql = "SELECT * FROM comptes WHERE type = ? AND is_active = TRUE ORDER BY name";
            $rows = $this->db->fetchAll($sql, [$type]);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des comptes par type: ' . $e->getMessage(),
                ['type' => $type],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve un compte par son nom
     */
    public function findByName(string $name): ?Account
    {
        try {
            $sql = "SELECT * FROM comptes WHERE LOWER(name) = LOWER(?) AND is_active = TRUE LIMIT 1";
            $row = $this->db->fetchOne($sql, [$name]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche du compte par nom: ' . $e->getMessage(),
                ['name' => $name],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Supprime un compte (soft delete)
     */
    public function delete(AccountId $id): void
    {
        try {
            $this->db->beginTransaction();

            // Vérifier que le compte existe
            if (!$this->exists($id)) {
                throw new EntityNotFoundException(
                    'Compte non trouvé',
                    ['account_id' => $id->getValue()]
                );
            }

            $sql = "UPDATE comptes SET is_active = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $affectedRows = $this->db->execute($sql, [$id->getValue()]);

            if ($affectedRows === 0) {
                throw new RepositoryException(
                    'Aucun compte supprimé',
                    ['account_id' => $id->getValue()]
                );
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la suppression du compte: ' . $e->getMessage(),
                ['account_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Vérifie si un compte existe
     */
    public function exists(AccountId $id): bool
    {
        try {
            $sql = "SELECT 1 FROM comptes WHERE id = ? AND is_active = TRUE LIMIT 1";
            $result = $this->db->fetchOne($sql, [$id->getValue()]);
            return $result !== null;
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la vérification d\'existence du compte: ' . $e->getMessage(),
                ['account_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Recherche de comptes par texte
     */
    public function search(string $query, ?string $type = null): array
    {
        try {
            $whereClauses = ['is_active = TRUE'];
            $params = [];

            $whereClauses[] = "(name ILIKE ? OR description ILIKE ?)";
            $searchPattern = '%' . $query . '%';
            $params[] = $searchPattern;
            $params[] = $searchPattern;

            if ($type !== null) {
                $whereClauses[] = "type = ?";
                $params[] = $type;
            }

            $whereClause = implode(' AND ', $whereClauses);
            $sql = "SELECT * FROM comptes WHERE {$whereClause} ORDER BY name LIMIT 50";

            $rows = $this->db->fetchAll($sql, $params);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche de comptes: ' . $e->getMessage(),
                ['query' => $query, 'type' => $type],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Insère un nouveau compte
     */
    private function insertAccount(Account $account): void
    {
        $sql = "
            INSERT INTO comptes (
                id, name, type, balance, bank, description, is_active, created_at, updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        // Extraction des informations legacy pour compatibilité
        $bankInfo = $account->getBankInfo();
        $legacyBankField = $bankInfo->hasBankInfo() 
            ? $bankInfo->getValue() // Prend la valeur principale (IBAN ou nom de banque)
            : null;

        $params = [
            $account->getId()->getValue(),
            $account->getName()->getValue(),
            $account->getType()->getValue(),
            $account->getBalance()->getValue(),
            $legacyBankField,
            $account->getDescription()->getValue(),
            $account->isActive(),
            $account->getCreatedAt()->format('Y-m-d H:i:s'),
            $account->getUpdatedAt()->format('Y-m-d H:i:s')
        ];

        $this->db->execute($sql, $params);
    }

    /**
     * Met à jour un compte existant
     */
    private function updateAccount(Account $account): void
    {
        $sql = "
            UPDATE comptes SET 
                name = ?, type = ?, balance = ?, bank = ?, description = ?, 
                is_active = ?, updated_at = ?
            WHERE id = ?
        ";

        // Extraction des informations legacy pour compatibilité
        $bankInfo = $account->getBankInfo();
        $legacyBankField = $bankInfo->hasBankInfo() 
            ? $bankInfo->getValue()
            : null;

        $params = [
            $account->getName()->getValue(),
            $account->getType()->getValue(),
            $account->getBalance()->getValue(),
            $legacyBankField,
            $account->getDescription()->getValue(),
            $account->isActive(),
            $account->getUpdatedAt()->format('Y-m-d H:i:s'),
            $account->getId()->getValue()
        ];

        $affectedRows = $this->db->execute($sql, $params);

        if ($affectedRows === 0) {
            throw new RepositoryException(
                'Aucun compte mis à jour',
                ['account_id' => $account->getId()->getValue()]
            );
        }
    }

    /**
     * Mappe une ligne de base de données vers une entité Account
     */
    private function mapRowToEntity(array $row): Account
    {
        try {
            // Reconstruction des Value Objects depuis les données de la DB
            $id = AccountId::fromString($row['id']);
            $name = AccountName::fromString($row['name']);
            $type = new AccountType($row['type']);
            $balance = Amount::fromFloat((float) $row['balance']);
            
            $createdAt = new \DateTimeImmutable($row['created_at'] ?? 'now');
            $updatedAt = new \DateTimeImmutable($row['updated_at'] ?? 'now');
            $isActive = (bool) $row['is_active'];

            // Reconstruction des informations bancaires
            $bankInfo = new BankInfo(
                $row['bank'] ?: null, // bank
                null, // branch (pas dans l'ancienne DB)
                null, // iban (pas dans l'ancienne DB)
                null  // bic (pas dans l'ancienne DB)
            );

            // Description
            $description = $row['description'] 
                ? Description::fromString($row['description']) 
                : Description::fromString("");

            // Création de l'entité avec fromPersistence
            $account = Account::fromPersistence(
                $id,
                $name,
                $type,
                $balance,
                $bankInfo,
                $description,
                $isActive,
                $createdAt,
                $updatedAt
            );

            return $account;

        } catch (\Exception $e) {
            throw new RepositoryException(
                'Erreur lors du mapping de la ligne vers l\'entité Account: ' . $e->getMessage(),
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
    private function setPrivateProperty(Account $account, string $propertyName, $value): void
    {
        $reflection = new \ReflectionClass($account);
        $property = $reflection->getProperty($propertyName);
        $property->setAccessible(true);
        $property->setValue($account, $value);
    }
}