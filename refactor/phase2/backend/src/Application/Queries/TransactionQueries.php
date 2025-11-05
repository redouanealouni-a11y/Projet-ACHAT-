<?php

declare(strict_types=1);

namespace Yamo\Application\Queries;

/**
 * Query pour récupérer les transactions avec filtres
 */
class GetTransactionsQuery
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $type = null,
        public readonly ?string $accountId = null,
        public readonly ?string $thirdPartyId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?int $limit = null,
        public readonly ?int $offset = null,
        public readonly ?string $sortBy = null,
        public readonly ?string $sortDirection = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            search: isset($data['search']) ? (string) $data['search'] : null,
            type: isset($data['type']) ? (string) $data['type'] : null,
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
            thirdPartyId: isset($data['third_party_id']) ? (string) $data['third_party_id'] : null,
            dateFrom: isset($data['date_from']) ? (string) $data['date_from'] : null,
            dateTo: isset($data['date_to']) ? (string) $data['date_to'] : null,
            limit: isset($data['limit']) ? (int) $data['limit'] : 50,
            offset: isset($data['offset']) ? (int) $data['offset'] : 0,
            sortBy: isset($data['sort_by']) ? (string) $data['sort_by'] : 'date',
            sortDirection: isset($data['sort_direction']) ? (string) $data['sort_direction'] : 'DESC'
        );
    }

    /**
     * Valide les paramètres de la query
     */
    public function validate(): array
    {
        $errors = [];

        if ($this->limit !== null && ($this->limit < 1 || $this->limit > 1000)) {
            $errors[] = 'La limite doit être entre 1 et 1000';
        }

        if ($this->offset !== null && $this->offset < 0) {
            $errors[] = 'L\'offset doit être positif';
        }

        if ($this->sortDirection !== null && !in_array(strtoupper($this->sortDirection), ['ASC', 'DESC'])) {
            $errors[] = 'La direction de tri doit être ASC ou DESC';
        }

        if ($this->dateFrom !== null && !$this->isValidDate($this->dateFrom)) {
            $errors[] = 'Format de date de début invalide (attendu: YYYY-MM-DD)';
        }

        if ($this->dateTo !== null && !$this->isValidDate($this->dateTo)) {
            $errors[] = 'Format de date de fin invalide (attendu: YYYY-MM-DD)';
        }

        if ($this->dateFrom && $this->dateTo && $this->dateFrom > $this->dateTo) {
            $errors[] = 'La date de début doit être antérieure à la date de fin';
        }

        return $errors;
    }

    private function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

/**
 * Query pour récupérer une transaction par ID
 */
class GetTransactionByIdQuery
{
    public function __construct(
        public readonly string $transactionId
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            transactionId: (string) ($data['transaction_id'] ?? '')
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->transactionId))) {
            $errors[] = 'L\'ID de transaction est obligatoire';
        }

        return $errors;
    }
}

/**
 * Query pour obtenir les statistiques du tableau de bord
 */
class GetDashboardStatisticsQuery
{
    public function __construct(
        public readonly ?string $accountId = null,
        public readonly ?string $period = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
            period: isset($data['period']) ? (string) $data['period'] : 'month',
            dateFrom: isset($data['date_from']) ? (string) $data['date_from'] : null,
            dateTo: isset($data['date_to']) ? (string) $data['date_to'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        $validPeriods = ['day', 'week', 'month', 'quarter', 'year'];
        if ($this->period && !in_array($this->period, $validPeriods)) {
            $errors[] = 'Période invalide. Valeurs acceptées: ' . implode(', ', $validPeriods);
        }

        return $errors;
    }
}

/**
 * Query pour obtenir les statistiques d'un compte
 */
class GetAccountStatisticsQuery
{
    public function __construct(
        public readonly string $accountId,
        public readonly ?string $period = null,
        public readonly ?int $limit = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            accountId: (string) ($data['account_id'] ?? ''),
            period: isset($data['period']) ? (string) $data['period'] : 'month',
            limit: isset($data['limit']) ? (int) $data['limit'] : 12
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->accountId))) {
            $errors[] = 'L\'ID de compte est obligatoire';
        }

        if ($this->limit !== null && ($this->limit < 1 || $this->limit > 50)) {
            $errors[] = 'La limite doit être entre 1 et 50';
        }

        return $errors;
    }
}

/**
 * Query pour obtenir les transactions d'un virement
 */
class GetTransferTransactionsQuery
{
    public function __construct(
        public readonly string $transferReference
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            transferReference: (string) ($data['transfer_reference'] ?? '')
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->transferReference))) {
            $errors[] = 'La référence de virement est obligatoire';
        }

        return $errors;
    }
}

/**
 * Query pour rechercher des transactions
 */
class SearchTransactionsQuery
{
    public function __construct(
        public readonly string $searchTerm,
        public readonly ?string $type = null,
        public readonly ?string $accountId = null,
        public readonly ?int $limit = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            searchTerm: (string) ($data['search_term'] ?? ''),
            type: isset($data['type']) ? (string) $data['type'] : null,
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
            limit: isset($data['limit']) ? (int) $data['limit'] : 20
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->searchTerm))) {
            $errors[] = 'Le terme de recherche est obligatoire';
        }

        if (strlen(trim($this->searchTerm)) < 2) {
            $errors[] = 'Le terme de recherche doit contenir au moins 2 caractères';
        }

        if ($this->limit !== null && ($this->limit < 1 || $this->limit > 100)) {
            $errors[] = 'La limite doit être entre 1 et 100';
        }

        return $errors;
    }
}

/**
 * Query pour obtenir l'historique des transactions d'un compte
 */
class GetAccountTransactionHistoryQuery
{
    public function __construct(
        public readonly string $accountId,
        public readonly ?int $limit = null,
        public readonly ?int $offset = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            accountId: (string) ($data['account_id'] ?? ''),
            limit: isset($data['limit']) ? (int) $data['limit'] : 50,
            offset: isset($data['offset']) ? (int) $data['offset'] : 0,
            dateFrom: isset($data['date_from']) ? (string) $data['date_from'] : null,
            dateTo: isset($data['date_to']) ? (string) $data['date_to'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        if (empty(trim($this->accountId))) {
            $errors[] = 'L\'ID de compte est obligatoire';
        }

        if ($this->limit !== null && ($this->limit < 1 || $this->limit > 500)) {
            $errors[] = 'La limite doit être entre 1 et 500';
        }

        if ($this->offset !== null && $this->offset < 0) {
            $errors[] = 'L\'offset doit être positif';
        }

        return $errors;
    }
}

/**
 * Query pour obtenir les rapports financiers
 */
class GetFinancialReportQuery
{
    public function __construct(
        public readonly string $reportType,
        public readonly string $period,
        public readonly ?string $accountId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?array $options = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            reportType: (string) ($data['report_type'] ?? ''),
            period: (string) ($data['period'] ?? 'month'),
            accountId: isset($data['account_id']) ? (string) $data['account_id'] : null,
            dateFrom: isset($data['date_from']) ? (string) $data['date_from'] : null,
            dateTo: isset($data['date_to']) ? (string) $data['date_to'] : null,
            options: isset($data['options']) ? (array) $data['options'] : null
        );
    }

    public function validate(): array
    {
        $errors = [];

        $validReportTypes = ['balance', 'profit_loss', 'cash_flow', 'detailed'];
        if (!in_array($this->reportType, $validReportTypes)) {
            $errors[] = 'Type de rapport invalide. Types valides: ' . implode(', ', $validReportTypes);
        }

        $validPeriods = ['day', 'week', 'month', 'quarter', 'year', 'custom'];
        if (!in_array($this->period, $validPeriods)) {
            $errors[] = 'Période invalide. Périodes valides: ' . implode(', ', $validPeriods);
        }

        if ($this->period === 'custom' && (empty($this->dateFrom) || empty($this->dateTo))) {
            $errors[] = 'Les dates de début et fin sont obligatoires pour une période personnalisée';
        }

        return $errors;
    }
}