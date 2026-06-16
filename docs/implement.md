    # implement.md
## Step-by-Step Implementation Guide for Claude Code
### CRM System for Print Production Management

---

## How to Use This File

Feed this file to Claude Code at the start of each session:

```bash
claude --file implement.md
```

Or reference it inline:

```
Read implement.md and implement Phase 1, Step 1.
```

Each step is **atomic** — it has a clear goal, a list of files to create or modify,
and a verification command. Complete steps in order. Do not skip ahead.

---

## Project Context (Read Before Every Session)

```
Stack:      Laravel 13, Livewire 4, Flux UI v2, Alpine.js, Tailwind CSS v4
DB:         MySQL 8 (integer kopecks for all money fields — NO decimal/float)
Auth:       Session-based, no public registration
Queue:      Redis
Storage:    Local disk (private, no public URLs)
Docker:     docker-compose.yml with app / nginx / db / redis / queue / scheduler
Docs:       PRD.md, TSD.md, ARCHITECTURE.md (read if context is needed)
```

**Non-negotiable rules for every generated file:**
- `declare(strict_types=1);` in every PHP file
- All money fields: `bigint` in DB, `int` in PHP, `MoneyCast` on models
- No business logic in controllers or Livewire components — use Services
- No raw queries — Eloquent or Query Builder only
- Authorize at the top of every Livewire action that writes data
- Snapshots written on create, never updated

---

## Phases Overview

| Phase | Scope | Steps |
|---|---|---|
| 1 | Project scaffold, Docker, base Laravel | 1–4 |
| 2 | Database migrations | 5–7 |
| 3 | Models, casts, relationships | 8–9 |
| 4 | Auth, roles, middleware | 10–12 |
| 5 | Admin catalogs | 13–15 |
| 6 | Orders — core CRUD | 16–19 |
| 7 | Order items — product & template service | 20–21 |
| 8 | Custom items & pricing engine | 22–26 |
| 9 | Design files | 27–28 |
| 10 | Payments & PrivatBank integration | 29–32 |
| 11 | Send preparation & payroll | 33–34 |
| 12 | Audit log & observers | 35–36 |
| 13 | Frontend — Livewire shared infrastructure | 37–39 |
| 14 | Frontend — Livewire pages | 40–46 |
| 15 | Tests | 47–52 |
| 16 | Final polish & documentation | 53–55 |

---

## Phase 1 — Project Scaffold

### Step 1 — Laravel Installation & Docker

**Goal:** Runnable Laravel 11 app in Docker.

**Actions:**
```
Create a new Laravel 11 project.
Create docker-compose.yml with services:
  app       — php-fpm 8.4, mounts project root to /var/www/html
  nginx     — alpine, ports 8080:80, serves /var/www/html/public
  db        — mysql:8.0, volume db_data, MYSQL_DATABASE=crm_printing
  redis     — redis:7-alpine, volume redis_data
  queue     — same image as app, command: php artisan queue:work redis
              --queue=bank,default --tries=3 --backoff=60
  scheduler — same image as app, command: sh -c "while true; do
              php artisan schedule:run; sleep 60; done"

Create Dockerfile (php:8.4-fpm-alpine):
  Install: git, curl, libpng-dev, libzip-dev, zip, unzip, nodejs, npm
  Extensions: pdo, pdo_mysql, zip, gd, pcntl, bcmath
  Copy composer from composer:2
  RUN composer install --no-dev --optimize-autoloader
  RUN npm ci && npm run build

Create docker/nginx/default.conf:
  server { listen 80; root /var/www/html/public;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { fastcgi_pass app:9000; include fastcgi_params;
      fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; }
    client_max_body_size 110m; }

Create docker/php/php.ini:
  upload_max_filesize = 105M
  post_max_size = 110M
  memory_limit = 256M
  max_execution_time = 120

Create .env.example with ALL variables listed in Environment section below.
```

**Files to create:**
- `docker-compose.yml`
- `Dockerfile`
- `docker/nginx/default.conf`
- `docker/php/php.ini`
- `.env.example`

**Required .env.example variables:**
```dotenv
APP_NAME="CRM Printing"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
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
SESSION_LIFETIME=120

REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

FILESYSTEM_DISK=local

PRIVATBANK_MERCHANT_ID=
PRIVATBANK_MERCHANT_PASSWORD=
PRIVATBANK_ACCOUNT_NUMBER=
PRIVATBANK_POLL_INTERVAL_MINUTES=15

DESIGNER_RATE_PER_ITEM=0
```

**Verify:**
```bash
cp .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan --version
# Expected: Laravel Framework 11.x.x
docker compose ps
# All 6 containers: running
```

---

### Step 2 — Frontend Scaffold

**Goal:** Livewire 4 + Flux UI v2 + Alpine.js + Tailwind CSS v4 configured and building.

**Actions:**
```
Install Livewire and Flux via Composer:
  composer require livewire/livewire livewire/flux

Install frontend packages:
  npm install tailwindcss @tailwindcss/vite alpinejs

Configure vite.config.js:
  import { defineConfig } from 'vite'
  import laravel from 'laravel-vite-plugin'
  import tailwindcss from '@tailwindcss/vite'
  export default defineConfig({
    plugins: [
      laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
      tailwindcss(),
    ],
  })

Create resources/css/app.css:
  @import 'tailwindcss';
  @import '../../vendor/livewire/flux/dist/flux.css';

Create resources/js/app.js:
  import Alpine from 'alpinejs'
  import { Livewire, Alpine as LivewireAlpine } from '../../vendor/livewire/livewire/dist/livewire.esm'
  Livewire.start()

Create resources/views/layouts/app.blade.php:
  <!DOCTYPE html>
  <html lang="uk">
  <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>{{ config('app.name') }}</title>
      @vite(['resources/css/app.css', 'resources/js/app.js'])
      @fluxStyles
  </head>
  <body>
      <flux:sidebar sticky stashable>
          <!-- navigation — filled in Step 38 -->
      </flux:sidebar>

      <flux:main>
          {{ $slot }}
      </flux:main>

      @fluxScripts
      @livewireScripts
  </body>
  </html>

Create resources/views/layouts/guest.blade.php (login / change-password):
  <!DOCTYPE html>
  <html lang="uk">
  <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>{{ config('app.name') }}</title>
      @vite(['resources/css/app.css', 'resources/js/app.js'])
      @fluxStyles
  </head>
  <body class="min-h-screen flex items-center justify-center bg-zinc-100">
      {{ $slot }}
      @fluxScripts
      @livewireScripts
  </body>
  </html>

Publish Flux assets:
  php artisan flux:publish
```

**Files to create:**
- `vite.config.js`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/guest.blade.php`

**Verify:**
```bash
docker compose exec app npm run build
# Zero errors, assets built
curl http://localhost:8080
# Returns HTML with Tailwind + Flux styles
```

---

### Step 3 — Base Laravel Configuration

**Goal:** Sessions in Redis, private designs disk, Livewire config, logging.

**Actions:**
```
Add 'designs' disk to config/filesystems.php:
  'designs' => [
    'driver'     => 'local',
    'root'       => storage_path('app/designs'),
    'visibility' => 'private',
  ]

Publish Livewire config (optional, for customisation):
  php artisan livewire:publish --config

Update config/logging.php default channel to 'daily' with 14-day retention.

Add SESSION_DRIVER=redis, CACHE_DRIVER=redis, QUEUE_CONNECTION=redis to .env.

Create storage/app/designs/.gitkeep to ensure directory exists in repo.
Add storage/app/designs/* to .gitignore (keep .gitkeep).
```

**Files to create/modify:**
- `bootstrap/app.php`
- `config/filesystems.php`
- `config/logging.php`
- `storage/app/designs/.gitkeep`

**Verify:**
```bash
docker compose exec app php artisan config:cache
# No errors
docker compose exec app php artisan livewire:list
# No errors (Livewire discovered)
```

---

### Step 4 — Artisan Command: user:create

**Goal:** CLI tool to bootstrap the first admin user without UI.

**Actions:**
```
Create app/Console/Commands/CreateUser.php:
  Signature: user:create {name : Full name} {email : Email address}
             {role : Role (admin|manager|designer)}
  Validate role in ['admin','manager','designer'] → error and exit if invalid.
  Validate email not already taken → error and exit if taken.
  $password = Str::password(12)
  User::create([
    'name'                => $this->argument('name'),
    'email'               => $this->argument('email'),
    'role'                => $this->argument('role'),
    'password'            => Hash::make($password),
    'must_change_password'=> true,
  ])
  $this->info("Created: {$user->email}")
  $this->warn("Temporary password: {$password}")
  $this->comment("User must change password on first login.")
```

**Files to create:**
- `app/Console/Commands/CreateUser.php`

**Verify:**
```bash
docker compose exec app php artisan user:create "Admin User" admin@crm.local admin
# Outputs email + temporary password
docker compose exec app php artisan user:create "Admin" admin@crm.local admin
# Error: email already taken
docker compose exec app php artisan user:create "Test" t@t.com superadmin
# Error: invalid role
```

---

## Phase 2 — Database Migrations

### Step 5 — Catalog Migrations

**Goal:** All catalog tables in correct dependency order.

**Actions:**
```
Create migrations in this exact order (one file per table):

1. create_users_table
   id bigint PK, name varchar(255), email varchar(255) unique,
   password varchar(255), role varchar(20),
   must_change_password bool default false,
   deleted_at timestamp null, timestamps

2. create_clients_table
   id bigint PK, name varchar(255), phone varchar(50) null,
   email varchar(255) null, company varchar(255) null, timestamps

3. create_formats_table
   id bigint PK, name varchar(100), width_mm int unsigned,
   height_mm int unsigned, units_per_sra3_sheet int unsigned,
   is_active bool default true, archived_at timestamp null, timestamps

4. create_papers_table
   id bigint PK, name varchar(255), weight_gsm varchar(20) null,
   price_per_sheet bigint unsigned default 0,
   delivery_cost bigint unsigned default 0,
   is_active bool default true, archived_at timestamp null, timestamps

5. create_products_table
   id bigint PK, name varchar(255), sku varchar(100) null unique,
   price bigint unsigned default 0,
   is_active bool default true, archived_at timestamp null, timestamps

6. create_template_services_table
   id bigint PK, name varchar(255), price bigint unsigned default 0,
   is_active bool default true, archived_at timestamp null, timestamps

7. create_custom_services_table
   id bigint PK, name varchar(255),
   pricing_model varchar(20) [per_size|two_sided|sra3_sheet|per_unit],
   is_default bool default false,
   include_in_description bool default false,
   is_active bool default true, archived_at timestamp null, timestamps

8. create_custom_service_prices_table
   id bigint PK,
   custom_service_id bigint FK → custom_services (cascade delete),
   format_id bigint FK → formats (restrict),
   side varchar(10) null [long|short|null],
   price bigint unsigned,
   timestamps
   UNIQUE(custom_service_id, format_id, side)

CRITICAL: All money columns are bigint unsigned. Never decimal. Never float.
CRITICAL: Catalog tables use archived_at (nullable timestamp), NOT deleted_at.
```

**Verify:**
```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:status
# All 8 migrations: Ran
docker compose exec db mysql -uroot -psecret crm_printing \
  -e "SHOW COLUMNS FROM papers LIKE 'price_per_sheet';"
# Type: bigint unsigned
```

---

### Step 6 — Order Migrations

**Goal:** Orders and all child tables.

**Actions:**
```
Create migrations in this order:

1. create_orders_table
   id bigint PK,
   number varchar(20) unique,
   manager_id bigint FK → users (restrict),
   client_id bigint null FK → clients (set null),
   status varchar(20) default 'draft',
   payment_status varchar(20) default 'unpaid',
   total_calculated bigint unsigned default 0,
   total_override bigint unsigned null,
   delivery_type varchar(20) null,
   ttn varchar(100) null,
   client_description text null,
   internal_notes text null,
   deadline date null,
   deleted_at timestamp null,
   timestamps
   INDEX: status, payment_status, manager_id, deadline

2. create_order_items_table
   id bigint PK,
   order_id bigint FK → orders (cascade delete),
   type varchar(20) [product|template_service|custom],
   product_id bigint null FK → products (set null),
   template_service_id bigint null FK → template_services (set null),
   name_snapshot varchar(255),
   quantity int unsigned default 1,
   price_calculated bigint unsigned default 0,
   price_override bigint unsigned null,
   is_archived_snapshot bool default false,
   sort_order int unsigned default 0,
   timestamps
   INDEX: order_id, type

3. create_custom_item_details_table
   id bigint PK,
   order_item_id bigint unique FK → order_items (cascade delete),
   format_id bigint null FK → formats (set null),
   paper_id bigint null FK → papers (set null),
   actual_quantity int unsigned,
   print_quantity int unsigned,
   units_per_sheet int unsigned,
   designer_id bigint null FK → users (set null),
   paper_delivery_cost bigint unsigned default 0,
   client_description text null,
   timestamps

4. create_custom_item_services_table
   id bigint PK,
   order_item_id bigint FK → order_items (cascade delete),
   custom_service_id bigint null FK → custom_services (set null),
   service_name_snapshot varchar(255),
   pricing_model_snapshot varchar(20),
   price_snapshot bigint unsigned,
   manual_quantity int unsigned null,
   calculated_cost bigint unsigned default 0,
   include_in_description bool default false,
   timestamps

5. create_design_files_table
   id bigint PK,
   order_item_id bigint FK → order_items (cascade delete),
   uploaded_by bigint FK → users (restrict),
   original_name varchar(255),
   path varchar(500),
   size_bytes bigint unsigned,
   timestamps
```

**Verify:**
```bash
docker compose exec app php artisan migrate
# No foreign key constraint errors
docker compose exec db mysql -uroot -psecret crm_printing \
  -e "SELECT TABLE_NAME FROM information_schema.TABLES \
      WHERE TABLE_SCHEMA='crm_printing';" | sort
# Shows all 13 tables so far
```

---

### Step 7 — Payment & Supporting Migrations

**Goal:** Payments, bank transactions, payroll, audit log.

**Actions:**
```
Create migrations:

1. create_bank_transactions_table
   id bigint PK,
   external_id varchar(255) unique,
   amount bigint unsigned,
   description text null,
   transaction_date date,
   is_processed bool default false,
   timestamps
   INDEX: is_processed, transaction_date

2. create_payments_table
   id bigint PK,
   order_id bigint FK → orders (restrict),
   bank_transaction_id bigint null FK → bank_transactions (set null),
   amount bigint unsigned,
   payer_description text null,
   transaction_date date,
   is_matched_manually bool default false,
   created_by bigint null FK → users (set null),
   timestamps

3. create_designer_payroll_table
   id bigint PK,
   designer_id bigint FK → users (restrict),
   order_item_id bigint FK → order_items (restrict),
   amount bigint unsigned,
   period varchar(7) [format: YYYY-MM],
   timestamps
   UNIQUE(designer_id, order_item_id) — one record per designer per item

4. create_order_logs_table
   id bigint PK,
   order_id bigint FK → orders (cascade delete),
   user_id bigint null FK → users (set null),
   field_changed varchar(100),
   old_value text null,
   new_value text null,
   created_at timestamp  ← only created_at, NO updated_at
   INDEX: order_id, created_at

   Note: In migration use:
     $table->timestamp('created_at')->useCurrent();
     (no $table->timestamps() — this adds updated_at which we don't want)
```

**Verify:**
```bash
docker compose exec app php artisan migrate
docker compose exec db mysql -uroot -psecret crm_printing \
  -e "SELECT TABLE_NAME FROM information_schema.TABLES \
      WHERE TABLE_SCHEMA='crm_printing';"
# All 17 tables present
docker compose exec db mysql -uroot -psecret crm_printing \
  -e "SHOW COLUMNS FROM order_logs;"
# Columns: id, order_id, user_id, field_changed, old_value, new_value, created_at
# NO updated_at column
```

---

## Phase 3 — Models

### Step 8 — Money Cast, Helper & Catalog Models

**Goal:** MoneyCast, Money helper, all catalog Eloquent models.

**Actions:**
```
Create app/Casts/MoneyCast.php:
  implements CastsAttributes
  get($model, $key, $value, $attributes): float
    return round($value / 100, 2)  ← kopecks → UAH float for JSON serialization
  set($model, $key, $value, $attributes): int
    return (int) round((float) $value * 100)  ← UAH input → kopecks

Create app/Support/Money.php:
  static toKopecks(float|string|int $amount): int
    return (int) round((float) $amount * 100)
  static format(int $kopecks): string
    return number_format($kopecks / 100, 2, '.', ' ')

Create app/Models/User.php (replace default):
  use SoftDeletes
  fillable: name, email, password, role, must_change_password
  hidden: password, remember_token
  casts: must_change_password → boolean, deleted_at → datetime
  hasMany: orders (FK manager_id), designerPayroll
  scopeActive: whereNull('deleted_at')
  scopeDesigners: where('role', 'designer')
  scopeStaff: whereIn('role', ['admin','manager'])

Create app/Models/Client.php:
  fillable: name, phone, email, company
  hasMany: orders

Create app/Models/Format.php:
  fillable: name, width_mm, height_mm, units_per_sra3_sheet, is_active, archived_at
  casts: is_active → boolean, archived_at → datetime
  hasMany: customServicePrices, customItemDetails
  scopeActive: whereNull('archived_at')

Create app/Models/Paper.php:
  fillable: name, weight_gsm, price_per_sheet, delivery_cost, is_active, archived_at
  casts: price_per_sheet → MoneyCast, delivery_cost → MoneyCast,
         is_active → boolean, archived_at → datetime
  hasMany: customItemDetails
  scopeActive: whereNull('archived_at')

Create app/Models/Product.php:
  fillable: name, sku, price, is_active, archived_at
  casts: price → MoneyCast, is_active → boolean, archived_at → datetime
  hasMany: orderItems
  scopeActive: whereNull('archived_at')

Create app/Models/TemplateService.php:
  fillable: name, price, is_active, archived_at
  casts: price → MoneyCast, is_active → boolean, archived_at → datetime
  scopeActive: whereNull('archived_at')

Create app/Models/CustomService.php:
  fillable: name, pricing_model, is_default, include_in_description, is_active, archived_at
  casts: is_default → boolean, include_in_description → boolean,
         is_active → boolean, archived_at → datetime
  hasMany: prices (CustomServicePrice), customItemServices
  scopeActive: whereNull('archived_at')
  scopeDefault: where('is_default', true)

Create app/Models/CustomServicePrice.php:
  fillable: custom_service_id, format_id, side, price
  casts: price → MoneyCast
  belongsTo: customService (CustomService), format (Format)
```

**Files to create:**
- `app/Casts/MoneyCast.php`
- `app/Support/Money.php`
- `app/Models/User.php`
- `app/Models/Client.php`
- `app/Models/Format.php`
- `app/Models/Paper.php`
- `app/Models/Product.php`
- `app/Models/TemplateService.php`
- `app/Models/CustomService.php`
- `app/Models/CustomServicePrice.php`

**Verify:**
```bash
docker compose exec app php artisan tinker
>>> App\Models\Product::factory()->create(['price' => 5000])
>>> App\Models\Product::first()->price          // → 50.0 (via MoneyCast)
>>> App\Models\Product::first()->getRawOriginal('price')  // → 5000
>>> App\Support\Money::toKopecks('100.50')      // → 10050
>>> App\Support\Money::format(10050)            // → "100.50"
```

---

### Step 9 — Order Models

**Goal:** All order-related Eloquent models with full relationship tree.

**Actions:**
```
Create app/Models/Order.php:
  use SoftDeletes
  fillable: number, manager_id, client_id, status, payment_status,
            total_calculated, total_override, delivery_type, ttn,
            client_description, internal_notes, deadline
  casts: total_calculated → MoneyCast, total_override → MoneyCast,
         deadline → 'date', deleted_at → datetime
  Accessor getEffectiveTotalAttribute(): int
    return $this->getRawOriginal('total_override')
           ?? $this->getRawOriginal('total_calculated')
  Relationships:
    manager()       → belongsTo(User::class, 'manager_id')
    client()        → belongsTo(Client::class)
    items()         → hasMany(OrderItem::class)->orderBy('sort_order')
    payments()      → hasMany(Payment::class)
    logs()          → hasMany(OrderLog::class)->latest('created_at')
  Scope scopeForUser(Builder $query, User $user): Builder
    if designer: join order_items + custom_item_details WHERE designer_id = user->id

Create app/Models/OrderItem.php:
  fillable: order_id, type, product_id, template_service_id, name_snapshot,
            quantity, price_calculated, price_override, is_archived_snapshot, sort_order
  casts: price_calculated → MoneyCast, price_override → MoneyCast,
         is_archived_snapshot → boolean
  Accessor getEffectivePriceAttribute(): int
    return $this->getRawOriginal('price_override')
           ?? $this->getRawOriginal('price_calculated')
  Relationships:
    order()              → belongsTo(Order::class)
    product()            → belongsTo(Product::class)
    templateService()    → belongsTo(TemplateService::class)
    customItemDetail()   → hasOne(CustomItemDetail::class)
    customItemServices() → hasMany(CustomItemService::class)
    designFiles()        → hasMany(DesignFile::class)

Create app/Models/CustomItemDetail.php:
  fillable: order_item_id, format_id, paper_id, actual_quantity, print_quantity,
            units_per_sheet, designer_id, paper_delivery_cost, client_description
  casts: paper_delivery_cost → MoneyCast
  Relationships:
    orderItem()  → belongsTo(OrderItem::class)
    format()     → belongsTo(Format::class)
    paper()      → belongsTo(Paper::class)
    designer()   → belongsTo(User::class, 'designer_id')
    customItemServices() → through orderItem (hasManyThrough or via orderItem relation)

Create app/Models/CustomItemService.php:
  fillable: order_item_id, custom_service_id, service_name_snapshot,
            pricing_model_snapshot, price_snapshot, manual_quantity,
            calculated_cost, include_in_description
  casts: price_snapshot → MoneyCast, calculated_cost → MoneyCast,
         include_in_description → boolean
  Relationships:
    orderItem()     → belongsTo(OrderItem::class)
    customService() → belongsTo(CustomService::class)

Create app/Models/DesignFile.php:
  fillable: order_item_id, uploaded_by, original_name, path, size_bytes
  Relationships:
    orderItem()  → belongsTo(OrderItem::class)
    uploader()   → belongsTo(User::class, 'uploaded_by')

Create app/Models/BankTransaction.php:
  fillable: external_id, amount, description, transaction_date, is_processed
  casts: amount → MoneyCast, is_processed → boolean, transaction_date → 'date'
  hasMany: payments

Create app/Models/Payment.php:
  fillable: order_id, bank_transaction_id, amount, payer_description,
            transaction_date, is_matched_manually, created_by
  casts: amount → MoneyCast, is_matched_manually → boolean, transaction_date → 'date'
  Relationships:
    order()           → belongsTo(Order::class)
    bankTransaction() → belongsTo(BankTransaction::class)
    createdBy()       → belongsTo(User::class, 'created_by')

Create app/Models/DesignerPayroll.php:
  fillable: designer_id, order_item_id, amount, period
  casts: amount → MoneyCast
  Relationships:
    designer()  → belongsTo(User::class, 'designer_id')
    orderItem() → belongsTo(OrderItem::class)

Create app/Models/OrderLog.php:
  public $timestamps = false
  public const CREATED_AT = 'created_at'
  fillable: order_id, user_id, field_changed, old_value, new_value, created_at
  casts: created_at → datetime
  Relationships:
    order() → belongsTo(Order::class)
    user()  → belongsTo(User::class)
```

**Files to create:**
- `app/Models/Order.php`
- `app/Models/OrderItem.php`
- `app/Models/CustomItemDetail.php`
- `app/Models/CustomItemService.php`
- `app/Models/DesignFile.php`
- `app/Models/BankTransaction.php`
- `app/Models/Payment.php`
- `app/Models/DesignerPayroll.php`
- `app/Models/OrderLog.php`

**Verify:**
```bash
docker compose exec app php artisan tinker
>>> App\Models\Order::with(['items.customItemDetail','items.designFiles','payments','logs'])->get()
# No "Relation not found" or "Column not found" errors
```

---

## Phase 4 — Auth, Roles, Middleware

### Step 10 — Authentication

**Goal:** Login/logout working, session in Redis.

**Actions:**
```
Create app/Http/Controllers/Auth/AuthController.php:

  showLogin(): Response
    if Auth::check() → redirect to route('orders.index')
    return view('livewire.auth.login')

  login(Request $request): RedirectResponse
    $credentials = $request->validate([
      'email'    => ['required','email'],
      'password' => ['required'],
    ])
    if (!Auth::attempt($credentials, $request->boolean('remember')))
      throw ValidationException::withMessages(['email' => __('auth.failed')])
    $request->session()->regenerate()
    return redirect()->intended(route('orders.index'))

  logout(Request $request): RedirectResponse
    Auth::logout()
    $request->session()->invalidate()
    $request->session()->regenerateToken()
    return redirect()->route('login')

Create app/Livewire/Auth/Login.php:
  (full-page Livewire component)
  public string $email = ''
  public string $password = ''
  public bool $remember = false
  action login(): void
    $this->validate(['email' => 'required|email', 'password' => 'required'])
    if (!Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember))
      $this->addError('email', __('auth.failed'))
      return
    session()->regenerate()
    $this->redirect(route('orders.index'), navigate: true)

Create resources/views/livewire/auth/login.blade.php:
  layout('layouts.guest')
  Centered Flux card: app name, email input, password input,
  "Remember me" checkbox, "Sign In" button.
  No registration link, no "forgot password" in v1.

Register routes in routes/web.php:
  Route::middleware('guest'):
    GET  /login  → AuthController::showLogin  name='login'
    POST /login  → AuthController::login
  Route::middleware('auth'):
    POST /logout → AuthController::logout     name='logout'
```

**Files to create:**
- `app/Http/Controllers/Auth/AuthController.php`
- `app/Livewire/Auth/Login.php`
- `resources/views/livewire/auth/login.blade.php`

**Verify:**
```bash
docker compose exec app php artisan user:create "Admin" admin@crm.local admin
# Navigate to http://localhost:8080/login
# Login with credentials → redirect to /orders (will 404 until orders route exists)
# Wrong password → validation error on email field
# GET /register → 404 (route does not exist)
```

---

### Step 11 — Role Middleware & Password Change Gate

**Goal:** Role-based route guards and first-login password change.

**Actions:**
```
Create app/Http/Middleware/EnsureUserHasRole.php:
  handle(Request $request, Closure $next, string ...$roles): Response
    if (!in_array($request->user()?->role, $roles, true))
      abort(403, 'Insufficient permissions.')
    return $next($request)

Create app/Http/Middleware/RequirePasswordChange.php:
  handle(Request $request, Closure $next): Response
    if ($request->user()?->must_change_password
        && !$request->routeIs('password.change','password.update','logout'))
      return redirect()->route('password.change')
        ->with('warning', 'Please set a new password before continuing.')
    return $next($request)

Register in bootstrap/app.php withMiddleware():
  $middleware->alias([
    'role'            => EnsureUserHasRole::class,
    'password.change' => RequirePasswordChange::class,
  ])
  Add both to the web middleware group after 'auth'.

Add to routes/web.php (inside auth + password.change group):
  GET  /password/change  → fn() => view('livewire.auth.change-password')  name='password.change'

Create app/Livewire/Auth/ChangePassword.php:
  public string $newPassword = ''
  public string $newPasswordConfirmation = ''
  action save(): void
    $this->validate([
      'newPassword'             => 'required|min:8|confirmed',
      'newPasswordConfirmation' => 'required',
    ])
    Auth::user()->update(['password' => Hash::make($this->newPassword), 'must_change_password' => false])
    session()->regenerate()
    $this->redirect(route('orders.index'), navigate: true)

Create resources/views/livewire/auth/change-password.blade.php:
  layout('layouts.guest')
  Message: "Welcome! Please set a permanent password."
  new_password input, new_password_confirmation input, "Set Password" button.
  No current password required (must_change_password=true path).
```

**Files to create:**
- `app/Http/Middleware/EnsureUserHasRole.php`
- `app/Http/Middleware/RequirePasswordChange.php`
- `app/Livewire/Auth/ChangePassword.php`
- `resources/views/livewire/auth/change-password.blade.php`

**Verify:**
```bash
# Create fresh user: php artisan user:create "Test" test@crm.local manager
# Login → should redirect to /password/change
# Attempt GET /orders → should redirect back to /password/change
# Set new password → must_change_password becomes false → redirect to /orders
```

---

### Step 12 — Policies & AuthServiceProvider

**Goal:** Fine-grained per-resource authorization.

**Actions:**
```
Create app/Policies/OrderPolicy.php:
  viewAny(User $user): bool
    → in_array($user->role, ['admin','manager'])

  view(User $user, Order $order): bool
    → admin/manager: true
    → designer: $order->items()->whereHas('customItemDetail',
        fn($q) => $q->where('designer_id', $user->id))->exists()

  create(User $user): bool
    → in_array($user->role, ['admin','manager'])

  update(User $user, Order $order): bool
    → in_array($user->role, ['admin','manager'])

  delete(User $user, Order $order): bool
    → in_array($user->role, ['admin','manager'])
       && $order->status === 'draft'

  overridePrice(User $user, Order $order): bool
    → in_array($user->role, ['admin','manager'])

  viewLogs(User $user, Order $order): bool
    → $user->role === 'admin'

  advanceStatus(User $user, Order $order, string $targetStatus): bool
    → admin/manager: any transition
    → designer: only inwork→toprint, and only if assigned to item in order

Create app/Policies/OrderItemPolicy.php:
  view(User $user, OrderItem $item): bool
    → delegate to OrderPolicy::view for item->order

  create/update/delete(User $user, OrderItem $item): bool
    → admin/manager only AND item->is_archived_snapshot === false

Create app/Policies/DesignFilePolicy.php:
  upload(User $user, OrderItem $item): bool
    → admin/manager: true
    → designer: item->customItemDetail?->designer_id === $user->id

  download(User $user, DesignFile $file): bool
    → admin/manager: true
    → designer: file->orderItem->customItemDetail?->designer_id === $user->id

  delete(User $user, DesignFile $file): bool
    → $user->role === 'admin' || $file->uploaded_by === $user->id

Register all policies in AppServiceProvider boot() or via
  AuthServiceProvider (create if not exists):
  $policies = [
    Order::class     => OrderPolicy::class,
    OrderItem::class => OrderItemPolicy::class,
    DesignFile::class=> DesignFilePolicy::class,
  ]
```

**Files to create:**
- `app/Policies/OrderPolicy.php`
- `app/Policies/OrderItemPolicy.php`
- `app/Policies/DesignFilePolicy.php`
- `app/Providers/AuthServiceProvider.php` (if not exists)

**Verify:**
```bash
docker compose exec app php artisan tinker
>>> $designer = App\Models\User::factory()->designer()->create()
>>> $order    = App\Models\Order::factory()->create()
>>> Gate::forUser($designer)->allows('view', $order)  // → false
>>> Gate::forUser($designer)->allows('delete', $order) // → false
```

---

## Phase 5 — Admin Catalogs

### Step 13 — Catalog Controllers & Routes

**Goal:** Full CRUD for all catalog entities, admin-only, with archiving.

**Actions:**
```
Create controllers in app/Http/Controllers/Admin/.
Each controller has: index, create, store, edit, update, archive, restore.

archive(Model $model): RedirectResponse
  $model->update(['archived_at' => now(), 'is_active' => false])
  When archiving a Product/TemplateService/CustomService:
    Also update related OrderItems: set is_archived_snapshot=true
    WHERE product_id=$model->id (or template_service_id)
  return back()->with('success', "{$model->name} archived.")

restore(Model $model): RedirectResponse
  $model->update(['archived_at' => null, 'is_active' => true])
  return back()->with('success', "{$model->name} restored.")

Register ALL catalog routes:
Route::middleware(['auth','password.change','role:admin'])
  ->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', Admin\UsersController::class)
    Route::resource('products', Admin\ProductsController::class)
    Route::post('products/{product}/archive', [ProductsController::class,'archive'])
      ->name('products.archive')
    Route::post('products/{product}/restore', [ProductsController::class,'restore'])
      ->name('products.restore')
    // Same archive/restore pattern for papers, formats, template-services, custom-services
    Route::resource('papers', Admin\PapersController::class)
    Route::resource('formats', Admin\FormatsController::class)
    Route::resource('template-services', Admin\TemplateServicesController::class)
    Route::resource('custom-services', Admin\CustomServicesController::class)
    // Nested prices for custom services
    Route::post('custom-services/{service}/prices',
      [Admin\CustomServicesController::class,'storePrice'])
      ->name('custom-services.prices.store')
    Route::delete('custom-services/{service}/prices/{price}',
      [Admin\CustomServicesController::class,'destroyPrice'])
      ->name('custom-services.prices.destroy')
  })
```

**Files to create:**
- `app/Http/Controllers/Admin/UsersController.php`
- `app/Http/Controllers/Admin/ProductsController.php`
- `app/Http/Controllers/Admin/PapersController.php`
- `app/Http/Controllers/Admin/FormatsController.php`
- `app/Http/Controllers/Admin/TemplateServicesController.php`
- `app/Http/Controllers/Admin/CustomServicesController.php`

---

### Step 14 — Catalog Form Requests

**Goal:** Server-side validation for all catalog inputs.

**Actions:**
```
Create in app/Http/Requests/Admin/:

StoreUserRequest / UpdateUserRequest:
  name: required|string|max:255
  email: required|email|unique:users,email (ignore current on update)
  role: required|in:admin,manager,designer

StoreProductRequest / UpdateProductRequest:
  name: required|string|max:255
  sku: nullable|string|max:100|unique:products,sku (ignore current on update)
  price: required|integer|min:0  ← kopecks from frontend

StorePaperRequest / UpdatePaperRequest:
  name: required|string|max:255
  weight_gsm: nullable|string|max:20
  price_per_sheet: required|integer|min:0
  delivery_cost: required|integer|min:0

StoreFormatRequest / UpdateFormatRequest:
  name: required|string|max:100
  width_mm: required|integer|min:1
  height_mm: required|integer|min:1
  units_per_sra3_sheet: required|integer|min:1

StoreTemplateServiceRequest / UpdateTemplateServiceRequest:
  name: required|string|max:255
  price: required|integer|min:0

StoreCustomServiceRequest / UpdateCustomServiceRequest:
  name: required|string|max:255
  pricing_model: required|in:per_size,two_sided,sra3_sheet,per_unit
  is_default: required|boolean
  include_in_description: required|boolean

StoreCustomServicePriceRequest:
  format_id: required|exists:formats,id
  side: nullable|in:long,short
  price: required|integer|min:0

IMPORTANT: All money inputs arrive as integer kopecks.
The <x-money-input> Blade component (Alpine.js-powered) converts UAH → kopecks before
wire:model or form submission. Do NOT apply toKopecks() in the controller — already kopecks.
```

**Files to create:**
- `app/Http/Requests/Admin/` — two files per entity (Store + Update), one for prices

---

### Step 15 — Catalog Livewire Components

**Goal:** Admin catalog UI with archive/restore support.

**Actions:**
```
For each catalog entity create a pair:
  app/Livewire/Admin/{Entity}/EntityList.php   — table + search + paginate
  app/Livewire/Admin/{Entity}/EntityForm.php   — create / edit modal

Pattern for EntityList (example: ProductList):
  use WithPagination
  public string $search = ''
  public ?int $editingId = null
  action archive(int $id): void → find, update archived_at=now(), is_active=false
  action restore(int $id): void → find, update archived_at=null, is_active=true
  action openForm(?int $id = null): void → sets editingId; dispatches open-modal event
  render(): paginates active+archived, passes to view

Pattern for EntityForm:
  public ?int $modelId = null
  public string $name = ''
  (+ entity-specific fields)
  mount(?int $modelId): void → fills properties if editing
  action save(): void → validate, create or update, dispatch('saved'), reset

Specific fields per entity:
  Users:          name, email, role select
                  On create: show generated temp password after success
  Products:       name, sku, price (<x-money-input>)
  Papers:         name, weight_gsm, price_per_sheet, delivery_cost (both <x-money-input>)
  Formats:        name, width_mm, height_mm, units_per_sra3_sheet
  TemplateServices: name, price (<x-money-input>)
  CustomServices: name, pricing_model select, is_default toggle, include_in_description toggle
                  + nested prices sub-table (format, side, price) managed inline

Catalog list views (Blade):
  <flux:table> for rows
  Archived rows: muted/strikethrough styling
  Archive / Restore buttons call wire:click actions
  Archived rows sorted to bottom

Use <flux:modal> for create/edit forms triggered by openForm().
Use <x-money-input> for all price fields.
```

**Files to create:**
- `app/Livewire/Admin/Users/UserList.php` + `UserForm.php`
- `app/Livewire/Admin/Products/ProductList.php` + `ProductForm.php`
- `app/Livewire/Admin/Papers/PaperList.php` + `PaperForm.php`
- `app/Livewire/Admin/Formats/FormatList.php` + `FormatForm.php`
- `app/Livewire/Admin/TemplateServices/ServiceList.php` + `ServiceForm.php`
- `app/Livewire/Admin/CustomServices/ServiceList.php` + `ServiceForm.php`
- Corresponding `resources/views/livewire/admin/...` Blade views

**Verify:**
```bash
# Login as admin → navigate to /admin/products
# Create "Business Cards" at 50.00 UAH via Flux modal
# Check DB: SELECT price FROM products ORDER BY id DESC LIMIT 1;  → 5000
# Archive the product → is_archived_snapshot set on existing order_items
# Restore → is_active=true, archived_at=null
```

---

## Phase 6 — Orders Core CRUD

### Step 16 — Order Number Generator

**Goal:** Sequential, year-scoped, race-condition-safe order numbers.

**Actions:**
```
Create app/Services/OrderNumberService.php:

  generate(): string
    Use DB::transaction() with SELECT FOR UPDATE:
      $year = now()->year
      $max  = Order::withTrashed()
                ->whereYear('created_at', $year)
                ->lockForUpdate()
                ->max(DB::raw("CAST(SUBSTRING_INDEX(number, '-', -1) AS UNSIGNED)"))
      $next = ($max ?? 0) + 1
      return sprintf('ORD-%d-%04d', $year, $next)

  Bind in AppServiceProvider as singleton:
    $this->app->singleton(OrderNumberService::class)
```

**Files to create:**
- `app/Services/OrderNumberService.php`

**Verify:**
```bash
docker compose exec app php artisan tinker
>>> app(App\Services\OrderNumberService::class)->generate()  // "ORD-2025-0001"
>>> app(App\Services\OrderNumberService::class)->generate()  // "ORD-2025-0002"
# Run concurrently to test race safety (optional but recommended)
```

---

### Step 17 — Orders Controller & Routes

**Goal:** Full order CRUD with correct eager loading.

**Actions:**
```
Create app/Http/Controllers/Orders/OrdersController.php:

  NOTE: OrdersController is thin — it only handles routing to views.
  The filtering, pagination, and form state live in Livewire components (Phase 14).

  index(): Response
    return view('livewire.orders.order-list')

  create(): Response
    return view('livewire.orders.order-create')

  store(StoreOrderRequest $request): RedirectResponse
    $order = Order::create([
      ...$request->validated(),
      'number'     => app(OrderNumberService::class)->generate(),
      'manager_id' => $request->manager_id ?? Auth::id(),
      'status'     => 'draft',
    ])
    return redirect()->route('orders.edit', $order)
                     ->with('success', "Order {$order->number} created.")

  show(Order $order): Response
    $this->authorize('view', $order)
    return view('livewire.orders.order-show', compact('order'))

  edit(Order $order): Response
    $this->authorize('update', $order)
    return view('livewire.orders.order-edit', compact('order'))

  update(UpdateOrderRequest $request, Order $order): RedirectResponse
    $this->authorize('update', $order)
    $order->update($request->validated())
    return back()->with('success', 'Order updated.')

  destroy(Order $order): RedirectResponse
    $this->authorize('delete', $order)
    $order->delete()
    return redirect()->route('orders.index')->with('success', 'Order deleted.')

Create app/Http/Requests/Orders/StoreOrderRequest.php:
  client_id: nullable|exists:clients,id
  manager_id: nullable|exists:users,id
  deadline: nullable|date|after_or_equal:today
  delivery_type: nullable|in:pickup,nova_poshta,courier

Create app/Http/Requests/Orders/UpdateOrderRequest.php:
  Same fields + ttn, client_description, internal_notes, total_override (nullable|integer|min:0)
  total_override authorization: only admin/manager (checked in request authorize())
```

**Files to create:**
- `app/Http/Controllers/Orders/OrdersController.php`
- `app/Http/Requests/Orders/StoreOrderRequest.php`
- `app/Http/Requests/Orders/UpdateOrderRequest.php`

---

### Step 18 — Order Status Controller

**Goal:** Validated status transitions with designer restrictions.

**Actions:**
```
Create app/Http/Controllers/Orders/OrderStatusController.php:

  ALLOWED_TRANSITIONS const:
    'draft'   => ['new']
    'new'     => ['inwork']
    'inwork'  => ['toprint']
    'toprint' => ['tosend']
    'tosend'  => ['sent']
    'any'     => ['draft']  ← admin rollback only

  update(Request $request, Order $order): RedirectResponse
    $this->authorize('advanceStatus', [$order, $request->status])
    $target = $request->validate(['status' => 'required|string'])['status']
    $this->validateTransition($order, $target)

    if ($target === 'new' && $order->items()->count() === 0)
      return back()->withErrors(['status' => 'Order must have at least one item.'])

    if ($target === 'toprint')
      // Warn (non-blocking) if custom items have no design files
      $missingFiles = $order->items()
        ->where('type','custom')
        ->whereDoesntHave('designFiles')
        ->count()
      if ($missingFiles > 0)
        session()->flash('warning', "{$missingFiles} item(s) have no design files.")

    $order->update(['status' => $target])

    if ($target === 'sent')
      app(PayrollService::class)->recordForOrder($order)

    return back()->with('success', "Status updated to {$target}.")

Register:
  Route::patch('orders/{order}/status', [OrderStatusController::class,'update'])
    ->name('orders.status.update')
    ->middleware(['auth','password.change','role:admin,manager,designer'])
```

**Files to create:**
- `app/Http/Controllers/Orders/OrderStatusController.php`

---

### Step 19 — Order Total Service

**Goal:** Precise total calculation with deduplicated paper delivery.

**Actions:**
```
Create app/Services/OrderTotalService.php:

  recalculate(Order $order): void
    $order->loadMissing(['items.customItemDetail.paper'])
    $itemsTotal = $order->items->sum(fn($item) =>
      $item->getRawOriginal('price_override')
      ?? $item->getRawOriginal('price_calculated')
    )
    $paperDelivery = $this->paperDeliveryCost($order)
    $order->total_calculated = $itemsTotal + $paperDelivery
    $order->saveQuietly()  ← saveQuietly to avoid double-logging by Observer
    $this->updatePaymentStatus($order)

  paperDeliveryCost(Order $order): int
    $paperIds = $order->items
      ->filter(fn($i) => $i->type === 'custom')
      ->map(fn($i) => $i->customItemDetail?->paper_id)
      ->filter()
      ->unique()
    return (int) $paperIds->sum(fn($paperId) =>
      Paper::find($paperId)?->getRawOriginal('delivery_cost') ?? 0
    )

  updatePaymentStatus(Order $order): void
    $paid  = (int) $order->payments()->sum('amount')
    $total = (int) ($order->getRawOriginal('total_override')
             ?? $order->getRawOriginal('total_calculated'))
    $status = match(true) {
      $paid === 0     => 'unpaid',
      $paid < $total  => 'partial',
      $paid === $total=> 'paid',
      default         => 'overpaid',
    }
    $order->payment_status = $status
    $order->saveQuietly()
```

**Files to create:**
- `app/Services/OrderTotalService.php`

---

## Phase 7 — Order Items (Product & Template Service)

### Step 20 — Order Items Controller

**Goal:** Add, update, delete, reorder product and template service items.

**Actions:**
```
Create app/Http/Controllers/Orders/OrderItemsController.php:

  store(StoreOrderItemRequest $request, Order $order): RedirectResponse
    $this->authorize('update', $order)
    $type = $request->type

    [$name, $price] = match($type) {
      'product'          => [Product::findOrFail($request->product_id)->name,
                             Product::findOrFail($request->product_id)->getRawOriginal('price')],
      'template_service' => [TemplateService::findOrFail($request->template_service_id)->name,
                             TemplateService::findOrFail($request->template_service_id)->getRawOriginal('price')],
    }

    $isArchived = match($type) {
      'product'          => Product::find($request->product_id)?->archived_at !== null,
      'template_service' => TemplateService::find($request->template_service_id)?->archived_at !== null,
    }

    $item = $order->items()->create([
      'type'                => $type,
      'product_id'          => $request->product_id,
      'template_service_id' => $request->template_service_id,
      'name_snapshot'       => $name,
      'quantity'            => $request->quantity ?? 1,
      'price_calculated'    => $price * ($request->quantity ?? 1),
      'is_archived_snapshot'=> $isArchived,
      'sort_order'          => $order->items()->max('sort_order') + 1,
    ])

    app(OrderTotalService::class)->recalculate($order)
    return back()->with('success', 'Item added.')

  update(UpdateOrderItemRequest $request, Order $order, OrderItem $item): RedirectResponse
    $this->authorize('update', $item)
    if ($item->is_archived_snapshot)
      return back()->withErrors(['item' => 'Archived items cannot be edited.'])

    $qty = $request->quantity ?? $item->quantity
    $item->update([
      'quantity'       => $qty,
      'price_calculated'=> $item->getRawOriginal('price') * $qty,
                         // 'price' here = raw price from snapshot, not MoneyCast
      'price_override' => $request->price_override,
    ])
    app(OrderTotalService::class)->recalculate($order)
    return back()

  destroy(Order $order, OrderItem $item): RedirectResponse
    $this->authorize('delete', $item)
    $item->delete()
    app(OrderTotalService::class)->recalculate($order)
    return back()->with('success', 'Item removed.')

  reorder(Request $request, Order $order): RedirectResponse
    $this->authorize('update', $order)
    $items = $request->validate(['items' => 'required|array',
                                 'items.*.id' => 'required|integer',
                                 'items.*.sort_order' => 'required|integer'])['items']
    foreach ($items as $row)
      OrderItem::where('id',$row['id'])->where('order_id',$order->id)
               ->update(['sort_order' => $row['sort_order']])
    return back()

Create app/Http/Requests/Orders/StoreOrderItemRequest.php:
  type: required|in:product,template_service
  product_id: required_if:type,product|exists:products,id
  template_service_id: required_if:type,template_service|exists:template_services,id
  quantity: nullable|integer|min:1|max:100000
```

**Files to create:**
- `app/Http/Controllers/Orders/OrderItemsController.php`
- `app/Http/Requests/Orders/StoreOrderItemRequest.php`
- `app/Http/Requests/Orders/UpdateOrderItemRequest.php`

---

### Step 21 — Client Inline Create

**Goal:** Add a new client without leaving the order form.

**Actions:**
```
Create app/Http/Controllers/ClientsController.php:
  store(Request $request): JsonResponse
    $this->authorize('create', Order::class)  ← managers/admins only
    $data = $request->validate([
      'name'    => 'required|string|max:255',
      'phone'   => 'nullable|string|max:50',
      'email'   => 'nullable|email|max:255',
      'company' => 'nullable|string|max:255',
    ])
    $client = Client::create($data)
    return response()->json($client->only('id','name','phone','email','company'), 201)

Register: POST /clients → ClientsController::store (returns JSON)

Create app/Livewire/Orders/ClientSelect.php:
  public ?int $selectedClientId = null
  public string $search = ''
  public bool $showCreate = false
  public string $newName = ''
  public string $newPhone = ''
  public array $clients = []
  mount(): void → loads clients from DB
  updatedSearch(): void → filters clients list
  action createClient(): void
    $this->validate(['newName' => 'required|string|max:255', 'newPhone' => 'nullable|string|max:50'])
    $client = Client::create(['name' => $this->newName, 'phone' => $this->newPhone])
    $this->clients[] = $client->only('id','name','phone')
    $this->selectedClientId = $client->id
    $this->showCreate = false
    $this->dispatch('client-selected', id: $client->id)
  action selectClient(int $id): void → sets selectedClientId, dispatches 'client-selected'

Create resources/views/livewire/orders/client-select.blade.php:
  <flux:select> with search for existing clients
  "＋ Add new client" option at bottom
  Inline <flux:modal> for quick-create form (name, phone)
```

**Files to create:**
- `app/Http/Controllers/ClientsController.php`
- `app/Livewire/Orders/ClientSelect.php`
- `resources/views/livewire/orders/client-select.blade.php`

---

## Phase 8 — Custom Items & Pricing Engine

### Step 22 — Pricing Interface & Implementations

**Goal:** Strategy pattern: one class per pricing model.

**Actions:**
```
Create app/Services/Pricing/Contracts/PricingModelInterface.php:
  interface PricingModelInterface {
    /** Returns cost in kopecks (integer). Both inputs are raw kopeck integers. */
    public function calculate(CustomItemService $service, CustomItemDetail $detail): int;
  }

Create app/Services/Pricing/Models/PerSizePricingModel.php:
  public function calculate(...): int {
    return $service->getRawOriginal('price_snapshot') * $detail->print_quantity;
  }

Create app/Services/Pricing/Models/TwoSidedPricingModel.php:
  public function calculate(...): int {
    // price_snapshot already set for correct side when service was added to item
    return $service->getRawOriginal('price_snapshot') * $detail->print_quantity;
  }

Create app/Services/Pricing/Models/Sra3SheetPricingModel.php:
  public function calculate(...): int {
    $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet);
    return $service->getRawOriginal('price_snapshot') * $sheets;
  }

Create app/Services/Pricing/Models/PerUnitPricingModel.php:
  public function calculate(...): int {
    return $service->getRawOriginal('price_snapshot') * ($service->manual_quantity ?? 0);
  }

CRITICAL: Never cast to float in any of these methods.
All arithmetic is integer × integer = integer (kopecks).
```

**Files to create:**
- `app/Services/Pricing/Contracts/PricingModelInterface.php`
- `app/Services/Pricing/Models/PerSizePricingModel.php`
- `app/Services/Pricing/Models/TwoSidedPricingModel.php`
- `app/Services/Pricing/Models/Sra3SheetPricingModel.php`
- `app/Services/Pricing/Models/PerUnitPricingModel.php`

---

### Step 23 — Pricing Service

**Goal:** Orchestrate full custom item price calculation.

**Actions:**
```
Create app/Services/Pricing/PricingService.php:

  computePrintQuantity(int $actualQty, int $unitsPerSheet): int
    return (int) ceil($actualQty / $unitsPerSheet) * $unitsPerSheet

  calculateCustomItem(CustomItemDetail $detail): int
    return $this->calculatePaperCost($detail)
           + $this->calculateServicesCost($detail)

  calculatePaperCost(CustomItemDetail $detail): int
    $detail->loadMissing('paper')
    $sheets = (int) ceil($detail->print_quantity / $detail->units_per_sheet)
    return $sheets * (int) ($detail->paper?->getRawOriginal('price_per_sheet') ?? 0)

  calculateServicesCost(CustomItemDetail $detail): int
    $detail->loadMissing('orderItem.customItemServices')
    return (int) $detail->orderItem->customItemServices->sum(fn($s) =>
      $this->resolveModel($s->pricing_model_snapshot)->calculate($s, $detail)
    )

  resolveModel(string $model): PricingModelInterface
    return match($model) {
      'per_size'   => new PerSizePricingModel(),
      'two_sided'  => new TwoSidedPricingModel(),
      'sra3_sheet' => new Sra3SheetPricingModel(),
      'per_unit'   => new PerUnitPricingModel(),
      default      => throw new \InvalidArgumentException("Unknown pricing model: {$model}")
    }
```

**Files to create:**
- `app/Services/Pricing/PricingService.php`

---

### Step 24 — Custom Items Controller

**Goal:** Create/update custom items, manage attached services.

**Actions:**
```
Create app/Http/Controllers/Orders/CustomItemsController.php:

  store(StoreCustomItemRequest $request, Order $order): RedirectResponse
    $format = Format::findOrFail($request->format_id)
    $paper  = Paper::findOrFail($request->paper_id)
    $pricing = app(PricingService::class)
    $printQty = $pricing->computePrintQuantity($request->actual_quantity,
                                               $format->units_per_sra3_sheet)

    DB::transaction(function() use (...) {
      $item = $order->items()->create([
        'type'             => 'custom',
        'name_snapshot'    => $request->name ?? 'Custom Item',
        'quantity'         => 1,
        'price_calculated' => 0,
        'sort_order'       => $order->items()->max('sort_order') + 1,
      ])

      $detail = $item->customItemDetail()->create([
        'format_id'          => $format->id,
        'paper_id'           => $paper->id,
        'actual_quantity'    => $request->actual_quantity,
        'print_quantity'     => $printQty,
        'units_per_sheet'    => $format->units_per_sra3_sheet,  // snapshot!
        'designer_id'        => $request->designer_id,
        'paper_delivery_cost'=> $paper->getRawOriginal('delivery_cost'),  // snapshot!
        'client_description' => $request->client_description,
      ])

      // Add default services
      CustomService::default()->active()->with('prices')->get()
        ->each(fn($svc) => $this->attachService($item, $detail, $svc, null, null))

      // Recalculate
      $detail->refresh()
      $price = $pricing->calculateCustomItem($detail)
      $item->update(['price_calculated' => $price])
    })
    app(OrderTotalService::class)->recalculate($order)
    return back()->with('success', 'Custom item added.')

  update(UpdateCustomItemRequest $request, Order $order, OrderItem $item): RedirectResponse
    $pricing = app(PricingService::class)
    $format  = Format::findOrFail($request->format_id ?? $item->customItemDetail->format_id)
    $paper   = Paper::findOrFail($request->paper_id  ?? $item->customItemDetail->paper_id)
    $printQty = $pricing->computePrintQuantity($request->actual_quantity,
                                               $format->units_per_sra3_sheet)
    DB::transaction(function() use (...) {
      $item->update(['name_snapshot' => $request->name ?? $item->name_snapshot,
                     'price_override' => $request->price_override])
      $item->customItemDetail->update([
        'format_id'          => $format->id,
        'paper_id'           => $paper->id,
        'actual_quantity'    => $request->actual_quantity,
        'print_quantity'     => $printQty,
        'units_per_sheet'    => $format->units_per_sra3_sheet,
        'designer_id'        => $request->designer_id,
        'paper_delivery_cost'=> $paper->getRawOriginal('delivery_cost'),
        'client_description' => $request->client_description,
      ])
      // Recalculate each service's cost with new print_quantity
      $item->customItemDetail->refresh()
      $item->customItemServices->each(function($svc) use ($item) {
        $cost = app(PricingService::class)->resolveModel($svc->pricing_model_snapshot)
                  ->calculate($svc, $item->customItemDetail)
        $svc->update(['calculated_cost' => $cost])
      })
      $price = app(PricingService::class)->calculateCustomItem($item->customItemDetail->refresh())
      $item->update(['price_calculated' => $price])
    })
    app(OrderTotalService::class)->recalculate($order)
    return back()

  addService(Request $request, Order $order, OrderItem $item): RedirectResponse
    $svc = CustomService::findOrFail($request->custom_service_id)
    $this->attachService($item, $item->customItemDetail, $svc,
                         $request->side, $request->manual_quantity)
    $price = app(PricingService::class)->calculateCustomItem($item->customItemDetail->refresh())
    $item->update(['price_calculated' => $price])
    app(OrderTotalService::class)->recalculate($order)
    return back()

  removeService(Order $order, OrderItem $item, CustomItemService $service): RedirectResponse
    $service->delete()
    $price = app(PricingService::class)->calculateCustomItem($item->customItemDetail->refresh())
    $item->update(['price_calculated' => $price])
    app(OrderTotalService::class)->recalculate($order)
    return back()

  private attachService(OrderItem $item, CustomItemDetail $detail,
                        CustomService $svc, ?string $side, ?int $manualQty): void
    $priceRow = CustomServicePrice::where('custom_service_id', $svc->id)
                  ->where('format_id', $detail->format_id)
                  ->when($side, fn($q) => $q->where('side', $side))
                  ->first()
    $priceKopecks = $priceRow?->getRawOriginal('price') ?? 0
    $detail->refresh()
    $cost = app(PricingService::class)->resolveModel($svc->pricing_model)
              ->calculate(new CustomItemService([
                'pricing_model_snapshot' => $svc->pricing_model,
                'price_snapshot' => $priceKopecks,
                'manual_quantity' => $manualQty,
              ]), $detail)
    $item->customItemServices()->create([
      'custom_service_id'      => $svc->id,
      'service_name_snapshot'  => $svc->name,
      'pricing_model_snapshot' => $svc->pricing_model,
      'price_snapshot'         => $priceKopecks,
      'manual_quantity'        => $manualQty,
      'calculated_cost'        => $cost,
      'include_in_description' => $svc->include_in_description,
    ])
```

**Files to create:**
- `app/Http/Controllers/Orders/CustomItemsController.php`
- `app/Http/Requests/Orders/StoreCustomItemRequest.php`
- `app/Http/Requests/Orders/UpdateCustomItemRequest.php`

---

### Step 25 — Livewire Reactive Pricing

**Goal:** Real-time price preview via Livewire server-side reactivity.

**Actions:**
```
Add a recalculate() action to CustomItemForm (Step 26).
Wire format/paper/quantity fields with wire:change="recalculate".

Add previewPrice() to PricingService:

  previewPrice(int $actualQty, int $formatId, int $paperId, array $serviceIds): int
    $format  = Format::findOrFail($formatId)
    $paper   = Paper::findOrFail($paperId)
    $printQty = $this->computePrintQuantity($actualQty, $format->units_per_sra3_sheet)
    $sheets  = (int) ceil($printQty / $format->units_per_sra3_sheet)
    $paperCost = $sheets * (int) $paper->getRawOriginal('price_per_sheet')
    $servicesCost = CustomService::whereIn('id', $serviceIds)
      ->get()
      ->sum(fn($svc) => ... resolve model and calculate with snapshot prices)
    return $paperCost + $servicesCost

The backend result is ALWAYS authoritative.
wire:change triggers a fast Livewire round-trip (< 300ms) to update $priceCalculated.
Explicit "Save" persists to DB and recalculates the order total.
```

**Files to modify:**
- `app/Services/Pricing/PricingService.php` (add `previewPrice()`)

---

### Step 26 — Custom Item Livewire Form

**Goal:** Interactive custom item form with live price preview.

**Actions:**
```
Create app/Livewire/Orders/Items/CustomItemForm.php:

  public Order $order
  public ?OrderItem $item = null  (null = create mode)
  public string $name = ''
  public int $actualQuantity = 1
  public ?int $formatId = null
  public ?int $paperId = null
  public ?int $designerId = null
  public string $clientDescription = ''
  public ?int $priceOverride = null
  public array $selectedServiceIds = []
  public int $priceCalculated = 0
  public int $printQuantity = 0

  mount(): void → fills properties if editing existing item

  action recalculate(): void
    if $this->formatId && $this->paperId:
      $this->priceCalculated = app(PricingService::class)
        ->previewPrice($this->actualQuantity, $this->formatId,
                       $this->paperId, $this->selectedServiceIds)
      $format = Format::find($this->formatId)
      $this->printQuantity = app(PricingService::class)
        ->computePrintQuantity($this->actualQuantity, $format->units_per_sra3_sheet)

  action addService(int $serviceId, ?string $side, ?int $manualQty): void
    calls CustomItemsController logic inline or via service; recalculate()

  action removeService(int $customItemServiceId): void
    deletes the service; recalculate()

  action save(): void
    $this->authorize('update', $this->order)
    $this->validate([...])
    calls CustomItemsController::store or update logic via service
    $this->dispatch('item-saved')

Create resources/views/livewire/orders/items/custom-item-form.blade.php:
  Section 1 — Basic Info: name, actual_quantity (wire:change="recalculate"),
    format <flux:select> (wire:change="recalculate"), paper <flux:select> (wire:change="recalculate")
  Section 2 — Designer: designer <flux:select>
  Section 3 — Services: table of attached services (remove button per row)
    "Add service" → <flux:modal> with service list, side radio (two_sided), manual_qty (per_unit)
  Section 4 — Price: "Calculated: X.XX ₴", print run display,
    <x-money-input wire:model="priceOverride"> with "Reset" link
  Section 5 — Description: textarea
  Save / Cancel buttons
```

**Files to create:**
- `app/Livewire/Orders/Items/CustomItemForm.php`
- `resources/views/livewire/orders/items/custom-item-form.blade.php`

---

## Phase 9 — Design Files

### Step 27 — File Upload Backend

**Goal:** Secure upload, download, delete for design files.

**Actions:**
```
Create app/Http/Controllers/DesignFilesController.php:

  store(StoreDesignFileRequest $request): RedirectResponse
    $item = OrderItem::findOrFail($request->order_item_id)
    $this->authorize('upload', $item)
    $file = $request->file('file')
    $path = $file->storeAs(
      "{$item->order_id}/{$item->id}",
      Str::uuid() . '.' . $file->getClientOriginalExtension(),
      'designs'
    )
    DesignFile::create([
      'order_item_id' => $item->id,
      'uploaded_by'   => Auth::id(),
      'original_name' => $file->getClientOriginalName(),
      'path'          => $path,
      'size_bytes'    => $file->getSize(),
    ])
    return back()->with('success', 'File uploaded.')

  download(DesignFile $file): StreamedResponse
    $this->authorize('download', $file)
    abort_unless(Storage::disk('designs')->exists($file->path), 404)
    return Storage::disk('designs')->download($file->path, $file->original_name)

  destroy(DesignFile $file): RedirectResponse
    $this->authorize('delete', $file)
    Storage::disk('designs')->delete($file->path)
    $file->delete()
    return back()->with('success', 'File deleted.')

Create app/Http/Requests/StoreDesignFileRequest.php:
  authorize(): delegate to DesignFilePolicy::upload
  rules():
    file: required|file|max:102400|mimes:pdf,ai,psd,png,jpg,jpeg,tiff,tif,zip
    order_item_id: required|exists:order_items,id

Register routes (auth + password.change, all roles):
  POST   /design-files            → store        name='design-files.store'
  GET    /design-files/{file}     → download     name='design-files.download'
  DELETE /design-files/{file}     → destroy      name='design-files.destroy'
```

**Files to create:**
- `app/Http/Controllers/DesignFilesController.php`
- `app/Http/Requests/StoreDesignFileRequest.php`

---

### Step 28 — File Upload Livewire Component

**Goal:** Drag-and-drop file uploader with progress and file list.

**Actions:**
```
Create app/Livewire/Orders/Items/FileUploader.php:
  use WithFileUploads

  public OrderItem $item
  public $uploadedFile = null
  public bool $canUpload = false
  public bool $canDelete = false

  mount(OrderItem $item): void
    $this->item     = $item
    $this->canUpload = Gate::allows('upload', $item)
    $this->canDelete = Gate::allows('delete', new DesignFile(['uploaded_by' => Auth::id()]))

  action upload(): void
    $this->authorize('upload', $this->item)
    $this->validate(['uploadedFile' => 'required|file|max:102400|mimes:pdf,ai,psd,png,jpg,jpeg,tiff,tif,zip'])
    $uuid = Str::uuid()
    $ext  = $this->uploadedFile->getClientOriginalExtension()
    $path = $this->uploadedFile->storeAs("{$this->item->order_id}/{$this->item->id}", "{$uuid}.{$ext}", 'designs')
    DesignFile::create([
      'order_item_id' => $this->item->id,
      'uploaded_by'   => Auth::id(),
      'original_name' => $this->uploadedFile->getClientOriginalName(),
      'path'          => $path,
      'size_bytes'    => $this->uploadedFile->getSize(),
    ])
    $this->uploadedFile = null
    $this->dispatch('file-uploaded')

  action deleteFile(int $id): void
    $file = DesignFile::findOrFail($id)
    $this->authorize('delete', $file)
    Storage::disk('designs')->delete($file->path)
    $file->delete()
    $this->dispatch('file-deleted')

  render(): passes $this->item->designFiles()->with('uploader')->get()

Create resources/views/livewire/orders/items/file-uploader.blade.php:
  Drag-and-drop zone (Alpine.js x-data for hover state)
  <input type="file" wire:model="uploadedFile" class="hidden"> triggered by button
  Client-side type/size validation via Alpine before wire:model fires
  Livewire progress bar: wire:loading on upload action
  File list table: ext icon, name (download link), size (formatted), uploader, date, delete button
  Delete: confirm via Alpine x-data confirm dialog before wire:click="deleteFile(id)"

  Helper in Blade: @php $bytes = ...; $formatted = ...; @endphp or a Blade component.
```

**Files to create:**
- `app/Livewire/Orders/Items/FileUploader.php`
- `resources/views/livewire/orders/items/file-uploader.blade.php`

---

## Phase 10 — Payments & PrivatBank

### Step 29 — PrivatBank Import Service

**Goal:** Idempotent import of bank transactions.

**Actions:**
```
Create app/Services/PrivatBankImportService.php:

  import(): void
    $transactions = $this->fetchFromApi()
    foreach ($transactions as $tx):
      BankTransaction::firstOrCreate(
        ['external_id' => (string) $tx['id']],
        [
          'amount'           => Money::toKopecks($tx['amount']),
          'description'      => $tx['description'] ?? '',
          'transaction_date' => Carbon::parse($tx['date'])->toDateString(),
          'is_processed'     => false,
        ]
      )
    MatchBankTransactions::dispatch()
    Log::info("PrivatBank import: {count($transactions)} transactions fetched.")

  fetchFromApi(): array
    $date = now()->subDay()->format('d.m.Y')
    $response = Http::withBasicAuth(
                    config('services.privatbank.merchant_id'),
                    config('services.privatbank.password')
                  )
                  ->get('https://api.privatbank.ua/p24api/statement', [
                    'acc'     => config('services.privatbank.account'),
                    'startDate' => $date,
                    'endDate'   => now()->format('d.m.Y'),
                  ])
    if (!$response->successful())
      throw new \RuntimeException("PrivatBank API error: {$response->status()}")
    return $response->json('statemrns.transinf.statements.statement', [])

Add to config/services.php:
  'privatbank' => [
    'merchant_id' => env('PRIVATBANK_MERCHANT_ID'),
    'password'    => env('PRIVATBANK_MERCHANT_PASSWORD'),
    'account'     => env('PRIVATBANK_ACCOUNT_NUMBER'),
  ]

Create app/Jobs/PollPrivatBankTransactions.php:
  implements ShouldQueue
  use: Dispatchable, InteractsWithQueue, Queueable, SerializesModels
  public int $tries   = 3
  public int $backoff = 60
  public string $queue = 'bank'
  handle(PrivatBankImportService $service): void → $service->import()

Create app/Jobs/MatchBankTransactions.php:
  same structure
  public string $queue = 'bank'
  handle(PaymentMatchingService $service): void → $service->match()

Add to routes/console.php:
  Schedule::job(new PollPrivatBankTransactions)
           ->everyFifteenMinutes()
           ->withoutOverlapping(14)  ← 14-min lock TTL
           ->onFailure(fn() => Log::critical('PrivatBank polling job failed permanently.'))
```

**Files to create:**
- `app/Services/PrivatBankImportService.php`
- `app/Jobs/PollPrivatBankTransactions.php`
- `app/Jobs/MatchBankTransactions.php`
- (modify) `config/services.php`
- (modify) `routes/console.php`

---

### Step 30 — Payment Matching Service

**Goal:** Match bank transactions to orders by order number in description.

**Actions:**
```
Create app/Services/PaymentMatchingService.php:

  match(): void
    BankTransaction::where('is_processed', false)
      ->orderBy('transaction_date')
      ->each(function (BankTransaction $tx): void {
        $order = $this->findOrderByDescription($tx->description ?? '')
        if ($order) {
          Payment::create([
            'order_id'            => $order->id,
            'bank_transaction_id' => $tx->id,
            'amount'              => $tx->getRawOriginal('amount'),
            'payer_description'   => $tx->description,
            'transaction_date'    => $tx->transaction_date,
            'is_matched_manually' => false,
          ])
          app(OrderTotalService::class)->updatePaymentStatus($order)
          Log::info("Matched transaction {$tx->external_id} to order {$order->number}")
        }
        $tx->update(['is_processed' => true])
      })

  findOrderByDescription(string $description): ?Order
    preg_match('/ORD[-\s]?\d{4}[-\s]?\d{1,6}/iu', $description, $matches)
    if (empty($matches)) return null
    $number = strtoupper(preg_replace('/\s+/', '-', trim($matches[0])))
    return Order::where('number', $number)->first()
```

---

### Step 31 — Payments Controller (Admin)

**Goal:** Manual payment creation, matching, deletion.

**Actions:**
```
Create app/Http/Controllers/PaymentsController.php:
  (middleware: role:admin)

  store(StorePaymentRequest $request): RedirectResponse
    $order = Order::findOrFail($request->order_id)
    Payment::create([
      'order_id'            => $order->id,
      'bank_transaction_id' => null,
      'amount'              => $request->amount,  ← integer kopecks
      'payer_description'   => $request->payer_description,
      'transaction_date'    => $request->transaction_date,
      'is_matched_manually' => true,
      'created_by'          => Auth::id(),
    ])
    app(OrderTotalService::class)->updatePaymentStatus($order)
    return back()->with('success', 'Payment recorded.')

  match(MatchPaymentRequest $request): RedirectResponse
    $tx    = BankTransaction::findOrFail($request->bank_transaction_id)
    $order = Order::findOrFail($request->order_id)
    Payment::create([
      'order_id'            => $order->id,
      'bank_transaction_id' => $tx->id,
      'amount'              => $tx->getRawOriginal('amount'),
      'payer_description'   => $tx->description,
      'transaction_date'    => $tx->transaction_date,
      'is_matched_manually' => true,
      'created_by'          => Auth::id(),
    ])
    $tx->update(['is_processed' => true])
    app(OrderTotalService::class)->updatePaymentStatus($order)
    return back()->with('success', 'Transaction matched.')

  destroy(Payment $payment): RedirectResponse
    $order = $payment->order
    $payment->delete()
    app(OrderTotalService::class)->updatePaymentStatus($order)
    return back()->with('success', 'Payment removed.')

  unmatchedTransactions(): Response  (GET /admin/payments/unmatched)
    return view('livewire.admin.payments.unmatched')
```

**Files to create:**
- `app/Http/Controllers/PaymentsController.php`
- `app/Http/Requests/StorePaymentRequest.php`
- `app/Http/Requests/MatchPaymentRequest.php`

---

### Step 32 — Payments Livewire Components

**Goal:** Payment list on order and unmatched transactions for admin.

**Actions:**
```
Create app/Livewire/Payments/PaymentList.php:
  public Order $order
  public bool $isAdmin = false
  public ?int $newAmount = null
  public ?string $newDate = null
  public string $newDescription = ''
  mount(Order $order): void
  action addPayment(): void
    $this->authorize('create', Payment::class)  ← admin only
    $this->validate([...])
    Payment::create([...])
    app(OrderTotalService::class)->updatePaymentStatus($this->order)
    $this->reset(['newAmount','newDate','newDescription'])
    $this->dispatch('payment-added')
  action deletePayment(int $id): void → admin only, delete + recalculate
  render(): passes $this->order->payments()->with('bankTransaction')->get()

Create resources/views/livewire/payments/payment-list.blade.php:
  <flux:table>: date | amount | source (bank/manual) | description | delete (admin)
  Status badge at bottom
  "Add payment" button (admin only) → inline <flux:modal> with money input, date, description
  Totals row: "Paid: X.XX ₴ / Total: Y.YY ₴"

Create app/Livewire/Admin/Payments/UnmatchedList.php:
  use WithPagination
  public string $orderSearch = ''
  action matchTransaction(int $txId, int $orderId): void → admin, create Payment, mark processed
  action ignoreTransaction(int $txId): void → mark is_processed=true
  render(): paginates unmatched BankTransactions

Create resources/views/livewire/admin/payments/unmatched-list.blade.php:
  Table: date | amount | description (truncated) | match button | ignore button
  "Match" opens <flux:modal> with order search/select
  Pagination
```

**Files to create:**
- `app/Livewire/Payments/PaymentList.php`
- `resources/views/livewire/payments/payment-list.blade.php`
- `app/Livewire/Admin/Payments/UnmatchedList.php`
- `resources/views/livewire/admin/payments/unmatched-list.blade.php`

---

## Phase 11 — Send Preparation & Payroll

### Step 33 — Send Preparation Page

**Goal:** Shipping workflow view for managers.

**Actions:**
```
Create app/Http/Controllers/SendPreparationController.php:
  index(): Response
    return view('livewire.send-preparation.send-preparation-list')

Create app/Livewire/SendPreparation/SendPreparationList.php:
  public string $deliveryTypeFilter = ''
  public string $deadlineTo = ''
  action updateTtn(int $orderId, string $ttn): void
    $order = Order::findOrFail($orderId)
    $this->authorize('update', $order)
    $order->update(['ttn' => $ttn])
  action markSent(int $orderId): void
    $order = Order::findOrFail($orderId)
    $this->authorize('advanceStatus', [$order, 'sent'])
    $order->update(['status' => 'sent'])
    app(PayrollService::class)->recordForOrder($order)
    $this->dispatch('order-sent')
  render(): queries orders in toprint/tosend, applies filters, groups by status

Create resources/views/livewire/send-preparation/send-preparation-list.blade.php:
  Filter bar: delivery_type <flux:select>, deadline_to date input
  Two sections: "Ready to Print" / "Ready to Send"
  Each order row: number (link), client, items count, deadline (red if overdue),
    delivery badge, TTN input (wire:blur="updateTtn(id, $event.target.value)"),
    "Mark as Sent" button with Alpine confirm
  Empty state per section
```

**Files to create:**
- `app/Http/Controllers/SendPreparationController.php`
- `app/Livewire/SendPreparation/SendPreparationList.php`
- `resources/views/livewire/send-preparation/send-preparation-list.blade.php`

---

### Step 34 — Designer Payroll

**Goal:** Record payroll on order completion; monthly report for admin.

**Actions:**
```
Create app/Services/PayrollService.php:

  recordForOrder(Order $order): void
    $order->loadMissing('items.customItemDetail.designer')
    $period = now()->format('Y-m')
    $rateKopecks = (int) (config('app.designer_rate_per_item', 0) * 100)
    $order->items
      ->filter(fn($item) => $item->customItemDetail?->designer_id)
      ->each(function ($item) use ($period, $rateKopecks) {
        DesignerPayroll::firstOrCreate(
          ['designer_id'  => $item->customItemDetail->designer_id,
           'order_item_id'=> $item->id],
          ['amount' => $rateKopecks, 'period' => $period]
        )
      })

Add to config/app.php (or .env):
  'designer_rate_per_item' => env('DESIGNER_RATE_PER_ITEM', 0)  // UAH

Create app/Http/Controllers/PayrollController.php:
  index(Request $request): Response
    $query = DesignerPayroll::with(['designer:id,name','orderItem:id,name_snapshot,order_id'])
      ->when($request->designer_id, fn($q,$v) => $q->where('designer_id',$v))
      ->when($request->period,      fn($q,$v) => $q->where('period',$v))
    $records  = $query->get()
    $grouped  = $records->groupBy('designer_id')->map(fn($rows) => [
      'designer' => $rows->first()->designer,
      'total'    => $rows->sum(fn($r) => $r->getRawOriginal('amount')),
      'items'    => $rows,
    ])->values()
    return view('livewire.payroll.payroll-report', compact('grouped', 'designers', 'filters'))

  export(Request $request): StreamedResponse
    // Generate CSV: designer, period, order_item, amount
    $rows = DesignerPayroll::with(['designer','orderItem.order'])
      ->when($request->designer_id, fn($q,$v) => $q->where('designer_id',$v))
      ->when($request->period,      fn($q,$v) => $q->where('period',$v))
      ->get()
    return response()->streamDownload(function() use ($rows) {
      $fp = fopen('php://output','w')
      fputcsv($fp, ['Designer','Period','Order','Item','Amount (UAH)'])
      foreach ($rows as $row)
        fputcsv($fp, [
          $row->designer->name,
          $row->period,
          $row->orderItem->order->number ?? '',
          $row->orderItem->name_snapshot,
          number_format($row->getRawOriginal('amount') / 100, 2),
        ])
      fclose($fp)
    }, 'payroll-' . ($request->period ?? now()->format('Y-m')) . '.csv')

Create app/Livewire/Payroll/PayrollReport.php:
  public ?int $designerIdFilter = null
  public string $periodFilter = ''
  action applyFilters(): void → re-renders with updated filters
  render(): delegates to PayrollController query logic; returns grouped records

Create resources/views/livewire/payroll/payroll-report.blade.php:
  Filter bar: designer <flux:select>, period <flux:input type="month">
  "Apply" button → wire:click="applyFilters"
  One <flux:card> per designer: name, total for period
  Expandable <flux:table> inside card: order number | item name | amount
  "Export CSV" button → plain anchor GET /admin/payroll/export?...
  Empty state if no records
```

**Files to create:**
- `app/Services/PayrollService.php`
- `app/Http/Controllers/PayrollController.php`
- `app/Livewire/Payroll/PayrollReport.php`
- `resources/views/livewire/payroll/payroll-report.blade.php`

---

## Phase 12 — Audit Log & Observers

### Step 35 — Order Observer

**Goal:** Automatic, comprehensive audit trail for all order changes.

**Actions:**
```
Create app/Observers/OrderObserver.php:

  SKIP_FIELDS const = ['updated_at', 'total_calculated', 'total_override']
  // total_calculated is logged separately when meaningful, not on every recompute

  updated(Order $order): void
    foreach ($order->getDirty() as $field => $newValue):
      if (in_array($field, self::SKIP_FIELDS, true)) continue
      OrderLog::create([
        'order_id'      => $order->id,
        'user_id'       => Auth::id(),   ← null in job context
        'field_changed' => $field,
        'old_value'     => (string) ($order->getOriginal($field) ?? ''),
        'new_value'     => (string) ($newValue ?? ''),
        'created_at'    => now(),
      ])

  Note: OrderTotalService uses saveQuietly() to skip observer when recalculating.
  Status changes, payment_status changes, delivery info — all logged.

Register in AppServiceProvider::boot():
  Order::observe(OrderObserver::class)
```

**Files to create:**
- `app/Observers/OrderObserver.php`
- (modify) `app/Providers/AppServiceProvider.php`

---

### Step 36 — Audit Log Blade Component

**Goal:** Order change history in the order edit page.

**Actions:**
```
Create resources/views/components/orders/audit-log.blade.php:
  @props(['logs', 'isAdmin' => false])
  @if ($isAdmin)
    Collapsible section via Alpine x-data="{ open: false }"
    Toggle: "Show history ({{ count($logs) }} changes)" / "Hide history"

    @foreach ($logs as $log)
      Row: icon (by field type), date-time, user name or "System",
           field label (translated: status → 'Status', etc.),
           old_value → new_value

      Money field rendering (PHP helper):
        $moneyFields = ['total_calculated','total_override','price_calculated',
                        'price_override','amount','calculated_cost']
        If $log->field_changed is in $moneyFields:
          display as "{{ number_format($log->old_value/100,2) }} ₴ → ..."
        If status or payment_status: render <x-status-badge> for each
        Otherwise: plain text
  @endif

Usage in order-edit view:
  <x-orders.audit-log :logs="$order->logs" :is-admin="auth()->user()->role === 'admin'" />
```

**Files to create:**
- `resources/views/components/orders/audit-log.blade.php`

---

## Phase 13 — Frontend Livewire Shared Infrastructure

### Step 37 — Money, Status & Shared Blade Components

**Goal:** Reusable Blade components and Alpine helpers for money, status display, and confirm dialogs.

**Actions:**
```
Create resources/views/components/money.blade.php:
  @props(['kopecks'])
  <span>{{ $kopecks !== null ? number_format($kopecks / 100, 2, '.', ' ') . ' ₴' : '—' }}</span>

Create resources/views/components/money-input.blade.php:
  @props(['label' => '', 'name' => ''])
  Alpine x-data wires UAH ↔ kopecks:
    kopecks: @entangle($attributes->wire('model'))  (or plain wire:model via slot)
    get uah()  { return this.kopecks !== null ? (this.kopecks / 100).toFixed(2) : '' }
    set uah(v) { this.kopecks = v ? Math.round(parseFloat(v) * 100) : null }
  <flux:input x-model="uah" type="number" step="0.01" :label="$label">
    <x-slot name="suffix">₴</x-slot>
  </flux:input>

Create resources/views/components/status-badge.blade.php:
  @props(['status', 'type' => 'order'])
  PHP maps status → label and Flux color variant:
    order:   draft→zinc, new→blue, inwork→yellow, toprint→orange, tosend→violet, sent→green
    payment: unpaid→red, partial→yellow, paid→green, overpaid→blue
  <flux:badge :color="$color">{{ $label }}</flux:badge>

Create app/Support/OrderStatusHelper.php (static helpers used in Blade):
  static label(string $status): string
  static color(string $status): string
  static paymentLabel(string $status): string
  static paymentColor(string $status): string
  static nextStatus(string $current): ?string
    ['draft'=>'new','new'=>'inwork','inwork'=>'toprint','toprint'=>'tosend','tosend'=>'sent']
```

**Files to create:**
- `resources/views/components/money.blade.php`
- `resources/views/components/money-input.blade.php`
- `resources/views/components/status-badge.blade.php`
- `app/Support/OrderStatusHelper.php`

---

### Step 38 — App Layout & Navigation

**Goal:** App shell with role-aware Flux sidebar and flash messages.

**Actions:**
```
Expand resources/views/layouts/app.blade.php (created in Step 2):

  Pass auth user to layout via middleware or @auth blade directive.

  <flux:sidebar sticky stashable>
    <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />
    <flux:brand href="/" name="{{ config('app.name') }}" />

    <flux:navlist>
      @if (in_array(auth()->user()->role, ['admin','manager']))
        <flux:navlist.item href="{{ route('orders.index') }}"   icon="clipboard-document-list">Orders</flux:navlist.item>
        <flux:navlist.item href="{{ route('send-preparation.index') }}" icon="truck">Send Prep</flux:navlist.item>
      @endif
      @if (auth()->user()->role === 'designer')
        <flux:navlist.item href="{{ route('orders.my') }}" icon="clipboard">My Orders</flux:navlist.item>
      @endif
      @if (auth()->user()->role === 'admin')
        <flux:separator />
        <flux:navlist.group heading="Admin">
          <flux:navlist.item href="{{ route('admin.users.index') }}"    icon="users">Users</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.products.index') }}" icon="cube">Products</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.papers.index') }}"   icon="document">Papers</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.formats.index') }}"  icon="squares-2x2">Formats</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.template-services.index') }}">Template Svcs</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.custom-services.index') }}">Custom Svcs</flux:navlist.item>
          <flux:navlist.item href="{{ route('admin.payroll.index') }}"  icon="banknotes">Payroll</flux:navlist.item>
        </flux:navlist.group>
      @endif
    </flux:navlist>

    <flux:spacer />
    <flux:navlist>
      <flux:navlist.item href="{{ route('profile.edit') }}" icon="user-circle">
        {{ auth()->user()->name }}
      </flux:navlist.item>
      <form method="POST" action="{{ route('logout') }}">@csrf
        <flux:navlist.item as="button" type="submit" icon="arrow-right-start-on-rectangle">Logout</flux:navlist.item>
      </form>
    </flux:navlist>
  </flux:sidebar>

  Flash messages (above $slot):
    @if (session('success')) <flux:callout variant="success" dismissible>{{ session('success') }}</flux:callout> @endif
    @if (session('error'))   <flux:callout variant="danger"  dismissible>{{ session('error') }}</flux:callout>   @endif
    @if (session('warning')) <flux:callout variant="warning" dismissible>{{ session('warning') }}</flux:callout> @endif
```

**Files to modify:**
- `resources/views/layouts/app.blade.php`

---

### Step 39 — Livewire Wiring Pass

**Goal:** Verify all Livewire components are correctly wired before building pages.

**Actions:**
```
Run artisan to check all Livewire components are auto-discovered:
  php artisan livewire:list
  # Every component in app/Livewire/ should appear

Verify asset build:
  npm run build
  # No errors

Check Flux components render:
  php artisan serve (or docker compose up)
  # Visit /login → Flux card visible, no console errors

Wire up flash messages:
  Livewire actions use session()->flash('success', ...) or return redirect()->with(...)
  Test: perform an action → flash message appears in layout callout

Confirm money-input round-trip:
  Enter "50.00" in a <x-money-input wire:model="price"> field
  On server $this->price should equal 5000 (kopecks)
```

**Verify:**
```bash
docker compose exec app php artisan livewire:list
# All components listed, no class-not-found errors
docker compose exec app npm run build
# Zero errors
```

---

## Phase 14 — Frontend Livewire Pages

### Step 40 — Orders List Livewire Component

**Actions:**
```
Create app/Livewire/Orders/OrderList.php:
  use WithPagination
  public string $search = ''
  public string $statusFilter = ''
  public string $paymentStatusFilter = ''
  public ?int $managerFilter = null
  public string $deadlineFrom = ''
  public string $deadlineTo = ''
  public string $sortBy = 'created_at'
  public string $sortDir = 'desc'
  protected $queryString = ['search','statusFilter','paymentStatusFilter','managerFilter']
  updatingSearch(): void → resetPage()
  render(): queries orders with forUser(), eager loads manager+client, paginates 20

Create resources/views/livewire/orders/order-list.blade.php:
  Filter bar:
    Status pill tabs (wire:click → set $statusFilter)
    Payment status <flux:select wire:model.live="paymentStatusFilter">
    Manager <flux:select wire:model.live="managerFilter"> (admin only, via auth()->user()->role)
    Deadline from/to date inputs (wire:model.live)
    Search input wire:model.live.debounce.300ms="search"
    "Clear filters" link (appears when any filter active)
  <flux:table> columns: number, client, status badge, payment badge,
    effective total (<x-money>), deadline (red if overdue), manager, created, edit button
  "New Order" button → link to orders.create
  Livewire <x-livewire::... pagination>
  Empty state message
```

---

### Step 41 — Order Create Livewire Component

**Actions:**
```
Create app/Livewire/Orders/OrderCreate.php:
  public ?int $clientId = null
  public ?int $managerId = null
  public string $deadline = ''
  public string $deliveryType = ''
  public string $internalNotes = ''
  mount(): void → set default managerId = Auth::id()
  action save(): void
    $this->authorize('create', Order::class)
    $this->validate([...])
    $order = Order::create([
      'number'      => app(OrderNumberService::class)->generate(),
      'manager_id'  => $this->managerId ?? Auth::id(),
      'client_id'   => $this->clientId,
      'status'      => 'draft',
      'deadline'    => $this->deadline ?: null,
      'delivery_type'    => $this->deliveryType ?: null,
      'internal_notes'   => $this->internalNotes,
    ])
    $this->redirect(route('orders.edit', $order), navigate: true)

Create resources/views/livewire/orders/order-create.blade.php:
  layout('layouts.app')
  <livewire:orders.client-select wire:model="clientId">
  Manager <flux:select wire:model="managerId"> (admin: all managers; manager: self, disabled)
  Deadline <flux:input type="date" wire:model="deadline">
  Delivery type <flux:select wire:model="deliveryType">
  Internal notes <flux:textarea wire:model="internalNotes">
  "Create Order" wire:click="save" + "Cancel" link
```

---

### Step 42 — Order Edit Livewire Component

**Actions:**
```
Create app/Livewire/Orders/OrderEdit.php:
  public Order $order
  (most state lives in nested Livewire components)
  action advanceStatus(string $target): void
    $this->authorize('advanceStatus', [$this->order, $target])
    $this->order->update(['status' => $target])
    if ($target === 'sent') app(PayrollService::class)->recordForOrder($this->order)
    $this->dispatch('status-updated')
  action deleteOrder(): void
    $this->authorize('delete', $this->order)
    $this->order->delete()
    $this->redirect(route('orders.index'), navigate: true)
  render(): eager loads order with items, payments, logs

Create resources/views/livewire/orders/order-edit.blade.php:
  HEADER: order number, created date, <x-status-badge>, <x-status-badge type="payment">
    Advance status button (nextStatus via OrderStatusHelper), confirm via Alpine
    Delete button (if draft), back link

  METADATA FORM (wire:submit on blur or explicit save button):
    <livewire:orders.client-select>
    Manager select (admin only)
    Deadline input, delivery type select, TTN (if nova_poshta)
    Client description, internal notes

  ORDER ITEMS:
    Drag-and-drop via Alpine + SortableJS:
      x-init="Sortable.create($el, { onEnd: (e) => $wire.dispatch('reorder',...) })"
    @foreach($order->items as $item)
      <livewire:orders.items.order-item-row :item="$item" :key="$item->id">
    Add product / template service → <flux:modal> with searchable select + quantity
    "Add Custom Item" → expands <livewire:orders.items.custom-item-form>

  PRICE SUMMARY: calculated total, <x-money-input wire:model="order.total_override">,
    effective total (bold), paper delivery breakdown

  PAYMENTS: <livewire:payments.payment-list :order="$order"> (admin/manager)

  DESIGN FILES: per-item collapsible, <livewire:orders.items.file-uploader :item="$item">

  AUDIT LOG: <x-orders.audit-log :logs="$order->logs" :is-admin="...">

Create app/Livewire/Orders/Items/OrderItemRow.php:
  public OrderItem $item
  public bool $editing = false
  action toggleEdit(): void → $this->editing = !$this->editing
  action updateQuantity(int $qty): void → updates price, dispatches recalculate to parent
  action delete(): void → authorize, delete, dispatch 'item-deleted'
```

**Files to create:**
- `app/Livewire/Orders/OrderEdit.php`
- `app/Livewire/Orders/Items/OrderItemRow.php`
- `resources/views/livewire/orders/order-edit.blade.php`
- `resources/views/livewire/orders/items/order-item-row.blade.php`

---

### Step 43 — Order Show Livewire Component (Designer View)

**Actions:**
```
Create app/Livewire/Orders/OrderShow.php:
  public Order $order
  mount(Order $order): void
    $this->authorize('view', $order)
    $order->load(['items.customItemDetail.designer','items.designFiles'])
  action advanceToprint(): void
    $this->authorize('advanceStatus', [$this->order, 'toprint'])
    $this->order->update(['status' => 'toprint'])
    $this->dispatch('status-updated')
  render(): filters items to only those assigned to Auth::id()

Create resources/views/livewire/orders/order-show.blade.php:
  layout('layouts.app')
  For each assigned item:
    Item name, client description
    <livewire:orders.items.file-uploader :item="$item">
    Current order status info
  Status advance button:
    Show "Mark ready for print" if status=inwork AND item has design files
    Warning if no files uploaded yet
  No pricing, no payment info
```

---

### Step 44 — My Orders (Designer)

**Actions:**
```
Reuse OrderList component with a scope prop:

In OrderList.php:
  public string $scope = 'all'  ('all' for admin/manager, 'assigned' for designer)
  render(): if scope='assigned' → force forUser() filter regardless of role

Route:
  GET /my-orders → fn() => view('livewire.orders.order-list', ['scope' => 'assigned'])
  name='orders.my', middleware: auth + password.change + role:designer

The OrderList Blade view hides manager filter, payment column, and total column
when scope='assigned' (check via $this->scope or pass as a view variable).
```

---

### Step 45 — Profile Livewire Component

**Actions:**
```
Create app/Livewire/Profile/EditProfile.php:
  — Update Profile section —
  public string $name = ''
  public string $email = ''
  mount(): fills from Auth::user()
  action updateProfile(): void
    $this->validate(['name' => 'required|max:255', 'email' => 'required|email|unique:users,email,'.Auth::id()])
    Auth::user()->update(['name' => $this->name, 'email' => $this->email])
    session()->flash('success', 'Profile updated.')

  — Change Password section —
  public string $currentPassword = ''
  public string $newPassword = ''
  public string $newPasswordConfirmation = ''
  action updatePassword(): void
    $this->validate([...])
    if (!Hash::check($this->currentPassword, Auth::user()->password))
      $this->addError('currentPassword', 'Current password is incorrect.')
      return
    Auth::user()->update(['password' => Hash::make($this->newPassword), 'must_change_password' => false])
    $this->reset(['currentPassword','newPassword','newPasswordConfirmation'])
    session()->flash('success', 'Password updated.')

Create resources/views/livewire/profile/edit-profile.blade.php:
  layout('layouts.app')
  Two <flux:card> sections:
    1. Update Profile: name, email, "Save" button
    2. Change Password: current, new, confirmation, "Update" button

Update routes (auth + password.change group):
  GET /profile → fn() => view('livewire.profile.edit-profile') name='profile.edit'
```

**Files to create:**
- `app/Livewire/Profile/EditProfile.php`
- `resources/views/livewire/profile/edit-profile.blade.php`

---

### Step 46 — Root Redirect & Error Pages

**Actions:**
```
Add to routes/web.php (inside auth + password.change):
  Route::get('/', function() {
    return match(Auth::user()->role) {
      'designer' => redirect()->route('orders.my'),
      default    => redirect()->route('orders.index'),
    }
  })->name('home')

Create resources/views/errors/403.blade.php:
  layout('layouts.guest')
  "403 — Access Denied" heading
  "You don't have permission to view this page."
  "Go back" link (url()->previous()) or link to home

Create resources/views/errors/404.blade.php:
  "404 — Page Not Found" + link to orders.index

Create resources/views/errors/500.blade.php:
  "500 — Server Error" + "Please try again or contact administrator."

Register error views in app/Exceptions/Handler.php:
  Override render() to return custom Blade views for 403, 404, 500
  (Laravel auto-resolves resources/views/errors/{code}.blade.php — no extra code needed
   unless you want to pass extra data)
```

**Files to create:**
- `resources/views/errors/403.blade.php`
- `resources/views/errors/404.blade.php`
- `resources/views/errors/500.blade.php`

---

## Phase 15 — Tests

### Step 47 — Test Infrastructure & Factories

**Actions:**
```
Configure phpunit.xml (Pest uses PHPUnit under the hood):
  <php>
    <env name="DB_DATABASE" value="crm_printing_test"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
    <env name="FILESYSTEM_DISK" value="local"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="CACHE_DRIVER" value="array"/>
  </php>

Ensure Pest is installed and tests/Pest.php exists:
  uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature')
  uses(Tests\TestCase::class)
    ->in('Unit')

Create test database:
  docker compose exec db mysql -uroot -psecret \
    -e "CREATE DATABASE IF NOT EXISTS crm_printing_test;"

Create database/factories/:
  UserFactory:
    default: name, email, role='manager', password, must_change_password=false
    states: admin(), manager(), designer() → each sets role

  ClientFactory:
    name (faker->company), phone, email, company

  FormatFactory:
    name, width_mm=210, height_mm=148, units_per_sra3_sheet=8

  PaperFactory:
    name, weight_gsm='300gsm', price_per_sheet=50, delivery_cost=0

  ProductFactory:
    name, sku, price=1000  ← 10.00 UAH in kopecks

  CustomServiceFactory:
    name, pricing_model='per_size', is_default=false

  OrderFactory:
    number (sequence ORD-2025-0001+), manager_id (UserFactory manager),
    status='draft', payment_status='unpaid', total_calculated=0
    states: draft(), new_status(), inwork(), toprint(), tosend(), sent()
    Note: state name 'new_status' not 'new' (conflicts with factory method)

  OrderItemFactory:
    order_id, type='product', name_snapshot, quantity=1,
    price_calculated=1000, sort_order=0
    states: product(), template(), custom()

Run: docker compose exec app php artisan test --compact
# All built-in tests pass
```

---

### Step 48 — Auth & Access Control Tests

**Actions:**
```
Create tests/Feature/Auth/AuthenticationTest.php (Pest):

  it('logs in with correct credentials', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    post('/login', ['email' => $user->email, 'password' => 'password'])
      ->assertRedirect(route('orders.index'));
    expect(auth()->check())->toBeTrue();
  });

  it('rejects wrong password', function () {
    $user = User::factory()->create();
    post('/login', ['email' => $user->email, 'password' => 'wrong'])
      ->assertSessionHasErrors('email');
  });

  it('redirects unauthenticated users to login', function () {
    get(route('orders.index'))->assertRedirect('/login');
  });

  it('blocks user with must_change_password from other pages', function () {
    $user = User::factory()->create(['must_change_password' => true]);
    actingAs($user)->get(route('orders.index'))
      ->assertRedirect(route('password.change'));
  });

  it('clears must_change_password after setting new password', function () {
    Livewire::actingAs(User::factory()->create(['must_change_password' => true]))
      ->test(App\Livewire\Auth\ChangePassword::class)
      ->set('newPassword', 'newpassword1')
      ->set('newPasswordConfirmation', 'newpassword1')
      ->call('save');
    expect(auth()->user()->must_change_password)->toBeFalse();
  });

  it('forbids designer from admin routes', function () {
    actingAs(User::factory()->designer()->create())
      ->get(route('admin.products.index'))->assertForbidden();
  });

  it('forbids manager from admin catalog', function () {
    actingAs(User::factory()->manager()->create())
      ->get(route('admin.products.index'))->assertForbidden();
    actingAs(User::factory()->admin()->create())
      ->get(route('admin.products.index'))->assertOk();
  });

Create tests/Feature/Orders/OrderAccessControlTest.php (Pest):

  it('forbids designer from viewing unassigned order', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->create();
    actingAs($designer)->get(route('orders.show', $order))->assertForbidden();
  });

  it('allows designer to view assigned order', function () { ... });
  it('allows manager to create and delete draft order', function () { ... });
  it('forbids manager from deleting non-draft order', function () { ... });

  it('allows admin to rollback order to draft', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->inwork()->create();
    actingAs($admin)
      ->patch(route('orders.status.update', $order), ['status' => 'draft'])
      ->assertRedirect();
    expect($order->fresh()->status)->toBe('draft');
  });

  it('forbids manager from rolling back to draft', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->inwork()->create();
    actingAs($manager)
      ->patch(route('orders.status.update', $order), ['status' => 'draft'])
      ->assertForbidden();
  });
```

---

### Step 49 — Pricing Unit Tests

**Actions:**
```
Create tests/Unit/PrintQuantityTest.php (Pest):

  it('leaves exact multiples unchanged', function () {
    expect((new PricingService)->computePrintQuantity(120, 8))->toBe(120);
  });
  it('rounds up to next multiple', function () {
    expect((new PricingService)->computePrintQuantity(121, 8))->toBe(128);
  });
  it('rounds single unit up to a full sheet', function () {
    expect((new PricingService)->computePrintQuantity(1, 8))->toBe(8);
  });
  it('handles large quantities', function () {
    expect((new PricingService)->computePrintQuantity(1001, 8))->toBe(1008);
  });

Create tests/Feature/Pricing/PerSizePricingTest.php (Pest):

  it('multiplies price by print quantity for per_size', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'per_size', 'price_snapshot' => 200]);
    expect((new PerSizePricingModel)->calculate($svc, $detail))->toBe(25600);
  });

Create tests/Feature/Pricing/TwoSidedPricingTest.php (Pest):
  it('uses long-side price', function () { ... });
  it('uses short-side price independently', function () { ... });

Create tests/Feature/Pricing/Sra3SheetPricingTest.php (Pest):
  it('charges per sheet not per unit', function () {
    $detail = CustomItemDetail::factory()->make(['print_quantity' => 128, 'units_per_sheet' => 8]);
    $svc    = CustomItemService::factory()->make(['pricing_model_snapshot' => 'sra3_sheet', 'price_snapshot' => 500]);
    expect((new Sra3SheetPricingModel)->calculate($svc, $detail))->toBe(8000); // 500 × 16 sheets
  });

Create tests/Feature/Pricing/PerUnitPricingTest.php (Pest):
  it('multiplies by manual quantity', function () {
    $svc = CustomItemService::factory()->make(['pricing_model_snapshot' => 'per_unit', 'price_snapshot' => 100, 'manual_quantity' => 50]);
    expect((new PerUnitPricingModel)->calculate($svc, CustomItemDetail::factory()->make()))->toBe(5000);
  });
  it('returns zero when manual_quantity is null', function () { ... });

Create tests/Feature/Pricing/OrderTotalTest.php (Pest):
  it('sums item prices for total', function () { ... });
  it('uses price_override instead of price_calculated', function () { ... });
  it('uses total_override for payment status comparison', function () { ... });
  it('adds paper delivery cost once per unique paper', function () { ... });
  it('adds delivery cost separately for different papers', function () { ... });
```

---

### Step 50 — Payment Tests

**Actions:**
```
Create tests/Feature/Payments/PaymentStatusTest.php (Pest):

  it('sets unpaid on new order', function () {
    $order = Order::factory()->create(['total_calculated' => 10000]);
    expect($order->payment_status)->toBe('unpaid');
  });

  it('sets partial on partial payment', function () {
    $order = Order::factory()->create(['total_calculated' => 10000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 5000]);
    app(OrderTotalService::class)->updatePaymentStatus($order);
    expect($order->fresh()->payment_status)->toBe('partial');
  });

  it('sets paid on exact payment', function () { ... });
  it('sets overpaid on excess payment', function () { ... });

  it('uses total_override for payment status comparison', function () {
    $order = Order::factory()->create(['total_calculated' => 10000, 'total_override' => 8000]);
    Payment::factory()->create(['order_id' => $order->id, 'amount' => 8000]);
    app(OrderTotalService::class)->updatePaymentStatus($order);
    expect($order->fresh()->payment_status)->toBe('paid');
  });

  it('recalculates status on payment deletion', function () { ... });

Create tests/Feature/Payments/PaymentMatchingTest.php (Pest):

  it('matches transaction by order number in description', function () {
    $order = Order::factory()->create(['number' => 'ORD-2025-0001']);
    $tx    = BankTransaction::factory()->create(['description' => 'Payment for ORD-2025-0001', 'is_processed' => false]);
    app(PaymentMatchingService::class)->match();
    expect(Payment::where('order_id', $order->id)->exists())->toBeTrue();
  });

  it('leaves unrecognized transactions as unmatched', function () {
    BankTransaction::factory()->create(['description' => 'random text', 'is_processed' => false]);
    app(PaymentMatchingService::class)->match();
    expect(Payment::count())->toBe(0);
    expect(BankTransaction::first()->is_processed)->toBeTrue();
  });

  it('does not import duplicate external_id twice', function () {
    app(PrivatBankImportService::class); // stub fetchFromApi for test
    BankTransaction::factory()->create(['external_id' => 'TX-001']);
    BankTransaction::firstOrCreate(['external_id' => 'TX-001'], ['amount' => 1000]);
    expect(BankTransaction::count())->toBe(1);
  });

  it('updates order payment_status after matching', function () { ... });
```

---

### Step 51 — Historical Data Tests

**Actions:**
```
Create tests/Feature/HistoricalData/ArchivedCatalogItemTest.php (Pest):

  it('preserves name_snapshot after product renamed', function () {
    $product = Product::factory()->create(['name' => 'Old Name']);
    $order   = Order::factory()->create();
    $item    = OrderItem::factory()->create(['order_id' => $order->id, 'name_snapshot' => 'Old Name', 'product_id' => $product->id]);
    $product->update(['name' => 'New Name']);
    expect($item->fresh()->name_snapshot)->toBe('Old Name');
  });

  it('sets is_archived_snapshot when product is archived', function () {
    $product = Product::factory()->create();
    $order   = Order::factory()->create();
    $item    = OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);
    $product->update(['archived_at' => now()]);
    // Archiving logic sets is_archived_snapshot on related items
    expect($item->fresh()->is_archived_snapshot)->toBeTrue();
  });

  it('blocks editing an archived item', function () {
    $manager = User::factory()->manager()->create();
    $item    = OrderItem::factory()->create(['is_archived_snapshot' => true]);
    actingAs($manager)
      ->patch(route('orders.items.update', [$item->order_id, $item]), ['quantity' => 2])
      ->assertUnprocessable();
  });

  it('preserves print_quantity after format units_per_sra3_sheet changes', function () {
    $format  = Format::factory()->create(['units_per_sra3_sheet' => 8]);
    $detail  = CustomItemDetail::factory()->create(['format_id' => $format->id, 'print_quantity' => 128, 'units_per_sheet' => 8]);
    $format->update(['units_per_sra3_sheet' => 4]);
    expect($detail->fresh()->print_quantity)->toBe(128);
    expect($detail->fresh()->units_per_sheet)->toBe(8);  // snapshot
  });

  it('preserves price_snapshot after catalog price change', function () { ... });
  it('preserves order total after paper price change', function () { ... });

  it('renders order correctly after product archived', function () {
    $product = Product::factory()->create(['name' => 'Business Cards']);
    $order   = Order::factory()->hasItems(1, ['name_snapshot' => 'Business Cards', 'product_id' => $product->id])->create();
    $product->update(['archived_at' => now()]);
    $manager = User::factory()->manager()->create();
    Livewire::actingAs($manager)
      ->test(App\Livewire\Orders\OrderEdit::class, ['order' => $order])
      ->assertSee('Business Cards')
      ->assertSet('order.items.0.is_archived_snapshot', true);
  });
```

---

### Step 52 — Order Status Transition Tests

**Actions:**
```
Create tests/Feature/Orders/OrderStatusTransitionTest.php (Pest):

  it('rejects advancing draft without items', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->create();
    actingAs($manager)
      ->patch(route('orders.status.update', $order), ['status' => 'new'])
      ->assertRedirect();
    expect($order->fresh()->status)->toBe('draft');
  });

  it('advances draft to new when items exist', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->draft()->hasItems(1)->create();
    actingAs($manager)
      ->patch(route('orders.status.update', $order), ['status' => 'new'])
      ->assertRedirect();
    expect($order->fresh()->status)->toBe('new');
  });

  it('allows full lifecycle as manager', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->hasItems(1)->create(['status' => 'draft']);
    foreach (['new','inwork','toprint','tosend','sent'] as $status) {
      actingAs($manager)
        ->patch(route('orders.status.update', $order), ['status' => $status]);
      expect($order->fresh()->status)->toBe($status);
    }
  });

  it('rejects invalid status transition', function () { ... });

  it('logs status change in order_logs', function () {
    $manager = User::factory()->manager()->create();
    $order   = Order::factory()->hasItems(1)->draft()->create();
    actingAs($manager)->patch(route('orders.status.update', $order), ['status' => 'new']);
    expect(OrderLog::where('order_id', $order->id)->where('field_changed', 'status')->exists())->toBeTrue();
  });

  it('allows designer to advance inwork to toprint', function () { ... });
  it('forbids designer from advancing to tosend', function () { ... });

  it('records payroll when order is marked sent', function () {
    $designer = User::factory()->designer()->create();
    $order    = Order::factory()->tosend()->create();
    $item     = OrderItem::factory()->custom()->create(['order_id' => $order->id]);
    CustomItemDetail::factory()->create(['order_item_id' => $item->id, 'designer_id' => $designer->id]);
    $manager  = User::factory()->manager()->create();
    actingAs($manager)->patch(route('orders.status.update', $order), ['status' => 'sent']);
    expect(DesignerPayroll::where('designer_id', $designer->id)->exists())->toBeTrue();
  });
```

---

## Phase 16 — Final Polish & Documentation

### Step 53 — Database Seeders

**Actions:**
```
Create database/seeders/AdminUserSeeder.php:
  $email = env('ADMIN_EMAIL', 'admin@crm.local')
  $password = env('ADMIN_PASSWORD', Str::password(12))
  User::firstOrCreate(['email' => $email], [
    'name'     => 'Admin',
    'role'     => 'admin',
    'password' => Hash::make($password),
    'must_change_password' => true,
  ])
  $this->command->warn("Admin: {$email} / Password: {$password}")
  $this->command->comment("Change this password after first login!")

Create database/seeders/FormatSeeder.php:
  Common formats with correct units_per_sra3_sheet:
  A3 (297×420, 2), A4 (210×297, 4), A5 (148×210, 8),
  A6 (105×148, 16), 10×15 (100×150, 20), 15×21 (150×210, 8)

Create database/seeders/PaperSeeder.php:
  Coated 130gsm (price_per_sheet=15, delivery_cost=0)
  Coated 250gsm (price_per_sheet=30, delivery_cost=0)
  Coated 300gsm (price_per_sheet=45, delivery_cost=500)  ← 5 UAH delivery
  Uncoated 80gsm (price_per_sheet=8, delivery_cost=0)

Create database/seeders/DatabaseSeeder.php:
  call([AdminUserSeeder::class, FormatSeeder::class, PaperSeeder::class])
```

**Verify:**
```bash
docker compose exec app php artisan db:seed
# Outputs admin credentials
# SELECT COUNT(*) FROM formats; → 6
# SELECT COUNT(*) FROM papers;  → 4
```

---

### Step 54 — Performance & N+1 Audit

**Actions:**
```
Install dev tools:
  composer require --dev barryvdh/laravel-debugbar

Review and fix N+1 queries in these controllers:

OrdersController::index():
  ->with(['manager:id,name', 'client:id,name'])
  ->withCount('items')
  Target: ≤ 3 queries total

OrdersController::edit():
  ->with([
    'manager:id,name', 'client',
    'items' => fn($q) => $q->with([
      'product:id,name,price,archived_at',
      'templateService:id,name,price,archived_at',
      'customItemDetail.format:id,name,units_per_sra3_sheet',
      'customItemDetail.paper:id,name,price_per_sheet,delivery_cost',
      'customItemDetail.designer:id,name',
      'customItemServices.customService:id,name',
      'designFiles.uploader:id,name',
    ]),
    'payments.bankTransaction',
    'payments.createdBy:id,name',
    'logs' => fn($q) => $q->with('user:id,name')->latest()->limit(100),
  ])
  Target: ≤ 12 queries

SendPreparationController::index():
  ->with(['client:id,name', 'items:id,order_id,name_snapshot,type'])
  Target: ≤ 4 queries

Verify with Debugbar in local dev:
  Enable: APP_DEBUG=true in .env
  Open http://localhost:8080/orders → check Queries panel
```

---

### Step 55 — README, Final Checklist & Environment Hardening

**Actions:**
```
Create README.md:

  # CRM Printing Production

  Internal CRM system for managing print production orders, from creation
  through design, production, shipping, and payment reconciliation.

  ## Requirements
  - Docker 24+
  - Docker Compose v2

  ## Quick Start
  ```bash
  git clone <repo-url> crm-printing && cd crm-printing
  cp .env.example .env
  # Edit .env: set APP_KEY (generate below), DB passwords, PrivatBank credentials
  docker compose up -d
  docker compose exec app php artisan key:generate
  docker compose exec app php artisan migrate --seed
  # Outputs admin email and temporary password
  ```
  Open: http://localhost:8080
  Login with seeded admin credentials and change password on first login.

  ## Running Tests
  ```bash
  docker compose exec db mysql -uroot -psecret \
    -e "CREATE DATABASE IF NOT EXISTS crm_printing_test;"
  docker compose exec app php artisan test
  ```

  ## Useful Commands
  ```bash
  # Create a user manually
  php artisan user:create "Name" email@example.com admin|manager|designer

  # Trigger bank transaction import manually
  php artisan queue:work --queue=bank --once

  # View failed jobs
  php artisan queue:failed

  # Retry failed jobs
  php artisan queue:retry all

  # Clear all caches
  php artisan optimize:clear
  ```

  ## Architecture
  See ARCHITECTURE.md for system design decisions.
  See TSD.md for technical implementation details.
  See PRD.md for business requirements.

FINAL VERIFICATION CHECKLIST:
Run each item in order:

  [ ] docker compose up -d — all 6 containers healthy (docker compose ps)
  [ ] php artisan migrate:status — all migrations: Ran
  [ ] php artisan test --compact — 0 failures, 0 errors
  [ ] npm run build — no errors, assets built
  [ ] php artisan livewire:list — all components discovered, no errors
  [ ] php artisan route:list — no missing controller errors
  [ ] php artisan db:seed — seeder runs without errors

  FUNCTIONAL:
  [ ] Login as admin → can access /admin/products
  [ ] Login as manager → GET /admin/products → 403
  [ ] Login as designer → GET /orders → 403 (redirected to /my-orders)
  [ ] Admin creates product at 100.00 UAH → DB stores 10000
  [ ] Manager creates order → add product item → total updates correctly
  [ ] Manager creates custom item (A6, 130gsm coated, 121 units)
      → print_quantity = 128, paper cost = ceil(128/16)×15 = 120 kopecks
  [ ] Upload design file to order item → download works, path not public
  [ ] Seed a BankTransaction with description containing order number
      → run php artisan queue:work --once
      → Payment record created, order payment_status updated
  [ ] Archive a product → order item shows is_archived_snapshot=true
      → old order still displays correct name and price
  [ ] Advance order through all statuses: draft→new→inwork→toprint→tosend→sent
      → order_logs has entry for each status change
  [ ] Designer assigned to custom item can log in and see only that order
```

---

## Quick Reference for Claude Code Sessions

### Start a new session:
```
I'm working on a CRM system for print production (Laravel 13 + Livewire 4 + Flux UI v2 + Tailwind CSS v4).
Read implement.md and continue with Phase X, Step Y.
The project docs are in PRD.md, TSD.md, and ARCHITECTURE.md.
```

### If implementation context is needed:
```
Read PRD.md for business requirements.
Read TSD.md for technical implementation details (service code, interfaces, examples).
Read ARCHITECTURE.md for design decisions and ADRs.
```

### Key rules (paste if Claude forgets):
```
MANDATORY RULES — never violate:
1. All money: bigint kopecks in DB, int in PHP, MoneyCast on models. Never float arithmetic.
2. Snapshots (name_snapshot, price_snapshot, units_per_sheet, print_quantity):
   written ONCE on create, NEVER updated.
3. No business logic in controllers or Livewire components. Services only.
4. No raw SQL. Eloquent or Query Builder only.
5. declare(strict_types=1) in every PHP file.
6. Livewire actions that write data must call $this->authorize() at the top.
7. Catalog items use archived_at (not deleted_at). Never hard-delete catalog data.
8. OrderTotalService uses saveQuietly() to avoid double audit log entries.
9. PricingService arithmetic: integer × integer only. resolveModel() for dispatch.
10. Tests use Pest syntax, RefreshDatabase, and separate test DB (crm_printing_test).
11. All price inputs use <x-money-input> Blade component — value arrives as kopeck integer.
12. Use Flux UI components (<flux:input>, <flux:select>, <flux:modal>, etc.) for all UI.
```
