<?php

declare(strict_types=1);

namespace Yamo\Application\Services;

use Yamo\Application\Commands\CreateTransactionCommand;
use Yamo\Application\Commands\CreateTransferCommand;
use Yamo\Application\Commands\UpdateTransactionCommand;
use Yamo\Application\Commands\DeleteTransactionCommand;
use Yamo\Application\Queries\GetTransactionsQuery;
use Yamo\Application\Queries\GetTransactionByIdQuery;
use Yamo\Application\Queries\GetTransactionsByFiltersQuery;
use Yamo\Application\Queries\GetTransactionStatisticsQuery;
use Yamo\Application\Queries\GetAccountBalanceQuery;
use Yamo\Domain\Entities\Transaction;
use Yamo\Domain\Repositories\TransactionRepositoryInterface;
use Yamo\Domain\Repositories\AccountRepositoryInterface;
use Yamo\Domain\Repositories\ThirdPartyRepositoryInterface;
use Yamo\Domain\Services\TransactionValidator;
use Yamo\Domain\Services\BalanceCalculator;
use Yamo\Domain\Services\TransferCoordinator;
use Yamo\Domain\Services\TransactionAggregator;
use Yamo\Domain\ValueObjects\TransactionId;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Service application pour les transactions
 * Orchestre les opérations entre la couche domaine et l'infrastructure
 */
class TransactionApplicationService
{
    private LoggerInterface $logger;

    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private AccountRepositoryInterface $accountRepository,
        private ?ThirdPartyRepositoryInterface $thirdPartyRepository,
        private TransactionValidator $validator,
        private BalanceCalculator $balanceCalculator,
        private TransferCoordinator $transferCoordinator,
        private TransactionAggregator $transactionAggregator,
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Crée une nouvelle transaction
     */
    public function createTransaction(CreateTransactionCommand $command): Transaction
    {
        $this->logger->info('Création d\'une nouvelle transaction', [
            'type' => $command->type,
            'amount' => $command->amount,
            'account_id' => $command->accountId
        ]);

        // Validation de la commande
        $errors = $command->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        // Création des Value Objects
        $amount = new Amount($command->amount);
        $description = new Description($command->description);
        $type = new TransactionType($command->type);
        $date = TransactionDate::fromString($command->date);
        
        $accountId = $command->accountId ? AccountId::fromString($command->accountId) : null;
        $thirdPartyId = $command->thirdPartyId ? ThirdPartyId::fromString($command->thirdPartyId) : null;

        // Validation métier
        $this->validator->validateTransactionAmount($amount);
        $this->validator->validateTransactionDate($date->getValue());
        $this->validator->validateDescription($description->getValue());
        $this->validator->validateTransactionType(
            $type,
            $command->accountId,
            $command->thirdPartyId
        );

        // Vérification de l'existence du compte si fourni
        if ($accountId && !$this->accountRepository->exists($accountId)) {
            throw DomainException::entityNotFound('Account', $accountId->getValue());
        }

        // Vérification de l'existence du tiers si fourni
        if ($thirdPartyId && $this->thirdPartyRepository && !$this->thirdPartyRepository->exists($thirdPartyId)) {
            throw DomainException::entityNotFound('ThirdParty', $thirdPartyId->getValue());
        }

        // Création de la transaction
        $transaction = Transaction::createStandard(
            $amount,
            $description,
            $type,
            $date,
            $accountId,
            $thirdPartyId
        );

        // Gestion des informations optionnelles
        if ($command->paymentMethod) {
            $transaction->setPaymentMethod(new PaymentMethod($command->paymentMethod));
        }

        if ($command->reference || $command->valueDate || $command->effectiveDate || $command->bankNotes) {
            $valueDate = $command->valueDate ? TransactionDate::fromString($command->valueDate) : null;
            $effectiveDate = $command->effectiveDate ? TransactionDate::fromString($command->effectiveDate) : null;
            
            $transaction->setBankingInfo(
                $command->reference,
                $valueDate,
                $effectiveDate,
                $command->bankNotes
            );
        }

        if ($command->generalComments) {
            $transaction->addGeneralComments($command->generalComments);
        }

        // Calcul et mise à jour du solde si nécessaire
        if ($accountId) {
            $account = $this->accountRepository->findById($accountId);
            if ($account) {
                $currentBalance = new Amount($account->getBalance());
                
                // Validation du solde pour les dépenses
                if ($type->isNegativeImpact()) {
                    $this->balanceCalculator->validateTransaction($currentBalance, $amount, $type);
                }

                $newBalance = $this->balanceCalculator->calculateNewBalance($currentBalance, $amount, $type);
                $transaction->setBalanceAfter($newBalance);
                
                // Mise à jour du solde du compte
                $account->updateBalance($newBalance->getValue());
                $this->accountRepository->save($account);
            }
        }

        // Sauvegarde de la transaction
        $this->transactionRepository->save($transaction);

        $this->logger->info('Transaction créée avec succès', [
            'transaction_id' => $transaction->getId()->getValue(),
            'type' => $type->getValue(),
            'amount' => $amount->getValue()
        ]);

        return $transaction;
    }

    /**
     * Crée un virement entre deux comptes
     */
    public function createTransfer(CreateTransferCommand $command): array
    {
        $this->logger->info('Création d\'un virement', [
            'from_account' => $command->fromAccountId,
            'to_account' => $command->toAccountId,
            'amount' => $command->amount
        ]);

        // Validation de la commande
        $errors = $command->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        $amount = new Amount($command->amount);
        $description = new Description($command->description);
        $date = TransactionDate::fromString($command->date);
        $fromAccountId = AccountId::fromString($command->fromAccountId);
        $toAccountId = AccountId::fromString($command->toAccountId);

        // Vérification des comptes
        $fromAccount = $this->accountRepository->findById($fromAccountId);
        $toAccount = $this->accountRepository->findById($toAccountId);

        if (!$fromAccount) {
            throw DomainException::entityNotFound('Account', $fromAccountId->getValue());
        }

        if (!$toAccount) {
            throw DomainException::entityNotFound('Account', $toAccountId->getValue());
        }

        $fromBalance = new Amount($fromAccount->getBalance());
        $toBalance = new Amount($toAccount->getBalance());

        // Validation du virement
        $this->transferService->validateTransfer(
            $fromBalance,
            $amount,
            $fromAccountId->getValue(),
            $toAccountId->getValue()
        );

        // Calcul des nouveaux soldes
        $balances = $this->transferService->calculateTransferBalances($fromBalance, $toBalance, $amount);

        // Génération de la référence de virement
        $transferReference = TransferReference::generate();

        // Création des transactions de débit et crédit
        $debitTransaction = Transaction::createTransfer(
            $amount,
            new Description($description->getValue() . ' (vers ' . $toAccount->getName() . ')'),
            TransactionType::transferDebit(),
            $date,
            $fromAccountId,
            $transferReference
        );

        $creditTransaction = Transaction::createTransfer(
            $amount,
            new Description($description->getValue() . ' (de ' . $fromAccount->getName() . ')'),
            TransactionType::transferCredit(),
            $date,
            $toAccountId,
            $transferReference
        );

        // Mise à jour des soldes
        $debitTransaction->setBalanceAfter($balances['from_balance']);
        $creditTransaction->setBalanceAfter($balances['to_balance']);

        // Liaison des transactions
        $debitTransaction->linkToTransaction($creditTransaction->getId());
        $creditTransaction->linkToTransaction($debitTransaction->getId());

        // Gestion des informations optionnelles
        if ($command->paymentMethod) {
            $paymentMethod = new PaymentMethod($command->paymentMethod);
            $debitTransaction->setPaymentMethod($paymentMethod);
            $creditTransaction->setPaymentMethod($paymentMethod);
        }

        if ($command->reference || $command->valueDate || $command->effectiveDate || $command->bankNotes) {
            $valueDate = $command->valueDate ? TransactionDate::fromString($command->valueDate) : null;
            $effectiveDate = $command->effectiveDate ? TransactionDate::fromString($command->effectiveDate) : null;
            
            $debitTransaction->setBankingInfo($command->reference, $valueDate, $effectiveDate, $command->bankNotes);
            $creditTransaction->setBankingInfo($command->reference, $valueDate, $effectiveDate, $command->bankNotes);
        }

        if ($command->generalComments) {
            $debitTransaction->addGeneralComments($command->generalComments);
            $creditTransaction->addGeneralComments($command->generalComments);
        }

        // Sauvegarde des transactions
        $this->transactionRepository->save($debitTransaction);
        $this->transactionRepository->save($creditTransaction);

        // Mise à jour des soldes des comptes
        $fromAccount->updateBalance($balances['from_balance']->getValue());
        $toAccount->updateBalance($balances['to_balance']->getValue());
        
        $this->accountRepository->save($fromAccount);
        $this->accountRepository->save($toAccount);

        $this->logger->info('Virement créé avec succès', [
            'transfer_reference' => $transferReference->getValue(),
            'debit_transaction_id' => $debitTransaction->getId()->getValue(),
            'credit_transaction_id' => $creditTransaction->getId()->getValue(),
            'amount' => $amount->getValue()
        ]);

        return [
            'debit' => $debitTransaction,
            'credit' => $creditTransaction,
            'transfer_reference' => $transferReference
        ];
    }

    /**
     * Met à jour une transaction
     */
    public function updateTransaction(UpdateTransactionCommand $command): Transaction
    {
        $this->logger->info('Mise à jour d\'une transaction', [
            'transaction_id' => $command->transactionId
        ]);

        // Validation de la commande
        $errors = $command->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        if (!$command->hasChanges()) {
            throw ValidationException::invalidField('update', 'Aucune modification fournie');
        }

        $transactionId = TransactionId::fromString($command->transactionId);
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            throw DomainException::entityNotFound('Transaction', $transactionId->getValue());
        }

        if (!$transaction->canBeModified()) {
            throw DomainException::businessRuleViolation(
                'transaction_immutable',
                'Cette transaction ne peut plus être modifiée'
            );
        }

        // Application des modifications
        if ($command->amount !== null) {
            $newAmount = new Amount($command->amount);
            $this->validator->validateTransactionAmount($newAmount);
            $transaction->changeAmount($newAmount);
        }

        if ($command->description !== null) {
            $newDescription = new Description($command->description);
            $this->validator->validateDescription($newDescription->getValue());
            $transaction->changeDescription($newDescription);
        }

        if ($command->paymentMethod !== null) {
            $transaction->setPaymentMethod(new PaymentMethod($command->paymentMethod));
        }

        if ($command->reference !== null || $command->valueDate !== null || 
            $command->effectiveDate !== null || $command->bankNotes !== null) {
            
            $valueDate = $command->valueDate ? TransactionDate::fromString($command->valueDate) : null;
            $effectiveDate = $command->effectiveDate ? TransactionDate::fromString($command->effectiveDate) : null;
            
            $transaction->setBankingInfo(
                $command->reference,
                $valueDate,
                $effectiveDate,
                $command->bankNotes
            );
        }

        if ($command->generalComments !== null) {
            $transaction->addGeneralComments($command->generalComments);
        }

        // Recalcul du solde si le montant a changé
        if ($command->amount !== null && $transaction->hasAccount()) {
            $account = $this->accountRepository->findById($transaction->getAccountId());
            if ($account) {
                // TODO: Implémenter le recalcul des soldes
                $this->logger->warning('Recalcul des soldes nécessaire après modification du montant');
            }
        }

        $this->transactionRepository->save($transaction);

        $this->logger->info('Transaction mise à jour avec succès', [
            'transaction_id' => $transaction->getId()->getValue()
        ]);

        return $transaction;
    }

    /**
     * Supprime une transaction
     */
    public function deleteTransaction(DeleteTransactionCommand $command): void
    {
        $this->logger->info('Suppression d\'une transaction', [
            'transaction_id' => $command->transactionId,
            'force_delete' => $command->forceDelete
        ]);

        // Validation de la commande
        $errors = $command->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        $transactionId = TransactionId::fromString($command->transactionId);
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            throw DomainException::entityNotFound('Transaction', $transactionId->getValue());
        }

        if (!$command->forceDelete && !$transaction->canBeDeleted()) {
            throw DomainException::businessRuleViolation(
                'transaction_undeletable',
                'Cette transaction ne peut pas être supprimée'
            );
        }

        // Gestion spéciale pour les virements
        if ($transaction->isTransfer()) {
            throw DomainException::businessRuleViolation(
                'transfer_deletion',
                'Les virements doivent être supprimés via une opération spéciale'
            );
        }

        // Recalcul du solde du compte si nécessaire
        if ($transaction->hasAccount()) {
            $account = $this->accountRepository->findById($transaction->getAccountId());
            if ($account) {
                // TODO: Implémenter le recalcul des soldes après suppression
                $this->logger->warning('Recalcul des soldes nécessaire après suppression');
            }
        }

        $this->transactionRepository->delete($transactionId);

        $this->logger->info('Transaction supprimée avec succès', [
            'transaction_id' => $transactionId->getValue()
        ]);
    }

    /**
     * Récupère une transaction par ID
     */
    public function getTransactionById(GetTransactionByIdQuery $query): ?Transaction
    {
        $errors = $query->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        $transactionId = TransactionId::fromString($query->transactionId);
        return $this->transactionRepository->findById($transactionId);
    }

    /**
     * Récupère les transactions avec filtres
     */
    public function getTransactions(GetTransactionsQuery $query): array
    {
        $errors = $query->validate();
        if (!empty($errors)) {
            throw ValidationException::withErrors($errors);
        }

        // Création des filtres pour le repository
        $filters = new \Yamo\Domain\Repositories\TransactionFilters();
        
        if ($query->search) $filters->setSearch($query->search);
        if ($query->type) $filters->setType($query->type);
        if ($query->accountId) $filters->setAccountId(AccountId::fromString($query->accountId));
        if ($query->thirdPartyId) $filters->setThirdPartyId(ThirdPartyId::fromString($query->thirdPartyId));
        if ($query->dateFrom) $filters->setDateFrom(new \DateTime($query->dateFrom));
        if ($query->dateTo) $filters->setDateTo(new \DateTime($query->dateTo));
        if ($query->limit) $filters->setLimit($query->limit);
        if ($query->offset) $filters->setOffset($query->offset);
        if ($query->sortBy && $query->sortDirection) {
            $filters->setSorting($query->sortBy, $query->sortDirection);
        }

        return $this->transactionRepository->findWithFilters($filters);
    }
}