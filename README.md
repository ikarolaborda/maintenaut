# Maintenaut

[![CI](https://github.com/ikarolaborda/maintenaut/actions/workflows/ci.yml/badge.svg)](https://github.com/ikarolaborda/maintenaut/actions/workflows/ci.yml)

Autonomous maintenance operations platform for mid-market multifamily property management.

## How It Works

Maintenaut is a durable, event-driven orchestration system — not a chatbot. It autonomously triages, coordinates, tracks, and escalates maintenance work orders.

### Lifecycle

```
Tenant submits request → WorkOrder created → AI triage → Vendor dispatch → Scheduling → Completion → Confirmation
```

Every transition is event-driven and state-persisted:

```
event → job → AI decision → tool/action → database update → wait → next event
```

### Core Loop

1. **Intake** — Tenant submits a maintenance request via API. The system normalizes the input, creates a work order, calculates SLA, and dispatches events.

2. **AI Triage** — The `MaintenanceCoordinatorAgent` (powered by Laravel AI) analyzes the request using structured output. It classifies issue type, trade, urgency, and risk level. It can use tools to check unit history and find the best vendor.

3. **Decision Execution** — Based on the agent's structured output, the system executes one of: ask tenant a clarifying question, dispatch a vendor, escalate to human, or close.

4. **Vendor Coordination** — Vendors are ranked by trade match, performance, cost, availability, and SLA adherence. Assignments are tracked through their own state machine (dispatched → accepted → scheduled → in_progress → completed).

5. **SLA Tracking** — Each work order has an SLA deadline based on urgency (emergency: 4h, urgent: 24h, standard: 72h, low: 168h). Property-specific SLA policies override defaults.

6. **Escalation** — Auto-escalation triggers for: safety concerns, legal/habitability issues, SLA breaches, vendor no-shows, and budget overruns.

7. **Completion** — Work is marked complete, vendor stats are updated, and the tenant can confirm satisfaction to close the ticket.

### Architecture

```
app/
├── Ai/
│   ├── Agents/          # MaintenanceCoordinatorAgent
│   ├── Tools/           # FindUnitHistory, FindBestVendor, SendTenantMessage,
│   │                    # ScheduleVendor, EscalateWorkOrder
│   └── Middleware/       # Logging, guardrails
├── Contracts/           # AiDecisionEngine, EmbeddingService, VendorRankingService
├── DTOs/                # TriageResultDTO, WorkOrderIntakeDTO, VendorRankingDTO
├── Enums/               # WorkOrderStatus, Urgency, RiskLevel, TradeType, etc.
├── Events/              # Domain events (WorkOrderSubmitted, etc.)
├── Http/
│   ├── Controllers/Api/ # WorkOrderController
│   ├── Requests/        # Form requests with validation
│   └── Resources/       # API resources
├── Jobs/                # RunMaintenanceCoordinator, GenerateWorkOrderEmbedding
├── Listeners/           # Event → Job wiring
├── Models/              # 14 Eloquent models
├── Services/
│   ├── Ai/              # LaravelAiDecisionEngine, AzureResponsesDecisionEngine
│   ├── Embedding/       # Azure embeddings, work order embedding service
│   ├── Intake/          # Intake normalization
│   ├── Vendor/          # Vendor ranking
│   └── WorkOrder/       # State transitions, SLA, escalation, completion
└── Providers/           # Service bindings, event registration
```

### AI Integration

- **Laravel AI** owns agent orchestration: agent definitions, tools, structured output, middleware, conversation memory
- **AzureOpenAiClient** uses the Laravel HTTP client for chat and embeddings with separate deployments.

### API Endpoints

Login and registration are public. Other routes require Sanctum authentication. See [routes/api.php](routes/api.php) for role restrictions.

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register`, `/api/login`, `/api/logout` | Manage sessions |
| GET | `/api/user` | Get the authenticated user |
| GET | `/api/dashboard/stats` | Get dashboard statistics |
| GET | `/api/properties`, `/api/properties/{id}` | List or view properties |
| GET | `/api/vendors`, `/api/vendors/{id}` | List or view vendors |
| GET | `/api/work-orders` | List work orders |
| POST | `/api/work-orders` | Submit new maintenance request |
| GET | `/api/work-orders/{id}` | Get work order details |
| POST | `/api/work-orders/{id}/tenant-reply` | Tenant replies to clarification |
| POST | `/api/work-orders/{id}/vendor-update` | Vendor status update |
| POST | `/api/work-orders/{id}/complete` | Mark work order completed |
| POST | `/api/work-orders/{id}/re-run-agent` | Re-trigger AI coordinator |

### MVP Trades

HVAC, Plumbing, Electrical

### AI Provider Flexibility

Set `AI_PROVIDER` in `.env` to choose the backend when multiple credentials are present:

| Value | Decision Engine | Embedding Service |
|---|---|---|
| `azure` | Azure chat completions | Azure Embeddings |
| `openai` | Laravel AI | - |
| `anthropic` | Laravel AI | - |
| *(not set)* | Auto-detects from credentials | Auto-detects |

### Quick test

Use PHP 8.4 with SQLite and Composer 2. The tests run against an in-memory database and use simulated AI responses. No cloud credentials are required.

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan test --compact
```

### Setup (Docker)

```bash
# Start from a fresh checkout with PHP 8.4 and Composer 2 installed.
cp .env.example .env
composer install
php artisan key:generate
# Optionally configure your AI provider in .env

docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

### Setup (Local)

```bash
cp .env.example .env
composer install
npm ci
npm run build
php artisan key:generate
# Set DB_HOST and REDIS_HOST to your local services and configure credentials.
php artisan migrate
```

Configure AI credentials in `.env`:

```env
AI_PROVIDER=azure

AZURE_OPENAI_API_KEY=your-key
AZURE_OPENAI_ENDPOINT=https://your-resource.openai.azure.com
AZURE_OPENAI_MODEL_DEPLOYMENT=gpt-4o
AZURE_OPENAI_EMBEDDING_DEPLOYMENT=text-embedding-ada-002
```

### Key Design Principles

- **Database is the system of record** — all operational truth is in domain tables and event logs, not AI conversation history
- **Durable orchestration** — state-driven workflows, not dependent on LLM memory
- **Bounded agent** — explicit tools, constraints, and escalation rules; no open-ended "AI assistant"
- **Event-driven** — every state change produces events that trigger downstream processing
- **Testable** — deterministic business logic tests; AI boundaries are mockable
