# Technical Specification Document
## CRM System for Print Production Management

**Version:** 1.0
**Status:** Draft
**Last updated:** 2025-06

---

## Table of Contents

1. [System Architecture](#1-system-architecture)
2. [Project Structure](#2-project-structure)
3. [Environment & Infrastructure](#3-environment--infrastructure)
4. [Database](#4-database)
5. [Backend — Laravel](#5-backend--laravel)
6. [Frontend — Livewire 4](#6-frontend--livewire-4)
7. [Authentication & Authorization](#7-authentication--authorization)
8. [Pricing Engine](#8-pricing-engine)
9. [File Management](#9-file-management)
10. [PrivatBank Integration](#10-privatbank-integration)
11. [Queue & Background Jobs](#11-queue--background-jobs)
12. [Testing](#12-testing)
13. [Coding Standards](#13-coding-standards)
14. [Deployment](#14-deployment)

---

## 1. System Architecture

### Overview

A server-rendered reactive application built on the **Laravel + Livewire 4** stack. Laravel handles all routing, business logic, and data access. Livewire components provide reactive UI without a separate API layer or client-side routing. There is no public REST API.

```
Browser
  └── Livewire (AJAX component updates / full-page navigation)
        └── Laravel Router
              ├── Controllers → return view('...') with Livewire components
              ├── Livewire Components (server-side reactive state)
              ├── Form Requests (validation)
              ├── Service Layer (business logic)
              ├── Eloquent Models + Observers
              └── Jobs / Queues (async work)
                    ├── PrivatBank polling
                    └── Payment matching
```

### Key Architectural Decisions

| Decision | Choice | Rationale |
|---|---|---|
| No REST API | Livewire | Internal tool; no external consumers; simpler auth (sessions) |
| Money as integers | `bigint` (kopecks) | Eliminates floating-point rounding errors |
| Snapshots over joins | Snapshot fields in `order_items` | Historical integrity independent of catalog changes |
| Stored `print_quantity` | Written on save | Catalog changes don't silently affect old orders |
| Queue driver | Redis | Reliable retry semantics for bank polling jobs |

---

## 2. Project Structure

```
app/
├── Console/
│   └── Commands/
│       └── CreateUser.php
├── Exceptions/
│   └── Handler.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   │   └── AuthController.php
│   │   ├── DesignFilesController.php
│   │   └── PayrollController.php          # CSV export only
│   ├── Middleware/
│   │   ├── EnsureUserHasRole.php
│   │   └── RequirePasswordChange.php
│   └── Requests/
│       ├── Orders/
│       │   ├── StoreOrderRequest.php
│       │   ├── UpdateOrderRequest.php
│       │   └── StoreOrderItemRequest.php
│       └── Admin/
│           ├── StoreUserRequest.php
│           └── StoreProductRequest.php
├── Livewire/
│   ├── Auth/
│   │   └── Login.php
│   ├── Orders/
│   │   ├── OrderList.php
│   │   ├── OrderCreate.php
│   │   ├── OrderEdit.php
│   │   ├── OrderShow.php
│   │   ├── OrderStatusControl.php
│   │   └── Items/
│   │       ├── OrderItemRow.php
│   │       └── CustomItemForm.php
│   ├── Admin/
│   │   ├── Users/
│   │   │   ├── UserList.php
│   │   │   └── UserForm.php
│   │   ├── Products/
│   │   │   ├── ProductList.php
│   │   │   └── ProductForm.php
│   │   ├── Papers/
│   │   ├── Formats/
│   │   ├── TemplateServices/
│   │   └── CustomServices/
│   ├── Payments/
│   │   └── PaymentList.php
│   ├── SendPreparation/
│   │   └── SendPreparationList.php
│   ├── Payroll/
│   │   └── PayrollReport.php
│   └── Profile/
│       └── EditProfile.php
├── Models/
│   ├── User.php
│   ├── Client.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── CustomItemDetail.php
│   ├── CustomItemService.php
│   ├── DesignFile.php
│   ├── Product.php
│   ├── TemplateService.php
│   ├── CustomService.php
│   ├── CustomServicePrice.php
│   ├── Format.php
│   ├── Paper.php
│   ├── BankTransaction.php
│   ├── Payment.php
│   ├── DesignerPayroll.php
│   └── OrderLog.php
├── Observers/
│   └── OrderObserver.php
├── Policies/
│   ├── OrderPolicy.php
│   ├── OrderItemPolicy.php
│   └── DesignFilePolicy.php
├── Services/
│   ├── Pricing/
│   │   ├── PricingService.php
│   │   ├── Contracts/
│   │   │   └── PricingModelInterface.php
│   │   └── Models/
│   │       ├── PerSizePricingModel.php
│   │       ├── TwoSidedPricingModel.php
│   │       ├── Sra3SheetPricingModel.php
│   │       └── PerUnitPricingModel.php
│   ├── OrderTotalService.php
│   ├── PaymentMatchingService.php
│   └── PrivatBankImportService.php
├── Jobs/
│   ├── PollPrivatBankTransactions.php
│   └── MatchBankTransactions.php
├── Casts/
│   └── MoneyCast.php
└── Support/
    └── Money.php

resources/
├── views/
│   ├── layouts/
│   │   └── app.blade.php
│   ├── livewire/
│   │   ├── auth/
│   │   │   └── login.blade.php
│   │   ├── orders/
│   │   │   ├── order-list.blade.php
│   │   │   ├── order-create.blade.php
│   │   │   ├── order-edit.blade.php
│   │   │   ├── order-show.blade.php
│   │   │   ├── order-status-control.blade.php
│   │   │   └── items/
│   │   │       ├── order-item-row.blade.php
│   │   │       └── custom-item-form.blade.php
│   │   ├── admin/
│   │   │   ├── users/
│   │   │   ├── products/
│   │   │   ├── papers/
│   │   │   ├── formats/
│   │   │   └── custom-services/
│   │   ├── payments/
│   │   │   └── payment-list.blade.php
│   │   ├── send-preparation/
│   │   │   └── send-preparation-list.blade.php
│   │   ├── payroll/
│   │   │   └── payroll-report.blade.php
│   │   └── profile/
│   │       └── edit-profile.blade.php
│   └── components/
│       └── money-input.blade.php
└── css/
    └── app.css
```

---

## 3. Environment & Infrastructure

### Docker Compose (local)

```yaml
# docker-compose.yml
services:
  app:
    build: .
    volumes:
      - .:/var/www/html
    depends_on: [db, redis]

  nginx:
    image: nginx:alpine
    ports:
      - "8080:80"
    volumes:
      - .:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf

  db:
    image: mysql:8.0          # or postgres:15
    environment:
      MYSQL_DATABASE: crm_printing
      MYSQL_ROOT_PASSWORD: secret
    volumes:
      - db_data:/var/lib/mysql

  redis:
    image: redis:7-alpine

  queue:
    build: .
    command: php artisan queue:work --tries=3 --backoff=60
    depends_on: [app, redis]

  scheduler:
    build: .
    command: >
      sh -c "while true; do php artisan schedule:run; sleep 60; done"
    depends_on: [app]
```

### Dockerfile

```dockerfile
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    git curl libpng-dev libzip-dev zip unzip nodejs npm

RUN docker-php-ext-install pdo pdo_mysql zip gd

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader
RUN npm ci && npm run build
```

### Required Environment Variables

```dotenv
APP_NAME="CRM Printing"
APP_ENV=local
APP_KEY=
APP_URL=http://localhost:8080

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=crm_printing
DB_USERNAME=root
DB_PASSWORD=secret

CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=redis
REDIS_PORT=6379

FILESYSTEM_DISK=local       # or s3
AWS_BUCKET=                 # if s3

PRIVATBANK_MERCHANT_ID=
PRIVATBANK_MERCHANT_PASSWORD=
PRIVATBANK_ACCOUNT_NUMBER=
PRIVATBANK_POLL_INTERVAL_MINUTES=15
```

---

## 4. Database

### Engine

MySQL 8.0+ or PostgreSQL 15+. All migrations are written to be compatible with both.

### Conventions

- Primary keys: `bigint unsigned` auto-increment.
- Foreign keys: named `{table}_{column}_foreign`, cascading delete only where logically safe (e.g. `design_files` → `order_items`). Orders and catalog items use `restrict` or `set null`.
- Timestamps: all tables have `created_at` / `updated_at`. Soft-deletable tables also have `deleted_at` or `archived_at`.
- Money fields: `bigint unsigned` (kopecks). Never `decimal` or `float`.
- Enums: stored as `varchar` with application-level validation. Avoids painful MySQL enum migrations.

### Indexes

```sql
-- orders
INDEX idx_orders_status (status)
INDEX idx_orders_payment_status (payment_status)
INDEX idx_orders_manager_id (manager_id)
INDEX idx_orders_deadline (deadline)

-- order_items
INDEX idx_order_items_order_id (order_id)
INDEX idx_order_items_type (type)

-- bank_transactions
UNIQUE idx_bank_transactions_external_id (external_id)
INDEX idx_bank_transactions_is_processed (is_processed)

-- order_logs
INDEX idx_order_logs_order_id (order_id)
INDEX idx_order_logs_created_at (created_at)
```

### Migration Strategy

- One migration per table on initial creation.
- Subsequent changes: separate `alter_*` migration files. Never modify existing migration files after they have been run in any environment.
- Seed data (formats, default papers, admin user) lives in `DatabaseSeeder` using dedicated Seeder classes.

---

## 5. Backend — Laravel

### Routing

```php
// routes/web.php

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated
Route::middleware(['auth', 'password.change'])->group(function () {

    // Orders (Manager + Admin)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('orders', fn () => view('livewire.orders.order-list'))->name('orders.index');
        Route::get('orders/create', fn () => view('livewire.orders.order-create'))->name('orders.create');
        Route::get('orders/{order}', fn (Order $order) => view('livewire.orders.order-show', compact('order')))->name('orders.show');
        Route::get('orders/{order}/edit', fn (Order $order) => view('livewire.orders.order-edit', compact('order')))->name('orders.edit');
    });

    // Designer — restricted order access
    Route::middleware('role:designer')
        ->get('my-orders', fn () => view('livewire.orders.order-list', ['scope' => 'assigned']))
        ->name('orders.my');

    // Shared (all roles)
    Route::post('design-files', [DesignFilesController::class, 'store']);
    Route::delete('design-files/{file}', [DesignFilesController::class, 'destroy']);
    Route::get('design-files/{file}/download', [DesignFilesController::class, 'download']);
    Route::get('profile', fn () => view('livewire.profile.edit-profile'))->name('profile.edit');

    // Admin only
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', fn () => view('livewire.admin.users.user-list'))->name('users.index');
        Route::get('products', fn () => view('livewire.admin.products.product-list'))->name('products.index');
        Route::get('papers', fn () => view('livewire.admin.papers.paper-list'))->name('papers.index');
        Route::get('formats', fn () => view('livewire.admin.formats.format-list'))->name('formats.index');
        Route::get('template-services', fn () => view('livewire.admin.template-services.service-list'))->name('template-services.index');
        Route::get('custom-services', fn () => view('livewire.admin.custom-services.service-list'))->name('custom-services.index');
        Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('payroll/export', [PayrollController::class, 'export'])->name('payroll.export');
    });

    // Send preparation (Manager + Admin)
    Route::middleware('role:admin,manager')
        ->get('send-preparation', fn () => view('livewire.send-preparation.send-preparation-list'))
        ->name('send-preparation.index');
});
```

### Service Layer

Business logic lives in `app/Services/`, never in controllers or components.

**`PricingService`** — calculates `price_calculated` for a custom order item:

```php
class PricingService
{
    public function calculateCustomItem(CustomItemDetail $detail): int
    {
        $paperCost  = $this->calculatePaperCost($detail);
        $servicesCost = $this->calculateServicesCost($detail);
        return $paperCost + $servicesCost;
    }

    private function calculatePaperCost(CustomItemDetail $detail): int
    {
        $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet);
        return $sheets * $detail->paper->price_per_sheet;
    }

    private function calculateServicesCost(CustomItemDetail $detail): int
    {
        return $detail->customItemServices->sum(function (CustomItemService $s) use ($detail) {
            return $this->resolveModel($s->pricing_model_snapshot)
                ->calculate($s, $detail);
        });
    }

    private function resolveModel(string $model): PricingModelInterface
    {
        return match ($model) {
            'per_size'    => new PerSizePricingModel(),
            'two_sided'   => new TwoSidedPricingModel(),
            'sra3_sheet'  => new Sra3SheetPricingModel(),
            'per_unit'    => new PerUnitPricingModel(),
            default       => throw new \InvalidArgumentException("Unknown pricing model: $model"),
        };
    }
}
```

**`PricingModelInterface`**:

```php
interface PricingModelInterface
{
    // Returns cost in kopecks
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int;
}
```

**`OrderTotalService`** — recalculates `orders.total_calculated`:

```php
class OrderTotalService
{
    public function recalculate(Order $order): void
    {
        $itemsTotal = $order->items->sum(fn($item) =>
            $item->price_override ?? $item->price_calculated
        );

        $paperDeliveryCost = $this->calculatePaperDeliveryCost($order);

        $order->total_calculated = $itemsTotal + $paperDeliveryCost;
        $order->save();
    }

    private function calculatePaperDeliveryCost(Order $order): int
    {
        // Deduplicated: one delivery cost per unique paper per order
        return $order->items
            ->filter(fn($i) => $i->type === 'custom')
            ->map(fn($i) => $i->customItemDetail?->paper_id)
            ->filter()
            ->unique()
            ->sum(fn($paperId) => Paper::find($paperId)?->delivery_cost ?? 0);
    }
}
```

### Eloquent Models

Key conventions:

```php
// app/Models/Order.php
class Order extends Model
{
    use SoftDeletes;

    protected $casts = [
        'total_calculated' => MoneyCast::class,
        'total_override'   => MoneyCast::class,
        'deadline'         => 'date',
    ];

    // Effective total (override takes priority)
    public function getEffectiveTotalAttribute(): int
    {
        return $this->getRawOriginal('total_override')
            ?? $this->getRawOriginal('total_calculated');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->latest();
    }
}
```

### Observers

```php
// app/Observers/OrderObserver.php
class OrderObserver
{
    public function updated(Order $order): void
    {
        $changed = $order->getDirty();
        $original = $order->getOriginal();

        foreach ($changed as $field => $newValue) {
            OrderLog::create([
                'order_id'     => $order->id,
                'user_id'      => Auth::id(),
                'field_changed'=> $field,
                'old_value'    => $original[$field] ?? null,
                'new_value'    => $newValue,
            ]);
        }
    }
}
```

Register in `AppServiceProvider::boot()`:

```php
Order::observe(OrderObserver::class);
```

---

## 6. Frontend — Livewire 4

### Component Conventions

Each interactive page or section is a full-page or nested Livewire component. Components hold their own reactive state as public properties and expose actions as public methods. Alpine.js handles purely client-side interactions (dropdown toggles, drag handles, instant field feedback before a server round-trip).

```
app/Livewire/Orders/OrderList.php   ← reactive state + actions
resources/views/livewire/orders/order-list.blade.php  ← Blade + Flux UI + Alpine
```

### Full-Page Component Example

```php
// app/Livewire/Orders/OrderList.php
namespace App\Livewire\Orders;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Order;

class OrderList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $paymentStatusFilter = '';
    public string $sortBy = 'created_at';
    public string $sortDir = 'desc';

    protected $queryString = ['search', 'statusFilter', 'paymentStatusFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): \Illuminate\View\View
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->with(['client', 'manager'])
            ->when($this->search, fn($q) =>
                $q->where('number', 'like', "%{$this->search}%")
                  ->orWhereHas('client', fn($c) => $c->where('name', 'like', "%{$this->search}%"))
            )
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->paymentStatusFilter, fn($q) => $q->where('payment_status', $this->paymentStatusFilter))
            ->orderBy($this->sortBy, $this->sortDir)
            ->paginate(25);

        return view('livewire.orders.order-list', compact('orders'));
    }
}
```

### Custom Item Form with Reactive Pricing

The `CustomItemForm` component reflects price changes instantly when the manager changes quantity, format, paper, or services. The server recalculates and pushes the updated value back:

```php
// app/Livewire/Orders/Items/CustomItemForm.php
namespace App\Livewire\Orders\Items;

use Livewire\Component;
use App\Models\OrderItem;
use App\Services\Pricing\PricingService;
use App\Services\OrderTotalService;

class CustomItemForm extends Component
{
    public OrderItem $item;

    public int $actualQuantity;
    public ?int $formatId = null;
    public ?int $paperId = null;
    public array $selectedServiceIds = [];
    public ?int $priceOverride = null;

    public int $priceCalculated = 0;

    public function mount(OrderItem $item): void
    {
        $this->item            = $item;
        $detail                = $item->customItemDetail;
        $this->actualQuantity  = $detail->actual_quantity;
        $this->formatId        = $detail->format_id;
        $this->paperId         = $detail->paper_id;
        $this->selectedServiceIds = $detail->customItemServices->pluck('custom_service_id')->toArray();
        $this->priceOverride   = $item->price_override;
        $this->priceCalculated = $item->price_calculated;
    }

    public function recalculate(): void
    {
        $this->priceCalculated = app(PricingService::class)
            ->previewPrice($this->actualQuantity, $this->formatId, $this->paperId, $this->selectedServiceIds);
    }

    public function save(): void
    {
        $this->authorize('update', $this->item->order);

        $this->validate([
            'actualQuantity'     => 'required|integer|min:1',
            'formatId'           => 'required|exists:formats,id',
            'paperId'            => 'required|exists:papers,id',
            'selectedServiceIds' => 'array',
            'priceOverride'      => 'nullable|integer|min:0',
        ]);

        // Persist, recalculate, update order total
        app(PricingService::class)->updateCustomItem(
            $this->item, $this->actualQuantity, $this->formatId,
            $this->paperId, $this->selectedServiceIds
        );
        $this->item->update(['price_override' => $this->priceOverride]);
        app(OrderTotalService::class)->recalculate($this->item->order);

        $this->priceCalculated = $this->item->fresh()->price_calculated;
        $this->dispatch('item-saved');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.orders.items.custom-item-form', [
            'formats'  => \App\Models\Format::active()->get(),
            'papers'   => \App\Models\Paper::active()->get(),
            'services' => \App\Models\CustomService::active()->get(),
        ]);
    }
}
```

Reactive pricing in the Blade view uses `wire:change` to trigger `recalculate` without a full save round-trip:

```blade
{{-- resources/views/livewire/orders/items/custom-item-form.blade.php --}}
<div>
    <flux:input wire:model="actualQuantity" wire:change="recalculate" label="Quantity" type="number" />

    <flux:select wire:model="formatId" wire:change="recalculate" label="Format">
        @foreach ($formats as $format)
            <flux:option value="{{ $format->id }}">{{ $format->name }}</flux:option>
        @endforeach
    </flux:select>

    <flux:select wire:model="paperId" wire:change="recalculate" label="Paper">
        @foreach ($papers as $paper)
            <flux:option value="{{ $paper->id }}">{{ $paper->name }}</flux:option>
        @endforeach
    </flux:select>

    <div class="text-sm text-gray-500">
        Calculated: <x-money :kopecks="$priceCalculated" />
    </div>

    <flux:input wire:model="priceOverride" label="Price override (kopecks)" type="number" />

    <flux:button wire:click="save" variant="primary">Save</flux:button>
</div>
```

### Money Handling

Money is always stored and passed as kopeck integers. A Blade component handles display:

```blade
{{-- resources/views/components/money.blade.php --}}
@props(['kopecks'])
<span>{{ number_format($kopecks / 100, 2, '.', ' ') }} ₴</span>
```

A reusable `money-input` component accepts UAH input and converts to kopecks on change via Alpine.js:

```blade
{{-- resources/views/components/money-input.blade.php --}}
@props(['wire', 'label' => ''])
<div
    x-data="{
        kopecks: @entangle($attributes->wire('model')),
        get uah() { return this.kopecks !== null ? (this.kopecks / 100).toFixed(2) : '' },
        set uah(val) { this.kopecks = val ? Math.round(parseFloat(val) * 100) : null }
    }"
>
    <flux:input x-model="uah" type="number" step="0.01" :label="$label">
        <x-slot name="suffix">₴</x-slot>
    </flux:input>
</div>
```

### Item Drag-and-Drop Sort Order

Sort order is managed client-side with Alpine.js / SortableJS and committed on drop via a Livewire event:

```blade
<div
    x-data="{ sortable: null }"
    x-init="
        sortable = Sortable.create($el, {
            handle: '.drag-handle',
            onEnd: (e) => $wire.reorder(e.oldIndex, e.newIndex)
        })
    "
>
    @foreach ($order->items as $item)
        <livewire:orders.items.order-item-row :item="$item" :key="$item->id" />
    @endforeach
</div>
```

---

## 7. Authentication & Authorization

### Middleware Stack

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $m) {
    $m->alias([
        'role'            => EnsureUserHasRole::class,
        'password.change' => RequirePasswordChange::class,
    ]);
})
```

### Role Middleware

```php
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!in_array($request->user()?->role, $roles, true)) {
            abort(403);
        }
        return $next($request);
    }
}
```

### Policies

```php
// app/Policies/OrderPolicy.php
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager']);
    }

    public function view(User $user, Order $order): bool
    {
        return match ($user->role) {
            'admin', 'manager' => true,
            'designer'         => $order->items()
                ->whereHas('customItemDetail', fn($q) => $q->where('designer_id', $user->id))
                ->exists(),
            default            => false,
        };
    }

    public function update(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager']);
    }

    public function delete(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager'])
            && $order->status === 'draft';
    }

    public function overridePrice(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager']);
    }
}
```

---

## 8. Pricing Engine

### Print Quantity Calculation

```php
// Called whenever actual_quantity, format, or paper changes
public function computePrintQuantity(int $actualQty, int $unitsPerSheet): int
{
    return (int) ceil($actualQty / $unitsPerSheet) * $unitsPerSheet;
}
```

### Pricing Model Implementations

```php
// PerSizePricingModel: price_for_format × print_quantity
class PerSizePricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        return $service->price_snapshot * $detail->print_quantity;
    }
}

// TwoSidedPricingModel: price_for_format_and_side × print_quantity
class TwoSidedPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        return $service->price_snapshot * $detail->print_quantity;
        // price_snapshot already selected for correct side when service was added
    }
}

// Sra3SheetPricingModel: price × number_of_sheets
class Sra3SheetPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet);
        return $service->price_snapshot * $sheets;
    }
}

// PerUnitPricingModel: price × manual_quantity
class PerUnitPricingModel implements PricingModelInterface
{
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int
    {
        return $service->price_snapshot * ($service->manual_quantity ?? 0);
    }
}
```

### Recalculation Flow

```
Manager changes actual_quantity / format / paper / services
  └── wire:change triggers CustomItemForm::recalculate()
        └── PricingService::previewPrice()  → updates $priceCalculated property
              └── Livewire re-renders the price display (< 300ms round-trip)

Manager clicks Save
  └── CustomItemForm::save()
        ├── Saves CustomItemDetail (with new print_quantity snapshot)
        ├── PricingService::updateCustomItem()  → writes price_calculated
        └── OrderTotalService::recalculate()    → writes orders.total_calculated
              └── Livewire dispatches 'item-saved' event → parent component refreshes
```

---

## 9. File Management

### Storage Configuration

```php
// config/filesystems.php
'disks' => [
    'designs' => [
        'driver'     => env('FILESYSTEM_DISK', 'local'),
        'root'       => storage_path('app/designs'),
        'visibility' => 'private',
    ],
],
```

Files are stored at path: `designs/{order_id}/{order_item_id}/{uuid}.{ext}`

### Upload Controller

```php
public function store(StoreDesignFileRequest $request): RedirectResponse
{
    $this->authorize('uploadFile', $request->orderItem());

    $file = $request->file('file');
    $path = $file->storeAs(
        "designs/{$request->order_item_id}",
        Str::uuid() . '.' . $file->getClientOriginalExtension(),
        'designs'
    );

    DesignFile::create([
        'order_item_id' => $request->order_item_id,
        'uploaded_by'   => Auth::id(),
        'original_name' => $file->getClientOriginalName(),
        'path'          => $path,
        'size_bytes'    => $file->getSize(),
    ]);

    return back()->with('success', 'File uploaded.');
}
```

### Download (authenticated)

```php
public function download(DesignFile $file): StreamedResponse
{
    $this->authorize('download', $file);

    return Storage::disk('designs')->download($file->path, $file->original_name);
}
```

### Validation

```php
// StoreDesignFileRequest
public function rules(): array
{
    return [
        'file' => [
            'required', 'file',
            'max:102400',  // 100 MB
            'mimes:pdf,ai,psd,png,jpg,jpeg,tiff,tif,zip',
        ],
        'order_item_id' => ['required', 'exists:order_items,id'],
    ];
}
```

---

## 10. PrivatBank Integration

### Import Job

```php
// app/Jobs/PollPrivatBankTransactions.php
class PollPrivatBankTransactions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function handle(PrivatBankImportService $service): void
    {
        $service->import();
    }
}
```

### Import Service

```php
class PrivatBankImportService
{
    public function import(): void
    {
        $transactions = $this->fetchFromApi();

        foreach ($transactions as $tx) {
            BankTransaction::firstOrCreate(
                ['external_id' => $tx['id']],
                [
                    'amount'           => Money::toKopecks($tx['amount']),
                    'description'      => $tx['description'],
                    'transaction_date' => $tx['date'],
                    'is_processed'     => false,
                ]
            );
        }

        MatchBankTransactions::dispatch();
    }

    private function fetchFromApi(): array
    {
        // Calls PrivatBank corporate merchant API
        // Returns array of raw transaction objects
    }
}
```

### Matching Service

```php
class PaymentMatchingService
{
    public function match(): void
    {
        BankTransaction::where('is_processed', false)->each(function ($tx) {
            $order = $this->findOrder($tx->description);

            if ($order) {
                Payment::create([
                    'order_id'            => $order->id,
                    'bank_transaction_id' => $tx->id,
                    'amount'              => $tx->amount,
                    'payer_description'   => $tx->description,
                    'transaction_date'    => $tx->transaction_date,
                    'is_matched_manually' => false,
                ]);

                $this->updatePaymentStatus($order);
            }

            $tx->update(['is_processed' => true]);
        });
    }

    private function findOrder(string $description): ?Order
    {
        // Extract order number from description using regex
        // Pattern: ORD-YYYY-NNNN
        if (preg_match('/ORD-\d{4}-\d+/i', $description, $matches)) {
            return Order::where('number', strtoupper($matches[0]))->first();
        }
        return null;
    }

    private function updatePaymentStatus(Order $order): void
    {
        $paid  = $order->payments()->sum('amount');
        $total = $order->getRawOriginal('total_override')
               ?? $order->getRawOriginal('total_calculated');

        $order->payment_status = match (true) {
            $paid === 0          => 'unpaid',
            $paid < $total       => 'partial',
            $paid === $total     => 'paid',
            default              => 'overpaid',
        };

        $order->save();
    }
}
```

### Schedule

```php
// routes/console.php
Schedule::job(new PollPrivatBankTransactions())
    ->everyFifteenMinutes()
    ->withoutOverlapping();
```

---

## 11. Queue & Background Jobs

| Job | Trigger | Queue |
|---|---|---|
| `PollPrivatBankTransactions` | Scheduler every 15 min | `bank` |
| `MatchBankTransactions` | Dispatched after import | `bank` |

```php
// config/queue.php — dedicated queue for bank jobs
// Start worker with: php artisan queue:work --queue=bank,default
```

Failed jobs are stored in `failed_jobs` table. Alert: if a bank polling job fails 3 consecutive times, log a critical error (Slack / log channel — TBD).

---

## 12. Testing

### Structure

```
tests/
├── Feature/
│   ├── Auth/
│   │   └── AuthenticationTest.php
│   ├── Orders/
│   │   ├── OrderCrudTest.php
│   │   ├── OrderStatusTransitionTest.php
│   │   └── OrderAccessControlTest.php
│   ├── Pricing/
│   │   ├── PrintQuantityRoundingTest.php
│   │   ├── PerSizePricingTest.php
│   │   ├── TwoSidedPricingTest.php
│   │   ├── Sra3SheetPricingTest.php
│   │   ├── PerUnitPricingTest.php
│   │   └── OrderTotalTest.php
│   ├── Payments/
│   │   ├── PaymentStatusTest.php
│   │   └── PaymentMatchingTest.php
│   └── HistoricalData/
│       └── ArchivedCatalogItemTest.php
└── Unit/
    ├── MoneyCastTest.php
    └── PrintQuantityTest.php
```

### Example: Pricing Test

```php
it('multiplies per-size price by print quantity', function () {
    $format  = Format::factory()->create(['units_per_sra3_sheet' => 8]);
    $paper   = Paper::factory()->create(['price_per_sheet' => 500]); // 5.00 UAH
    $service = CustomService::factory()->create(['pricing_model' => 'per_size']);
    CustomServicePrice::factory()->create([
        'custom_service_id' => $service->id,
        'format_id'         => $format->id,
        'price'             => 200, // 2.00 UAH per unit
    ]);

    $detail = CustomItemDetail::factory()->make([
        'actual_quantity' => 121,
        'print_quantity'  => 128, // ceil(121/8)*8
        'units_per_sheet' => 8,
        'format_id'       => $format->id,
        'paper_id'        => $paper->id,
    ]);

    $itemService = CustomItemService::factory()->make([
        'pricing_model_snapshot' => 'per_size',
        'price_snapshot'         => 200,
    ]);

    $cost = (new PerSizePricingModel())->calculate($itemService, $detail);

    expect($cost)->toBe(25600); // 2.00 × 128 = 256.00 UAH = 25600 kopecks
});
```

### Example: Access Control Test

```php
it('forbids a designer from viewing an unassigned order', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->create();

    actingAs($designer)
        ->get(route('orders.show', $order))
        ->assertForbidden();
});
```

### Example: Livewire Component Test

```php
it('recalculates price when quantity changes', function () {
    $manager = User::factory()->manager()->create();
    $item    = OrderItem::factory()->custom()->create();

    Livewire::actingAs($manager)
        ->test(CustomItemForm::class, ['item' => $item])
        ->set('actualQuantity', 200)
        ->call('recalculate')
        ->assertSet('priceCalculated', fn ($v) => $v > 0);
});
```

### Example: Historical Data Test

```php
it('renders order correctly after product is archived', function () {
    $product = Product::factory()->create(['name' => 'Business Cards', 'price' => 5000]);
    $order   = Order::factory()
        ->hasItems(1, ['product_id' => $product->id, 'name_snapshot' => 'Business Cards'])
        ->create();

    $product->update(['archived_at' => now()]);

    $manager = User::factory()->manager()->create();

    Livewire::actingAs($manager)
        ->test(OrderShow::class, ['order' => $order])
        ->assertSee('Business Cards')
        ->assertSet('order.items.0.is_archived_snapshot', true);
});
```

---

## 13. Coding Standards

### PHP / Laravel

- PSR-12 code style, enforced by Laravel Pint (`./vendor/bin/pint`).
- Strict types in all files: `declare(strict_types=1);`
- Return types declared on all methods.
- No business logic in controllers or Livewire components — delegate to Services.
- No raw queries — use Eloquent or Query Builder.
- All money arithmetic uses integer operations only. No `(float)` casts on money values in PHP.

### Livewire / Alpine / Blade

- Livewire components hold server state; Alpine.js handles purely client-side interactions (toggling, instant field transformations, drag handles).
- Authorize at the start of every Livewire action that modifies data: `$this->authorize(...)`.
- Validate inside Livewire actions using `$this->validate()`; do not rely on client-side-only validation.
- Money values are always kopeck integers in PHP properties. Use `<x-money>` and `<x-money-input>` Blade components for display and input.
- Do not put business logic inside Blade views or Alpine expressions — keep them in the Livewire component or a Service.
- Prefer `wire:change` for recalculation triggers and `wire:click` for explicit actions; avoid `wire:model.live` on expensive operations.
- Use Flux UI components (`<flux:input>`, `<flux:select>`, `<flux:button>`, etc.) for all form elements and interactive controls.

### Git

- Branch naming: `feature/`, `fix/`, `chore/`
- Commit style: Conventional Commits (`feat:`, `fix:`, `chore:`, `test:`)
- PRs require at least one review before merge to `main`.
- `main` branch is always deployable.

---

## 14. Deployment

### Production Checklist

```bash
# 1. Pull latest code
git pull origin main

# 2. Install dependencies
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 3. Run migrations
php artisan migrate --force

# 4. Clear & rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 5. Restart queue workers
php artisan queue:restart

# 6. Set correct permissions
chown -R www-data:www-data storage bootstrap/cache
```

### Zero-Downtime Consideration

For zero-downtime deployments (future), use `php artisan down --refresh=15` before migrations and `php artisan up` after, or adopt a deployment tool such as Deployer.

### Supervisor (Queue Worker)

```ini
[program:crm-worker]
command=php /var/www/html/artisan queue:work redis --queue=bank,default --tries=3 --backoff=60
autostart=true
autorestart=true
user=www-data
numprocs=2
stdout_logfile=/var/log/crm-worker.log
```
