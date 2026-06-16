# Product Requirements Document
## CRM System for Print Production Management

**Version:** 1.0  
**Status:** Draft  
**Last updated:** 2025-06

---

## Table of Contents

1. [Overview](#1-overview)
2. [Goals & Success Metrics](#2-goals--success-metrics)
3. [User Roles](#3-user-roles)
4. [Functional Requirements](#4-functional-requirements)
   - 4.1 [Authentication & User Management](#41-authentication--user-management)
   - 4.2 [Order Management](#42-order-management)
   - 4.3 [Order Item Types](#43-order-item-types)
   - 4.4 [Custom Item Pricing Logic](#44-custom-item-pricing-logic)
   - 4.5 [File Management](#45-file-management)
   - 4.6 [Payment Tracking](#46-payment-tracking)
   - 4.7 [Send Preparation Page](#47-send-preparation-page)
   - 4.8 [Designer Payroll](#48-designer-payroll)
   - 4.9 [Admin Catalogs](#49-admin-catalogs)
   - 4.10 [Audit Log](#410-audit-log)
   - 4.11 [Profile & Password Settings](#411-profile--password-settings)
5. [Non-Functional Requirements](#5-non-functional-requirements)
6. [Access Control Matrix](#6-access-control-matrix)
7. [Order Lifecycle](#7-order-lifecycle)
8. [Data Integrity & Historical Data](#8-data-integrity--historical-data)
9. [Tech Stack](#9-tech-stack)
10. [Out of Scope](#10-out-of-scope)
11. [Open Questions](#11-open-questions)

---

## 1. Overview

An internal CRM system for managing print production orders. The system covers the full lifecycle of an order — from creation and design assignment through production, shipping, and payment reconciliation — for three user roles: Admin, Manager, and Designer.

The system is **not publicly accessible**. All accounts are created by the administrator.

---

## 2. Goals & Success Metrics

### Goals

- Eliminate paper-based and spreadsheet-based order tracking.
- Provide accurate, real-time pricing for complex print jobs.
- Automate payment reconciliation with PrivatBank transactions.
- Give designers a focused, role-scoped workspace.
- Maintain full historical integrity of all orders regardless of catalog changes.

### Success Metrics

| Metric | Target |
|---|---|
| Time to create a complete order | < 5 minutes |
| Payment auto-match rate | ≥ 80% of incoming transactions |
| Orders with broken historical data after catalog changes | 0 |
| Page load time (order list) | < 1.5s |

---

## 3. User Roles

### Admin
- Full access to all system areas.
- Manages users, catalogs, orders, payments, and payroll reports.
- Can manually override payment status and match bank transactions to orders.
- Only role that can create, edit, or archive catalog items.

### Manager
- Creates and manages orders throughout their full lifecycle.
- Works with order items, statuses, deadlines, delivery details, and files.
- Can manually override calculated prices at item and order level.
- Prepares orders for shipping on the Send Preparation page.
- Cannot access payroll reports or catalog management.

### Designer
- Sees only orders (or order items) assigned to them.
- Can upload and delete design files on their assigned items.
- Can advance order status only within the permitted production steps (`inwork` → `toprint`).
- No access to pricing, payment, or client data beyond what is necessary for their task.

---

## 4. Functional Requirements

### 4.1 Authentication & User Management

#### Authentication
- Session-based login via email and password.
- No public registration endpoint exists.
- "Remember me" option on the login page.
- Failed login returns a generic error (no account enumeration).

#### User Creation
- Admin creates user accounts via the Users catalog in the admin panel.
- Alternatively, an Artisan command `php artisan user:create` may be used during deployment.
- On creation the system generates a temporary password and displays it once.
- Newly created users have `must_change_password = true` and are redirected to a password change screen on first login.

#### User Management (Admin only)
- List, create, edit, and soft-delete users.
- Editable fields: name, email, role.
- Admin can reset any user's password (generates a new temporary password).
- Soft-deleted users cannot log in but their historical data remains intact.

---

### 4.2 Order Management

#### Order List
- Paginated list of all orders visible to the current role.
- Columns: number, client, status, payment status, total, deadline, manager, created date.
- Search by order number, client name, or phone.
- Filter pills: status, payment status, manager, deadline range, delivery type.
- Sorting by date, deadline, total.

#### Creating an Order
- Manager or Admin can create an order.
- Required fields: client (select or quick-create inline), manager (defaults to current user).
- Optional at creation: deadline, delivery type, internal notes, client description.
- Order is created in `draft` status.
- Order number is auto-generated (e.g. `ORD-2025-0042`).

#### Editing an Order
- All order fields are editable while status is `draft` or `new`.
- After status `inwork`, editing is restricted to: internal notes, deadline, delivery details, and manual price override.
- Delivery fields: type (`pickup` / `nova_poshta` / `courier`), TTN (Nova Poshta tracking number), address.
- Manual total override: manager can set a final price that replaces `total_calculated`. Override is visually distinct in the UI.
- Comments/notes: separate fields for client-facing description and internal notes.

#### Deleting an Order
- Only orders in `draft` status can be deleted.
- Soft delete; data is retained for audit purposes.

---

### 4.3 Order Item Types

Each order contains one or more line items. Three types are supported:

#### Product (`product`)
- Selected from the Products catalog.
- Fields: product (searchable select), quantity.
- Price = `product.price × quantity`.
- Name and price are snapshotted at the time of adding to the order.

#### Template Service (`template_service`)
- Selected from the Template Services catalog.
- Fields: service (searchable select), quantity.
- Price = `service.price × quantity`.
- Name and price are snapshotted.

#### Custom Item (`custom`)
- A fully parameterized print job. See section 4.4 for pricing logic.
- Fields: name/description, actual quantity, format, paper type, list of custom services, designer (optional), design files, manual price override.

#### Common Item Behavior
- Items have a `sort_order` and can be reordered via drag-and-drop.
- Each item has an independent `price_override` field. If set, it replaces `price_calculated` for that item.
- Order `total_calculated` = sum of all item effective prices + any paper delivery costs.
- Archived catalog items are displayed with a visual indicator. Their items cannot be edited; a new item must be added if changes are needed.

---

### 4.4 Custom Item Pricing Logic

#### Print Quantity Rounding
1. Manager enters `actual_quantity` (e.g. 121).
2. System reads `units_per_sra3_sheet` from the selected format (e.g. 8).
3. `print_quantity = ceil(actual_quantity / units_per_sheet) × units_per_sheet` → 128.
4. `print_quantity` is stored, not recomputed on read.
5. Paper cost = `(print_quantity / units_per_sheet) × paper.price_per_sheet`.

#### Recalculation Triggers
Price is automatically recalculated when any of the following change:
- `actual_quantity`
- `format_id`
- `paper_id`
- Added or removed custom services

#### Custom Service Pricing Models

| Model | Calculation | Example |
|---|---|---|
| `per_size` | `price_for_format × print_quantity` | Lamination A6 = 2 UAH/unit |
| `two_sided` | `price_for_format_and_side × print_quantity` | Creasing: long side vs short side |
| `sra3_sheet` | `price × (print_quantity / units_per_sheet)` | Operation per SRA3 sheet |
| `per_unit` | `price × manual_quantity` | Eyelets, holes (count entered manually) |

#### Default Services
- Some custom services are marked `is_default = true` and are auto-added when a custom item is created.
- Manager can remove default services from a specific item.

#### Paper Delivery Cost
- `papers.delivery_cost` is a one-time fee added to the order total (not multiplied by quantity).
- If multiple custom items use the same paper, the delivery cost is added only once per order.

#### Manual Override
- Manager can set `price_override` on any custom item to bypass the calculated price.
- UI shows the override value with a distinct style and a "reset to calculated" action.

---

### 4.5 File Management

- Design files are attached to individual order items (not to the order itself).
- Multiple files per item are supported.
- Accepted formats: PDF, AI, PSD, PNG, JPG, TIFF, ZIP (configurable).
- Maximum file size: 100 MB per file (configurable).
- Files are stored in private storage (not publicly accessible via URL).
- Download is available to: the assigned designer, the manager of the order, and Admin.
- Individual file deletion is allowed by the uploader or Admin.
- Deleting a file does not affect order history or pricing.

---

### 4.6 Payment Tracking

#### PrivatBank Integration
- A scheduled job polls the PrivatBank corporate API at a configurable interval (default: every 15 minutes).
- Raw transactions are stored in `bank_transactions` with `external_id` uniqueness to prevent duplicates.
- A matching job attempts to link each unprocessed transaction to an order by scanning the `description` field for the order number pattern.
- Successfully matched transactions create a `payments` record and update `orders.payment_status`.
- Unmatched transactions remain in `bank_transactions` with `is_processed = false` for manual review.

#### Payment Status Logic
Payment status is recalculated after every new payment:

| Condition | Status |
|---|---|
| No payments | `unpaid` |
| `sum(payments.amount)` < order total | `partial` |
| `sum(payments.amount)` = order total | `paid` |
| `sum(payments.amount)` > order total | `overpaid` |

Order total used for comparison = `total_override ?? total_calculated`.

#### Manual Payment Management (Admin only)
- Admin can manually create a payment record for an order (without a bank transaction).
- Admin can manually link an unmatched bank transaction to an order.
- Admin can delete a payment record (with confirmation).
- All manual actions are logged in `order_logs`.

---

### 4.7 Send Preparation Page

- Dedicated page listing all orders in `toprint` and `tosend` status.
- Grouped by status for visual clarity.
- Each row shows: order number, client, item summary, deadline, delivery type, TTN.
- Manager can update TTN directly from this page.
- Manager can advance order status to `sent` from this page.
- Filtering by delivery type and deadline.

---

### 4.8 Designer Payroll

- Each completed order item assigned to a designer generates a `designer_payroll` record.
- Payroll amount per item is configured (either a fixed rate or a percentage of item price — TBD, see Open Questions).
- Admin can view payroll reports filtered by designer and period (month/year).
- Report shows: designer name, period, list of order items, amount per item, total for period.
- Report is exportable to CSV.

---

### 4.9 Admin Catalogs

All catalog sections are accessible only to Admin. All catalog items support soft archiving — not hard deletion.

#### Users
See section 4.1.

#### Products
Fields: name, SKU, price (kopecks), active flag.

#### Template Services
Fields: name, price (kopecks), active flag.

#### Custom Services
Fields: name, pricing model, is_default, include_in_description, active flag.  
Prices are managed in a sub-table per format (and per side for `two_sided` model).

#### Formats
Fields: name, width (mm), height (mm), units per SRA3 sheet, active flag.

#### Papers
Fields: name, weight (gsm), price per sheet (kopecks), delivery cost (kopecks), active flag.

#### Archiving Rules
- Archived items remain selectable only in historical (read-only) order views.
- Archived items do not appear in dropdowns when creating or editing active orders.
- `order_items.is_archived_snapshot` is set to `true` automatically when a referenced catalog item is archived.

---

### 4.10 Audit Log

- All changes to order fields are recorded in `order_logs`: field name, old value, new value, user, timestamp.
- System-initiated changes (e.g. payment status update by the matching job) are recorded with `user_id = null`.
- Log is append-only; no deletion of log entries.
- Viewable by Admin from the order detail page.
- Logged events include: status changes, price overrides, payment status changes, item additions/removals, file uploads/deletions, TTN updates.

---

### 4.11 Profile & Password Settings

- Any authenticated user can change their own name and password.
- Current password is required to set a new one.
- Password requirements: minimum 8 characters, at least one digit (configurable).
- Users with `must_change_password = true` are blocked from all other pages until password is changed.

---

## 5. Non-Functional Requirements

### Performance
- Order list page: renders in < 1.5s for up to 10,000 orders.
- Order detail page: renders in < 1s.
- Price recalculation on custom item change: < 300ms via Livewire server-side reactive update; Alpine.js may assist for instant field feedback.

### Security
- All routes require authentication; unauthenticated requests redirect to `/login`.
- Role-based access enforced via Laravel Policies and Middleware on every route.
- File downloads served through authenticated controller (no direct storage URLs).
- CSRF protection on all state-changing requests (standard Laravel).
- Passwords hashed with bcrypt (cost ≥ 12).

### Reliability
- PrivatBank polling job retries on failure (up to 3 attempts with exponential backoff).
- Failed jobs are logged to `failed_jobs` table.

### Data Integrity
- All monetary values stored as `bigint` (kopecks) to avoid floating-point rounding errors.
- `print_quantity` stored at calculation time — not recomputed on read.
- Snapshot fields (`name_snapshot`, `price_snapshot`) written at the time of item creation and never updated.
- Catalog items are never hard-deleted.

### Environments
- Local development via Docker Compose (PHP, Nginx, MySQL/PostgreSQL, Redis).
- `.env.example` documents all required environment variables.

### Testing
- Feature tests covering: order creation, status transitions, pricing calculations (all 4 models), access control by role, payment status transitions.
- Minimum coverage target: critical business logic paths (pricing, payments, permissions).
- Test database uses transactions for isolation (no fixtures left between tests).

---

## 6. Access Control Matrix

| Feature | Admin | Manager | Designer |
|---|---|---|---|
| Login | ✅ | ✅ | ✅ |
| View all orders | ✅ | ✅ | ❌ |
| View assigned orders | ✅ | ✅ | ✅ |
| Create / edit order | ✅ | ✅ | ❌ |
| Delete order (draft only) | ✅ | ✅ | ❌ |
| Change order status | ✅ | ✅ | limited |
| Override order / item price | ✅ | ✅ | ❌ |
| Upload design files | ✅ | ✅ | ✅ (assigned only) |
| Delete design files | ✅ | ✅ | own files only |
| View payment info | ✅ | ✅ | ❌ |
| Manually manage payments | ✅ | ❌ | ❌ |
| View audit log | ✅ | ❌ | ❌ |
| Manage catalogs | ✅ | ❌ | ❌ |
| Manage users | ✅ | ❌ | ❌ |
| View payroll reports | ✅ | ❌ | ❌ |
| Edit own profile & password | ✅ | ✅ | ✅ |

---

## 7. Order Lifecycle

```
draft → new → inwork → toprint → tosend → sent
```

| Transition | Who can trigger | Conditions |
|---|---|---|
| `draft` → `new` | Manager, Admin | At least one order item exists |
| `new` → `inwork` | Manager, Admin | — |
| `inwork` → `toprint` | Manager, Admin, Designer | All assigned designers have uploaded files (warning if not) |
| `toprint` → `tosend` | Manager, Admin | — |
| `tosend` → `sent` | Manager, Admin | — |
| Any → `draft` | Admin only | Rolls back status for correction |

Status changes are always recorded in `order_logs`.

---

## 8. Data Integrity & Historical Data

- **Catalog items are never hard-deleted.** They are archived via `archived_at` timestamp.
- **Snapshot fields** (`name_snapshot`, `price_snapshot`, `service_name_snapshot`, `pricing_model_snapshot`, `units_per_sheet` in `custom_item_details`) are written once at creation and never updated. Old orders always display correctly.
- **Archived item flag** (`is_archived_snapshot = true`) is set on `order_items` when the referenced catalog item is archived. These items render in read-only mode with a visual indicator.
- **`print_quantity` is stored**, not derived. Changing `units_per_sra3_sheet` in the format catalog will not affect existing orders.
- **Monetary snapshots**: `price_snapshot` in `custom_item_services` records the price at time of addition. Catalog price changes do not affect existing orders.

---

## 9. Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13 (PHP 8.4) |
| Frontend | Livewire 4 + Alpine.js |
| UI components | Tailwind CSS v4 + Flux UI v2 |
| Database | MySQL 8+ or PostgreSQL 15+ |
| File storage | Local disk (Laravel Storage) or S3-compatible |
| Queue & jobs | Laravel Queue (Redis driver) |
| Local environment | Docker Compose (Laravel Sail) |
| Testing | Pest v4 (feature tests) |

---

## 10. Out of Scope

The following are explicitly excluded from the current version:

- Public-facing client portal or order tracking page.
- Email or SMS notifications to clients.
- Multi-language (i18n) support.
- Mobile application.
- Integration with any print production hardware or RIP software.
- Two-factor authentication (may be added in a future version).
- Role customization or per-user permission overrides.
- Multi-company / multi-branch support.

---

## 11. Open Questions

| # | Question | Owner | Status |
|---|---|---|---|
| 1 | Designer payroll: fixed rate per item or percentage of item price? | Admin / PM | ❓ Open |
| 2 | PrivatBank API type: corporate API (`/p24api/merchant_transactions`) or Privat24 personal? Affects auth and response format. | Dev | ❓ Open |
| 3 | Paper delivery cost deduplication: per order or per paper type per order? (Current assumption: once per paper type per order.) | PM | ❓ Open |
| 4 | Should unmatched bank transactions be visible to Managers, or Admin only? | PM | ❓ Open |
| 5 | Is CSV the only required export format for payroll, or is PDF also needed? | Admin | ❓ Open |
| 6 | File storage: local disk sufficient, or S3 required from day one? | DevOps | ❓ Open |
| 7 | Order number format: is `ORD-YYYY-NNNN` acceptable, or does the business have an existing numbering convention? | PM | ❓ Open |
