<?php

declare(strict_types=1);

namespace Yamo\Infrastructure\Repositories;

use Yamo\Domain\Entities\ThirdParty;
use Yamo\Domain\Repositories\ThirdPartyRepositoryInterface;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\ThirdPartyName;
use Yamo\Domain\ValueObjects\ThirdPartyCode;
use Yamo\Domain\ValueObjects\ThirdPartyType;
use Yamo\Domain\ValueObjects\Address;
use Yamo\Domain\ValueObjects\ContactInfo;
use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Shared\Exceptions\EntityNotFoundException;
use Yamo\Shared\Exceptions\RepositoryException;
use Yamo\Shared\Exceptions\DatabaseException;
use PDOException;
use ReflectionClass;

/**
 * Repository concret pour les tiers
 * Implémente la persistance PostgreSQL pour les entités ThirdParty
 */
class ThirdPartyRepository implements ThirdPartyRepositoryInterface
{
    private DatabaseManager $db;

    public function __construct(DatabaseManager $db)
    {
        $this->db = $db;
    }

    /**
     * Sauvegarde un tiers en base de données
     */
    public function save(ThirdParty $thirdParty): void
    {
        try {
            $this->db->beginTransaction();

            if ($this->exists($thirdParty->getId())) {
                $this->updateThirdParty($thirdParty);
            } else {
                $this->insertThirdParty($thirdParty);
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la sauvegarde du tiers: ' . $e->getMessage(),
                ['third_party_id' => $thirdParty->getId()->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw new RepositoryException(
                'Erreur lors de la sauvegarde du tiers: ' . $e->getMessage(),
                ['third_party_id' => $thirdParty->getId()->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve un tiers par son ID
     */
    public function findById(ThirdPartyId $id): ?ThirdParty
    {
        try {
            $sql = "SELECT * FROM tiers WHERE id = ? AND is_active = TRUE";
            $row = $this->db->fetchOne($sql, [$id->getValue()]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche du tiers: ' . $e->getMessage(),
                ['third_party_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve tous les tiers actifs
     */
    public function findAllActive(): array
    {
        try {
            $sql = "SELECT * FROM tiers WHERE is_active = TRUE ORDER BY raison_sociale";
            $rows = $this->db->fetchAll($sql);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des tiers actifs: ' . $e->getMessage(),
                [],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve les tiers par type
     */
    public function findByType(string $type): array
    {
        try {
            $sql = "SELECT * FROM tiers WHERE type = ? AND is_active = TRUE ORDER BY raison_sociale";
            $rows = $this->db->fetchAll($sql, [$type]);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche des tiers par type: ' . $e->getMessage(),
                ['type' => $type],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Trouve un tiers par son code
     */
    public function findByCode(string $code): ?ThirdParty
    {
        try {
            $sql = "SELECT * FROM tiers WHERE code = ? AND is_active = TRUE LIMIT 1";
            $row = $this->db->fetchOne($sql, [$code]);

            if (!$row) {
                return null;
            }

            return $this->mapRowToEntity($row);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche du tiers par code: ' . $e->getMessage(),
                ['code' => $code],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Supprime un tiers (soft delete)
     */
    public function delete(ThirdPartyId $id): void
    {
        try {
            $this->db->beginTransaction();

            // Vérifier que le tiers existe
            if (!$this->exists($id)) {
                throw new EntityNotFoundException(
                    'Tiers non trouvé',
                    ['third_party_id' => $id->getValue()]
                );
            }

            $sql = "UPDATE tiers SET is_active = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $affectedRows = $this->db->execute($sql, [$id->getValue()]);

            if ($affectedRows === 0) {
                throw new RepositoryException(
                    'Aucun tiers supprimé',
                    ['third_party_id' => $id->getValue()]
                );
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollback();
            throw new DatabaseException(
                'Erreur lors de la suppression du tiers: ' . $e->getMessage(),
                ['third_party_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Vérifie si un tiers existe
     */
    public function exists(ThirdPartyId $id): bool
    {
        try {
            $sql = "SELECT 1 FROM tiers WHERE id = ? AND is_active = TRUE LIMIT 1";
            $result = $this->db->fetchOne($sql, [$id->getValue()]);
            return $result !== null;
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la vérification d\'existence du tiers: ' . $e->getMessage(),
                ['third_party_id' => $id->getValue()],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Recherche de tiers par texte
     */
    public function search(string $query, ?string $type = null): array
    {
        try {
            $whereClauses = ['is_active = TRUE'];
            $params = [];

            $whereClauses[] = "(raison_sociale ILIKE ? OR code ILIKE ? OR contact_email ILIKE ?)";
            $searchPattern = '%' . $query . '%';
            $params[] = $searchPattern;
            $params[] = $searchPattern;
            $params[] = $searchPattern;

            if ($type !== null) {
                $whereClauses[] = "type = ?";
                $params[] = $type;
            }

            $whereClause = implode(' AND ', $whereClauses);
            $sql = "SELECT * FROM tiers WHERE {$whereClause} ORDER BY raison_sociale LIMIT 50";

            $rows = $this->db->fetchAll($sql, $params);
            
            return array_map([$this, 'mapRowToEntity'], $rows);
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la recherche de tiers: ' . $e->getMessage(),
                ['query' => $query, 'type' => $type],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Génère un code unique pour un nouveau tiers
     */
    public function generateUniqueCode(string $type, string $raisonSociale): string
    {
        try {
            // Génération du code basé sur le type et les initiales
            $prefix = strtoupper(substr($type, 0, 3));
            $initials = $this->extractInitials($raisonSociale);
            
            // Commencer avec le format: PREFIX-INITIALS-001
            $baseCode = $prefix . '-' . $initials;
            $counter = 1;
            
            do {
                $code = $baseCode . '-' . str_pad((string)$counter, 3, '0', STR_PAD_LEFT);
                $exists = $this->codeExists($code);
                $counter++;
            } while ($exists && $counter <= 999);
            
            if ($counter > 999) {
                // Si on ne trouve pas de code unique, utiliser un UUID tronqué
                $code = $prefix . '-' . substr(uniqid(), -8);
            }
            
            return $code;
        } catch (PDOException $e) {
            throw new DatabaseException(
                'Erreur lors de la génération du code unique: ' . $e->getMessage(),
                ['type' => $type, 'raison_sociale' => $raisonSociale],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Vérifie si un code existe déjà
     */
    private function codeExists(string $code): bool
    {
        $sql = "SELECT 1 FROM tiers WHERE code = ? LIMIT 1";
        $result = $this->db->fetchOne($sql, [$code]);
        return $result !== null;
    }

    /**
     * Extrait les initiales d'une raison sociale
     */
    private function extractInitials(string $raisonSociale): string
    {
        $words = explode(' ', strtoupper(trim($raisonSociale)));
        $initials = '';
        
        foreach (array_slice($words, 0, 3) as $word) { // Max 3 mots
            if (!empty($word)) {
                $initials .= substr($word, 0, 1);
            }
        }
        
        return $initials ?: 'XXX';
    }

    /**
     * Insère un nouveau tiers
     */
    private function insertThirdParty(ThirdParty $thirdParty): void
    {
        $sql = "
            INSERT INTO tiers (
                id, type, code, raison_sociale, contact_nom, contact_prenom, 
                contact_fonction, contact_telephone, contact_email, adresse_ligne_1, 
                adresse_ligne_2, code_postal, ville, pays, notes, is_active, 
                created_at, updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        // Extraction des informations pour compatibilité avec l'ancienne DB
        $address = $thirdParty->getAddress();
        $contactInfo = $thirdParty->getContactInfo();

        $params = [
            $thirdParty->getId()->getValue(),
            $thirdParty->getType()->getValue(),
            $thirdParty->getCode()->getValue(),
            $thirdParty->getName()->getValue(),
            $contactInfo->getName(),
            $contactInfo->getFirstName(),
            $contactInfo->getPosition(),
            $contactInfo->getPhone(),
            $contactInfo->getEmail(),
            $address->getLine1(),
            $address->getLine2(),
            $address->getPostalCode(),
            $address->getCity(),
            $address->getCountry(),
            $thirdParty->getDescription()?->getValue(),
            $thirdParty->isActive(),
            $thirdParty->getCreatedAt()->format('Y-m-d H:i:s'),
            $thirdParty->getUpdatedAt()->format('Y-m-d H:i:s')
        ];

        $this->db->execute($sql, $params);
    }

    /**
     * Met à jour un tiers existant
     */
    private function updateThirdParty(ThirdParty $thirdParty): void
    {
        $sql = "
            UPDATE tiers SET 
                type = ?, code = ?, raison_sociale = ?, contact_nom = ?, contact_prenom = ?, 
                contact_fonction = ?, contact_telephone = ?, contact_email = ?, 
                adresse_ligne_1 = ?, adresse_ligne_2 = ?, code_postal = ?, ville = ?, 
                pays = ?, notes = ?, is_active = ?, updated_at = ?
            WHERE id = ?
        ";

        // Extraction des informations pour compatibilité avec l'ancienne DB
        $address = $thirdParty->getAddress();
        $contactInfo = $thirdParty->getContactInfo();

        $params = [
            $thirdParty->getType()->getValue(),
            $thirdParty->getCode()->getValue(),
            $thirdParty->getName()->getValue(),
            $contactInfo->getName(),
            $contactInfo->getFirstName(),
            $contactInfo->getPosition(),
            $contactInfo->getPhone(),
            $contactInfo->getEmail(),
            $address->getLine1(),
            $address->getLine2(),
            $address->getPostalCode(),
            $address->getCity(),
            $address->getCountry(),
            $thirdParty->getDescription()?->getValue(),
            $thirdParty->isActive(),
            $thirdParty->getUpdatedAt()->format('Y-m-d H:i:s'),
            $thirdParty->getId()->getValue()
        ];

        $affectedRows = $this->db->execute($sql, $params);

        if ($affectedRows === 0) {
            throw new RepositoryException(
                'Aucun tiers mis à jour',
                ['third_party_id' => $thirdParty->getId()->getValue()]
            );
        }
    }

    /**
     * Mappe une ligne de base de données vers une entité ThirdParty
     */
    private function mapRowToEntity(array $row): ThirdParty
    {
        try {
            // Reconstruction des Value Objects depuis les données de la DB
            $id = ThirdPartyId::fromString($row['id']);
            $name = ThirdPartyName::fromString($row['raison_sociale']);
            $code = ThirdPartyCode::fromString($row['code']);
            $type = new ThirdPartyType($row['type']);
            
            $createdAt = new \DateTimeImmutable($row['created_at'] ?? 'now');
            $updatedAt = new \DateTimeImmutable($row['updated_at'] ?? 'now');
            $isActive = (bool) $row['is_active'];

            // Reconstruction de l'adresse
            $address = new Address(
                $row['adresse_ligne_1'] ?: null,
                $row['adresse_ligne_2'] ?: null,
                $row['code_postal'] ?: null,
                $row['ville'] ?: null,
                $row['pays'] ?: 'France',
                null // region pas dans l'ancienne DB
            );

            // Reconstruction des informations de contact
            $contactInfo = ContactInfo::create(
                $row['contact_nom'] ?: null,
                $row['contact_prenom'] ?: null,
                $row['contact_fonction'] ?: null,
                $row['contact_telephone'] ?: null,
                null, // mobile pas dans l'ancienne DB
                $row['contact_email'] ?: null,
                null  // website pas dans l'ancienne DB
            );

            // Description/notes
            $description = $row['notes'] 
                ? Description::fromString($row['notes']) 
                : null;

            // Balance (s'il y a une colonne solde dans l'ancienne DB)
            $balance = Amount::fromFloat((float) ($row['solde'] ?? 0));

            // Création de l'entité avec fromPersistence
            $thirdParty = ThirdParty::fromPersistence(
                $id,
                $name,
                $code,
                $type,
                $address,
                $contactInfo,
                $description,
                $balance,
                $isActive,
                $createdAt,
                $updatedAt
            );

            return $thirdParty;

        } catch (\Exception $e) {
            throw new RepositoryException(
                'Erreur lors du mapping de la ligne vers l\'entité ThirdParty: ' . $e->getMessage(),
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
    private function setPrivateProperty(ThirdParty $thirdParty, string $propertyName, $value): void
    {
        $reflection = new \ReflectionClass($thirdParty);
        $property = $reflection->getProperty($propertyName);
        $property->setAccessible(true);
        $property->setValue($thirdParty, $value);
    }
}