<?php

declare(strict_types=1);

namespace Yamo\Presentation\Controllers;

use Yamo\Application\Services\ThirdPartyApplicationService;
use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;
use Yamo\Domain\ValueObjects\ThirdPartyId;
use Yamo\Domain\ValueObjects\ThirdPartyName;
use Yamo\Domain\ValueObjects\ThirdPartyCode;
use Yamo\Domain\ValueObjects\Address;
use Yamo\Domain\ValueObjects\ContactInfo;

/**
 * Controller REST pour les tiers (clients et fournisseurs)
 * Expose l'architecture Domain-Driven via API HTTP
 */
class ThirdPartyController
{
    private ThirdPartyApplicationService $thirdPartyService;
    private array $config;

    public function __construct(?ServiceContainer $container = null)
    {
        $container = $container ?? ServiceContainer::getInstance();
        $this->thirdPartyService = $container->get(ThirdPartyApplicationService::class);
        $this->config = $this->loadConfig();
    }

    /**
     * Créer un nouveau tiers
     * POST /api/third-parties
     */
    public function create(): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            // Validation des données d'entrée
            $this->validateCreateData($input);
            
            // Création du tiers selon le type
            $thirdParty = $this->createThirdPartyFromInput($input);
            
            // Exécution via le service d'application
            $this->thirdPartyService->createThirdParty($thirdParty);
            
            // Réponse de succès
            $this->jsonResponse([
                'success' => true,
                'message' => 'Tiers créé avec succès',
                'data' => $thirdParty->getDisplayInfo()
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
     * Récupérer un tiers par ID
     * GET /api/third-parties/{id}
     */
    public function show(string $id): void
    {
        try {
            $this->validateRequest('GET');
            
            $thirdParty = $this->thirdPartyService->getThirdParty(ThirdPartyId::fromString($id));
            
            if (!$thirdParty) {
                $this->errorResponse('NOT_FOUND', 'Tiers non trouvé', 404);
                return;
            }
            
            $this->jsonResponse([
                'success' => true,
                'data' => $thirdParty->getDisplayInfo()
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', 'ID de tiers invalide', 400);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Lister tous les tiers actifs
     * GET /api/third-parties
     */
    public function index(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            $thirdParties = [];
            
            // Filtres disponibles
            if (!empty($queryParams['type'])) {
                $thirdParties = $this->thirdPartyService->getThirdPartiesByType($queryParams['type']);
            } else {
                $thirdParties = $this->thirdPartyService->getAllActiveThirdParties();
            }
            
            // Formatage pour l'affichage
            $formattedThirdParties = array_map(fn($t) => $t->getDisplayInfo(), $thirdParties);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'third_parties' => $formattedThirdParties,
                    'count' => count($formattedThirdParties),
                    'total_balance' => array_sum(array_map(fn($t) => $t->getBalance()->getValue(), $thirdParties))
                ]
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur interne du serveur', 500);
        }
    }

    /**
     * Rechercher des tiers
     * GET /api/third-parties/search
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
            
            $thirdParties = $this->thirdPartyService->searchThirdParties($query, $type);
            
            $formattedThirdParties = array_map(fn($t) => $t->getCompactInfo(), $thirdParties);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'third_parties' => $formattedThirdParties,
                    'count' => count($formattedThirdParties),
                    'query' => $query,
                    'type_filter' => $type
                ]
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de la recherche', 500);
        }
    }

    /**
     * Ajouter du crédit à un tiers (client)
     * POST /api/third-parties/{id}/add-credit
     */
    public function addCredit(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            $this->validateAmountData($input);
            
            $thirdPartyId = ThirdPartyId::fromString($id);
            $amount = \Yamo\Domain\ValueObjects\Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Ajout de crédit';
            
            $this->thirdPartyService->addCredit($thirdPartyId, $amount, $description);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Crédit ajouté avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de l\'ajout de crédit', 500);
        }
    }

    /**
     * Ajouter de la dette à un tiers (fournisseur)
     * POST /api/third-parties/{id}/add-debt
     */
    public function addDebt(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            $this->validateAmountData($input);
            
            $thirdPartyId = ThirdPartyId::fromString($id);
            $amount = \Yamo\Domain\ValueObjects\Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Ajout de dette';
            
            $this->thirdPartyService->addDebt($thirdPartyId, $amount, $description);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Dette ajoutée avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de l\'ajout de dette', 500);
        }
    }

    /**
     * Régler une partie de la dette d'un tiers
     * POST /api/third-parties/{id}/pay-debt
     */
    public function payDebt(string $id): void
    {
        try {
            $this->validateRequest('POST');
            $input = $this->getRequestInput();
            
            $this->validateAmountData($input);
            
            $thirdPartyId = ThirdPartyId::fromString($id);
            $amount = \Yamo\Domain\ValueObjects\Amount::fromFloat((float) $input['amount']);
            $description = $input['description'] ?? 'Paiement de dette';
            
            $this->thirdPartyService->payDebt($thirdPartyId, $amount, $description);
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Paiement effectué avec succès'
            ]);

        } catch (ValidationException $e) {
            $this->errorResponse('VALIDATION_ERROR', $e->getMessage(), 400);
        } catch (BusinessRuleViolationException $e) {
            $this->errorResponse('BUSINESS_RULE_VIOLATION', $e->getMessage(), 422);
        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors du paiement', 500);
        }
    }

    /**
     * Générer un code unique pour un nouveau tiers
     * GET /api/third-parties/generate-code
     */
    public function generateCode(): void
    {
        try {
            $this->validateRequest('GET');
            $queryParams = $_GET;
            
            if (empty($queryParams['type']) || empty($queryParams['raison_sociale'])) {
                $this->errorResponse('VALIDATION_ERROR', 'Type et raison sociale requis', 400);
                return;
            }
            
            $type = $queryParams['type'];
            $raisonSociale = $queryParams['raison_sociale'];
            $counter = (int) ($queryParams['counter'] ?? 1);
            
            $code = \Yamo\Domain\Entities\ThirdParty::generateCode($type, $raisonSociale, $counter);
            
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'code' => $code->getValue(),
                    'type' => $type,
                    'raison_sociale' => $raisonSociale,
                    'counter' => $counter,
                    'preview' => [
                        'type_prefix' => $code->getTypePrefix(),
                        'initials' => $code->getInitials(),
                        'formatted' => (string) $code
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            $this->errorResponse('INTERNAL_ERROR', 'Erreur lors de la génération du code', 500);
        }
    }

    // === MÉTHODES PRIVÉES ===

    /**
     * Crée un tiers à partir des données d'entrée
     */
    private function createThirdPartyFromInput(array $input): \Yamo\Domain\Entities\ThirdParty
    {
        $name = ThirdPartyName::fromString($input['name']);
        $type = $input['type'];
        
        // Code : générer ou utiliser celui fourni
        if (!empty($input['code'])) {
            $code = ThirdPartyCode::fromString($input['code']);
        } else {
            $code = \Yamo\Domain\Entities\ThirdParty::generateCode($type, $input['name']);
        }
        
        // Adresse
        $address = $this->createAddressFromInput($input);
        
        // Informations de contact
        $contactInfo = $this->createContactInfoFromInput($input);
        
        // Description
        $description = !empty($input['description']) 
            ? \Yamo\Domain\ValueObjects\Description::fromString($input['description'])
            : null;
        
        // Création selon le type
        return match($type) {
            'client' => \Yamo\Domain\Entities\ThirdParty::createClient(
                $name,
                $code,
                $address,
                $contactInfo,
                $description
            ),
            'fournisseur' => \Yamo\Domain\Entities\ThirdParty::createSupplier(
                $name,
                $code,
                $address,
                $contactInfo,
                $description
            ),
            'les_deux' => \Yamo\Domain\Entities\ThirdParty::createBoth(
                $name,
                $code,
                $address,
                $contactInfo,
                $description
            ),
            default => throw new ValidationException('Type de tiers invalide')
        };
    }

    /**
     * Crée une adresse à partir des données d'entrée
     */
    private function createAddressFromInput(array $input): Address
    {
        return Address::create(
            $input['address_line1'] ?? '',
            $input['address_line2'] ?? null,
            $input['postal_code'] ?? null,
            $input['city'] ?? null,
            $input['country'] ?? 'France',
            $input['region'] ?? null
        );
    }

    /**
     * Crée les informations de contact à partir des données d'entrée
     */
    private function createContactInfoFromInput(array $input): ContactInfo
    {
        return ContactInfo::create(
            $input['contact_name'] ?? null,
            $input['contact_first_name'] ?? null,
            $input['contact_position'] ?? null,
            $input['contact_phone'] ?? null,
            $input['contact_mobile'] ?? null,
            $input['contact_email'] ?? null,
            $input['contact_website'] ?? null
        );
    }

    /**
     * Valide les données de création de tiers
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
        $validTypes = ['client', 'fournisseur', 'les_deux'];
        if (!in_array($input['type'], $validTypes)) {
            throw new ValidationException('Type de tiers invalide');
        }
        
        // Validation de l'email si fourni
        if (!empty($input['contact_email'])) {
            if (!filter_var($input['contact_email'], FILTER_VALIDATE_EMAIL)) {
                throw new ValidationException('Format d\'email invalide');
            }
        }
        
        // Validation du code si fourni
        if (!empty($input['code'])) {
            if (!preg_match('/^[A-Z0-9]{3,20}$/', $input['code'])) {
                throw new ValidationException('Le code doit contenir uniquement des lettres et chiffres (3-20 caractères)');
            }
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