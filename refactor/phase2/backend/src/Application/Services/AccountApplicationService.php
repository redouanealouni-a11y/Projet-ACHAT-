<?php

declare(strict_types=1);

namespace Yamo\Application\Services;

use Yamo\Application\Commands\CreateAccountCommand;
use Yamo\Application\Queries\GetAccountByIdQuery;
use Yamo\Application\Queries\GetAccountsByTypeQuery;
use Yamo\Application\Queries\SearchAccountsQuery;
use Yamo\Application\Commands\CreateTransferCommand;
use Yamo\Application\Commands\CreateDepositCommand;
use Yamo\Application\Commands\CreateWithdrawalCommand;
use Yamo\Domain\Entities\Account;
use Yamo\Domain\Repositories\AccountRepositoryInterface;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Service application pour les comptes
 * Orchestre les opérations entre la couche domaine et l'infrastructure
 */
class AccountApplicationService
{
    private LoggerInterface $logger;

    public function __construct(
        private AccountRepositoryInterface $accountRepository,
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Créer un nouveau compte
     */
    public function createAccount(CreateAccountCommand $command): Account
    {
        try {
            $this->logger->info('Création d\'un nouveau compte', [
                'name' => $command->name,
                'type' => $command->type
            ]);

            // Validation via le service du domaine
            // Validationseffectue dans l'entité Account elle-même

            // Création selon le type
            $account = match($command->type) {
                'banque' => Account::createBankAccount(
                    $command->getName(),
                    $command->getInitialBalance(),
                    $command->bankName,
                    $command->iban,
                    $command->branch,
                    $command->bic,
                    $command->getDescription()
                ),
                'caisse' => Account::createCashRegister(
                    $command->getName(),
                    $command->getInitialBalance(),
                    $command->getDescription()
                ),
                'epargne' => Account::createSavingsAccount(
                    $command->getName(),
                    $command->getInitialBalance(),
                    $command->bankName,
                    $command->iban,
                    $command->getDescription()
                ),
                'placement' => Account::createInvestmentAccount(
                    $command->getName(),
                    $command->getInitialBalance(),
                    $command->bankName,
                    $command->iban,
                    $command->getDescription()
                ),
                default => throw new ValidationException('Type de compte invalide')
            };

            // Persistance via le repository
            $this->accountRepository->save($account);

            $this->logger->info('Compte créé avec succès', [
                'account_id' => $account->getId()->getValue(),
                'type' => $command->type
            ]);

            return $account;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création du compte', [
                'error' => $e->getMessage(),
                'command' => $command->toArray()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer un compte par ID
     */
    public function getAccount(GetAccountByIdQuery $query): ?Account
    {
        try {
            $account = $this->accountRepository->findById($query->id);
            
            if ($account) {
                $this->logger->debug('Compte trouvé', ['account_id' => $query->id->getValue()]);
            } else {
                $this->logger->debug('Compte non trouvé', ['account_id' => $query->id->getValue()]);
            }

            return $account;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération du compte', [
                'error' => $e->getMessage(),
                'account_id' => $query->id->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer tous les comptes actifs
     */
    public function getAllActiveAccounts(): array
    {
        try {
            $accounts = $this->accountRepository->findAllActive();
            
            $this->logger->debug('Comptes actifs récupérés', [
                'count' => count($accounts)
            ]);

            return $accounts;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des comptes actifs', [
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Récupérer les comptes par type
     */
    public function getAccountsByType(GetAccountsByTypeQuery $query): array
    {
        try {
            $accounts = $this->accountRepository->findByType($query->type);
            
            $this->logger->debug('Comptes par type récupérés', [
                'type' => $query->type,
                'count' => count($accounts)
            ]);

            return $accounts;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des comptes par type', [
                'error' => $e->getMessage(),
                'type' => $query->type
            ]);

            throw $e;
        }
    }

    /**
     * Rechercher des comptes
     */
    public function searchAccounts(SearchAccountsQuery $query): array
    {
        try {
            $accounts = $this->accountRepository->search($query->query, $query->type);
            
            $this->logger->debug('Recherche de comptes', [
                'query' => $query->query,
                'type' => $query->type,
                'count' => count($accounts)
            ]);

            return $accounts;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la recherche de comptes', [
                'error' => $e->getMessage(),
                'query' => $query->query
            ]);

            throw $e;
        }
    }

    /**
     * Effectuer un virement entre comptes
     */
    public function performTransfer(CreateTransferCommand $command): void
    {
        try {
            $this->logger->info('Début virement entre comptes', [
                'from_account' => $command->fromAccountId->getValue(),
                'to_account' => $command->toAccountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer les comptes
            $fromAccount = $this->accountRepository->findById($command->fromAccountId);
            if (!$fromAccount) {
                throw new ValidationException('Compte source non trouvé');
            }

            $toAccount = $this->accountRepository->findById($command->toAccountId);
            if (!$toAccount) {
                throw new ValidationException('Compte destination non trouvé');
            }

            // Effectuer le virement via l'entité
            $fromAccount->transferTo($toAccount, $command->amount);

            // Persistance
            $this->accountRepository->save($fromAccount);
            $this->accountRepository->save($toAccount);

            $this->logger->info('Virement effectué avec succès', [
                'from_account' => $command->fromAccountId->getValue(),
                'to_account' => $command->toAccountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du virement', [
                'error' => $e->getMessage(),
                'from_account' => $command->fromAccountId->getValue(),
                'to_account' => $command->toAccountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Déposer de l'argent sur un compte
     */
    public function deposit(CreateDepositCommand $command): void
    {
        try {
            $this->logger->info('Dépôt sur compte', [
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer le compte
            $account = $this->accountRepository->findById($command->accountId);
            if (!$account) {
                throw new ValidationException('Compte non trouvé');
            }

            // Effectuer le dépôt via l'entité
            $account->deposit($command->amount);

            // Persistance
            $this->accountRepository->save($account);

            $this->logger->info('Dépôt effectué avec succès', [
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du dépôt', [
                'error' => $e->getMessage(),
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }

    /**
     * Retirer de l'argent d'un compte
     */
    public function withdraw(CreateWithdrawalCommand $command): void
    {
        try {
            $this->logger->info('Retrait de compte', [
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            // Récupérer le compte
            $account = $this->accountRepository->findById($command->accountId);
            if (!$account) {
                throw new ValidationException('Compte non trouvé');
            }

            // Effectuer le retrait via l'entité
            $account->withdraw($command->amount);

            // Persistance
            $this->accountRepository->save($account);

            $this->logger->info('Retrait effectué avec succès', [
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du retrait', [
                'error' => $e->getMessage(),
                'account_id' => $command->accountId->getValue(),
                'amount' => $command->amount->getValue()
            ]);

            throw $e;
        }
    }
}