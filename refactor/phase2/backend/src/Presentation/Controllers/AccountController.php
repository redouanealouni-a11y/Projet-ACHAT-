<?php

declare(strict_types=1);

namespace Yamo\Presentation\Controllers;

use Yamo\Application\Services\AccountApplicationService;
use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\AccountName;
use Yamo\Domain\ValueObjects\Amount;

/**
 * Controller REST pour les comptes
 * Expose l'architecture Domain-Driven via API HTTP
 */
class AccountController
{
    private AccountApplicationService $accountService;
    private array $config;

    public function __construct(?ServiceContainer $container = null)
    {
        $container = $container ?? ServiceContainer::getInstance();
        $this->accountService = $container->get(AccountApplicationService::class);
        $this->config = $this->loadConfig();
    }

    /**
     * Créer un nouveau compte
     * POST /api/accounts
     */
    public function create(): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            // Validation des données d'entrée
            $this->validateCreateData($input);
            
            // Création du compte selon le type
            $account = $this->createAccountFromInput($input);
            
            // Exécution via le service d'application
            $this->accountService->createAccount($account);
            
            // Réponse de succès
            $this->jsonResponse([
                'success' => true,
                'message' => 'Compte créé avec succès',
                'data' => $account->getDisplayInfo()
            ], 201);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Récupérer un compte par ID
     * GET /api/accounts/{id}
     */
    public function show(string $id): void
    {
        try {
            $this->validateRequest('GET');
            
            $account = $this->accountService->getAccount(AccountId::fromString($id));
            
            if (!$account) {
                $this->errorResponse('NOT_FOUND', 'Compte non trouvé', 404);
                return;
            }
            
            $this->jsonResponse([
                'success' => true,
                'data' => $account->getDisplayInfo()
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', 'ID de compte invalide', 400);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Lister tous les comptes actifs
     * GET /api/accounts
     */
    public function index(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            $accounts = [];
            
            // Filtres disponibles
            if (!empty($queryParams['type'])) {
                $accounts = $this->accountService->getAccountsByType($queryParams['type']);
            } else {
                $accounts = $this->accountService->getAllActiveAccounts();
            }
            
            // Formatage pour l'affichage
            $formattedAccounts = array_map(fn($a) => $a->getDisplayInfo(), $accounts);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'accounts' => $formattedAccounts,
                    'count' => count($formattedAccounts),
                    'total_balance' => array_sum(array_map(fn($a) => $a->getBalance()->getValue(), $accounts))
                ]
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Rechercher des comptes
     * GET /api/accounts/search
     */
    public function search(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            if (empty($queryParams['q'])) {
                $this->errorResponse('VALIDATION_ERROR', 'Paramètre de recherche requis', 400);
                return;
            }
            
            $query = $queryParams['q'];
            $type = $queryParams['type'] ?? null;
            
            $accounts = $this->accountService->searchAccounts($query, $type);
            
            $formattedAccounts = array_map(fn($a) => $a->getCompactInfo(), $accounts);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'accounts' => $formattedAccounts,
                    'count' => count($formattedAccounts),
                    'query' => $query,
                    'type_filter' => $type
                ]
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de la recherche', 500);
        }
    }

    /**
     * Effectuer un virement entre comptes
     * POST /api/accounts/{id}/transfer
     */
    public function transfer(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            // Validation des données d'entrée
            $this->validateTransferData($input);
            
            $fromAccountId = AccountId::fromString($id);
            $toAccountId = AccountId::fromString($input['to_account_id']);
            $amount = Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Virement';
            
            $this->accountService->performTransfer(
                $fromAccountId,
                $toAccountId,
                $amount,
                $description
            );
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Virement effectué avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors du virement', 500);
        }
    }

    /**
     * Déposer de l'argent sur un compte
     * POST /api/accounts/{id}/deposit
     */
    public function deposit(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            $this->validateAmountData($input);
            
            $accountId = AccountId::fromString($id);
            $amount = Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Dépôt';
            
            $this->accountService->deposit($accountId, $amount, $description);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Dépôt effectué avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors du dépôt', 500);
        }
    }

    /**
     * Retirer de l'argent d'un compte
     * POST /api/accounts/{id}/withdraw
     */
    public function withdraw(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            $this->validateAmountData($input);
            
            $accountId = AccountId::fromString($id);
            $amount = Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Retrait';
            
            $this->accountService->withdraw($accountId, $amount, $description);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Retrait effectué avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors du retrait', 500);
        }
    }

    // === MÉTHODES PRIVÉES ===

    /**
     * Crée un compte à partir des données d'entrée
     */
    private function createAccountFromInput(array $input): \Yamo\Domain\Entities\Account
    {
        $name = AccountName::fromString($input['name']);
        $type = $input['type'];
        $initialBalance = Amount::fromFloat((float) ($input['initial_balance'] ?? 0));
        
        $description = !empty($input['description']) 
            ? \Yamo\Domain\ValueObjects\Description::fromString($input['description'])
            : null;
        
        // Création selon le type
        return match($type) {
            'banque' => \Yamo\Domain\Entities\Account::createBankAccount(
                $name,
                $initialBalance,
                $input['bank_name'] ?? '',
                $input['iban'] ?? '',
                $input['branch'] ?? null,
                $input['bic'] ?? null,
                $description
            ),
            'caisse' => \Yamo\Domain\Entities\Account::createCashRegister(
                $name,
                $initialBalance,
                $description
            ),
            'epargne' => \Yamo\Domain\Entities\Account::createSavingsAccount(
                $name,
                $initialBalance,
                $input['bank_name'] ?? '',
                $input['iban'] ?? '',
                $description
            ),
            'placement' => \Yamo\Domain\Entities\Account::createInvestmentAccount(
                $name,
                $initialBalance,
                $input['bank_name'] ?? '',
                $input['iban'] ?? '',
                $description
            ),
            default => throw new ValidationException('Type de compte invalide')
        };
    }

    /**
     * Valide les données de création de compte
     */
    private function validateCreateData(array $input): void
    {
        $required = ['name', 'type'];
        $missing = [];
        
        foreach ($required as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new ValidationException('Champs requis manquants: ' . implode(', ', $missing));
        }
        
        // Validation du type
        $validTypes = ['banque', 'caisse', 'epargne', 'placement'];
        if (!in_array($input['type'], $validTypes)) {
            throw new ValidationException('Type de compte invalide');
        }
        
        // Validation du solde initial
        if (isset($input['initial_balance']) && (!is_numeric($input['initial_balance']) || $input['initial_balance'] < 0)) {
            throw new ValidationException('Le solde initial doit être un nombre positif');
        }
    }

    /**
     * Valide les données de virement
     */
    private function validateTransferData(array $input): void
    {
        $required = ['to_account_id', 'amount'];
        $missing = [];
        
        foreach ($required as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            throw new ValidationException('Champs requis manquants: ' . implode(', ', $missing));
        }
        
        if (!is_numeric($input['amount']) || $input['amount'] <= 0) {
            throw new ValidationException('Le montant doit être un nombre positif');
        }
    }

    /**
     * Valide les données de montant
     */
    private function validateAmountData(array $input): void
    {
        if (!isset($input['amount']) || empty($input['amount'])) {
            throw new ValidationException('Montant requis');
        }
        
        if (!is_numeric($input['amount']) || $input['amount'] <= 0) {
            throw new ValidationException('Le montant doit être un nombre positif');
        }
    }

    // === MÉTHODES UTILITAIRES COMMUNES ===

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
        
        if (!empty($_POST)) {
            return $_POST;
        }
        
        throw new ValidationException('Aucune donnée fournie');
    }

    private function setJsonHeaders(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: ' . ($this->config['cors_origin'] ?? '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }

    private function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        $this->setJsonHeaders();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    private function errorResponse(string $code, string $message, int $status = 400): void
    {
        $response = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];
        
        http_response_code($status);
        $this->setJsonHeaders();
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    private function loadConfig(): array
    {
        return [
            'debug' => $_ENV['YAMO_DEBUG'] ?? false,
            'cors_origin' => $_ENV['YAMO_CORS_ORIGIN'] ?? '*'
        ];
    }
}