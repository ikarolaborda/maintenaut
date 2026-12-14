# Maintenaut MVP — Implementation Plan

## Architecture Overview

Event-driven, stateful maintenance orchestration system built as a modular Laravel monolith.

```
event → job → AI decision → tool/action execution → database update → wait → next event
```

## Domain Model

```
Property → has many Units → has many Tenants
Property → has many SLA Policies
Vendor → has many Trades, Service Areas
WorkOrder → belongs to Property, Unit, Tenant
WorkOrder → has many Events, Assignments, Invoices
WorkOrder → has one Embedding
AgentRun → belongs to WorkOrder
VendorAssignment → belongs to WorkOrder, Vendor
```

## Module Structure

```
app/
├── Ai/
│   ├── Agents/          # MaintenanceCoordinatorAgent
│   ├── Tools/           # Laravel AI tools (5 tools)
│   └── Middleware/       # Agent middleware (logging, guardrails)
├── Contracts/           # Interfaces
├── DTOs/                # Data transfer objects
├── Enums/               # All backed enums
├── Events/              # Domain events
├── Http/
│   ├── Controllers/Api/ # API controllers
│   ├── Requests/        # Form requests
│   └── Resources/       # API resources
├── Jobs/                # Async jobs
├── Listeners/           # Event listeners
├── Models/              # Eloquent models
├── Services/            # Business logic services
│   ├── Ai/              # AI-specific services
│   ├── Intake/          # Intake normalization
│   ├── Vendor/          # Vendor ranking
│   ├── WorkOrder/       # State transitions, SLA
│   └── Embedding/       # Azure embeddings
└── Providers/           # Service providers
```

## Implementation Phases

### Phase 1: Foundation
- Enums (7)
- Migrations (13)
- Models with relationships
- DTOs

### Phase 2: Business Logic
- Work order state machine
- SLA calculation service
- Vendor ranking service
- Intake normalization
- Escalation evaluation
- Event logging

### Phase 3: AI Layer
- MaintenanceCoordinatorAgent (Laravel AI)
- 5 Tools (Laravel AI)
- Azure embedding service
- Agent middleware

### Phase 4: API Surface
- 6 API endpoints
- Form requests
- API resources
- Route registration

### Phase 5: Async Orchestration
- Domain events (6)
- Jobs (async processing)
- Event→Listener wiring

### Phase 6: Tests
- Migration tests
- Enum/state tests
- Vendor ranking tests
- Escalation tests
- API endpoint tests
- Tool tests with mocks

## Key Assumptions
- PostgreSQL for production; SQLite acceptable for local dev/tests
- Redis for queues in production; database driver for local
- No multi-tenancy auth in MVP — API assumes authenticated context
- Vendor availability modeled as simple boolean + hours for MVP
- Embeddings stored as JSON array; pgvector migration planned for later
- Laravel AI handles other providers. Azure uses a dedicated HTTP client for chat and embeddings.
