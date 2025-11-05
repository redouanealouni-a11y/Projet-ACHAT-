<?php

declare(strict_types=1);

namespace Yamo\Domain\Services;

use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\TransactionType;
use Yamo\Shared\Exceptions\DomainException;

/**
 * Service domaine pour les calculs de solde
 * Contient la logique métier pure pour les calculs financiers
 */
class BalanceCalculatorService
{
    /**
     * Calcule le nouveau solde après une transaction
     */
    public function calculateNewBalance(
        Amount $currentBalance,
        Amount $transactionAmount,
        TransactionType $transactionType
    ): Amount {
        return match (true) {
            $transactionType->isPositiveImpact() => $currentBalance->add($transactionAmount),
            $transactionType->isNegativeImpact() => $currentBalance->subtract($transactionAmount),
            default => $currentBalance,
        };
    }

    /**
     * Vérifie si un solde est suffisant pour une transaction
     */
    public function isSufficientBalance(
        Amount $currentBalance,
        Amount $transactionAmount,
        TransactionType $transactionType
    ): bool {
        if (!$transactionType->isNegativeImpact()) {
            return true;
        }

        return $currentBalance->isGreaterThan($transactionAmount) || 
               $currentBalance->equals($transactionAmount);
    }

    /**
     * Calcule le solde disponible après une transaction projetée
     */
    public function calculateAvailableBalance(
        Amount $currentBalance,
        Amount $transactionAmount,
        TransactionType $transactionType
    ): Amount {
        $newBalance = $this->calculateNewBalance(
            $currentBalance,
            $transactionAmount,
            $transactionType
        );

        if ($newBalance->isNegative()) {
            return Amount::zero();
        }

        return $newBalance;
    }

    /**
     * Valide qu'une transaction ne mettra pas le compte en découvert
     */
    public function validateTransaction(
        Amount $currentBalance,
        Amount $transactionAmount,
        TransactionType $transactionType,
        bool $allowOverdraft = false
    ): void {
        if (!$transactionType->isNegativeImpact()) {
            return;
        }

        if (!$allowOverdraft && !$this->isSufficientBalance($currentBalance, $transactionAmount, $transactionType)) {
            throw DomainException::insufficientBalance(
                $transactionAmount->getValue(),
                $currentBalance->getValue()
            );
        }
    }

    /**
     * Calcule l'impact total d'un ensemble de transactions
     */
    public function calculateTotalImpact(array $transactions): Amount
    {
        $totalImpact = Amount::zero();

        foreach ($transactions as $transaction) {
            if (!$transaction instanceof \Yamo\Domain\Entities\Transaction) {
                continue;
            }

            $impact = $transaction->getBalanceImpact();
            $totalImpact = $totalImpact->add($impact);
        }

        return $totalImpact;
    }
}

/**
 * Service domaine pour les virements
 * Gère la logique métier des virements entre comptes
 */
class TransferService
{
    private BalanceCalculatorService $balanceCalculator;

    public function __construct(BalanceCalculatorService $balanceCalculator)
    {
        $this->balanceCalculator = $balanceCalculator;
    }

    /**
     * Valide qu'un virement est possible
     */
    public function validateTransfer(
        Amount $fromAccountBalance,
        Amount $transferAmount,
        string $fromAccountId,
        string $toAccountId
    ): void {
        // Règle 1: Comptes différents
        if ($fromAccountId === $toAccountId) {
            throw DomainException::businessRuleViolation(
                'transfer_same_account',
                'Impossible de faire un virement vers le même compte'
            );
        }

        // Règle 2: Montant positif
        if ($transferAmount->isZero() || $transferAmount->isNegative()) {
            throw DomainException::businessRuleViolation(
                'transfer_positive_amount',
                'Le montant du virement doit être positif'
            );
        }

        // Règle 3: Solde suffisant
        if (!$this->balanceCalculator->isSufficientBalance(
            $fromAccountBalance,
            $transferAmount,
            TransactionType::transferDebit()
        )) {
            throw DomainException::insufficientBalance(
                $transferAmount->getValue(),
                $fromAccountBalance->getValue()
            );
        }
    }

    /**
     * Calcule les nouveaux soldes après virement
     */
    public function calculateTransferBalances(
        Amount $fromAccountBalance,
        Amount $toAccountBalance,
        Amount $transferAmount
    ): array {
        $newFromBalance = $this->balanceCalculator->calculateNewBalance(
            $fromAccountBalance,
            $transferAmount,
            TransactionType::transferDebit()
        );

        $newToBalance = $this->balanceCalculator->calculateNewBalance(
            $toAccountBalance,
            $transferAmount,
            TransactionType::transferCredit()
        );

        return [
            'from_balance' => $newFromBalance,
            'to_balance' => $newToBalance
        ];
    }
}

/**
 * Service domaine pour la validation métier
 * Centralise toutes les validations métier
 */
class BusinessValidationService
{
    /**
     * Valide qu'un montant est acceptable pour une transaction
     */
    public function validateTransactionAmount(Amount $amount, ?Amount $maxAmount = null): void
    {
        if ($amount->isZero() || $amount->isNegative()) {
            throw DomainException::businessRuleViolation(
                'positive_amount_required',
                'Le montant doit être strictement positif'
            );
        }

        if ($maxAmount && $amount->isGreaterThan($maxAmount)) {
            throw DomainException::businessRuleViolation(
                'amount_too_large',
                "Le montant ne peut pas dépasser {$maxAmount->format()}"
            );
        }
    }

    /**
     * Valide qu'une date de transaction est acceptable
     */
    public function validateTransactionDate(\DateTimeInterface $date): void
    {
        $now = new \DateTimeImmutable();
        $maxFutureDate = $now->add(new \DateInterval('P1Y')); // +1 an
        $minPastDate = $now->sub(new \DateInterval('P10Y')); // -10 ans

        if ($date > $maxFutureDate) {
            throw DomainException::businessRuleViolation(
                'future_date_limit',
                'La date ne peut pas être plus d\'un an dans le futur'
            );
        }

        if ($date < $minPastDate) {
            throw DomainException::businessRuleViolation(
                'past_date_limit',
                'La date ne peut pas être plus de 10 ans dans le passé'
            );
        }
    }

    /**
     * Valide qu'une description est acceptable
     */
    public function validateDescription(string $description): void
    {
        $trimmed = trim($description);

        if (empty($trimmed)) {
            throw DomainException::businessRuleViolation(
                'description_required',
                'La description est obligatoire'
            );
        }

        if (strlen($trimmed) < 3) {
            throw DomainException::businessRuleViolation(
                'description_too_short',
                'La description doit contenir au moins 3 caractères'
            );
        }

        if (strlen($trimmed) > 500) {
            throw DomainException::businessRuleViolation(
                'description_too_long',
                'La description ne peut pas dépasser 500 caractères'
            );
        }

        // Détection de contenu suspect
        $suspiciousPatterns = [
            '/(<script|<iframe|javascript:|data:)/i',
            '/\b(SELECT|INSERT|UPDATE|DELETE|DROP|UNION)\b/i'
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $description)) {
                throw DomainException::businessRuleViolation(
                    'description_suspicious_content',
                    'La description contient du contenu suspect'
                );
            }
        }
    }

    /**
     * Valide les règles métier pour un type de transaction
     */
    public function validateTransactionType(
        TransactionType $type,
        ?string $accountId = null,
        ?string $thirdPartyId = null
    ): void {
        // Règle 1: Les achats ne doivent pas avoir de compte
        if ($type->isPurchase() && $accountId !== null) {
            throw DomainException::businessRuleViolation(
                'purchase_no_account',
                'Les achats ne doivent pas être liés à un compte'
            );
        }

        // Règle 2: Les autres types doivent avoir un compte
        if ($type->requiresAccount() && $accountId === null) {
            throw DomainException::businessRuleViolation(
                'account_required',
                "Le type '{$type->getValue()}' nécessite un compte"
            );
        }

        // Règle 3: Les virements doivent avoir un compte
        if ($type->isTransfer() && $accountId === null) {
            throw DomainException::businessRuleViolation(
                'transfer_account_required',
                'Les virements nécessitent un compte'
            );
        }
    }
}

/**
 * Service domaine pour les statistiques
 * Calculs statistiques purs sans accès aux données
 */
class StatisticsService
{
    /**
     * Calcule les statistiques de base pour un ensemble de transactions
     */
    public function calculateBasicStatistics(array $transactions): array
    {
        $totalReceipts = Amount::zero();
        $totalExpenses = Amount::zero();
        $totalTransfers = Amount::zero();
        $count = 0;

        foreach ($transactions as $transaction) {
            if (!$transaction instanceof \Yamo\Domain\Entities\Transaction) {
                continue;
            }

            $count++;
            $amount = $transaction->getAmount();
            $type = $transaction->getType();

            if ($type->isReceipt()) {
                $totalReceipts = $totalReceipts->add($amount);
            } elseif ($type->isExpense()) {
                $totalExpenses = $totalExpenses->add($amount);
            } elseif ($type->isTransfer()) {
                $totalTransfers = $totalTransfers->add($amount);
            }
        }

        $balance = $totalReceipts->subtract($totalExpenses);

        return [
            'total_transactions' => $count,
            'total_receipts' => $totalReceipts,
            'total_expenses' => $totalExpenses,
            'total_transfers' => $totalTransfers,
            'balance' => $balance,
            'average_transaction' => $count > 0 
                ? $totalReceipts->add($totalExpenses)->multiply(1 / $count)
                : Amount::zero()
        ];
    }

    /**
     * Calcule les statistiques par période
     */
    public function calculatePeriodStatistics(
        array $transactions,
        string $period = 'month'
    ): array {
        $periods = [];

        foreach ($transactions as $transaction) {
            if (!$transaction instanceof \Yamo\Domain\Entities\Transaction) {
                continue;
            }

            $date = $transaction->getDate()->getValue();
            $periodKey = $this->getPeriodKey($date, $period);

            if (!isset($periods[$periodKey])) {
                $periods[$periodKey] = [
                    'period' => $periodKey,
                    'receipts' => Amount::zero(),
                    'expenses' => Amount::zero(),
                    'count' => 0
                ];
            }

            $periods[$periodKey]['count']++;
            $amount = $transaction->getAmount();
            $type = $transaction->getType();

            if ($type->isReceipt()) {
                $periods[$periodKey]['receipts'] = $periods[$periodKey]['receipts']->add($amount);
            } elseif ($type->isExpense()) {
                $periods[$periodKey]['expenses'] = $periods[$periodKey]['expenses']->add($amount);
            }

            $periods[$periodKey]['balance'] = $periods[$periodKey]['receipts']
                ->subtract($periods[$periodKey]['expenses']);
        }

        return array_values($periods);
    }

    /**
     * Génère une clé de période
     */
    private function getPeriodKey(\DateTimeInterface $date, string $period): string
    {
        return match ($period) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->format('Y-W'),
            'month' => $date->format('Y-m'),
            'quarter' => $date->format('Y') . '-Q' . ceil($date->format('n') / 3),
            'year' => $date->format('Y'),
            default => $date->format('Y-m'),
        };
    }
}