# Database Structure

PrintCRM uses **MySQL 8+** (or PostgreSQL 15+). All monetary values are stored as `bigint unsigned` in kopecks (smallest currency unit); never `decimal` or `float`.

---

## Table of Contents

1. [Conventions](#conventions)
2. [Entity Relationship Overview](#entity-relationship-overview)
3. [Catalog Tables](#catalog-tables)
   - [users](#users)
   - [clients](#clients)
   - [formats](#formats)
   - [papers](#papers)
   - [products](#products)
   - [template_services](#template_services)
   - [custom_services](#custom_services)
   - [custom_service_prices](#custom_service_prices)
4. [Order Tables](#order-tables)
   - [orders](#orders)
   - [order_items](#order_items)
   - [custom_item_details](#custom_item_details)
   - [custom_item_services](#custom_item_services)
   - [design_files](#design_files)
5. [Payment Tables](#payment-tables)
   - [bank_transactions](#bank_transactions)
   - [payments](#payments)
6. [Supporting Tables](#supporting-tables)
   - [designer_payroll](#designer_payroll)
   - [order_logs](#order_logs)
7. [Enum Reference](#enum-reference)
8. [Design Decisions](#design-decisions)

---

## Conventions

- **Money** — all money columns are `bigint unsigned` storing kopecks. 100 kopecks = 1 UAH. Use `MoneyCast` on Eloquent models to convert to/from float UAH.
- **Soft deletes** — `users` and `orders` use `deleted_at` (Laravel SoftDeletes). Catalog tables (`formats`, `papers`, `products`, `template_services`, `custom_services`) use `archived_at` instead — archiving never removes the row so historical snapshots remain valid.
- **Enums** — stored as `varchar` with application-level validation. Avoids painful MySQL enum migrations.
- **Snapshot fields** — written once at order-item creation, never updated. Catalog price/name changes do not affect existing orders.
- **Foreign key naming** — `{table}_{column}_foreign`. Cascade delete only where logically safe (child items follow parent). Orders and catalog references use `RESTRICT` or `SET NULL`.
- **`order_logs`** — append-only; has only `created_at`, no `updated_at`.

---

## Entity Relationship Overview

```
users ──────────────────────────────────────────────────────┐
  │ (manager_id)                                            │ (designer_id, uploaded_by, created_by)
  ▼                                                         │
orders ──────────────── order_items ──── custom_item_details │
  │                         │                │              │
  │                         │                └── formats    │
  │                         │                └── papers     │
  │                         │           custom_item_services│
  │                         │                │              │
  │                         │                └── custom_services
  │                         │                      └── custom_service_prices
  │                         │                            └── formats
  │                         ├── products
  │                         ├── template_services
  │                         └── design_files ◄─────────────┘
  │
  ├── clients
  ├── payments ◄── bank_transactions
  ├── designer_payroll ◄── order_items + users
  └── order_logs
```

---

## Catalog Tables

### users

Employees who operate the CRM. Soft-deleted (never hard-deleted) to preserve audit history.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | Full display name |
| `email` | `varchar(255)` | — | — | Unique; used for login |
| `password` | `varchar(255)` | — | — | Bcrypt hash |
| `role` | `varchar(20)` | — | — | `admin` \| `manager` \| `designer` |
| `must_change_password` | `boolean` | — | `false` | Forces password change on next login |
| `deleted_at` | `timestamp` | ✓ | `null` | Soft-delete; active users have `null` |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** `email` UNIQUE  
**Relations:** has-many `orders` (as manager), has-many `design_files` (as uploader), has-many `custom_item_details` (as designer), has-many `payments` (as creator), has-many `designer_payroll`

---

### clients

External customers who place orders. Never deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | |
| `phone` | `varchar(50)` | ✓ | `null` | |
| `email` | `varchar(255)` | ✓ | `null` | |
| `company` | `varchar(255)` | ✓ | `null` | |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Relations:** has-many `orders`

---

### formats

Print sizes (e.g. A4, A5, A6). Archived rather than deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(100)` | — | — | e.g. `A4`, `A5` |
| `width_mm` | `int unsigned` | — | — | Physical width |
| `height_mm` | `int unsigned` | — | — | Physical height |
| `units_per_sra3_sheet` | `int unsigned` | — | — | How many of this format fit on an SRA3 sheet; used to calculate `print_quantity` |
| `is_active` | `boolean` | — | `true` | UI visibility toggle |
| `archived_at` | `timestamp` | ✓ | `null` | Set to archive; `null` = active |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Relations:** has-many `custom_service_prices`, has-many `custom_item_details`

---

### papers

Paper stock options. Archived rather than deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | e.g. `115 gsm coated` |
| `weight_gsm` | `varchar(20)` | ✓ | `null` | Weight descriptor |
| `price_per_sheet` | `bigint unsigned` | — | `0` | Kopecks per SRA3 sheet |
| `delivery_cost` | `bigint unsigned` | — | `0` | Kopecks per order using this paper |
| `is_active` | `boolean` | — | `true` | UI visibility toggle |
| `archived_at` | `timestamp` | ✓ | `null` | Set to archive |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Money columns:** `price_per_sheet`, `delivery_cost` (kopecks via `MoneyCast`)  
**Relations:** has-many `custom_item_details`

---

### products

Pre-priced catalog items (e.g. ready-made products). Archived rather than deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | |
| `sku` | `varchar(100)` | ✓ | `null` | Unique when set |
| `price` | `bigint unsigned` | — | `0` | Kopecks per unit |
| `is_active` | `boolean` | — | `true` | UI visibility toggle |
| `archived_at` | `timestamp` | ✓ | `null` | Set to archive |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** `sku` UNIQUE (sparse — only when not null)  
**Money columns:** `price`  
**Relations:** has-many `order_items`

---

### template_services

Fixed-price services applied to template orders (e.g. layout work). Archived rather than deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | |
| `price` | `bigint unsigned` | — | `0` | Kopecks |
| `is_active` | `boolean` | — | `true` | UI visibility toggle |
| `archived_at` | `timestamp` | ✓ | `null` | Set to archive |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Money columns:** `price`  
**Relations:** has-many `order_items`

---

### custom_services

Variable-price finishing services (lamination, creasing, eyelets, etc.). Price depends on `pricing_model` and format. Archived rather than deleted.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `name` | `varchar(255)` | — | — | |
| `pricing_model` | `varchar(20)` | — | — | `per_size` \| `two_sided` \| `sra3_sheet` \| `per_unit` — see [Enum Reference](#enum-reference) |
| `is_default` | `boolean` | — | `false` | Pre-selected when adding a custom item |
| `include_in_description` | `boolean` | — | `false` | Whether to include service in the client-facing description |
| `is_active` | `boolean` | — | `true` | UI visibility toggle |
| `archived_at` | `timestamp` | ✓ | `null` | Set to archive |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Relations:** has-many `custom_service_prices`, has-many `custom_item_services`

---

### custom_service_prices

Per-format (and optionally per-side) prices for a custom service. A service's pricing grid is stored here.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `custom_service_id` | `bigint unsigned` | — | — | FK → `custom_services.id` CASCADE DELETE |
| `format_id` | `bigint unsigned` | — | — | FK → `formats.id` RESTRICT |
| `side` | `varchar(10)` | ✓ | `null` | `long` \| `short` \| `null` (only relevant for `two_sided` model) |
| `price` | `bigint unsigned` | — | — | Kopecks per unit/sheet/side |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** UNIQUE (`custom_service_id`, `format_id`, `side`)  
**Money columns:** `price`  
**Relations:** belongs-to `custom_services`, belongs-to `formats`

---

## Order Tables

### orders

The central entity. Tracks lifecycle from draft through production to shipping and payment.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `number` | `varchar(20)` | — | — | Human-readable order number (unique) |
| `manager_id` | `bigint unsigned` | — | — | FK → `users.id` RESTRICT |
| `client_id` | `bigint unsigned` | ✓ | `null` | FK → `clients.id` SET NULL |
| `status` | `varchar(20)` | — | `draft` | `draft` \| `new` \| `inwork` \| `toprint` \| `tosend` \| `sent` — see [Enum Reference](#enum-reference) |
| `payment_status` | `varchar(20)` | — | `unpaid` | `unpaid` \| `partial` \| `paid` \| `overpaid` — recalculated after every payment |
| `total_calculated` | `bigint unsigned` | — | `0` | Kopecks; sum of all item prices |
| `total_override` | `bigint unsigned` | ✓ | `null` | Kopecks; when set, overrides `total_calculated` for payment matching |
| `delivery_type` | `varchar(20)` | ✓ | `null` | `pickup` \| `nova_poshta` \| `courier` |
| `ttn` | `varchar(100)` | ✓ | `null` | Nova Poshta tracking number |
| `client_description` | `text` | ✓ | `null` | Visible to client |
| `internal_notes` | `text` | ✓ | `null` | Internal staff notes |
| `deadline` | `date` | ✓ | `null` | Production deadline |
| `deleted_at` | `timestamp` | ✓ | `null` | Soft-delete; only `draft` orders can be deleted |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** `status`, `payment_status`, `manager_id`, `deadline`; `number` UNIQUE  
**Money columns:** `total_calculated`, `total_override`  
**Relations:** belongs-to `users` (manager), belongs-to `clients`, has-many `order_items`, has-many `payments`, has-many `order_logs`

---

### order_items

One row per line item in an order. Supports three item types.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_id` | `bigint unsigned` | — | — | FK → `orders.id` CASCADE DELETE |
| `type` | `varchar(20)` | — | — | `product` \| `template_service` \| `custom` |
| `product_id` | `bigint unsigned` | ✓ | `null` | FK → `products.id` SET NULL (only when `type=product`) |
| `template_service_id` | `bigint unsigned` | ✓ | `null` | FK → `template_services.id` SET NULL (only when `type=template_service`) |
| `name_snapshot` | `varchar(255)` | — | — | Catalog name at time of addition; immutable |
| `quantity` | `int unsigned` | — | `1` | Client-requested quantity |
| `price_calculated` | `bigint unsigned` | — | `0` | Kopecks; computed by pricing engine |
| `price_override` | `bigint unsigned` | ✓ | `null` | Kopecks; manual override by admin/manager |
| `is_archived_snapshot` | `boolean` | — | `false` | Set to `true` when referenced catalog item is archived |
| `sort_order` | `int unsigned` | — | `0` | Display order; updated by drag-and-drop |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** `order_id`, `type`  
**Money columns:** `price_calculated`, `price_override`  
**Relations:** belongs-to `orders`, has-one `custom_item_details` (only when `type=custom`), has-many `custom_item_services` (only when `type=custom`), has-many `design_files`

---

### custom_item_details

Additional metadata for `order_items` with `type=custom`. One-to-one with `order_items`.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_item_id` | `bigint unsigned` | — | — | FK → `order_items.id` CASCADE DELETE; UNIQUE |
| `format_id` | `bigint unsigned` | ✓ | `null` | FK → `formats.id` SET NULL |
| `paper_id` | `bigint unsigned` | ✓ | `null` | FK → `papers.id` SET NULL |
| `actual_quantity` | `int unsigned` | — | — | Quantity the client actually receives |
| `print_quantity` | `int unsigned` | — | — | Snapshot of `actual_quantity × units_per_sra3_sheet`; immutable after creation |
| `units_per_sheet` | `int unsigned` | — | — | Snapshot of `format.units_per_sra3_sheet` at creation time; immutable |
| `designer_id` | `bigint unsigned` | ✓ | `null` | FK → `users.id` SET NULL; assigned designer |
| `paper_delivery_cost` | `bigint unsigned` | — | `0` | Snapshot of `paper.delivery_cost` at creation time; kopecks |
| `client_description` | `text` | ✓ | `null` | Per-item client-facing description |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Money columns:** `paper_delivery_cost`  
**Relations:** belongs-to `order_items`, belongs-to `formats`, belongs-to `papers`, belongs-to `users` (designer)

---

### custom_item_services

Finishing services attached to a custom order item. Each row is one service applied with its pricing snapshot.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_item_id` | `bigint unsigned` | — | — | FK → `order_items.id` CASCADE DELETE |
| `custom_service_id` | `bigint unsigned` | ✓ | `null` | FK → `custom_services.id` SET NULL |
| `service_name_snapshot` | `varchar(255)` | — | — | Service name at time of addition; immutable |
| `pricing_model_snapshot` | `varchar(20)` | — | — | Pricing model at time of addition; immutable |
| `price_snapshot` | `bigint unsigned` | — | — | Price-per-unit/sheet/side at time of addition; kopecks; immutable |
| `manual_quantity` | `int unsigned` | ✓ | `null` | Used only for `per_unit` pricing model (e.g. eyelet count) |
| `calculated_cost` | `bigint unsigned` | — | `0` | Kopecks; derived by pricing engine at save time |
| `include_in_description` | `boolean` | — | `false` | Whether to show in the client-facing description |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Money columns:** `price_snapshot`, `calculated_cost`  
**Relations:** belongs-to `order_items`, belongs-to `custom_services`

---

### design_files

Files uploaded by designers for a custom order item.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_item_id` | `bigint unsigned` | — | — | FK → `order_items.id` CASCADE DELETE |
| `uploaded_by` | `bigint unsigned` | — | — | FK → `users.id` RESTRICT |
| `original_name` | `varchar(255)` | — | — | Original filename as uploaded |
| `path` | `varchar(500)` | — | — | Storage path (relative to disk root) |
| `size_bytes` | `bigint unsigned` | — | — | File size in bytes |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Relations:** belongs-to `order_items`, belongs-to `users` (uploader)

---

## Payment Tables

### bank_transactions

Raw transaction records imported from the bank API (PrivatBank). Processed once; matched to orders via `payments`.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `external_id` | `varchar(255)` | — | — | Unique bank-side transaction ID; prevents duplicates |
| `amount` | `bigint unsigned` | — | — | Kopecks |
| `description` | `text` | ✓ | `null` | Raw description from bank |
| `transaction_date` | `date` | — | — | Date of the bank transaction |
| `is_processed` | `boolean` | — | `false` | `true` after matched (or skipped) |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** `external_id` UNIQUE; `is_processed`, `transaction_date`  
**Money columns:** `amount`  
**Relations:** has-many `payments`

---

### payments

One payment per order-per-transaction. Links orders to bank transactions (or manual entries).

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_id` | `bigint unsigned` | — | — | FK → `orders.id` RESTRICT |
| `bank_transaction_id` | `bigint unsigned` | ✓ | `null` | FK → `bank_transactions.id` SET NULL; `null` for manual payments |
| `amount` | `bigint unsigned` | — | — | Kopecks |
| `payer_description` | `text` | ✓ | `null` | Optional note from payer or admin |
| `transaction_date` | `date` | — | — | Date of payment |
| `is_matched_manually` | `boolean` | — | `false` | `true` when an admin manually linked the transaction |
| `created_by` | `bigint unsigned` | ✓ | `null` | FK → `users.id` SET NULL; `null` for auto-matched |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Money columns:** `amount`  
**Relations:** belongs-to `orders`, belongs-to `bank_transactions`, belongs-to `users` (creator)

---

## Supporting Tables

### designer_payroll

Tracks per-item earnings for designers. One record per designer per order item.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `designer_id` | `bigint unsigned` | — | — | FK → `users.id` RESTRICT |
| `order_item_id` | `bigint unsigned` | — | — | FK → `order_items.id` RESTRICT |
| `amount` | `bigint unsigned` | — | — | Kopecks earned for this item |
| `period` | `varchar(7)` | — | — | Format `YYYY-MM`; the payroll month |
| `created_at` | `timestamp` | — | current | |
| `updated_at` | `timestamp` | — | current | |

**Indexes:** UNIQUE (`designer_id`, `order_item_id`)  
**Money columns:** `amount`  
**Relations:** belongs-to `users` (designer), belongs-to `order_items`

---

### order_logs

Append-only audit log for all significant order changes. No `updated_at`.

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigint unsigned` | — | auto | PK |
| `order_id` | `bigint unsigned` | — | — | FK → `orders.id` CASCADE DELETE |
| `user_id` | `bigint unsigned` | ✓ | `null` | FK → `users.id` SET NULL; `null` for system-initiated changes |
| `field_changed` | `varchar(100)` | — | — | Name of the changed field or event (e.g. `status`, `payment_status`, `file_uploaded`) |
| `old_value` | `text` | ✓ | `null` | Previous value (serialised if needed) |
| `new_value` | `text` | ✓ | `null` | New value |
| `created_at` | `timestamp` | — | current | Only `created_at`; no `updated_at` |

**Indexes:** `order_id`, `created_at`  
**Relations:** belongs-to `orders`, belongs-to `users`

---

## Enum Reference

### `users.role`

| Value | Description |
|-------|-------------|
| `admin` | Full access including catalog management, user management, and payment overrides |
| `manager` | Creates and manages orders; cannot manage catalog or users |
| `designer` | Read-only on assigned order items; uploads design files |

---

### `orders.status`

State machine: `draft → new → inwork → toprint → tosend → sent`

| Value | Description | Who can advance |
|-------|-------------|-----------------|
| `draft` | Created but not submitted | — |
| `new` | Submitted; awaiting production | Manager, Admin |
| `inwork` | In production | Manager, Admin |
| `toprint` | Ready for printing | Manager, Admin, Designer |
| `tosend` | Printed; ready for dispatch | Manager, Admin |
| `sent` | Dispatched to client | Manager, Admin |

Any status → `draft` is allowed for Admin only (rollback for correction).

---

### `orders.payment_status`

Recalculated automatically after every payment change.

| Value | Condition |
|-------|-----------|
| `unpaid` | No payments received |
| `partial` | Payments received < order total |
| `paid` | Payments received = order total |
| `overpaid` | Payments received > order total |

---

### `orders.delivery_type`

| Value | Description |
|-------|-------------|
| `pickup` | Client collects in person |
| `nova_poshta` | Shipped via Nova Poshta (TTN tracked in `orders.ttn`) |
| `courier` | Courier delivery |

---

### `custom_services.pricing_model`

Determines how `calculated_cost` is derived in `custom_item_services`.

| Value | Formula | Example |
|-------|---------|---------|
| `per_size` | `price_for_format × print_quantity` | Lamination A6 = 2 UAH/unit |
| `two_sided` | `price_for_format_and_side × print_quantity` | Creasing: long side vs short side |
| `sra3_sheet` | `price × (print_quantity / units_per_sheet)` | Operation billed per SRA3 sheet |
| `per_unit` | `price × manual_quantity` | Eyelets/holes (count entered manually) |

---

### `order_items.type`

| Value | Description | Extra table |
|-------|-------------|-------------|
| `product` | Simple catalog product | — |
| `template_service` | Fixed-price template/layout service | — |
| `custom` | Custom print job with format, paper, and services | `custom_item_details` + `custom_item_services` |

---

## Design Decisions

### Money as Kopecks

All monetary values are stored as `bigint unsigned` (kopecks). This avoids floating-point rounding errors entirely. The `MoneyCast` Eloquent cast converts to/from float UAH at the model layer for display.

### Snapshot Pattern

When an order item is created, the current values of mutable catalog fields are copied into the order row and never updated:

- `order_items.name_snapshot` — catalog item name
- `custom_item_services.service_name_snapshot`, `pricing_model_snapshot`, `price_snapshot`
- `custom_item_details.units_per_sheet`, `paper_delivery_cost`, `print_quantity`

This ensures old orders always display correctly even after catalog changes.

### `archived_at` vs `deleted_at`

Catalog tables (`formats`, `papers`, `products`, `template_services`, `custom_services`) use `archived_at` rather than Laravel's `deleted_at` SoftDeletes. Archived items are excluded from UI pickers but remain reachable by their foreign keys so historical snapshot data stays intact. `users` and `orders` use standard `deleted_at` SoftDeletes.

### Append-Only Audit Log

`order_logs` has no `updated_at` column and rows are never modified. This is enforced in the migration with `$table->timestamp('created_at')->useCurrent()` only. System-initiated changes (e.g. auto payment matching) set `user_id = null`.

### Two-Stage Bank Integration

Bank transactions flow through two tables:

1. `bank_transactions` — raw import (idempotent via `external_id` UNIQUE); `is_processed = false` until handled
2. `payments` — links a transaction to an order; triggers `payment_status` recalculation on `orders`
