<?php

declare(strict_types=1);

namespace Yamo\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Yamo\Infrastructure\Container\ServiceContainer;
use Yamo\Infrastructure\Database\DatabaseManager;
use Yamo\Infrastructure\Repositories\TransactionRepository;
use Yamo\Infrastructure\Repositories\AccountRepository;
use Yamo\Infrastructure\Repositories\ThirdPartyRepository;
use Yamo\Domain\Entities\Transaction;
use Yamo\Domain\Entities\Account;
use Yamo\Domain\Entities\ThirdParty;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\AccountName;
use Yamo\Domain\ValueObjects\AccountType;
use Yamo\Domain\ValueObjects\TransactionType;
use Yamo\Domain\ValueObjects\Description;
use Psr\Log\NullLogger;

/**
 * Tests d'intégration pour les Repositories
 * Validation de la persistance avec la base de données
 */
class RepositoriesTest extends TestCase
{
    private ServiceContainer $container;
    private TransactionRepository $transactionRepository;
    private AccountRepository $accountRepository;
    private ThirdPartyRepository $thirdPartyRepository;
    private DatabaseManager $databaseManager;
    
    protected function setUp(): void
    {
        // Configuration pour tests
        $testConfig = [
            'database' => [
                'driver' => 'pdo',
                'dsn' => 'sqlite::memory:',
                'charset' => 'utf8mb4'
            ],
            'logging' => [
                'level' => 'debug'
            ]
        ];
        
        $this->container = ServiceContainer::createForTesting($testConfig, new NullLogger());
        $this->databaseManager = $this->container->getDatabaseManager();
        $this->transactionRepository = $this->container->get(\Yamo\Domain\Repositories\TransactionRepositoryInterface::class);
        $this->accountRepository = $this->container->get(\Yamo\Domain\Repositories\AccountRepositoryInterface::class);
        $this->thirdPartyRepository = $this->container->get(\Yamo\Domain\Repositories\ThirdPartyRepositoryInterface::class);
        
        $this->setupTestDatabase();
    }
    
    /**
     * Configuration de la base de données de test
     */
    private function setupTestDatabase(): void
    {
        $pdo = $this->databaseManager->getConnection();
        
        // Créer les tables de test
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS transactions (
                id TEXT PRIMARY KEY,
                type TEXT NOT NULL,
                amount REAL NOT NULL,
                description TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS comptes (
                id TEXT PRIMARY KEY,
                nom TEXT NOT NULL,
                type TEXT NOT NULL,
                solde REAL DEFAULT 0,
                bank_info TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                is_active BOOLEAN DEFAULT 1
            )
        ");
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tiers (
                id TEXT PRIMARY KEY,
                code TEXT UNIQUE,
                nom TEXT NOT NULL,
                type TEXT NOT NULL,
                credit_balance REAL DEFAULT 0,
                debt_balance REAL DEFAULT 0,
                email TEXT,
                phone TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }
    
    /**
     * Test AccountRepository - CRUD complet
     */
    public function testAccountRepositoryCRUD(): void
    {
        // CREATE
        $account = Account::create(
            name: AccountName::fromString('Compte Test CRUD'),
            type: AccountType::CHECKING,
            initialBalance: Amount::fromString('1000.00')
        );
        
        $savedAccount = $this->accountRepository->save($account);
        $this->assertNotNull($savedAccount);
        $this->assertNotNull($savedAccount->getId());
        
        // READ
        $foundAccount = $this->accountRepository->findById($savedAccount->getId());
        $this->assertNotNull($foundAccount);
        $this->assertEquals('Compte Test CRUD', $foundAccount->getName()->value());
        $this->assertEquals(1000.00, $foundAccount->getBalance()->value());
        
        // UPDATE
        $foundAccount->deposit(Amount::fromString('500.00'));
        $updatedAccount = $this->accountRepository->save($foundAccount);
        $this->assertEquals(1500.00, $updatedAccount->getBalance()->value());
        
        // READ ALL
        $allAccounts = $this->accountRepository->findAll();
        $this->assertTrue(count($allAccounts) >= 1);
        
        // DELETE
        $this->accountRepository->delete($updatedAccount->getId());
        $deletedAccount = $this->accountRepository->findById($updatedAccount->getId());
        $this->assertNull($deletedAccount);
    }
    
    /**
     * Test TransactionRepository - création et recherche
     */
    public function testTransactionRepositoryCreation(): void
    {
        // Créer un compte pour les transactions
        $account = Account::create(
            name: AccountName::fromString('Compte Transactions'),
            type: AccountType::CHECKING,
            initialBalance: Amount::fromString('2000.00')
        );
        
        $savedAccount = $this->accountRepository->save($account);
        
        // Créer une transaction
        $transaction = Transaction::create(
            type: TransactionType::DEBIT,
            amount: Amount::fromString('150.00'),
            description: Description::fromString('Paiement factures')
        );
        
        $savedTransaction = $this->transactionRepository->save($transaction);
        $this->assertNotNull($savedTransaction);
        
        // Lire la transaction
        $foundTransaction = $this->transactionRepository->findById($savedTransaction->getId());
        $this->assertNotNull($foundTransaction);
        $this->assertEquals('150.00', $foundTransaction->getAmount()->value());
        $this->assertTrue($foundTransaction->getType()->isDebit());
    }
    
    /**
     * Test ThirdPartyRepository - gestion client/fournisseur
     */
    public function testThirdPartyRepositoryManagement(): void
    {
        // CREATE CLIENT
        $client = ThirdParty::createClient(
            name: \Yamo\Domain\ValueObjects\ThirdPartyName::fromString('Client Test'),
            email: 'client@test.com',
            phone: '+33123456789'
        );
        
        $savedClient = $this->thirdPartyRepository->save($client);
        $this->assertNotNull($savedClient->getCode());
        $this->assertStringStartsWith('CLI-', $savedClient->getCode()->value());
        
        // CREATE SUPPLIER
        $supplier = ThirdParty::createSupplier(
            name: \Yamo\Domain\ValueObjects\ThirdPartyName::fromString('Fournisseur Test'),
            email: 'supplier@test.com'
        );
        
        $savedSupplier = $this->thirdPartyRepository->save($supplier);
        $this->assertNotNull($savedSupplier->getCode());
        $this->assertStringStartsWith('FOU-', $savedSupplier->getCode()->value());
        
        // TEST CREDIT/DEBT
        $savedClient->addCredit(Amount::fromString('1000.00'));
        $updatedClient = $this->thirdPartyRepository->save($savedClient);
        $this->assertEquals(1000.00, $updatedClient->getCreditBalance()->value());
        
        // FIND BY CODE
        $foundByCode = $this->thirdPartyRepository->findByCode($savedClient->getCode());
        $this->assertNotNull($foundByCode);
        $this->assertEquals('Client Test', $foundByCode->getName()->value());
    }
    
    /**
     * Test repository avec filtres
     */
    public function testTransactionRepositoryWithFilters(): void
    {
        // Créer plusieurs transactions pour les tests de filtrage
        $types = [TransactionType::DEBIT, TransactionType::CREDIT];
        
        foreach ($types as $type) {
            $transaction = Transaction::create(
                type: $type,
                amount: Amount::fromString('100.00'),
                description: Description::fromString("Test transaction {$type->value()}")
            );
            $this->transactionRepository->save($transaction);
        }
        
        // Test filtrage par type
        $debitTransactions = $this->transactionRepository->findWithFilters([
            'type' => 'DEBIT'
        ]);
        
        $this->assertTrue(count($debitTransactions) > 0);
        foreach ($debitTransactions as $transaction) {
            $this->assertTrue($transaction->getType()->isDebit());
        }
        
        // Test filtrage par montant
        $filteredTransactions = $this->transactionRepository->findWithFilters([
            'amount_min' => 50.00,
            'amount_max' => 200.00
        ]);
        
        $this->assertTrue(count($filteredTransactions) > 0);
    }
    
    protected function tearDown(): void
    {
        // Nettoyage de la base de données de test
        $pdo = $this->databaseManager->getConnection();
        
        $pdo->exec("DROP TABLE IF EXISTS transactions");
        $pdo->exec("DROP TABLE IF EXISTS comptes");
        $pdo->exec("DROP TABLE IF EXISTS tiers");
        
        // Reset du container pour les tests suivants
        ServiceContainer::reset();
    }
}