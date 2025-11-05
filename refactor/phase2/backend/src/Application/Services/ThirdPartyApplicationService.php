<?php

declare(strict_types=1);

namespace Yamo\Application\Services;

use Yamo\Application\Commands\CreateThirdPartyCommand;
use Yamo\Application\Commands\UpdateThirdPartyCommand;
use Yamo\Application\Commands\AddCreditCommand;
use Yamo\Application\Commands\AddDebtCommand;
use Yamo\Application\Commands\PayDebtCommand;
use Yamo\Application\Queries\GetThirdPartyByIdQuery;
use Yamo\Application\Queries\GetThirdPartiesByTypeQuery;
use Yamo\Application\Queries\SearchThirdPartiesQuery;
use Yamo\Application\Queries\GenerateThirdPartyCodeQuery;
use Yamo\Domain\Entities\ThirdParty;
use Yamo\Domain\Repositories\ThirdPartyRepositoryInterface;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Service application pour les tiers
 * Orchestre les opérations entre la couche domaine et l'infrastructure
 */
class ThirdPartyApplicationService
{
    private LoggerInterface $logger;

    public function __construct(
        private ThirdPartyRepositoryInterface $thirdPartyRepository,
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Créer un nouveau tiers
     */
    public function createThirdParty(CreateThirdPartyCommand $command): ThirdParty
    {
        try {
            $this->logger->info('Création d\'un nouveau tiers', [
                'name' => $command->name->getValue(),
                'type' => $command->type->getValue()
            ]);

            // Générer ou utiliser le code fourni
            $code = $command->code ?? ThirdParty::generateCode(
                $command->type->getValue(),
                $command->name->getValue()
            );

            // Création selon le type
            $thirdParty = match($command->type->getValue()) {
                'client' => ThirdParty::createClient(
                    $command->name,
                    $code,
                    $command->address,
                    $command->contactInfo,
                    $command->description
                ),
                'fournisseur' => ThirdParty::createSupplier(
                    $command->name,
                    $code,
                    $command->address,
                    $command->contactInfo,
                    $command->description
                ),
                'les_deux' => ThirdParty::createBoth(
                    $command->name,
                    $code,
                    $command->address,
                    $command->contactInfo,
                    $command->description
                ),
                default => throw new ValidationException('Type de tiers invalide')
            };

            // Persistance via le repository
            $this->thirdPartyRepository->save($thirdParty);

            $this->logger->info('Tiers créé avec succès', [
                'third_party_id' => $thirdParty->getId()->getValue(),
                'code' => $code->getValue(),
                'type' => $command->type->getValue()
            ]);

            return $thirdParty;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création du tiers', [
                'error' => $e->getMessage(),
                'command' => $command->toArray()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer un tiers par ID
     */
    public function getThirdParty(GetThirdPartyByIdQuery $query): ?ThirdParty
    {
        try {
            $thirdParty = $this->thirdPartyRepository->findById($query->id);
            
            if ($thirdParty) {
                $this->logger->debug('Tiers trouvé', ['third_party_id' => $query->id->getValue()]);
            } else {
                $this->logger->debug('Tiers non trouvé', ['third_party_id' => $query->id->getValue()]);
            }

            return $thirdParty;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération du tiers', [
                'error' => $e->getMessage(),
                'third_party_id' => $query->id->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer tous les tiers actifs
     */
    public function getAllActiveThirdParties(): array
    {
        try {
            $thirdParties = $this->thirdPartyRepository->findAllActive();
            
            $this->logger->debug('Tiers actifs récupérés', [
                'count' => count($thirdParties)
            ]);

            return $thirdParties;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des tiers actifs', [
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer les tiers par type
     */
    public function getThirdPartiesByType(GetThirdPartiesByTypeQuery $query): array
    {
        try {
            $thirdParties = $this->thirdPartyRepository->findByType($query->type);
            
            $this->logger->debug('Tiers par type récupérés', [
                'type' => $query->type,
                'count' => count($thirdParties)
            ]);

            return $thirdParties;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des tiers par type', [
                'error' => $e->getMessage(),
                'type' => $query->type
            ]);

            throw $e;
        }
    }

    /**
     * Rechercher des tiers
     */
    public function searchThirdParties(SearchThirdPartiesQuery $query): array
    {
        try {
            $thirdParties = $this->thirdPartyRepository->search($query->query, $query->type);
            
            $this->logger->debug('Recherche de tiers', [
                'query' => $query->query,
                'type' => $query->type,
                'count' => count($thirdParties)
            ]);

            return $thirdParties;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la recherche de tiers', [
                'error' => $e->getMessage(),
                'query' => $query->query
            ]);

            throw $e;
        }
    }

    /**
     * Générer un code unique pour un tiers
     */
    public function generateThirdPartyCode(GenerateThirdPartyCodeQuery $query): string
    {
        try {
            $this->logger->debug('Génération de code tiers', [
                'type' => $query->type,
                'raison_sociale' => $query->raisonSociale,
                'counter' => $query->counter
            ]);

            $code = ThirdParty::generateCode($query->type, $query->raisonSociale, $query->counter);
            
            $this->logger->debug('Code généré avec succès', [
                'code' => $code->getValue()
            ]);

            return $code->getValue();

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la génération du code', [
                'error' => $e->getMessage(),
                'type' => $query->type,
                'raison_sociale' => $query->raisonSociale
            ]);

            throw $e;
        }
    }

    /**
     * Ajouter du crédit à un tiers (client)
     */
    public function addCredit(AddCreditCommand $command): void
    {
        try {
            $this->logger->info('Ajout de crédit tiers', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer le tiers
            $thirdParty = $this->thirdPartyRepository->findById($command->thirdPartyId);
            if (!$thirdParty) {
                throw new ValidationException('Tiers non trouvé');
            }

            // Vérifier que c'est un client
            if (!$thirdParty->getType()->isClient()) {
                throw new ValidationException('Seuls les clients peuvent avoir du crédit');
            }

            // Effectuer l'ajout de crédit via l'entité
            $thirdParty->addCredit($command->amount);

            // Persistance
            $this->thirdPartyRepository->save($thirdParty);

            $this->logger->info('Crédit ajouté avec succès', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'ajout de crédit', [
                'error' => $e->getMessage(),
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Ajouter de la dette à un tiers (fournisseur)
     */
    public function addDebt(AddDebtCommand $command): void
    {
        try {
            $this->logger->info('Ajout de dette tiers', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer le tiers
            $thirdParty = $this->thirdPartyRepository->findById($command->thirdPartyId);
            if (!$thirdParty) {
                throw new ValidationException('Tiers non trouvé');
            }

            // Vérifier que c'est un fournisseur
            if (!$thirdParty->getType()->isSupplier()) {
                throw new ValidationException('Seuls les fournisseurs peuvent avoir de la dette');
            }

            // Effectuer l'ajout de dette via l'entité
            $thirdParty->addDebt($command->amount);

            // Persistance
            $this->thirdPartyRepository->save($thirdParty);

            $this->logger->info('Dette ajoutée avec succès', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'ajout de dette', [
                'error' => $e->getMessage(),
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Règler une partie de la dette d'un tiers
     */
    public function payDebt(PayDebtCommand $command): void
    {
        try {
            $this->logger->info('Paiement de dette tiers', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer le tiers
            $thirdParty = $this->thirdPartyRepository->findById($command->thirdPartyId);
            if (!$thirdParty) {
                throw new ValidationException('Tiers non trouvé');
            }

            // Vérifier que c'est un fournisseur
            if (!$thirdParty->getType()->isSupplier()) {
                throw new ValidationException('Seuls les fournisseurs peuvent avoir de la dette');
            }

            // Effectuer le paiement de dette via l'entité
            $thirdParty->payDebt($command->amount);

            // Persistance
            $this->thirdPartyRepository->save($thirdParty);

            $this->logger->info('Paiement de dette effectué avec succès', [
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du paiement de dette', [
                'error' => $e->getMessage(),
                'third_party_id' => $command->thirdPartyId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }
}