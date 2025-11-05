<?php

declare(strict_types=1);

namespace Yamo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yamo\Domain\ValueObjects\AccountId;
use Yamo\Domain\ValueObjects\AccountName;
use Yamo\Domain\ValueObjects\AccountType;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\BankInfo;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\Entities\Account;
use Yamo\Shared\Exceptions\ValidationException;
use Yamo\Shared\Exceptions\BusinessRuleViolationException;

/**
 * Tests unitaires pour les Domain Entities
 * Validation de la logique métier des entités
 */
class EntitiesTest extends TestCase
{
    /**
     * Test Entity Account - création et opérations
     */
    public function testAccountCreation(): void
    {
        // Création d'un compte valide
        $account = Account::create(
            name: AccountName::fromString('Compte Principal'),
            type: AccountType::CHECKING,
            initialBalance: Amount::fromString('1000.00')
        );
        
        $this->assertNotNull($account);
        $this->assertEquals('Compte Principal', $account->getName()->value());
        $this->assertTrue($account->getType()->isChecking());
        $this->assertEquals(1000.00, $account->getBalance()->value());
        $this->assertTrue($account->isActive());
    }
    
    /**
     * Test Account - opérations de dépôt et retrait
     */
    public function testAccountDepositWithdraw(): void
    {
        $account = Account::create(
            name: AccountName::fromString('Compte Test'),
            type: AccountType::SAVINGS,
            initialBalance: Amount::fromString('500.00')
        );
        
        // Test dépôt
        $account->deposit(Amount::fromString('200.00'));
        $this->assertEquals(700.00, $account->getBalance()->value());
        
        // Test retrait
        $account->withdraw(Amount::fromString('150.00'));
        $this->assertEquals(550.00, $account->getBalance()->value());
        
        // Test retrait insuffisant
        $this->expectException(BusinessRuleViolationException::class);
        $this->expectExceptionMessage('Solde insuffisant');
        $account->withdraw(Amount::fromString('1000.00'));
    }
    
    /**
     * Test Account - transfert entre comptes
     */
    public function testAccountTransfer(): void
    {
        $sourceAccount = Account::create(
            name: AccountName::fromString('Compte Source'),
            type: AccountType::CHECKING,
            initialBalance: Amount::fromString('1000.00')
        );
        
        $destinationAccount = Account::create(
            name: AccountName::fromString('Compte Destination'),
            type: AccountType::CHECKING,
            initialBalance: Amount::fromString('500.00')
        );
        
        // Effectuer un transfert
        $sourceAccount->transferTo(
            $destinationAccount,
            Amount::fromString('300.00')
        );
        
        // Vérifier les nouveaux soldes
        $this->assertEquals(700.00, $sourceAccount->getBalance()->value());
        $this->assertEquals(800.00, $destinationAccount->getBalance()->value());
    }
    
    /**
     * Test Account - règle métier pour type et bank info
     */
    public function testAccountTypeBusinessRule(): void
    {
        // Test création sans bank info pour un type nécessitant une bank info
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Bank info requise pour ce type de compte');
        
        Account::create(
            name: AccountName::fromString('Compte Banque'),
            type: AccountType::BANK,
            initialBalance: Amount::fromString('0.00')
        );
    }
    
    /**
     * Test Account - fromPersistence factory method
     */
    public function testAccountFromPersistence(): void
    {
        $account = Account::fromPersistence(
            id: AccountId::fromString('550e8400-e29b-41d4-a716-446655440000'),
            name: AccountName::fromString('Compte Récupéré'),
            type: AccountType::CHECKING,
            balance: Amount::fromString('1500.00'),
            createdAt: new \DateTimeImmutable('2023-01-01'),
            updatedAt: new \DateTimeImmutable('2023-01-15'),
            isActive: true
        );
        
        $this->assertNotNull($account);
        $this->assertEquals('550e8400-e29b-41d4-a716-446655440000', $account->getId()->value());
        $this->assertEquals('Compte Récupéré', $account->getName()->value());
        $this->assertEquals(1500.00, $account->getBalance()->value());
        $this->assertTrue($account->isActive());
    }
    
    /**
     * Test ThirdParty Entity - création client
     */
    public function testThirdPartyClientCreation(): void
    {
        $thirdParty = \Yamo\Domain\Entities\ThirdParty::createClient(
            name: \Yamo\Domain\ValueObjects\ThirdPartyName::fromString('Client ABC'),
            email: 'client@abc.com',
            phone: '+33123456789'
        );
        
        $this->assertNotNull($thirdParty);
        $this->assertEquals('Client ABC', $thirdParty->getName()->value());
        $this->assertTrue($thirdParty->isClient());
        $this->assertFalse($thirdParty->isSupplier());
        $this->assertEquals(0.00, $thirdParty->getCreditBalance()->value());
    }
    
    /**
     * Test ThirdParty Entity - création fournisseur
     */
    public function testThirdPartySupplierCreation(): void
    {
        $thirdParty = \Yamo\Domain\Entities\ThirdParty::createSupplier(
            name: \Yamo\Domain\ValueObjects\ThirdPartyName::fromString('Fournisseur XYZ'),
            email: 'contact@xyz.com'
        );
        
        $this->assertNotNull($thirdParty);
        $this->assertEquals('Fournisseur XYZ', $thirdParty->getName()->value());
        $this->assertFalse($thirdParty->isClient());
        $this->assertTrue($thirdParty->isSupplier());
    }
    
    /**
     * Test ThirdParty - gestion crédit et dette
     */
    public function testThirdPartyCreditDebtManagement(): void
    {
        $thirdParty = \Yamo\Domain\Entities\ThirdParty::createClient(
            name: \Yamo\Domain\ValueObjects\ThirdPartyName::fromString('Client Test'),
            email: 'test@example.com'
        );
        
        // Ajouter du crédit
        $thirdParty->addCredit(Amount::fromString('500.00'));
        $this->assertEquals(500.00, $thirdParty->getCreditBalance()->value());
        
        // Ajouter une dette
        $thirdParty->addDebt(Amount::fromString('200.00'));
        $this->assertEquals(200.00, $thirdParty->getDebtBalance()->value());
        
        // Payer une partie de la dette
        $thirdParty->payDebt(Amount::fromString('100.00'));
        $this->assertEquals(100.00, $thirdParty->getDebtBalance()->value());
    }
    
    /**
     * Test Transaction Entity - création et validation
     */
    public function testTransactionCreation(): void
    {
        $transaction = \Yamo\Domain\Entities\Transaction::create(
            type: \Yamo\Domain\ValueObjects\TransactionType::DEBIT,
            amount: Amount::fromString('100.00'),
            description: Description::fromString('Achat de fournitures')
        );
        
        $this->assertNotNull($transaction);
        $this->assertEquals('100.00', $transaction->getAmount()->value());
        $this->assertTrue($transaction->getType()->isDebit());
        $this->assertEquals('Achat de fournitures', $transaction->getDescription()->value());
        $this->assertTrue($transaction->isPending());
    }
}