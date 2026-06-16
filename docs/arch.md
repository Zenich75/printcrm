# Architecture Document
## CRM System for Print Production Management

**Version:** 1.0
**Status:** Draft
**Last updated:** 2025-06

---

## Table of Contents

1. [Purpose & Scope](#1-purpose--scope)
2. [Architecture Overview](#2-architecture-overview)
3. [System Context](#3-system-context)
4. [Component Architecture](#4-component-architecture)
5. [Data Architecture](#5-data-architecture)
6. [Request Lifecycle](#6-request-lifecycle)
7. [Pricing Engine Architecture](#7-pricing-engine-architecture)
8. [Payment Processing Architecture](#8-payment-processing-architecture)
9. [File Storage Architecture](#9-file-storage-architecture)
10. [Background Processing Architecture](#10-background-processing-architecture)
11. [Security Architecture](#11-security-architecture)
12. [Deployment Architecture](#12-deployment-architecture)
13. [Architecture Decision Records](#13-architecture-decision-records)
14. [Quality Attributes](#14-quality-attributes)
15. [Known Constraints & Risks](#15-known-constraints--risks)

---

## 1. Purpose & Scope

This document describes the software architecture of the CRM system for print production management. It is intended for developers working on or extending the system, and for technical stakeholders evaluating design decisions.

The document covers:
- System decomposition into components and layers
- Data flow between components
- Key architectural decisions and their rationale
- Security model
- Deployment topology

It does not cover: UI/UX design, end-user workflows, or external API specifications (see TSD for those).

---

## 2. Architecture Overview

### Architectural Style

**Monolithic layered application** with a clear separation between:
- HTTP layer (controllers, form requests, middleware)
- Application layer (services, jobs)
- Domain layer (models, observers, policies, pricing engine)
- Infrastructure layer (database, file storage, queue, external APIs)

This is a deliberate choice over microservices or CQRS — the system is an internal tool with a single team, predictable load, and no need for independent scaling of subsystems.

### High-Level Diagram

```
┌─────────────────────────────────────────────────────────┐
│                        Browser                          │
│         Livewire 4 + Alpine.js + Flux UI (Blade)        │
└────────────────────────┬────────────────────────────────┘
                         │ HTTP (session cookie)
                         │ Livewire AJAX / full-page
┌────────────────────────▼────────────────────────────────┐
│                    Nginx (reverse proxy)                 │
└────────────────────────┬────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────┐
│                  Laravel Application                     │
│  ┌─────────────┐  ┌──────────────┐  ┌────────────────┐  │
│  │  HTTP Layer │  │  App Layer   │  │  Domain Layer  │  │
│  │ Controllers │→ │  Services    │→ │  Models        │  │
│  │ Middleware  │  │  Jobs        │  │  Observers     │  │
│  │ Form Reqs   │  │  Commands    │  │  Policies      │  │
│  └─────────────┘  └──────────────┘  └────────────────┘  │
└───┬──────────────────────┬──────────────────────┬────────┘
    │                      │                      │
┌───▼──────┐        ┌──────▼──────┐       ┌──────▼───────┐
│  MySQL / │        │    Redis    │       │   Storage    │
│ Postgres │        │  (queue +   │       │  (designs/)  │
│          │        │   sessions) │       │              │
└──────────┘        └─────────────┘       └──────────────┘
                           │
                    ┌──────▼──────┐
                    │Queue Worker │
                    │  (async)    │
                    │ PrivatBank  │
                    │  polling +  │
                    │  matching   │
                    └──────┬──────┘
                           │ HTTPS
                    ┌──────▼──────┐
                    │ PrivatBank  │
                    │ Merchant API│
                    └─────────────┘
```

### Technology Stack Summary

| Concern | Technology | Version |
|---|---|---|
| Language (backend) | PHP | 8.4 |
| Framework | Laravel | 13.x |
| Reactive UI | Livewire | 4.x |
| Client-side interactions | Alpine.js | 3.x |
| UI components | Flux UI + Tailwind CSS v4 | 2.x |
| Database | MySQL 8.0+ or PostgreSQL 15+ | — |
| Cache / Queue | Redis | 7.x |
| Web server | Nginx | alpine |
| Containerization | Docker + Docker Compose (Sail) | — |

---

## 3. System Context

### External Actors

```
┌──────────────┐        ┌─────────────────────────────┐
│    Admin     │──────→ │                             │
├──────────────┤        │     CRM Printing System     │
│   Manager   │──────→ │                             │
├──────────────┤        │                             │──→ PrivatBank Merchant API
│   Designer   │──────→ │                             │
└──────────────┘        └─────────────────────────────┘
```

### External System Dependencies

| System | Direction | Protocol | Purpose |
|---|---|---|---|
| PrivatBank Merchant API | Outbound (pull) | HTTPS | Import bank transactions |
| File Storage (local/S3) | Outbound (read/write) | Local FS / S3 API | Store and retrieve design files |

No inbound webhooks. No email/SMS integrations in v1. No public API.

---

## 4. Component Architecture

### Layer Responsibilities

```
HTTP Layer
├── Routes              — URL to controller mapping, middleware groups
├── Controllers         — Receive request, authorize, delegate to service, return view or redirect
├── Form Requests       — Input validation and authorization
└── Middleware          — Authentication, role enforcement, password change gate

Application Layer
├── Services            — Orchestrate domain operations, coordinate between models
├── Jobs                — Async work (bank polling, payment matching)
└── Console Commands    — CLI tools (user:create)

Domain Layer
├── Models              — Eloquent entities, casts, relationships, computed attributes
├── Observers           — Side effects on model events (audit logging)
├── Policies            — Authorization rules per resource
└── Pricing Engine      — Isolated calculation logic (interface + implementations)

Infrastructure Layer
├── Database            — MySQL/PostgreSQL via Eloquent
├── Cache / Sessions    — Redis
├── Queue               — Redis-backed Laravel Queue
└── File Storage        — Laravel Storage (local or S3-compatible)
```

### Component Interaction Rules

- **Controllers → Services only.** Controllers never call models directly for write operations.
- **Services → Models only.** Services never call other services. If coordination is needed, extract a higher-level service or use a job.
- **Models are passive.** Business rules do not live in model methods (except simple computed attributes and casts).
- **Observers for side effects only.** Observers write to `order_logs`. They do not trigger pricing recalculation.
- **Jobs are self-contained.** Jobs receive only primitive IDs or scalar values. They resolve dependencies through the service container.

### Key Services

| Service | Responsibility |
|---|---|
| `PricingService` | Calculate `price_calculated` for a custom order item |
| `OrderTotalService` | Recalculate `orders.total_calculated` from all items |
| `PrivatBankImportService` | Fetch transactions from bank API and persist to `bank_transactions` |
| `PaymentMatchingService` | Match unprocessed `bank_transactions` to orders; update payment status |

---

## 5. Data Architecture

### Layered Data Model

```
CATALOG (source of truth for prices/names)
  products, template_services, custom_services,
  custom_service_prices, formats, papers

        ↓ referenced at creation time (FK + snapshot)

ORDER SNAPSHOT (immutable business record)
  orders → order_items → custom_item_details
                       → custom_item_services

        ↓ derived from

FINANCIAL
  payments ← bank_transactions

        ↓ side effect

AUDIT & PAYROLL
  order_logs, designer_payroll
```

### Snapshot Pattern

The central data integrity mechanism. When a catalog item is referenced in an order, the system writes a **snapshot** of all values needed to reconstruct the display and pricing at any future point.

| Snapshot Field | Table | What It Captures |
|---|---|---|
| `name_snapshot` | `order_items` | Product or service name at time of order |
| `price_snapshot` | `custom_item_services` | Service price at time of adding to order |
| `pricing_model_snapshot` | `custom_item_services` | Pricing model (immutable for calculation) |
| `units_per_sheet` | `custom_item_details` | Format's sheet capacity at calculation time |
| `print_quantity` | `custom_item_details` | Computed and stored, not re-derived |

**Invariant:** Snapshot fields are written once and never updated. If the catalog changes, existing orders are unaffected.

### Archiving vs. Deletion

Catalog items are never hard-deleted. The `archived_at` timestamp gates visibility:

```
archived_at IS NULL     → visible in dropdowns, selectable in new orders
archived_at IS NOT NULL → hidden from dropdowns, read-only in existing orders
                          order_items.is_archived_snapshot = true
```

### Money Storage

All monetary values are stored as `bigint` (kopecks, integer units of 1/100 UAH).

```
Stored in DB:   500     (bigint)
Displayed:      5.00 ₴
Input from UI:  "5.00"  → toKopecks() → 500

All arithmetic: integer only. No float or decimal operations.
```

**Rationale:** `decimal(10,2)` is safe for storage but not for arithmetic chains. Integer kopecks eliminate entire classes of rounding bugs (e.g. `0.1 + 0.2 ≠ 0.3` in IEEE 754).

---

## 6. Request Lifecycle

### Standard (Synchronous) Request

```
1. Browser sends request (full-page navigation or Livewire AJAX)
2. Nginx forwards to PHP-FPM
3. Laravel bootstraps: service container, middleware pipeline
4. Middleware: CheckAuth → EnsureRole → RequirePasswordChange
5. Route matched → Form Request validates and authorizes (where applicable)
6. Controller / Livewire component:
     a. Calls $this->authorize(policy)
     b. Delegates to Service
     c. Service executes business logic on Models
     d. OrderObserver writes to order_logs (synchronously)
     e. Returns rendered Blade view (full-page) or Livewire diff (AJAX)
7. Livewire serialises only changed component state as a JSON diff
8. Browser receives response; Livewire morphs the DOM
```

### Async Request (Bank Polling)

```
1. Scheduler fires PollPrivatBankTransactions every 15 min
2. Job dispatched to 'bank' queue in Redis
3. Queue worker picks up job
4. PrivatBankImportService::import()
     a. Calls PrivatBank API
     b. Writes new BankTransaction records (idempotent via external_id)
     c. Dispatches MatchBankTransactions job
5. MatchBankTransactions job:
     a. Iterates unprocessed transactions
     b. Regex-matches order number in description
     c. Creates Payment record
     d. Updates order.payment_status
     e. OrderObserver logs the payment_status change
     f. Marks transaction is_processed = true
```

### Price Recalculation Flow

```
Manager changes qty / format / paper / services
  │
  ▼ PATCH /orders/{order}/items/{item}
  │
  ├── UpdateOrderItemRequest::rules() — validation
  ├── OrderItemsController::update()
  │     ├── Authorize: OrderItemPolicy::update()
  │     ├── Save CustomItemDetail (stores new print_quantity snapshot)
  │     ├── PricingService::calculateCustomItem()
  │     │     ├── calculatePaperCost()     → sheets × paper.price_per_sheet
  │     │     └── calculateServicesCost()  → Σ PricingModel::calculate()
  │     ├── $item->price_calculated = result
  │     ├── $item->save()
  │     └── OrderTotalService::recalculate($order)
  │           ├── Σ (price_override ?? price_calculated) per item
  │           ├── + paper delivery costs (deduplicated by paper_id)
  │           └── $order->total_calculated = total; $order->save()
  │
  └── Livewire dispatches 'item-saved' event; parent component refreshes order total
```

---

## 7. Pricing Engine Architecture

### Design

The pricing engine is designed as a **Strategy Pattern** implementation. This isolates each pricing model into a separate class behind a common interface, making it easy to add new models without touching existing logic.

```
PricingService
    └── resolveModel(pricing_model_snapshot)
            ├── PerSizePricingModel    implements PricingModelInterface
            ├── TwoSidedPricingModel   implements PricingModelInterface
            ├── Sra3SheetPricingModel  implements PricingModelInterface
            └── PerUnitPricingModel    implements PricingModelInterface
```

### Interface Contract

```php
interface PricingModelInterface
{
    /**
     * Calculate cost for one service line on one custom item.
     * All inputs and output are in kopecks (integer).
     */
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int;
}
```

### Model Logic Summary

```
per_size:    price_snapshot × print_quantity
two_sided:   price_snapshot × print_quantity
             (price_snapshot selected for correct side when service added)
sra3_sheet:  price_snapshot × ceil(print_quantity / units_per_sheet)
per_unit:    price_snapshot × manual_quantity
```

### Print Quantity Rounding

```
actual_quantity = 121
units_per_sheet = 8

print_quantity = ceil(121 / 8) × 8
               = ceil(15.125) × 8
               = 16 × 8
               = 128

Stored in custom_item_details.print_quantity.
Never re-derived from actual_quantity at read time.
```

### Reactive Pricing in the UI

`CustomItemForm` (Livewire component) triggers a `recalculate()` action via `wire:change` whenever the manager changes quantity, format, paper, or services. The server runs `PricingService::previewPrice()` and returns the updated `$priceCalculated` property in the Livewire diff — no separate AJAX call needed. The backend result is **always authoritative**; on explicit save it is persisted and the order total is recomputed.

```
wire:change → recalculate() → PricingService::previewPrice() → Livewire DOM diff → price display updates
wire:click  → save()        → PricingService::updateCustomItem() + OrderTotalService::recalculate()
```

---

## 8. Payment Processing Architecture

### Overview

Payment processing is split into two independent, idempotent stages:

```
Stage 1: IMPORT              Stage 2: MATCH
─────────────────            ─────────────────────────────
PrivatBank API               bank_transactions (is_processed=false)
    │                                │
    ▼                                ▼
bank_transactions            regex: order number in description
(raw, immutable)                     │
                                     ├── found  → create Payment
                                     │            update payment_status
                                     │            log to order_logs
                                     └── not found → leave for manual review
```

### Idempotency

`bank_transactions.external_id` has a `UNIQUE` index. `firstOrCreate()` on this field ensures that re-running the import job never creates duplicate records.

### Payment Status State Machine

```
unpaid ──────────────────────────────────────────────→ paid
  │                                                      ▲
  │   payment received (partial)                         │
  └───────────────────→ partial ────────────────────────→┘
                                                         │
                                    overpayment received │
paid ────────────────────────────────────────────────────┴→ overpaid
```

Transition logic (computed after every payment event):

```
sum(payments) = 0          → unpaid
sum(payments) < total      → partial
sum(payments) = total      → paid
sum(payments) > total      → overpaid

"total" = total_override ?? total_calculated (in kopecks)
```

### Manual Override (Admin)

Admin can:
1. Create a `payments` record directly (without a bank transaction) — for cash payments or bank transfers outside PrivatBank.
2. Link an unmatched `bank_transaction` to any order.
3. Delete a `payments` record (triggers payment status recalculation).

All manual actions are logged in `order_logs` with the acting admin's `user_id`.

---

## 9. File Storage Architecture

### Storage Layout

```
storage/app/designs/
└── {order_id}/
    └── {order_item_id}/
        ├── {uuid}.pdf
        ├── {uuid}.ai
        └── {uuid}.psd
```

Directories are created on first upload. No public disk — all files are served through an authenticated controller action.

### Access Control

```
Upload:   order's manager, admin, assigned designer (own items only)
Download: order's manager, admin, assigned designer (own items only)
Delete:   file uploader, admin
```

Enforced by `DesignFilePolicy` checked in `DesignFilesController`.

### Scalability Path

The storage disk is configurable via `FILESYSTEM_DISK` env variable:

```
local  → storage/app/designs/       (default, Docker volume)
s3     → S3-compatible bucket       (production scale-out)
```

Switching from local to S3 requires only an environment variable change — no code changes — because all file operations go through `Storage::disk('designs')`.

---

## 10. Background Processing Architecture

### Job Taxonomy

```
┌──────────────────────────────────────────────────────────┐
│                     Laravel Scheduler                     │
│  (runs every minute via cron / dedicated container)       │
└──────────────────────┬───────────────────────────────────┘
                       │ every 15 min
                       ▼
          PollPrivatBankTransactions (Job)
               withoutOverlapping()
                       │ dispatches
                       ▼
          MatchBankTransactions (Job)
```

### Queue Configuration

| Queue | Jobs | Workers | Retry | Backoff |
|---|---|---|---|---|
| `bank` | PollPrivatBank, MatchTransactions | 1 | 3 | 60s |
| `default` | (future notifications, exports) | 1 | 3 | 30s |

Worker start command:
```bash
php artisan queue:work redis --queue=bank,default --tries=3 --backoff=60
```

### Failure Handling

- Failed jobs written to `failed_jobs` table.
- After 3 failed attempts, job is marked `failed` and removed from queue.
- `php artisan queue:failed` to inspect; `php artisan queue:retry all` to replay.
- Critical failure alerting (e.g. Slack notification) is marked as a future enhancement.

### Overlap Prevention

`withoutOverlapping()` on the scheduler prevents concurrent bank polling runs. Uses a Redis atomic lock with a 14-minute TTL (one minute less than the polling interval).

---

## 11. Security Architecture

### Authentication

- Session-based (Laravel session + Redis driver).
- No JWT, no API tokens — Livewire operates fully within the session.
- CSRF protection on all state-changing routes (Laravel default; Livewire includes this automatically).
- `must_change_password` gate enforced by dedicated middleware before any page is accessible.

### Authorization Layers

Authorization is enforced at **two levels** — belt and suspenders:

```
Layer 1: Middleware (coarse-grained, by role)
  route:admin   → role:admin
  route:manager → role:admin,manager
  route:designer → role:designer (limited routes)

Layer 2: Policies (fine-grained, per resource + user)
  OrderPolicy::view()   → checks designer assignment
  OrderPolicy::delete() → checks status = 'draft'
  DesignFilePolicy::download() → checks assignment or ownership
```

A user passing middleware can still be rejected by a Policy.

### File Security

- No files are stored on a public disk.
- Download URLs are internal controller routes, not direct storage paths.
- File extension and MIME type are both validated on upload.
- Maximum file size enforced at both application and Nginx level.

### Input Validation

- All input passes through dedicated `FormRequest` classes before reaching controllers.
- Monetary values from the frontend are treated as integers (kopecks). Float coercion is applied only in `MoneyCast` and `MoneyInput`, never in raw controller code.

### Sensitive Data

- Passwords hashed with bcrypt (cost 12).
- PrivatBank credentials stored in `.env` only, never in code or database.
- `.env` excluded from version control (`.gitignore`).

---

## 12. Deployment Architecture

### Docker Topology (local + production)

```
┌────────────────────────────────────────────────────────┐
│                    Docker Host                          │
│                                                        │
│  ┌──────────┐   ┌──────────┐   ┌─────────────────┐   │
│  │  nginx   │   │   app    │   │  queue (worker) │   │
│  │ :80/:443 │──→│ php-fpm  │   │ artisan queue:  │   │
│  └──────────┘   └────┬─────┘   │ work            │   │
│                      │         └────────┬────────┘   │
│            ┌─────────┘                  │             │
│            ▼                            ▼             │
│  ┌─────────────────┐        ┌──────────────────────┐  │
│  │   db (MySQL /   │        │  redis               │  │
│  │   PostgreSQL)   │        │  (queue + sessions + │  │
│  └─────────────────┘        │   cache)             │  │
│                              └──────────────────────┘  │
│  ┌───────────────────────────────────────────────────┐  │
│  │  scheduler (dedicated container)                  │  │
│  │  sh -c "while true; do php artisan schedule:run;  │  │
│  │            sleep 60; done"                        │  │
│  └───────────────────────────────────────────────────┘  │
└────────────────────────────────────────────────────────┘
```

### Container Responsibilities

| Container | Role |
|---|---|
| `nginx` | Reverse proxy, serve compiled assets, SSL termination |
| `app` | PHP-FPM application server |
| `db` | Persistent relational data |
| `redis` | Queue, sessions, cache |
| `queue` | Long-running queue worker |
| `scheduler` | Cron replacement — runs `schedule:run` every 60s |

### Stateless Application Container

The `app` container holds no persistent state. All state lives in `db` and `redis`. This allows horizontal scaling of `app` workers behind Nginx upstream in the future.

### Storage Persistence

```yaml
volumes:
  db_data:    # MySQL / PostgreSQL data directory
  redis_data: # Redis persistence (optional, for queue durability)
  designs:    # Design file storage (mounted to storage/app/designs)
```

### Configuration Management

| Environment | Config source |
|---|---|
| Local | `.env` (from `.env.example`) |
| Production | Environment variables injected at container start |
| Secrets | Never in code or Docker image; injected at runtime |

---

## 13. Architecture Decision Records

### ADR-001: Monolith over Microservices

**Status:** Accepted

**Context:** The system is an internal tool with a small team, predictable load (~tens of orders per day), and no external consumers. The complexity of distributed systems (service discovery, inter-service auth, distributed tracing) would far outweigh any benefits.

**Decision:** Single Laravel application. No service mesh, no separate API.

**Consequences:** Simpler deployment, simpler debugging, simpler onboarding. Scaling path: vertical scaling first, then read replicas if query load grows.

---

### ADR-002: Livewire over REST API + SPA

**Status:** Accepted

**Context:** The frontend needs reactive UI, but the system has no external API consumers and no mobile app. A full SPA (Vue/React + REST) would require a separate API layer, JWT auth, CORS configuration, and TypeScript type maintenance for shared contracts.

**Decision:** Livewire 4 with Alpine.js for client-side interactions and Flux UI for components. Server-side routing, session auth, no JWT, no CORS. Blade templates render the initial HTML; Livewire AJAX updates only the changed component state.

**Consequences:** Simpler auth model, no client-side routing, no JSON API contract to maintain. PHP is the single source of truth for types and validation. Tradeoff: adding a mobile app later requires building a separate API layer; complex real-time features (e.g. multi-user collaborative editing) are harder than with a WebSocket-native SPA.

---

### ADR-003: Integer Kopecks for Money

**Status:** Accepted

**Context:** `decimal(10,2)` in MySQL is safe for storage but PHP's float arithmetic is IEEE 754, which causes rounding drift in multi-step calculations (paper cost × sheets + service cost × quantity + ...).

**Decision:** All money stored as `bigint` (kopecks). `MoneyCast` handles conversion on model access. `<x-money-input>` Blade component (Alpine.js-powered) handles conversion on input.

**Consequences:** Zero rounding errors in PHP arithmetic. UI always works in UAH (human readable). Tradeoff: extra care needed when integrating external APIs that return decimal strings (PrivatBank returns amounts as strings like `"256.50"` — converted to kopecks on import).

---

### ADR-004: Snapshot Fields over Event Sourcing

**Status:** Accepted

**Context:** Historical orders must display correctly even after catalog items change or are archived. Full event sourcing would provide a complete audit trail but adds significant complexity.

**Decision:** Snapshot fields (`name_snapshot`, `price_snapshot`, etc.) written at order item creation. Catalog FKs retained for reference but not relied upon for display.

**Consequences:** Old orders always render correctly. Tradeoff: if a snapshot field needs to be added after data already exists, a migration with backfill is required.

---

### ADR-005: Stored `print_quantity` over Computed

**Status:** Accepted

**Context:** `print_quantity` depends on `actual_quantity` and `format.units_per_sra3_sheet`. If computed at read time, changing the format catalog would silently alter the displayed quantity and price of historical orders.

**Decision:** `print_quantity` is computed once and stored in `custom_item_details` alongside `units_per_sheet` (also snapshotted). Never re-derived.

**Consequences:** Historical orders show the correct print quantity regardless of catalog changes. Tradeoff: requires explicit recalculation when manager changes format or quantity (handled by `PricingService`).

---

### ADR-006: Strategy Pattern for Pricing Models

**Status:** Accepted

**Context:** Four pricing models exist (`per_size`, `two_sided`, `sra3_sheet`, `per_unit`). A single method with a switch statement would become a maintenance problem as models evolve.

**Decision:** `PricingModelInterface` with one implementation class per model. `PricingService` resolves the correct implementation via `match`.

**Consequences:** Adding a new pricing model requires creating one new class. Existing models are not touched. Each model is independently testable.

---

### ADR-007: Two-Stage Bank Integration (Import + Match)

**Status:** Accepted

**Context:** Bank transactions need to be imported reliably and matched to orders. If import and matching are coupled, a matching failure causes the transaction to be "lost" and re-imported incorrectly.

**Decision:** Stage 1 (import) writes raw transactions to `bank_transactions` idempotently. Stage 2 (match) processes unmatched transactions independently. Both stages are separately retriable.

**Consequences:** Import failures don't affect matching of already-imported transactions. Matching failures don't prevent import of new transactions. Admin can inspect unmatched transactions directly.

---

## 14. Quality Attributes

### Correctness (Highest Priority)

The system handles financial data. Incorrect price calculations or payment status mismatches directly affect the business.

Mitigations:
- Integer arithmetic for all money calculations.
- Stored snapshots eliminate catalog drift.
- Dedicated feature tests for all pricing model combinations.
- Payment status computed deterministically from sum of payments vs. effective total.

### Maintainability

- Clear layered architecture with enforced boundaries (controllers → services → models).
- Strategy pattern for pricing models (adding a new model = one new class).
- Two-stage bank integration (each stage independently testable and retryable).
- Snapshot pattern means pricing logic is stateless and reproducible.

### Security

- No public registration; no anonymous access to any route.
- Double-layer authorization (middleware + policies).
- Private file storage with authenticated download.
- Integer money inputs prevent injection via decimal edge cases.

### Performance

- Livewire sends only a component diff on AJAX requests (not full-page HTML).
- Eager loading of relationships in list queries to prevent N+1.
- Redis sessions for fast session lookup.
- Indexing on `orders.status`, `orders.manager_id`, `bank_transactions.external_id`.

### Observability

- `order_logs` provides a full audit trail of every order change.
- `failed_jobs` table captures all async processing failures.
- Laravel's built-in logging to `storage/logs/laravel.log` (daily rotation).

---

## 15. Known Constraints & Risks

| # | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| 1 | PrivatBank API instability or format changes | Medium | High | Two-stage import isolates impact. Import service is the only place to update. |
| 2 | Regex-based order number matching fails for non-standard payment descriptions | High | Medium | Unmatched transactions surfaced to Admin for manual matching. |
| 3 | `units_per_sra3_sheet` set incorrectly in catalog | Medium | Medium | Admin UI shows computed `print_quantity` preview before saving. Historical orders unaffected (snapshotted). |
| 4 | Large design files cause PHP memory exhaustion | Low | Medium | Files streamed via `Storage::download()`, not read into memory. Nginx sets upload limit. |
| 5 | Queue worker crash causes bank polling gap | Low | Medium | Supervisor auto-restarts worker. `withoutOverlapping()` prevents double-run on restart. |
| 6 | Historical order displays broken after schema migration | Low | High | Snapshot fields + `is_archived_snapshot` flag. Covered by dedicated test suite (`ArchivedCatalogItemTest`). |
