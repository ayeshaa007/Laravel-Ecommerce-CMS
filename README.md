# AYZORA

**A Laravel e-commerce storefront and admin CMS with role-based access control, inventory tracking, order management, analytics, and audit logging.**

AYZORA is a portfolio project built with Laravel 13, PHP 8.3, MySQL, and Blade. It has two sides:

- **Storefront** — customers register, browse products and categories, search, manage a cart, check out with Cash on Delivery, and review their orders and profile.
- **Admin CMS** — staff manage the catalogue, customers, orders, inventory, exports, analytics, audit history, and staff roles according to their permissions.

The workflows described below reflect the current implementation. Authorization, order archiving, exports, and the RBAC commands are covered by the automated test suite. No hosted demo is included in this repository; the [screenshots](#screenshots) were captured from the local application against an isolated development database with synthetic demo records. Run the project locally with the steps below.

---

## Screenshots

Captured from the local application against an isolated development database; all names, emails, and orders shown are synthetic demo data. They are documentation assets, not a hosted demo.

### Storefront home

![AYZORA storefront home page](docs/screenshots/01-storefront-home.png)

### Admin dashboard

![AYZORA admin dashboard](docs/screenshots/06-admin-dashboard.png)

### Analytics

![AYZORA analytics dashboard](docs/screenshots/08-analytics.png)

The complete set of ten captures (home, product listing, product details, cart, checkout, dashboard, orders, analytics, staff management, and audit log) is in [`docs/screenshots/`](docs/screenshots/).

---

## Contents

- [Screenshots](#screenshots)
- [Features](#features)
- [Technology stack](#technology-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Environment configuration](#environment-configuration)
- [Demo accounts](#demo-accounts)
- [RBAC roles and permission boundaries](#rbac-roles-and-permission-boundaries)
- [Storefront workflow](#storefront-workflow)
- [Admin workflows](#admin-workflows)
- [Inventory and stock ledger](#inventory-and-stock-ledger)
- [Analytics and exports](#analytics-and-exports)
- [Audit logging](#audit-logging)
- [Routes](#routes)
- [Testing](#testing)
- [Project structure](#project-structure)
- [Security and production deployment](#security-and-production-deployment)
- [Backup and restore](#backup-and-restore)
- [Known limitations](#known-limitations)
- [Author](#author)
- [License](#license)

---

## Features

### Storefront

- Customer registration, login, and logout.
- Account-gated storefront: guests are redirected to registration/login before browsing.
- Home page with the newest categories and products.
- Product listing with search and category filtering.
- Product details with brand, colours, long description, stock state, and similar products.
- Cart drawer for adding items without leaving the page.
- Cart page with quantity increase/decrease and item removal.
- Stock-aware cart: adding an item reserves stock immediately; removing or reducing it returns stock.
- Checkout with customer name, email, phone, full delivery address, optional postal code/landmark, and Cash on Delivery.
- Order confirmation page and customer order history.
- Profile page for name, email, phone, password change, and recent orders.

### Admin dashboard and catalogue

- Dashboard with catalogue counts, customer count, active order count, recent orders, and low-stock alerts.
- Product create, edit, and delete (soft delete).
- Category create, edit, and delete (soft delete).
- Product details: brand, colours, and full description.
- Customer list with search, customer detail pages, order history, and lifetime delivered spend.
- Customer deletion (soft delete) restricted to Super Admin.

### Orders, fulfillment, and archived orders

- Active order list with customer, delivery, item, quantity, and value information.
- Order detail view with line items.
- Status workflow: Pending → Processing → Shipped → Delivered, with Cancelled allowed at the appropriate stages.
- Guarded status transitions (for example, a cancelled order cannot jump straight to delivered).
- Cancelling an order restocks its items; reopening a cancelled order re-deducts stock if available.
- Archive instead of hard delete: archived orders leave the active list but remain available for history.
- Archived orders are read-only; their status cannot be changed.
- Archiving a pending/processing order returns its stock; shipped, delivered, and cancelled orders keep their final stock position.
- PDF invoice and packing slip downloads (DomPDF).

### Analytics and reporting

- Date-range presets: Today, Last 7 Days, and Last 30 Days.
- Fulfilled revenue (delivered orders only, including archived delivered orders for historical reporting).
- Average order value across delivered orders.
- Pending fulfillment count (active pending/processing orders in range).
- Low-stock SKU count.
- Revenue-trend and delivered-order-volume charts (Chart.js).
- Orders CSV export and inventory CSV export.
- PDF invoice and packing slip exports.

### Inventory and stock ledger

- Stock reservation on add-to-cart and release on cart removal/decrease.
- Reservation-to-order conversion recorded when checkout completes.
- Restock on cancellation and re-deduction when a cancelled order is reopened.
- Restock when an open order is archived; final orders are not restocked.
- Low-stock threshold per product (default `5`).
- Low-stock email alert when a product crosses its threshold.
- Permanent stock-movement ledger with reason, delta, resulting quantity, reference, and actor.
- Abandoned-cart reservation release command, scheduled every 15 minutes.
- Inventory CSV with quantity, threshold, and low-stock status.

### Access control, staff, and audit

- Spatie Laravel Permission with three canonical staff roles and 21 permissions.
- Super Admin bypasses individual permission checks and receives the full permission matrix.
- Explicit Super Admin grant command; seeding never assigns a staff role.
- Pending-access page for admin accounts that do not yet hold a role.
- Staff management screen: search/filter admin accounts, inspect roles and direct permissions, assign Catalog Manager or Order Manager, remove access.
- Guardrails: staff cannot change their own role or remove their own access; the last Super Admin cannot be removed or deleted.
- Audit log for staff changes to products, orders, and staff roles.
- Read-only RBAC preflight and health-check commands.

---

## Technology stack

| Layer | Technology |
|---|---|
| Language | PHP 8.3+ |
| Framework | Laravel 13 |
| Templating | Blade |
| Database | MySQL 8+ (SQLite is used only by the automated test suite) |
| Authentication | Laravel session authentication |
| Authorization | `spatie/laravel-permission` 8 |
| PDF exports | `barryvdh/laravel-dompdf` 3 |
| Charts | Chart.js 4 (loaded from jsDelivr CDN) |
| Styling | Plain CSS with design tokens; no CSS framework |
| Fonts | Self-hosted Inter and Cormorant Garamond |
| Front-end behaviour | Vanilla JavaScript (`public/js/ayzora.js`) |
| Tests | PHPUnit 12 |
| Build tooling | Vite/Tailwind packages are present, but the current Blade views load prebuilt assets from `public/`; a front-end build is not required to run the app. |

---

## Requirements

- PHP **8.3 or newer** with the extensions Laravel and DomPDF require (`ctype`, `dom`, `fileinfo`, `json`, `libxml`, `mbstring`, `openssl`, `PDO`, `pdo_mysql`, `tokenizer`, `XML`).
- `zip` enabled in PHP, or an `unzip`/`7z` binary on the PATH, so Composer can extract package archives.
- Composer 2.
- MySQL 8+ with `utf8mb4` support. The local development environment uses Laragon with MySQL 8.4.
- A web server or PHP's built-in server (`php artisan serve`).
- Optional: Node.js only if you intend to work on the Vite/Tailwind scaffold.

---

## Installation

The commands below assume the project is in a directory named `ecommerce-cms` and that `php` and `composer` are available in your terminal.

### 1. Install PHP dependencies

```bash
cd ecommerce-cms
composer install
```

### 2. Create the environment file and application key

**Windows:**

```bat
copy .env.example .env
php artisan key:generate
```

**macOS / Linux:**

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Create the database

Create an empty MySQL database using the name in `.env` (the example uses `ayzora`):

```sql
CREATE DATABASE ayzora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then update `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` if your local MySQL settings differ.

### 4. Run migrations and seed the demo data

```bash
php artisan migrate
php artisan db:seed
```

### 5. Grant the seeded admin Super Admin access

Seeding creates the role definitions but **intentionally assigns no staff role**. The seeded admin account therefore lands on the pending-access page until it is granted a role.

```bash
php artisan rbac:grant-super-admin admin@example.com --confirm
php artisan rbac:health-check
```

A healthy result reports the permission count, role counts, `Super Admins: 1` (or more), `Unmapped admins: 0`, and ends with:

```text
RBAC health check passed.
```

If you already have another Super Admin, skip the grant command. If you changed the seeded admin email, use that email instead.

### 6. Start the application

```bash
php artisan serve
```

Open **http://127.0.0.1:8000**.

With Laragon/Apache, point a virtual host at the project's `public/` directory and set `APP_URL` accordingly.

### Fresh reset

`migrate:fresh --seed` **drops every table and destroys all data**. Use it only on a development database:

```bash
php artisan migrate:fresh --seed
php artisan rbac:grant-super-admin admin@example.com --confirm
php artisan rbac:health-check
```

A fresh reset removes all role assignments, so the grant step must be repeated.

### Scheduled tasks

Abandoned carts hold reserved stock. The scheduler releases reservations from carts older than 60 minutes every 15 minutes:

```bash
php artisan schedule:work
```

In production, configure the usual Laravel cron entry instead:

```cron
* * * * * cd /path/to/ecommerce-cms && php artisan schedule:run >> /dev/null 2>&1
```

You can also run the release command manually:

```bash
php artisan stock:release-expired --minutes=60
```

### Optional hero media

To show a looping hero video on the storefront home page, place a muted clip at `public/videos/hero.mp4` and optionally a poster at `public/images/hero.jpg`. Without a video, the hero uses `public/images/hero.jpg` if present; otherwise it falls back to a product collage when enough products exist.

The demo products and categories use remote image URLs from Unsplash. A helper command also exists:

```bash
php artisan shop:fetch-images
```

It downloads demo images into `public/images/seed/` from an external service and then re-runs `db:seed`. The current seeders still point at the remote Unsplash URLs, so this command does not replace the seeded product images, and the re-seed resets the demo accounts and catalogue. Use `--no-seed` to download without re-seeding.

---

## Environment configuration

`.env.example` is safe to commit and contains no real credentials. `.env` is ignored by Git and must never be committed.

| Variable | Purpose | Example / default |
|---|---|---|
| `APP_NAME` | Brand name | `AYZORA` |
| `APP_ENV` | Environment | `local` |
| `APP_KEY` | Encryption key | Generated by `php artisan key:generate`; keep secret |
| `APP_DEBUG` | Detailed error output | `true` locally, `false` in production |
| `APP_URL` | Base application URL | `http://localhost:8000` |
| `DB_CONNECTION` | Database driver | `mysql` |
| `DB_HOST` / `DB_PORT` | Database endpoint | `127.0.0.1` / `3306` |
| `DB_DATABASE` | Database name | `ayzora` |
| `DB_USERNAME` / `DB_PASSWORD` | Database credentials | Set locally; never commit |
| `RBAC_STAFF_PENDING_CONTACT` | Contact shown to admins without a staff role | `support@example.com` |
| `MAIL_MAILER` | Mail transport | `log` locally; configure SMTP in production |
| `SESSION_DRIVER` | Session storage | `database` |
| `CACHE_STORE` | Cache storage | `database` |
| `QUEUE_CONNECTION` | Queue connection | `database` |
| `FILESYSTEM_DISK` | File storage | `local` |

Set `RBAC_STAFF_PENDING_CONTACT` to a monitored mailbox before deploying. Admins without a role see this address on the pending-access page.

The local `.env.example` uses `MAIL_MAILER=log`, so low-stock alerts are written to the Laravel log instead of being emailed. Configure a real mail transport in production if you want those alerts delivered.

---

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Customer | `user@example.com` | `password` |

> **Development-only credentials.** These accounts are created by the demo seeder for local evaluation. Never use them in production. Replace or remove the demo accounts, set strong unique passwords, and do not run the demo seeders against a production database.

The Admin account is created with the `admin` account type but **no staff role**. Until `rbac:grant-super-admin` is run, it is redirected to the pending-access page. The Customer account can use the storefront immediately.

`php artisan db:seed` is idempotent for record creation, but it **resets the two demo passwords and the demo product data on every run**. Do not run it on production.

---

## RBAC roles and permission boundaries

Seeding creates three canonical roles and 21 permissions. It assigns no user to a role.

| Role | Intended use | Permissions |
|---|---|---|
| **Super Admin** | Full access, staff management, audit review, destructive/archive actions | All 21 permissions |
| **Catalog Manager** | Catalogue and inventory work | `dashboard.view`, `products.view`, `products.create`, `products.edit`, `categories.view`, `categories.create`, `categories.edit`, `stock.view`, `stock.adjust`, `inventory.export` |
| **Order Manager** | Order, customer, and reporting work | `dashboard.view`, `products.view`, `stock.view`, `orders.view`, `orders.status.update`, `orders.export`, `customers.view`, `analytics.view` |

**Super Admin-only boundaries** include `products.delete`, `categories.delete`, `orders.delete` (the archive action), `customers.delete`, `audit.view`, and `staff.manage`. Delete operations are soft deletes or archive actions; they do not hard-delete historical records.

Important RBAC behaviour:

- **Super Admin is never auto-granted.** Use `php artisan rbac:grant-super-admin <email> --confirm`.
- The web staff screen can assign **Catalog Manager** or **Order Manager**. The Super Admin role is intentionally CLI-only.
- The **last Super Admin** cannot be removed or deleted.
- Staff cannot change their own role or remove their own access.
- An admin account with no staff role and no direct permission is sent to `/admin/pending-access` and sees the `RBAC_STAFF_PENDING_CONTACT` address.
- `php artisan rbac:health-check` verifies the permission catalogue, role definitions, matrix drift, and Super Admin coverage.
- `php artisan rbac:preflight` is a read-only readiness check; add `--require-super-admin` to make a missing Super Admin fatal.
- Legacy-role upgrade helpers exist for older installations: `php artisan rbac:merge-legacy-roles` and `php artisan rbac:apply-role-map {file}`. Both support dry-run/confirmation options.

Not every permission has a dedicated screen. Permissions gate the routes and actions that exist in the application.

---

## Storefront workflow

1. **Register or log in.** Storefront routes require an authenticated customer or admin account. The root URL `/` redirects guests to registration; authenticated users go to the admin or customer dashboard.
2. **Browse.** The customer home page shows recent categories and products. The product listing supports search and category filters.
3. **View a product.** Product details include the brand, colour options, full description, stock state, and similar products.
4. **Add to cart.** The cart drawer updates without a page reload. Stock is reserved as soon as the item is added.
5. **Adjust the cart.** Increase/decrease quantities or remove items; reserved stock is returned when appropriate.
6. **Check out.** Provide the delivery name, email, phone, address, city, state, and optional postal code/landmark. Payment is Cash on Delivery.
7. **Confirm.** The order is created as `pending`, the cart is cleared, and a confirmation page is shown.
8. **Track orders.** Customers can open their order list and individual order details.
9. **Manage the profile.** Customers can update their name, email, and phone, or change their password.

---

## Admin workflows

### Dashboard

The admin dashboard shows catalogue counts, customer count, active orders, the five most recent active orders, and up to ten low-stock products. Sections are hidden or zeroed when the current role lacks the relevant permission.

### Catalogue

- Create and edit categories and products.
- Products store a name, short description, price, quantity, image URL, and category. Product details add a brand, colour options, and a full description.
- Products and categories are soft-deleted; historical references remain valid.

### Customers

- The customer list shows customer accounts only, with name search.
- The customer detail page shows the customer's orders, order counts, and lifetime delivered spend.
- Customer deletion is a soft delete and requires `customers.delete` (Super Admin).

### Orders

1. Open **Orders** to see the active order list.
2. Open an order to see delivery details, line items, quantities, and prices.
3. Change status only through the allowed transitions:
   - `pending` → `processing` or `cancelled`
   - `processing` → `shipped` or `cancelled`
   - `shipped` → `delivered` or `cancelled`
   - `delivered` → final
   - `cancelled` → `pending` (reopen)
4. Cancelling restocks the items. Reopening re-deducts stock and fails safely if stock is unavailable.
5. Use **Archive Order** instead of deleting. The order leaves the active list and appears under **Archived Orders**.
6. Archived orders are read-only. Archiving a pending/processing order restocks it; shipped, delivered, and cancelled orders keep their final stock position.
7. Download a **PDF invoice** or **packing slip** from the order list.

### Staff

- Open **Staff** to see admin accounts, mapping statistics, and search/role filters.
- The detail page shows canonical roles, direct permissions, role history, and account audit entries.
- Assign **Catalog Manager** or **Order Manager**, or remove staff access.
- The screen blocks self-role changes and protects the last Super Admin.

### Audit log

- Open **Audit Log** to review staff actions, newest first, 25 per page.
- Filter by action prefix, admin, and date range.
- The log records staff changes to products, orders, and staff roles. Customer activity is not logged.

---

## Inventory and stock ledger

AYZORA treats stock as a ledger, not just a number on the product row.

| Event | Stock effect | Ledger reason |
|---|---|---|
| Add to cart / increase quantity | Reserve/deduct | `reservation` |
| Remove or decrease cart item | Return | `reservation_released` |
| Checkout | Convert the reservation to a permanent deduction | `order_placed` |
| Cancel order | Return every item | `order_cancelled` |
| Reopen cancelled order | Re-deduct every item | `order_placed` |
| Archive open order | Return every item | `order_archived` |
| Manual service adjustment | Apply signed delta | `manual_adjustment` |
| Restock | Add units | `restock` |

- The `stock_movements` table stores the signed delta, resulting quantity, reason, note, reference (order/cart), and acting user.
- The default low-stock threshold is `5` per product.
- A low-stock email is sent to Super Admins and Catalog Managers only when stock crosses the threshold, not on every movement below it.
- `stock:release-expired` returns stock from abandoned carts older than the configured age (default 60 minutes). The scheduler runs it every 15 minutes.
- The dashboard and analytics page surface low-stock counts. The inventory CSV includes quantity, threshold, and status.

The current UI exposes stock through the cart/order lifecycle and product editing. The `stock.adjust` permission is defined in the matrix, but there is no separate manual-adjustment screen in this release.

---

## Analytics and exports

### Analytics definitions

- **Fulfilled revenue** — sum of `total_amount` for delivered orders in the selected range. COD revenue is recognised on delivery. Archived delivered orders remain eligible for historical reporting; archived open and cancelled orders are never revenue.
- **Average order value** — fulfilled revenue divided by the number of delivered orders.
- **Pending fulfillment** — active orders in `pending` or `processing` status created within the range.
- **Low-stock SKUs** — products at or below their `low_stock_threshold`.
- **Charts** — daily revenue trend and daily delivered-order volume, zero-filled for days with no activity.

Date presets are Today, Last 7 Days, and Last 30 Days. Charts use Chart.js 4.5 from jsDelivr; an offline or strict-CSP deployment must self-host the script.

### Exports

| Export | Route | Permission | Contents |
|---|---|---|---|
| Orders CSV | `/admin/orders/export/csv` | `orders.export` | Order ID, customer, email, total, status, payment method, created date, archived flag, archived date |
| Inventory CSV | `/admin/inventory/export/csv` | `inventory.export` | Product ID, name, SKU field, quantity on hand, low-stock threshold, status |
| Invoice PDF | `/admin/orders/{order}/invoice` | `orders.view` | Order invoice |
| Packing slip PDF | `/admin/orders/{order}/packing-slip` | `orders.view` | Packing slip |

The inventory export includes a SKU column, but the current product schema does not store a SKU; those values render as `N/A`.

---

## Audit logging

The audit log is designed for staff accountability:

- Product and order create/update/delete events are recorded when the acting user is staff (`users.role = admin`).
- Staff role assignments, removals, syncs, legacy migrations, and staff account deletions are recorded with old/new role labels and the source.
- Each entry stores the action, model type/id, old and new values, admin id, IP address, user agent, and timestamp.
- Customer activity is intentionally not logged.
- The audit log page requires `audit.view`, which only Super Admin holds in the default matrix.

---

## Routes

### Storefront

Registration, login, and the root redirect are public. Browsing, cart, checkout, orders, and profile routes require authentication; admins may also open them.

| Page | Method | Path |
|---|---|---|
| Root redirect | GET | `/` |
| Register | GET / POST | `/register`, `/register/user` |
| Login | GET / POST | `/login`, `/login/user` |
| Logout | POST | `/logout` |
| Customer home | GET | `/user/dashboard` |
| Products | GET | `/products` |
| Product details | GET | `/products/{id}` |
| Categories | GET | `/categories` |
| Cart | GET | `/carts` |
| Add to cart | POST | `/cart/add/{product_id}` |
| Increase / decrease | POST | `/cart/increase/{id}`, `/cart/decrease/{id}` |
| Remove cart item | DELETE | `/delete/cart/{id}` |
| Checkout | GET / POST | `/checkout`, `/order` |
| Order confirmation | GET | `/orders/{id}/confirmation` |
| My orders | GET | `/orders/list` |
| Order details | GET | `/orders/{id}` |
| Profile | GET / POST | `/profile` |
| Change password | POST | `/profile/password` |

### Admin

Unless noted, admin routes require authentication, the `admin` account type, and the relevant permission. The pending-access page requires authentication only, because it is where admin accounts without a role are redirected.

| Page | Method | Path |
|---|---|---|
| Dashboard | GET | `/admin/dashboard` |
| Customers | GET | `/list/users` |
| Customer details | GET | `/admin/users/{id}` |
| Delete customer | DELETE | `/delete/user/{id}` |
| Categories | GET | `/category/list` |
| Add / edit category | GET / POST | `/category/add/form`, `/category/add`, `/category/edit/form/{id}`, `/category/edit/{id}` |
| Delete category | DELETE | `/category/delete/{id}` |
| Products | GET | `/product/list` |
| Add / edit product | GET / POST | `/product/add/form`, `/product/add`, `/product/edit/form/{id}`, `/product/edit/{id}` |
| Delete product | DELETE | `/product/delete/{id}` |
| Active orders | GET | `/admin/orders/list` |
| Order details | GET | `/admin/orderItems/order/{id}` |
| Update status | POST | `/order/status/{id}` |
| Archive order | POST | `/order/delete/{id}` |
| Archived orders | GET | `/admin/orders/archived` |
| Analytics | GET | `/admin/analytics` |
| Analytics series | GET | `/admin/analytics/series` |
| Audit log | GET | `/admin/audit-log` |
| Staff | GET | `/admin/staff`, `/admin/staff/{id}` |
| Assign role | POST | `/admin/staff/{id}/role` |
| Remove access | DELETE | `/admin/staff/{id}/access` |
| Orders CSV | GET | `/admin/orders/export/csv` |
| Inventory CSV | GET | `/admin/inventory/export/csv` |
| Invoice PDF | GET | `/admin/orders/{order}/invoice` |
| Packing slip PDF | GET | `/admin/orders/{order}/packing-slip` |
| Pending access | GET | `/admin/pending-access` |

The order archive route and permission are named `delete`, but the controller archives the order instead of hard-deleting it.

---

## Testing

Run the full suite:

```bash
php artisan test
```

The test environment is SQLite in-memory (`phpunit.xml`), so the suite does not read or modify the development MySQL database.

At the time of this documentation review the suite reports:

```text
105 tests, 549 assertions, 0 failures
```

Coverage areas include:

- Order archiving and archived-order read-only policy.
- Order PDF export.
- RBAC enforcement and end-to-end access.
- Super Admin grant, health check, preflight, role map, and legacy-role merge commands.
- Seeder definitions and permission catalogue integrity.
- Super Admin and role-mutation guards.
- Staff management.
- Archive behaviour.

Useful focused commands:

```bash
php artisan test --filter=Rbac
php artisan test --filter=Staff
php artisan test --filter=Archive
```

`composer test` runs `config:clear` and then the same test suite.

---

## Project structure

```text
app/
  Console/Commands/       RBAC, stock, and demo-image commands
  Http/Controllers/       Storefront, admin, exports, analytics, staff
  Http/Middleware/        Admin, customer, and permission middleware
  Models/                 Eloquent models and the Auditable concern
  Services/               StaffRoleService and StockService
  Support/                Rbac, RbacInspector, SuperAdminGuard
config/
  rbac.php                Pending-access contact and legacy role map
database/
  migrations/             Schema and RBAC/inventory/archive migrations
  seeders/                Demo users, categories, products, RBAC definitions
docs/
  design-spec.md          Colour, contrast, and layout specification
  backup-and-restore.md    Backup and restore guide
public/
  css/                    Design tokens and page styles
  fonts/                  Self-hosted Inter and Cormorant Garamond
  js/ayzora.js            Cart drawer, menus, and animations
resources/views/          Blade layouts, storefront, admin, and PDF views
routes/
  web.php                 Web routes
  console.php             Scheduled stock-reservation release
tests/
  Feature/                Orders, RBAC, staff, and PDF tests
  Unit/                   RBAC catalogue and guard tests
```

---

## Security and production deployment

Use this checklist before exposing the application publicly:

- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, and a real HTTPS `APP_URL`.
- [ ] Generate a unique `APP_KEY` on the production environment and back it up securely. Changing it later invalidates encrypted sessions and data.
- [ ] Remove or replace the demo accounts; set strong unique passwords. Never run `db:seed` or `migrate:fresh --seed` on production.
- [ ] Grant Super Admin explicitly with `php artisan rbac:grant-super-admin <email> --confirm`, then run `php artisan rbac:health-check`. Keep at least one Super Admin; the application blocks removing or deleting the last one.
- [ ] Set `RBAC_STAFF_PENDING_CONTACT` to a monitored mailbox.
- [ ] Configure a real mail transport for low-stock alerts; the example file uses `MAIL_MAILER=log`.
- [ ] Use a dedicated MySQL user with least privilege instead of `root`; use a strong password and restrict network access.
- [ ] Serve over HTTPS and configure secure cookies/trusted proxies at the web server or framework level.
- [ ] Run `composer install --no-dev --optimize-autoloader` for the production build.
- [ ] Run `php artisan migrate --force` during deployment.
- [ ] Configure the Laravel scheduler (`php artisan schedule:run` via cron) so abandoned-cart reservations are released.
- [ ] Cache configuration and views with `php artisan config:cache` and `php artisan view:cache`. If you enable route caching, verify it succeeds first; this project defines closure routes.
- [ ] Run `composer audit` and review dependencies before public release. The current lock file reports no known advisories; re-run the audit after any dependency change.
- [ ] Protect the database and backups: customer names, emails, phones, addresses, order history, and password hashes are sensitive. See the [backup and restore guide](docs/backup-and-restore.md).
- [ ] If the deployment has a strict Content Security Policy or no outbound internet access, self-host Chart.js instead of loading it from jsDelivr.

Cash on Delivery is the only payment method implemented. No card data is collected or stored.

---

## Backup and restore

See [docs/backup-and-restore.md](docs/backup-and-restore.md) for:

- MySQL dump and verification commands.
- Restoring into a separate database before touching production.
- Safety warnings for customer data, credentials, and `APP_KEY`.
- A production restore checklist and a recovery-drill template.

---

## Known limitations

- Cash on Delivery only; no online payment gateway.
- No public REST API, Sanctum tokens, or webhooks.
- No password-reset or email-verification UI.
- No bulk order actions or order search/filter screen; the active order list is a straightforward list.
- The `stock.adjust` permission is defined, but there is no separate manual stock-adjustment screen.
- Product images are URL strings; there is no upload/media manager.
- Analytics charts depend on the Chart.js CDN unless self-hosted.
- Demo images and the optional image-fetch command depend on external services.
- The inventory CSV includes a SKU column, but products do not currently store SKUs.
- No hosted demo is included in this repository.

---

## Author

**Ayesha**

Built by Ayesha as an Internship project.

- GitHub: [@ayeshaa007](https://github.com/ayeshaa007)
- Email: [2488ayesha@gmail.com](mailto:2488ayesha@gmail.com)

---

## License

AYZORA is released under the [MIT License](LICENSE).

Copyright (c) 2026 Ayesha.
