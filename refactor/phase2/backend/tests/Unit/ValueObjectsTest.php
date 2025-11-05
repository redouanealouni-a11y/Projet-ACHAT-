<?php

declare(strict_types=1);

namespace Yamo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yamo\Domain\ValueObjects\TransactionId;
use Yamo\Domain\ValueObjects\Amount;
use Yamo\Domain\ValueObjects\TransactionType;
use Yamo\Domain\ValueObjects\Description;
use Yamo\Domain\Entities\Transaction;
use Yamo\Shared\Exceptions\ValidationException;

/**
 * Tests unitaires pour les Value Objects
 * Validation de la logique de base des objets de valeur
 */
class ValueObjectsTest extends TestCase
{
    /**
     * Test TransactionId - validation et génération
     */
    public function testTransactionIdCreation(): void
    {
        // Test création valide
        $id = TransactionId::fromString('550e8400-e29b-41d4-a716-446655440000');
        $this->assertNotNull($id);
        $this->assertEquals('550e8400-e29b-41d4-a716-446655440000', $id->value());
        
        // Test génération automatique
        $generatedId = TransactionId::generate();
        $this->assertNotNull($generatedId);
        $this->assertTrue($generatedId->value() !== '');
    }
    
    /**
     * Test Amount - validation et opérations
     */
    public function testAmountCreation(): void
    {
        // Test création valide
        $amount = Amount::fromString('100.50');
        $this->assertNotNull($amount);
        $this->assertEquals(100.50, $amount->value());
        
        // Test amount négatif
        $negativeAmount = Amount::fromString('-50.25');
        $this->assertEquals(-50.25, $negativeAmount->value());
        
        // Test addition
        $sum = $amount->add(Amount::fromString('25.00'));
        $this->assertEquals(125.50, $sum->value());
        
        // Test subtraction
        $diff = $amount->subtract(Amount::fromString('20.00'));
        $this->assertEquals(80.50, $diff->value());
    }
    
    /**
     * Test TransactionType - validation des types
     */
    public function testTransactionType(): void
    {
        $type = TransactionType::DEBIT;
        $this->assertEquals('DEBIT', $type->value());
        $this->assertTrue($type->isDebit());
        $this->assertFalse($type->isCredit());
        
        $creditType = TransactionType::CREDIT;
        $this->assertTrue($creditType->isCredit());
        $this->assertFalse($creditType->isDebit());
    }
    
    /**
     * Test Description - validation et longueur
     */
    public function testDescriptionCreation(): void
    {
        // Test création valide
        $description = Description::fromString('Achat de matériel de bureau');
        $this->assertNotNull($description);
        $this->assertEquals('Achat de matériel de bureau', $description->value());
        
        // Test description vide
        $this->expectException(ValidationException::class);
        Description::fromString('');
        
        // Test description trop longue
        $longDescription = str_repeat('a', 501);
        $this->expectException(ValidationException::class);
        Description::fromString($longDescription);
    }
}