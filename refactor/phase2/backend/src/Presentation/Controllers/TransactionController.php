<?php

declare(strict_types=1);

namespace Yamo\Presentation\Controllers;

use Yamo\Application\Services\TransactionApplicationService;
use Yamo\Application\Commands\CreateTransactionCommand;
use Yamo\Application\Queries\GetTransactionByIdQuery;
use Yamo\Application\Queries\GetAllTransactionsQuery;
use Yamo\Application\Queries\GetTransactionsByFiltersQuery;
use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use JsonSerializable;

/**
 * Controller REST pour les transactions
 * Expose l'architecture Domain-Driven via API HTTP
 */
class TransactionController
{
    private TransactionApplicationService $transactionService;
    private array $config;

    public function __construct(?ServiceContainer $container = null)
    {
        $container = $container ?? ServiceContainer::getInstance();
        $this->transactionService = $container->get(TransactionApplicationService::class);
        $this->config = $this->loadConfig();
    }

    /**
     * Créer une nouvelle transaction
     * POST /api/transactions
     */
    public function create(): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            // Validation des données d'entrée
            $this->validateCreateData($input);
            
            // Création du command
            $command = new CreateTransactionCommand(
                type: $input['type'],
                amount: (float) $input['amount'],
                description: $input['description'],
                date: $input['date'] ?? null,
                accountId: $input['account_id'] ?? null,
                thirdPartyId: $input['third_party_id'] ?? null
            );

            // Exécution via le service d'application
            $transaction = $this->transactionService->createTransaction($command);
            
            // Réponse de succès
            $this->jsonResponse([
                'success' => true,
                'message' => 'Transaction créée avec succès',
                'data' => $transaction->getDisplayInfo()
            ], 201);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400, [
                'errors' => $this->getValidationErrors($e)
            ]);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500, [
                'debug' => $this->config['debug'] ?? false ? $e->getMessage() : null
            ]);
        }
    }

    /**
     * Récupérer une transaction par ID
     * GET /api/transactions/{id}
     */
    public function show(string $id): void
    {
        try {
            $this->validateRequest('GET');
            
            $query = new GetTransactionByIdQuery($id);
            $transaction = $this->transactionService->getTransaction($query);
            
            if (!$transaction) {
                $this->errorResponse('NOT_FOUND', 'Transaction non trouvée', 404);
                return;
            }
            
            $this->jsonResponse([
                'success' => true,
                'data' => $transaction->getDisplayInfo()
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', 'ID de transaction invalide', 400);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Lister toutes les transactions avec filtres
     * GET /api/transactions
     */
    public function index(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            // Construction des filtres
            $filters = new TransactionFilters();
            
            if (!empty($queryParams['search'])) {
                $filters->setSearch($queryParams['search']);
            }
            
            if (!empty($queryParams['type'])) {
                $filters->setType($queryParams['type']);
            }
            
            if (!empty($queryParams['account_id'])) {
                $filters->setAccountId(AccountId::fromString($queryParams['account_id']));
            }
            
            if (!empty($queryParams['third_party_id'])) {
                $filters->setThirdPartyId(ThirdPartyId::fromString($queryParams['third_party_id']));
            }
            
            if (!empty($queryParams['date_from'])) {
                $filters->setDateFrom(\DateTime::createFromFormat('Y-m-d', $queryParams['date_from']));
            }
            
            if (!empty($queryParams['date_to'])) {
                $filters->setDateTo(\DateTime::createFromFormat('Y-m-d', $queryParams['date_to']));
            }
            
            if (!empty($queryParams['limit'])) {
                $filters->setLimit(min((int) $queryParams['limit'], 100)); // Max 100
            }
            
            if (!empty($queryParams['offset'])) {
                $filters->setOffset((int) $queryParams['offset']);
            }
            
            if (!empty($queryParams['sort_by']) && !empty($queryParams['sort_direction'])) {
                $filters->setSorting($queryParams['sort_by'], $queryParams['sort_direction']);
            }

            // Exécution via le service d'application
            $query = new GetTransactionsByFiltersQuery($filters);
            $transactions = $this->transactionService->getTransactionsWithFilters($query);
            
            // Formatage pour l'affichage
            $formattedTransactions = array_map(fn($t) => $t->getCompactInfo(), $transactions);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'transactions' => $formattedTransactions,
                    'count' => count($formattedTransactions),
                    'filters' => $filters->toArray()
                ]
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', 'Paramètres de filtre invalides', 400);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Supprimer une transaction
     * DELETE /api/transactions/{id}
     */
    public function destroy(string $id): void
    {
        try {
            $this->validateRequest('DELETE');
            
            $this->transactionService->deleteTransaction(TransactionId::fromString($id));
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Transaction supprimée avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', 'ID de transaction invalide', 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Récupérer les statistiques des transactions
     * GET /api/transactions/statistics
     */
    public function statistics(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            $startDate = null;
            $endDate = null;
            
            if (!empty($queryParams['start_date'])) {
                $startDate = \DateTime::createFromFormat('Y-m-d', $queryParams['start_date']);
            }
            
            if (!empty($queryParams['end_date'])) {
                $endDate = \DateTime::createFromFormat('Y-m-d', $queryParams['end_date']);
            }

            $stats = $this->transactionService->getStatistics($startDate, $endDate);
            
            $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de la récupération des statistiques', 500);
        }
    }

    // === MÉTHODES UTILITAIRES ===

    /**
     * Valide le type de méthode HTTP
     */
    private function validateRequest(string $expectedMethod): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        if ($method !== $expectedMethod) {
            http_response_code(405);
            header('Allow: ' . $expectedMethod);
            $this->jsonResponse([
                'success' => false,
                'error' => 'METHOD_NOT_ALLOWED',
                'message' => "Méthode $expectedMethod requise"
            ]);
            exit;
        }
    }

    /**
     * Récupère les données d'entrée de la requête
     */
    private function getRequestInput(): array
    {
        $rawInput = file_get_contents('php://input');
        
        if (!empty($rawInput)) {
            $data = json_decode($rawInput, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new ValidationException('JSON invalide dans la requête');
            }
            return $data;
        }
        
        // Fallback sur $_POST pour les formulaires
        if (!empty($_POST)) {
            return $_POST;
        }
        
        throw new ValidationException('Aucune donnée fournie');
    }

    /**
     * Valide les données de création
     */
    private function validateCreateData(array $input): void
    {
        $required = ['type', 'amount', 'description'];
        $missing = [];
        
        foreach ($required as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new ValidationException('Champs requis manquants: ' . implode(', ', $missing));
        }
        
        // Validation du montant
        if (!is_numeric($input['amount']) || $input['amount'] <= 0) {
            throw new ValidationException('Le montant doit être un nombre positif');
        }
        
        // Validation du type
        $validTypes = ['recette', 'depense', 'achat', 'virement_debit', 'virement_credit'];
        if (!in_array($input['type'], $validTypes)) {
            throw new ValidationException('Type de transaction invalide');
        }
    }

    /**
     * Extrait les erreurs de validation
     */
    private function getValidationErrors(ValidationException $e): array
    {
        $context = $e->getContext();
        return [
            'field' => $context['field'] ?? null,
            'value' => $context['value'] ?? null,
            'rule' => $context['rule'] ?? null
        ];
    }

    /**
     * Configuration JSON response
     */
    private function setJsonHeaders(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: ' . ($this->config['cors_origin'] ?? '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }

    /**
     * Envoie une réponse JSON de succès
     */
    private function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        $this->setJsonHeaders();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Envoie une réponse d'erreur
     */
    private function errorResponse(string $code, string $message, int $status = 400, ?array $details = null): void
    {
        $response = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];
        
        if ($details) {
            $response['error']['details'] = $details;
        }
        
        http_response_code($status);
        $this->setJsonHeaders();
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Charge la configuration
     */
    private function loadConfig(): array
    {
        return [
            'debug' => $_ENV['YAMO_DEBUG'] ?? false,
            'cors_origin' => $_ENV['YAMO_CORS_ORIGIN'] ?? '*'
        ];
    }
}