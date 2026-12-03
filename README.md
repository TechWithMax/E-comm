# MAISON — Fashion E-Commerce Platform

MAISON is a Laravel + PostgreSQL fashion storefront with a role-based administration area. It is being built in phases so that each layer is reviewed, tested and stable before the next one is added.

**Current status**

| Phase | Scope | Status |
| --- | --- | --- |
| 1 | Authentication, customer profiles, roles and permissions, addresses, store settings, audit logs, storefront foundation | Complete |
| 2 | Admin shell, dashboard, categories, brands, sizes and colours, products, variants, inventory ledger, staff and role management | Complete |
| 3 | Cart, guest checkout, orders, Paystack payments and webhooks, coupons, reports | Not started |

Phase 2 does not seed any fictitious products, customers or orders. The catalogue starts empty and is populated by store staff.

---

## Technology

- **Laravel 12** (PHP 8.4)
- **PostgreSQL** (the development machine uses PostgreSQL 19 on port `5433`; any PostgreSQL 14+ instance works)
- **Blade + Tailwind CSS 3 + Alpine.js**
- **Chart.js** for the admin dashboard
- **Vite 6**
- **Paystack** for payments (Phase 3)

---

## Requirements (Windows)

Install and verify:

```powershell
php -v          # PHP 8.4.x with pdo_pgsql and fileinfo enabled
composer -V     # Composer 2.x
node -v         # Node 20 or newer
npm -v
psql --version  # PostgreSQL client tools
```

Enable the required PHP extensions in `php.ini` if they are missing:

```ini
extension=pdo_pgsql
extension=pgsql
extension=fileinfo
extension=mbstring
extension=openssl
```

---

## First-time setup (Windows PowerShell)

All commands below are run from the project directory:

```powershell
cd C:\Users\<you>\Desktop\fashion-Website
```

### 1. Create the databases

Use the PostgreSQL superuser (or a dedicated role with `CREATEDB`) and the port your server listens on. The examples use `5433`; change it to `5432` if that is your server.

```powershell
psql -h 127.0.0.1 -p 5433 -U postgres -c "CREATE DATABASE fashion_website;"
psql -h 127.0.0.1 -p 5433 -U postgres -c "CREATE DATABASE fashion_website_testing;"
```

If the databases already exist, skip this step.

### 2. Create the environment file

```powershell
Copy-Item .env.example .env
```

Edit `.env` and set at least:

```dotenv
APP_NAME=MAISON
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Africa/Accra

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=fashion_website
DB_USERNAME=postgres
DB_PASSWORD=your-postgres-password

FILESYSTEM_DISK=public
STORE_DEFAULT_CURRENCY=GHS
STORE_DEFAULT_COUNTRY=GH
```

Do not commit `.env`. It is excluded by `.gitignore`.

### 3. Install PHP and JavaScript dependencies

```powershell
composer install
php artisan key:generate
php artisan storage:link
npm install
```

### 4. Run migrations and reference seeders

```powershell
php artisan migrate --seed
```

This creates the schema and seeds:

- the five roles and their permissions
- default store settings
- standard sizes and a starter colour palette

It does **not** create products, customers or orders.

### 5. Create the first Super Administrator

Run the interactive command:

```powershell
php artisan app:create-admin
```

You will be prompted for an email address, full name and password (minimum 10 characters). The command updates the account if the email already exists and assigns the Super Administrator role.

You can also pass values explicitly (avoid leaving real passwords in shell history):

```powershell
php artisan app:create-admin admin@example.com --name="Store Owner"
```

### 6. Build frontend assets

```powershell
npm run build
```

For active development, run Vite in a second terminal instead:

```powershell
npm run dev
```

### 7. Start the application

```powershell
php artisan serve
```

Open <http://127.0.0.1:8000>. Sign in at `/login` with the administrator account, then open `/admin`.

---

## Running tests

Create a separate testing database so the development data is never touched:

```powershell
psql -h 127.0.0.1 -p 5433 -U postgres -c "CREATE DATABASE fashion_website_testing;"
```

Create `.env.testing` in the project root (it is gitignored) and point it at that database:

```dotenv
APP_ENV=testing
APP_DEBUG=true
APP_KEY=base64:replace-with-a-test-key

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=fashion_website_testing
DB_USERNAME=postgres
DB_PASSWORD=your-postgres-password

CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
MAIL_MAILER=array
FILESYSTEM_DISK=local
```

Generate a key once:

```powershell
php artisan key:generate --env=testing
```

Then run:

```powershell
php artisan test
```

Other useful checks:

```powershell
vendor\bin\pint app database routes tests
npm run build
php artisan route:list --path=admin
```

The test suite uses `RefreshDatabase`; it migrates the testing database automatically.

---

## Roles and permissions

| Role | Access |
| --- | --- |
| **Super Administrator** | Everything, including team and role management. Implicitly passes every permission check. |
| **Store Administrator** | Dashboard, catalogue, products and variants, brands, categories, inventory, orders, customers, payments, coupons, shipping, reports and settings. Cannot manage team members. |
| **Inventory Manager** | Dashboard, product viewing, inventory viewing and stock adjustments, reports. Cannot create or edit products, categories, brands or team members. |
| **Order Manager** | Dashboard, orders, customers, payments, shipping and reports. Order screens arrive in Phase 3. |
| **Customer** | Storefront account, profile and addresses. No administration access. |

Access is enforced by route middleware (`role` and `permission`) and again by form-request authorization. Inactive accounts are blocked from the administration even if their role would otherwise allow access.

### Admin routes

| Area | Route |
| --- | --- |
| Dashboard | `/admin` |
| Products | `/admin/products` |
| Categories | `/admin/categories` |
| Sizes and colours | `/admin/sizes`, `/admin/colours` |
| Brands | `/admin/brands` |
| Inventory | `/admin/inventory` |
| Stock history | `/admin/inventory/history` |
| Team and roles | `/admin/team` |

---

## Catalogue and inventory behaviour

- Products belong to a category and optionally a brand.
- Every product has at least one variant. A variant is a size/colour combination with its own SKU, price override and stock level.
- Opening stock is entered when a variant is created and is recorded as an `initial` inventory movement.
- After creation, stock is **only** changed through the Inventory screen. Editing a product cannot overwrite stock.
- Every adjustment stores the reason, quantity before, quantity after, user, timestamp, optional reference and note.
- Stock can never fall below zero. Damage and shrinkage adjustments must be negative.
- A size or colour that is used by a variant cannot be deleted.
- Deleting a category that still contains products requires moving those products to another category first.
- Deleting a brand keeps its products and clears the brand reference.
- Products are soft-deleted (archived) so historical references remain intact.
- Images are validated (`jpg`, `jpeg`, `png`, `webp`, max 4 MB) and stored on the `public` disk. Run `php artisan storage:link` once.
- Product, category, brand, staff and inventory actions are written to `audit_logs`.

---

## Paystack setup (Phase 3)

Paystack integration is not active yet. The environment placeholders already exist in `.env.example`, and checkout/payment code will be added in Phase 3.

When the integration is implemented:

1. Create a Paystack account and use **Test mode** first.
2. Copy the public and secret keys from **Settings → API Keys & Webhooks**.
3. Add them to `.env`:

```dotenv
PAYSTACK_PUBLIC_KEY=pk_test_xxxxxxxxxxxxxxxxxxxxx
PAYSTACK_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxxxxxxx
PAYSTACK_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxxxxxxx
PAYSTACK_PAYMENT_URL=https://api.paystack.co
```

4. Point the Paystack webhook URL at the public HTTPS address of the application, for example:

```text
https://your-public-domain.example/webhooks/paystack
```

For local development, expose the app with a trusted HTTPS tunnel and use the tunnel URL plus `/webhooks/paystack`. Do not use an untrusted proxy.

Security rules for the integration:

- The secret key and webhook secret stay server-side and must never appear in Blade, JavaScript or logs.
- Every webhook must have its signature verified before any order state changes.
- Payment verification must be confirmed with Paystack’s verify endpoint, not only by the browser redirect.
- Webhook handling and stock deduction must be idempotent so retries cannot double-charge or double-deduct stock.
- Failed verification, amount mismatches or currency mismatches must leave the order unpaid.
- Raw card details never touch the application; Paystack hosts the payment form.
- Use live keys only after end-to-end testing with test keys and test cards.

Never commit `.env` or any file containing live keys.

---

## Project structure

```text
app/
  Console/Commands/CreateAdminUser.php   First administrator setup
  Http/Controllers/Admin/                Admin screens
  Http/Middleware/                       Role and permission enforcement
  Http/Requests/Admin/                   Validation and authorization
  Models/                                Users, roles, catalogue, inventory, audit
  Services/                              Product, inventory and audit services
database/
  migrations/                            Schema, in phase order
  seeders/                               Roles, store settings, sizes and colours
  factories/                             Test factories only
resources/
  css/app.css                            Tailwind entry point
  js/app.js                              Alpine bootstrap
  js/admin.js                            Variant repeater and dashboard chart
  views/admin/                           Administration screens
  views/components/admin/                Admin layout and UI components
  views/components/store/                Storefront layout
routes/
  web.php                                Storefront and admin routes
  auth.php                               Breeze authentication routes
tests/
  Feature/                               Access, catalogue, inventory and staff tests
  Support/AdminTestHelpers.php           Role-aware test helpers
```

---

## Common issues

**`could not find driver` or `pdo_pgsql` errors**

Enable `pdo_pgsql` and `pgsql` in `php.ini`, then restart the terminal.

**Connection refused on port 5433**

Check the PostgreSQL service and port:

```powershell
Get-Service *postgres*
psql -h 127.0.0.1 -p 5433 -U postgres -l
```

Update `DB_PORT` in `.env` if the server is on `5432`.

**`Vite manifest not found`**

Run `npm run build` (production) or `npm run dev` (development).

**Uploaded images return 404**

Run `php artisan storage:link` and confirm `FILESYSTEM_DISK=public`.

**Permission denied when writing cache, sessions or logs**

Ensure `storage` and `bootstrap/cache` are writable by the account running PHP. On Windows, running the terminal as the same user who owns the project is usually enough.

**Changes to `.env` are ignored**

Clear cached configuration:

```powershell
php artisan config:clear
php artisan cache:clear
```

---

## Roadmap

- **Phase 3:** cart, guest checkout, order lifecycle, Paystack initialisation/verification/webhooks, coupons, reporting, order management screens.
- **Phase 4:** production hardening, final documentation and deployment checks.

No phase ships with fake business data, simulated payment success or insecure shortcuts.
#   E - c o m m  
 #   E - c o m m  
 