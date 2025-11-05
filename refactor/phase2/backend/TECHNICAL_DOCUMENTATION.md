# YAMO Backend - Documentation Technique Complète

**Version:** 2.0.0  
**Date:** 2025-11-04  
**Architecture:** Clean Architecture + DDD + CQRS + Repository Pattern

---

## 🏗️ Vue d'Ensemble de l'Architecture

### Architecture en 4 Couches

L'application YAMO suit les principes de Clean Architecture avec une séparation claire des responsabilités :

```
┌─────────────────────────────────────────┐
│         Presentation Layer              │  ← API REST, Controllers
├─────────────────────────────────────────┤
│         Application Layer               │  ← Use Cases, Application Services
├─────────────────────────────────────────┤
│         Infrastructure Layer            │  ← Database, Repositories, External
├─────────────────────────────────────────┤
│         Domain Layer                    │  ← Business Logic, Entities, Value Objects
└─────────────────────────────────────────┘
```

### Flux de Données

```
HTTP Request → Router → Controller → Application Service → Domain Service → Repository → Database
                                    ↓                    ↓              ↓
Response ← JSON ← Controller ← Application Service ← Domain Service ← Repository ← Result
```

---

## 📁 Structure des Répertoires

```
backend/
├── src/
│   ├── Application/          # Use Cases, Commands, Queries
│   │   ├── Services/         # Application Services
│   │   ├── Commands/         # Command objects
│   │   ├── Queries/          # Query objects
│   │   └── Validators/       # Input validators
│   ├── Domain/               # Business Logic (Core)
│   │   ├── Entities/         # Domain Entities
│   │   ├── ValueObjects/     # Immutable Value Objects
│   │   ├── Repositories/     # Repository Interfaces
│   │   └── Services/         # Domain Services
│   ├── Infrastructure/       # External Concerns
│   │   ├── Repositories/     # Repository Implementations
│   │   ├── Database/         # Database Management
│   │   ├── Container/        # Dependency Injection
│   │   ├── Logging/          # Logging System
│   │   ├── Routing/          # HTTP Routing
│   │   └── External/         # External APIs
│   ├── Presentation/         # HTTP Concerns
│   │   ├── Controllers/      # REST Controllers
│   │   ├── Middleware/       # HTTP Middleware
│   │   ├── Requests/         # Request models
│   │   └── Responses/        # Response models
│   └── Shared/               # Shared Components
│       ├── Exceptions/       # Custom Exceptions
│       ├── Helpers/          # Utility functions
│       └── Traits/           # Shared traits
├── public/
│   └── api.php               # API Entry Point
├── tests/                    # Automated Tests
│   ├── Unit/                 # Unit Tests
│   ├── Integration/          # Integration Tests
│   ├── Functional/           # End-to-End Tests
│   └── Listeners/            # Test Listeners
├── bootstrap.php             # Application Bootstrap
├── composer.json             # Dependencies
└── phpunit.xml              # PHPUnit Configuration
```

---

## 🔧 Domain Layer (Core Business Logic)

### Domain Entities

#### 1. Transaction Entity
```php
Transaction {
    + id: TransactionId
    + type: TransactionType (DEBIT/CREDIT)
    + amount: Amount
    + description: Description
    + status: TransactionStatus
    + createdAt: DateTimeImmutable
    + updatedAt: DateTimeImmutable
    
    + isPending(): bool
    + isCompleted(): bool
    + isCancelled(): bool
}
```

#### 2. Account Entity
```php
Account {
    + id: AccountId
    + name: AccountName
    + type: AccountType (CHECKING/SAVINGS/BANK)
    + balance: Amount
    + bankInfo: ?BankInfo
    + isActive: bool
    + createdAt: DateTimeImmutable
    
    + deposit(amount: Amount): void
    + withdraw(amount: Amount): void
    + transferTo(destination: Account, amount: Amount): void
    + getBalance(): Amount
}
```

#### 3. ThirdParty Entity
```php
ThirdParty {
    + id: ThirdPartyId
    + code: ThirdPartyCode (CLI-XXX/FOU-XXX)
    + name: ThirdPartyName
    + type: ThirdPartyType (CLIENT/SUPPLIER)
    + contactInfo: ContactInfo
    + address: Address
    + creditBalance: Amount
    + debtBalance: Amount
    + createdAt: DateTimeImmutable
    
    + isClient(): bool
    + isSupplier(): bool
    + addCredit(amount: Amount): void
    + addDebt(amount: Amount): void
    + payDebt(amount: Amount): void
}
```

### Value Objects

#### TransactionId
```php
TransactionId {
    + value: string (UUID)
    + fromString(value: string): self
    + generate(): self
    + equals(other: TransactionId): bool
}
```

#### Amount
```php
Amount {
    + value: float
    + currency: string
    + fromString(value: string): self
    + add(other: Amount): self
    + subtract(other: Amount): self
    + multiply(factor: float): self
    + isPositive(): bool
    + isNegative(): bool
    + isZero(): bool
}
```

#### AccountName
```php
AccountName {
    + value: string (1-100 chars)
    + fromString(value: string): self
    + validate(value: string): void
}
```

### Domain Services

#### TransactionValidator
```php
TransactionValidator {
    + validateCreate(transaction: Transaction): void
    + validateUpdate(transaction: Transaction): void
    + validateAccountBalance(account: Account, amount: Amount): void
    + validateThirdPartyExists(thirdPartyId: ThirdPartyId): bool
}
```

#### BalanceCalculator
```php
BalanceCalculator {
    + calculateAccountBalance(accountId: AccountId): Amount
    + calculateTransactionTotal(transactions: Transaction[]): Amount
    + getBalanceForPeriod(startDate: DateTime, endDate: DateTime): Amount
}
```

#### TransferCoordinator
```php
TransferCoordinator {
    + executeTransfer(
        sourceAccount: Account,
        destinationAccount: Account,
        amount: Amount
    ): TransferResult
    + validateTransfer(source: Account, destination: Account, amount: Amount): void
}
```

---

## 🔧 Application Layer (Use Cases)

### Application Services

#### TransactionApplicationService
```php
TransactionApplicationService {
    + createTransaction(command: CreateTransactionCommand): Transaction
    + getTransactionById(query: GetTransactionByIdQuery): ?Transaction
    + getAllTransactions(query: GetAllTransactionsQuery): Transaction[]
    + updateTransaction(id: TransactionId, command: UpdateTransactionCommand): Transaction
    + deleteTransaction(id: TransactionId): void
}
```

#### AccountApplicationService
```php
AccountApplicationService {
    + createAccount(command: CreateAccountCommand): Account
    + getAccountById(id: AccountId): ?Account
    + getAllAccounts(): Account[]
    + transfer(command: TransferCommand): TransferResult
    + deposit(accountId: AccountId, amount: Amount): Transaction
    + withdraw(accountId: AccountId, amount: Amount): Transaction
}
```

#### ThirdPartyApplicationService
```php
ThirdPartyApplicationService {
    + createThirdParty(command: CreateThirdPartyCommand): ThirdParty
    + getThirdPartyById(id: ThirdPartyId): ?ThirdParty
    + getAllThirdParties(): ThirdParty[]
    + addCredit(thirdPartyId: AccountId, amount: Amount): Transaction
    + addDebt(thirdPartyId: ThirdPartyId, amount: Amount): Transaction
    + payDebt(thirdPartyId: ThirdPartyId, amount: Amount): Transaction
}
```

---

## 🔧 Infrastructure Layer (Data & External)

### Database Layer

#### DatabaseManager
```php
DatabaseManager {
    - connection: PDO
    + getInstance(config: array): self
    + getConnection(): PDO
    + beginTransaction(): bool
    + commit(): bool
    + rollback(): bool
    + execute(query: string, params: array): PDOStatement
}
```

### Repository Pattern

#### Repository Interfaces
```php
TransactionRepositoryInterface {
    + findById(id: TransactionId): ?Transaction
    + findAll(): Transaction[]
    + findWithFilters(filters: array): Transaction[]
    + save(transaction: Transaction): Transaction
    + delete(id: TransactionId): void
    + count(): int
}

AccountRepositoryInterface {
    + findById(id: AccountId): ?Account
    + findAll(): Account[]
    + findByType(type: AccountType): Account[]
    + save(account: Account): Account
    + delete(id: AccountId): void
    + getBalance(id: AccountId): Amount
}

ThirdPartyRepositoryInterface {
    + findById(id: ThirdPartyId): ?ThirdParty
    + findByCode(code: ThirdPartyCode): ?ThirdParty
    + findAll(): ThirdParty[]
    + findByType(type: ThirdPartyType): ThirdParty[]
    + save(thirdParty: ThirdParty): ThirdParty
    + delete(id: ThirdPartyId): void
    + generateCode(type: ThirdPartyType): ThirdPartyCode
}
```

### Dependency Injection

#### ServiceContainer
```php
ServiceContainer {
    - services: array
    - singletons: array
    + getInstance(config: array): self
    + get(serviceClass: string): mixed
    + register(serviceClass: string, factory: callable): void
    + singleton(serviceClass: string, instance: mixed): void
    + has(serviceClass: string): bool
    + getAvailableServices(): array
    + getMetrics(): array
}
```

---

## 🔧 Presentation Layer (HTTP)

### REST Controllers

#### TransactionController
```php
TransactionController {
    + index(): void         // GET /api/transactions
    + show(id: string): void // GET /api/transactions/{id}
    + create(): void         // POST /api/transactions
    + destroy(id: string): void // DELETE /api/transactions/{id}
}
```

#### AccountController
```php
AccountController {
    + index(): void         // GET /api/accounts
    + show(id: string): void // GET /api/accounts/{id}
    + create(): void         // POST /api/accounts
    + transfer(id: string): void // POST /api/accounts/{id}/transfer
    + deposit(id: string): void // POST /api/accounts/{id}/deposit
    + withdraw(id: string): void // POST /api/accounts/{id}/withdraw
}
```

#### ThirdPartyController
```php
ThirdPartyController {
    + index(): void           // GET /api/third-parties
    + show(id: string): void  // GET /api/third-parties/{id}
    + create(): void          // POST /api/third-parties
    + addCredit(id: string): void // POST /api/third-parties/{id}/credit
    + addDebt(id: string): void // POST /api/third-parties/{id}/debt
}
```

### Router System

#### Modern Router
```php
Router {
    + get(path: string, handler: callable): self
    + post(path: string, handler: callable): self
    + put(path: string, handler: callable): self
    + delete(path: string, handler: callable): self
    + dispatch(): void
    + setAllowedOrigins(origins: array): self
}
```

---

## 🧪 Testing Strategy

### Test Architecture

```
tests/
├── Unit/                    # Isolated Component Tests
│   ├── ValueObjectsTest.php # Test des Value Objects
│   └── EntitiesTest.php     # Test des Domain Entities
├── Integration/            # Component Interaction Tests
│   └── RepositoriesTest.php # Test des Repositories avec DB
├── Functional/             # End-to-End Tests
│   └── ControllersTest.php # Test des API Endpoints
└── Listeners/              # Test Monitoring
    └── TestListener.php     # Métriques et reporting
```

### Test Coverage Goals

- **Unit Tests:** >90% des methods critiques
- **Integration Tests:** 100% des Repositories
- **Functional Tests:** 100% des endpoints API
- **Overall Coverage:** >80%

### Running Tests

```bash
# Tous les tests
./vendor/bin/phpunit

# Tests unitaires seulement
./vendor/bin/phpunit --testsuite unit

# Tests avec couverture
./vendor/bin/phpunit --coverage-html coverage/html

# Test spécifique
./vendor/bin/phpunit tests/Unit/ValueObjectsTest.php
```

---

## 🔗 API Endpoints Reference

### Transactions API

| Method | Endpoint | Description | Response |
|--------|----------|-------------|----------|
| GET | `/api/transactions` | Liste des transactions | `200` - List of transactions |
| GET | `/api/transactions/{id}` | Détail d'une transaction | `200` - Transaction details |
| POST | `/api/transactions` | Créer une transaction | `201` - Created transaction |
| DELETE | `/api/transactions/{id}` | Supprimer une transaction | `204` - No content |

### Accounts API

| Method | Endpoint | Description | Response |
|--------|----------|-------------|----------|
| GET | `/api/accounts` | Liste des comptes | `200` - List of accounts |
| GET | `/api/accounts/{id}` | Détail d'un compte | `200` - Account details |
| POST | `/api/accounts` | Créer un compte | `201` - Created account |
| POST | `/api/accounts/{id}/transfer` | Transfert entre comptes | `200` - Transfer result |
| POST | `/api/accounts/{id}/deposit` | Dépôt sur compte | `200` - Transaction result |
| POST | `/api/accounts/{id}/withdraw` | Retrait du compte | `200` - Transaction result |

### Third Parties API

| Method | Endpoint | Description | Response |
|--------|----------|-------------|----------|
| GET | `/api/third-parties` | Liste des tiers | `200` - List of third parties |
| GET | `/api/third-parties/{id}` | Détail d'un tiers | `200` - Third party details |
| POST | `/api/third-parties` | Créer un tiers | `201` - Created third party |
| POST | `/api/third-parties/{id}/credit` | Ajouter du crédit | `200` - Credit transaction |
| POST | `/api/third-parties/{id}/debt` | Ajouter une dette | `200` - Debt transaction |

### Response Format

#### Success Response
```json
{
    "error": false,
    "message": "Operation successful",
    "data": {
        "id": "550e8400-e29b-41d4-a716-446655440000",
        "type": "DEBIT",
        "amount": 100.00,
        "description": "Test transaction",
        "created_at": "2025-11-04T20:16:23Z"
    },
    "timestamp": "2025-11-04T20:16:23Z"
}
```

#### Error Response
```json
{
    "error": true,
    "message": "Validation failed",
    "code": "VALIDATION_ERROR",
    "errors": {
        "amount": ["Le montant est requis"],
        "type": ["Le type doit être DEBIT ou CREDIT"]
    },
    "timestamp": "2025-11-04T20:16:23Z"
}
```

---

## 🛠️ Installation & Configuration

### Prerequisites

- PHP 8.1+
- PostgreSQL 12+
- Composer
- PHP Extensions: PDO, JSON, mbstring

### Installation

```bash
# 1. Cloner et installer les dépendances
cd /workspace/Projet-HM/refactor/phase2/backend
composer install

# 2. Configurer l'environnement
cp .env.example .env
# Éditer .env avec vos paramètres de base de données

# 3. Initialiser la base de données
php scripts/init_database.php

# 4. Exécuter les tests
./vendor/bin/phpunit

# 5. Démarrer le serveur de développement
php -S localhost:8000 -t public
```

### Environment Configuration

```php
// .env
APP_ENV=production
APP_DEBUG=false
DB_HOST=localhost
DB_PORT=5432
DB_NAME=yamo
DB_USER=username
DB_PASSWORD=password
LOG_LEVEL=info
ALLOWED_ORIGINS=["https://yamo.com"]
```

---

## 📊 Performance & Monitoring

### Metrics Collection

- **Response Time:** Each API request
- **Memory Usage:** Per transaction
- **Database Queries:** Execution time
- **Error Rate:** By endpoint and status code
- **Test Coverage:** By layer and component

### Logging Strategy

```php
// Structure des logs
{
    "timestamp": "2025-11-04T20:16:23Z",
    "level": "info",
    "message": "API Request",
    "context": {
        "method": "POST",
        "uri": "/api/transactions",
        "user_agent": "Mozilla/5.0",
        "client_ip": "192.168.1.100"
    }
}
```

---

## 🔒 Security Considerations

### Input Validation

- All user inputs are validated through Value Objects
- SQL injection protection via PDO prepared statements
- XSS protection through output encoding
- CSRF protection for state-changing operations

### Error Handling

- Generic error messages for security-sensitive operations
- Detailed logging of all errors
- No sensitive data in error responses
- Proper HTTP status codes

### Access Control

- Authentication layer ready for implementation
- Authorization checks at application layer
- API rate limiting support
- CORS configuration

---

## 🚀 Deployment

### Production Checklist

- [ ] Environment variables configured
- [ ] Database migrations run
- [ ] Error logging configured
- [ ] HTTPS enabled
- [ ] API rate limiting configured
- [ ] Backup strategy in place
- [ ] Monitoring alerts configured
- [ ] Security headers configured

### CI/CD Pipeline

```yaml
# .github/workflows/deploy.yml
name: Deploy YAMO Backend

on:
  push:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: actions/setup-php@v3
        with:
          php-version: '8.2'
      - run: composer install
      - run: ./vendor/bin/phpunit --coverage-text
      - run: ./vendor/bin/phpunit --coverage-clover coverage/clover.xml
```

---

## 📈 Next Steps & Roadmap

### Phase 3: Production Enhancement

1. **Authentication & Authorization**
   - JWT token implementation
   - Role-based access control
   - API key management

2. **Performance Optimization**
   - Redis caching layer
   - Database query optimization
   - Response pagination

3. **Monitoring & Observability**
   - Health check endpoints
   - Performance metrics
   - Error tracking (Sentry)

4. **API Documentation**
   - OpenAPI/Swagger specification
   - Interactive API explorer
   - Rate limiting documentation

### Phase 4: Advanced Features

1. **Event Sourcing**
   - Domain events implementation
   - Event store
   - Event replay

2. **Microservices**
   - Service decomposition
   - Inter-service communication
   - Circuit breakers

3. **Real-time Features**
   - WebSocket support
   - Real-time notifications
   - Live dashboard updates

---

## 📞 Support & Maintenance

### Contact Information

- **Technical Lead:** MiniMax Agent
- **Documentation:** This document
- **Issue Tracking:** GitHub Issues
- **Code Review:** Pull Request process

### Maintenance Schedule

- **Daily:** Error monitoring and log review
- **Weekly:** Performance metrics review
- **Monthly:** Dependency updates
- **Quarterly:** Architecture review and optimization

---

*This documentation is maintained by the YAMO Development Team*  
*Last updated: 2025-11-04 20:16:23*