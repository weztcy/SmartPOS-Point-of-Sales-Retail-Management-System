# SmartPOS - Point of Sales & Retail Management System

![Project Banner](screenshots/banner.webp)

![Project Type](https://img.shields.io/badge/Project_Type-Full--Stack-blue)
![Primary Language](https://img.shields.io/badge/Primary_Language-TypeScript_%26_PHP-blue)
![Framework](https://img.shields.io/badge/Framework-Laravel_%26_React-orange)
![Runtime / Platform](https://img.shields.io/badge/Runtime_%2F_Platform-Node.js_%26_PHP-green)
![Package Manager](https://img.shields.io/badge/Package_Manager-npm_%26_Composer-red)
![Build Tool](https://img.shields.io/badge/Build_Tool-Vite-purple)
![Database](https://img.shields.io/badge/Database-MySQL_%26_Redis-informational)
![Project Status](https://img.shields.io/badge/Project_Status-Production--Ready-success)
![Project Year](https://img.shields.io/badge/Project_Year-2026-blue)
![License](https://img.shields.io/badge/License-MIT-yellow)

## Project Overview

SmartPOS - Point of Sales & Retail Management System is a full-stack multi-branch retail operations platform that unifies cashier checkout, inventory control, purchasing, inter-branch stock transfers, financial reporting, and security auditing within a single transactional workspace. Built with a Laravel REST API backend and a React TypeScript single-page frontend, it prevents overselling, duplicate charges, and ledger drift through pessimistic database row locking (`SELECT ... FOR UPDATE`), SHA-256 payload-hashed idempotency keys, and an immutable stock movement ledger. The system enforces strict server-side role-based access control and branch-level data isolation across six operational roles (`owner`, `admin`, `manager`, `cashier`, `inventory`, and `auditor`).

## Key Features

- **Atomic Multi-Payment POS Checkout:** Supports barcode scanning (`F2` shortcut), SKU/name lookup, held carts, per-item and transaction-level discounts with role-based cashier limits, exclusive tax computation, and split cash/non-cash payment allocations within a single ACID transaction.
- **Idempotency & Concurrency Control:** Enforces `Idempotency-Key` headers paired with SHA-256 request payload hashes and ordered `SELECT ... FOR UPDATE` row locks on branch stock balances to prevent duplicate checkout execution and race-condition overselling.
- **Full & Partial Returns / Void Workflows:** Processes full transaction voids and item-level partial returns within configurable return windows, routing resellable items back to branch stock and quarantining damaged items with audit trails.
- **Moving-Average Cost Inventory & Ledger:** Tracks every stock change in an immutable `stock_movements` ledger (`opening`, `sale`, `return`, `void`, `purchase`, `transfer_out`, `transfer_in`, `adjustment`, `stocktake`) while recalculating per-branch moving-average COGS on goods receipts.
- **Two-Stage Purchasing & Inter-Branch Transfers:** Separates draft purchase receipts from final posting (`PO & GRN`) and tracks inter-branch transfers across distinct `shipped` and `received` lifecycle stages.
- **Automated Ledger Reconciliation:** Verifies ledger chain continuity (`before_qty` and `after_qty`), branch stock balances against movement sums, sale/payment/tax totals, receipt postings, and return restocks on demand.
- **Multi-Branch Analytics & CSV/PDF Reporting:** Delivers interactive Recharts trend visualizations, daily sales summaries, top-selling product rankings, branch comparisons, cashier performance metrics, and formula-injection-safe CSV exports.
- **Role-Based Access Control & Immutable Audit Log:** Enforces granular permissions and branch assignments across six roles (`owner`, `admin`, `manager`, `cashier`, `inventory`, `auditor`) and records state diffs (`before_data`, `after_data`, `reason`) for every sensitive mutation.

## Tech Stack

| Category | Technology | Purpose |
|---|---|---|
| Frontend Framework | React 19 & TypeScript | Component-driven single-page workspace with strict static typing |
| Build Tool | Vite | Development server, `/api` proxy, and optimized chunk bundling |
| Styling & Icons | Bootstrap 5 & Lucide React | Responsive layout utilities, modal primitives, and vector iconography |
| Data Visualization | Recharts | Interactive daily net sales area charts on the business overview |
| Backend Framework | Laravel 12 (PHP 8.2+) | REST API routing, request validation, rate limiting, and Eloquent/DB transactions |
| Database | MySQL 8.4 (InnoDB) | Transactional storage with row-level locking (`FOR UPDATE`) and relational constraints |
| Cache & Rate Limiting | Redis 7 (`phpredis`) | Production cache store and endpoint rate-limiter backend |
| Web Server / Proxy | Nginx & PHP-FPM | Same-origin static asset serving and `/api` FastCGI routing in production |
| Containerization | Docker & Docker Compose | Multi-service orchestration for MySQL, Redis, PHP-FPM, and Nginx |
| Testing | PHPUnit, Node.js, Python | Automated feature/integration tests, HTTP smoke suite, and MySQL race tests |

## Application Architecture

SmartPOS separates presentation state in the browser from authoritative business logic and relational persistence on the server under a single origin (`/api` proxied by Vite in local development and Nginx in Docker production). Browser memory holds only the active cart draft and `sessionStorage` bearer token, while the Laravel controller, `Access` permission/branch gate, transactional service layer (`SalesService`, `InventoryService`, `ReconciliationService`, `ReportingService`), and `Idempotency` coordinator govern pricing, stock locks, COGS calculations, and audit logging inside MySQL InnoDB transactions backed by Redis rate limiting.

```mermaid
flowchart LR
    Browser["React 19 + TypeScript SPA<br/>(sessionStorage Bearer Token)"] -->|"Same-Origin /api HTTPS/HTTP"| Proxy["Vite Dev Proxy / Nginx FastCGI"]
    Proxy --> AuthMW["PosAuth Middleware<br/>(SHA-256 Token Lookup) & Rate Limiter"]
    AuthMW --> Controllers["Laravel 12 Controllers<br/>(Auth, Catalog, Sales, Inventory, Reports)"]
    Controllers --> AccessGate["Access Policy & Branch Scope<br/>(6 Roles & user_branches)"]
    Controllers --> Idem["Idempotency Coordinator<br/>(user_id + request_key + SHA-256 hash)"]
    Idem --> Services["Transactional Services<br/>(SalesService, InventoryService, ReconciliationService)"]
    Services -->|"SELECT ... FOR UPDATE & ACID"| MySQL[("MySQL 8.4 InnoDB<br/>(Sales, Ledger, Stocks, Audit Logs)")]
    AuthMW -->|"Throttle & Cache"| Redis[("Redis 7 Cache")]
```

## Screenshots / Preview

### 1. Workspace Login & Demo Role Switcher
![Workspace Login Screen](screenshots/image1.webp)
The authentication entry point presents the SmartPOS workspace branding alongside the email/password login form, password recovery trigger, and one-click demo role selector (`Owner`, `Cashier`, `Inventory`, `Auditor`). Upon authentication, the server issues a 12-hour bearer token stored as a SHA-256 hash in `api_tokens`.

### 2. Business Overview Dashboard (Owner View)
![Owner Business Overview Dashboard](screenshots/image2.webp)
The main executive dashboard aggregates net sales, successful transactions, net units sold, and moving-average gross profit across all branches or a selected branch filter. It pairs a 7-day Recharts sales trend area chart with top-selling product rankings, recent transactions, and low-stock restock alerts.

### 3. POS Branch Selection Workspace
![POS Branch Selection Screen](screenshots/image3.webp)
Before launching the cashier terminal when scoped to multiple locations, authorized users select the active store branch from a grid displaying each branch's name and street address. Clicking a branch card locks the POS session to that branch's local stock balances and tax configuration.

### 4. Cashier POS Catalog & Order Terminal
![Cashier POS Terminal](screenshots/image4.webp)
The point-of-sale interface pairs a searchable product catalog (supporting product name, SKU, and `F2`-focused barcode scanning alongside category filter pills) with a sticky right-hand order cart panel. Real-time stock availability per branch is displayed on every product card.

### 5. All-Branch Sales Transaction History
![Owner Sales Transaction History](screenshots/image5.webp)
The sales ledger provides full visibility into completed (`Lunas`), partially returned (`Retur sebagian`), returned, and voided transactions across accessible branches. Users can filter by transaction number, date range, and settlement status, or open the receipt detail modal for returns and voids.

### 6. Product Master Catalog
![Product Master Catalog](screenshots/image6.webp)
The product catalog table displays each item's SKU, EAN barcode, category badge, selling price, reference cost price (restricted by `cost.read` permission), aggregate stock count, and active status. Administrators can export the catalog to CSV, import products in bulk, or open the product editor modal.

### 7. Product Categories Management
![Product Categories Tab](screenshots/image7.webp)
Within the Product module's second tab, managers organize master product categories with live search, active/inactive status filtering, and CSV export. Category definitions are shared across the organization while remaining linked to product reporting filters.

### 8. Inventory Stock Monitoring & Control
![Inventory Stock Monitoring](screenshots/image8.webp)
The primary inventory tab tracks per-branch on-hand quantities, minimum stock thresholds, moving-average COGS (`HPP`), and total stock valuation, highlighting items needing restock. Action buttons at the top trigger ledger reconciliation, inter-branch stock transfers, goods receiving, and stocktake adjustments.

### 9. Immutable Stock Movement Ledger
![Stock Movement Ledger](screenshots/image9.webp)
The stock movements tab presents an append-only audit trail of every inventory mutation—including sales, returns, stocktakes, adjustments, purchases, and transfers—complete with reference numbers, before/delta/after quantities, reasons, and responsible users.

### 10. Purchase Receipts (PO & Goods Receiving)
![Purchase Receipts Tab](screenshots/image10.webp)
The receiving workflow displays supplier purchase receipts (`PO-*`) in `Draft` or `Posted` status along with supplier name, destination branch, and total purchase value. Draft receipts do not alter inventory balances until explicitly posted under a lock-protected operation that updates moving-average COGS.

### 11. Inter-Branch Stock Transfers
![Inter-Branch Stock Transfers Tab](screenshots/image11.webp)
The branch transfer ledger manages stock relocations between branches as a two-step workflow (`Dalam pengiriman` / shipped and `Diterima` / received). Source inventory is deducted upon dispatch, while destination stock and cost basis are updated only when the receiving branch confirms receipt.

### 12. Supplier Directory
![Supplier Management Directory](screenshots/image12.webp)
The supplier master directory centralizes vendor names, phone numbers, email contacts, physical addresses, and active/inactive statuses. Records can be searched, filtered by status, created or edited inline, and exported to CSV.

### 13. Customer Directory & History
![Customer Directory](screenshots/image13.webp)
The customer directory maintains registered member profiles with phone numbers, email addresses, and street addresses, alongside quick links to inspect each customer's cross-branch purchase history and transaction totals.

### 14. Team Members, Roles & Branch Access Control
![Team and Access Control](screenshots/image14.webp)
The user management screen configures workspace accounts, assigns fixed operational roles (`Owner`, `Admin`, `Manager`, `Cashier`, `Inventory`, `Auditor`), maps authorized branch codes (`JKT`, `BDG`, `SBY`, etc.), and controls active account status.

### 15. Multi-Branch Store Configuration
![Multi-Branch Store Management](screenshots/image15.webp)
The branches module manages store locations, unique branch codes (`JKT`, `BDG`, `SBY`, `JKS`, `BKS`, `TGR`, `SMG`), addresses, IANA timezones (`Asia/Jakarta`), tax rates in basis points (`11%`), and negative-stock policies.

### 16. Sales & Analytics Reports — Daily Breakdown
![Reports Daily Sales Tab](screenshots/image16.webp)
The reporting suite calculates gross sales, discounts, tax-inclusive refunds, net sales, net tax, and moving-average gross profit across custom date ranges and category, product, or cashier filters. The first tab breaks down net units, transaction counts, net revenue, tax, COGS, and gross profit by day, with PDF print and CSV export actions.

### 17. Sales & Analytics Reports — Top Selling Products
![Reports Top Selling Products Tab](screenshots/image17.webp)
The product ranking tab orders items by net units sold within the filtered period, surfacing transaction frequency, net sales revenue, tax collected, COGS, and gross profit contribution per SKU.

### 18. Sales & Analytics Reports — Branch Comparison
![Reports Branch Comparison Tab](screenshots/image18.webp)
The branch comparison tab benchmarks net units sold, active transactions, net revenue, tax, COGS, and gross profit across all authorized store locations so leadership can evaluate regional performance side by side.

### 19. Sales & Analytics Reports — Cashier Performance
![Reports Cashier Performance Tab](screenshots/image19.webp)
The cashier performance tab aggregates sales output per transaction creator—tracking net units, completed transactions, net sales, COGS, and gross profit—while keeping refund and void accountability auditable in the security log.

### 20. Immutable Security & Activity Audit Log
![Audit Log Screen](screenshots/image20.webp)
The read-only audit log captures authentication events (`login`, `logout`, `login.failed`, password resets) and business mutations (`sale.paid`, `sale.void`, `sale.return`, price/access changes) with timestamp, actor, action badge, entity reference, branch scope, and reason.

### 21. Store Profile & Calculation Policy Settings
![Store Settings Screen](screenshots/image21.webp)
The settings workspace lets owners and admins configure the organization name, return eligibility window (days), cashier discount percentage cap, and receipt footer text, while displaying account password controls and standardized tax, rounding, and moving-average COGS calculation rules.

### 22. Manager Role Scoped Dashboard
![Manager Role Dashboard](screenshots/image22.webp)
When signed in as a `Manager` assigned to a subset of branches (`JKT`, `BDG`, `SBY`), the workspace automatically scopes KPI totals, trend charts, top products, and restock alerts exclusively to those authorized branches.

### 23. Cashier Role Active Cart Checkout
![Cashier Role Active Cart](screenshots/image23.webp)
Authenticated as a `Cashier` locked to `Jakarta Pusat`, the sidebar hides restricted back-office modules (`Inventori`, `Tim & Akses`, `Cabang`, `Laporan`, `Audit Log`) while the POS panel computes live item subtotals, discounts, 11% exclusive tax, and total payment with `Tahan` (Hold) and `Bayar sekarang` (Pay Now) actions.

### 24. Cashier Role Branch-Scoped Transactions
![Cashier Role Branch-Scoped Transactions](screenshots/image24.webp)
In the Transactions module, a cashier views only sales belonging to their assigned branch (`Jakarta Pusat`), with server-side enforcement preventing cross-branch queries even if another `branch_id` is supplied to the API.

### 25. Inventory Staff Role Restricted Workspace
![Inventory Staff Role Workspace](screenshots/image25.webp)
An `Inventory` role account accesses only catalog (`Produk`), stock operations (`Inventori`), vendor directory (`Pemasok`), and profile `Pengaturan`, hiding point-of-sale checkout, financial sales reports, user administration, and audit logs.

## Prerequisites

- **PHP 8.2+** (with `pdo_mysql`, `mbstring`, `intl`, `zip`, `pdo_sqlite`, and optional `redis` extensions)
- **Composer 2.x**
- **Node.js 22+** and **npm**
- **MySQL 8.4** (or MySQL 8.x for local development)
- **Redis 7** (optional for local development using file cache; required in production Docker Compose)
- **Docker & Docker Compose** (optional, for containerized full-stack execution)
- **Python 3.10+** (optional, required only to execute the multi-process MySQL concurrency race test)

## Installation & Setup

### Option A: Local Development Setup

1. Clone the repository and enter the project directory:
   ```bash
   git clone https://github.com/weztcy/SmartPOS-Point-of-Sales-Retail-Management-System.git
   cd "SmartPOS - Point of Sales & Retail Management System"
   ```

2. Install backend dependencies and prepare the Laravel environment:
   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Configure your MySQL credentials in `backend/.env` (default local port `3308`, database `smartpos`), then run migrations and seed demo data:
   ```bash
   php artisan migrate --seed
   ```

4. Install frontend dependencies:
   ```bash
   cd ../frontend
   npm install
   ```

### Option B: Docker Compose Setup

1. Copy the root environment template and populate required secrets (`APP_KEY`, `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`):
   ```bash
   cp .env.example .env
   ```

2. Build and start all services (`mysql`, `redis`, `backend`, `frontend`):
   ```bash
   docker compose up -d --build
   ```

3. Run migrations and seed the demo retail dataset inside the backend container:
   ```bash
   docker compose exec backend php artisan migrate --seed
   ```

## Usage

You can start the application either via the provided local orchestration scripts (Windows PowerShell), individual dev servers, or Docker Compose.

1. **Start Backend & Frontend Locally (Manual Terminals):**
   ```bash
   # Terminal 1 — Start Laravel REST API (http://127.0.0.1:8000)
   cd backend
   php artisan serve --host=127.0.0.1 --port=8000

   # Terminal 2 — Start Vite React Dev Server (http://127.0.0.1:5173)
   cd frontend
   npm run dev
   ```

2. **Start / Stop via Windows PowerShell Helpers:**
   ```powershell
   .\start-local.ps1
   .\stop-local.ps1
   ```

3. **Access the Application & Demo Accounts:**
   Open `http://127.0.0.1:5173` (local dev) or `http://localhost:8080` (Docker Compose) in your browser and sign in with any seeded demo role (default demo password: `SmartPOS123!`):
   - Owner: `owner@smartpos.test`
   - Admin: `admin@smartpos.test`
   - Manager: `manager@smartpos.test`
   - Cashier: `cashier@smartpos.test`
   - Inventory: `inventory@smartpos.test`
   - Auditor: `auditor@smartpos.test`

## Environment Variables

Root Docker Compose orchestration uses `.env` (from `.env.example`), while local Laravel execution uses `backend/.env` (from `backend/.env.example`) and optional Vite proxy overrides.

| Variable | Description | Example |
|---|---|---|
| `APP_KEY` | Laravel 32-byte application encryption key | `base64:generated-key-value` |
| `APP_URL` | Public URL of the backend/application origin | `http://localhost:8080` |
| `FRONTEND_URL` | Allowed SPA origin URL for password reset links | `http://127.0.0.1:5173` |
| `DB_CONNECTION` | Active Laravel database driver | `mysql` |
| `DB_HOST` | MySQL server hostname (`mysql` in Docker, `127.0.0.1` locally) | `127.0.0.1` |
| `DB_PORT` | MySQL TCP port (`3308` local default, `3306` in Docker) | `3308` |
| `DB_DATABASE` | Target MySQL schema name | `smartpos` |
| `DB_USERNAME` | MySQL database user | `smartpos` |
| `DB_PASSWORD` | MySQL user password (required in Compose) | `your-db-password` |
| `MYSQL_ROOT_PASSWORD` | MySQL root password for container initialization | `your-root-password` |
| `CACHE_STORE` | Cache backend (`file` locally, `redis` in Compose) | `redis` |
| `REDIS_HOST` | Redis hostname when `CACHE_STORE=redis` | `redis` |
| `MAIL_MAILER` | Mail transport for password reset tokens (`log` or `smtp`) | `log` |
| `SMARTPOS_API_TARGET` | Optional Vite dev proxy target URL for `/api` requests | `http://127.0.0.1:8000` |

Example root `.env` for Docker Compose:

```env
APP_KEY=base64:replace-with-generated-key
APP_URL=http://localhost:8080
DB_PASSWORD=replace-with-strong-password
MYSQL_ROOT_PASSWORD=replace-with-strong-root-password
MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@example.test
```

## API Documentation

The backend exposes a JSON REST API under `/api` (documented in detail in [backend/docs/API.md](backend/docs/API.md)). All authenticated endpoints require `Authorization: Bearer <token>`, and mutating transactional endpoints (`POST /sales`, `POST /sales/{id}/returns`, `POST /sales/{id}/void`, `POST /inventory/adjustments`, `POST /purchase-receipts`, `POST /purchase-receipts/{id}/post`, `POST /inventory/transfers`, `POST /inventory/transfers/{id}/receive`) require an `Idempotency-Key` header (8–120 characters).

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| `GET` | `/api/health` | Public service health check | Public |
| `POST` | `/api/auth/login` | Authenticate credentials and issue 12h bearer token | Public (Throttled) |
| `POST` | `/api/auth/forgot-password` | Request password reset link | Public (Throttled) |
| `POST` | `/api/auth/reset-password` | Reset password with token and revoke active sessions | Public (Throttled) |
| `GET` | `/api/auth/me` | Return current actor profile, role, permissions, and branches | Bearer Token |
| `POST` | `/api/auth/logout` | Revoke current session bearer token | Bearer Token |
| `GET` / `POST` | `/api/sales` | List branch-scoped sales or execute atomic POS checkout | Bearer (`sales.read` / `sales.write`) |
| `GET` | `/api/sales/{id}` | Retrieve sale receipt, item snapshots, payments, and returns | Bearer (`sales.read`) |
| `POST` | `/api/sales/{id}/returns` | Process partial/full item return with restock/quarantine handling | Bearer (`sales.reverse`) |
| `POST` | `/api/sales/{id}/void` | Void an unreturned sale and restore stock | Bearer (`sales.reverse`) |
| `GET` / `POST` / `DELETE` | `/api/held-carts` | Manage per-user/branch suspended POS carts | Bearer (`sales.write`) |
| `GET` | `/api/inventory/stocks` | Query per-branch stock balances and low-stock items | Bearer (`inventory.read`) |
| `GET` | `/api/inventory/movements` | Query immutable stock movement ledger | Bearer (`inventory.read`) |
| `POST` | `/api/inventory/adjustments` | Record stocktake or manual stock adjustment with lock check | Bearer (`inventory.write`) |
| `GET` | `/api/inventory/reconciliation` | Audit stock balances against ledger, sales, receipts, and returns | Bearer (`inventory.read`) |
| `GET` / `POST` | `/api/purchase-receipts` | List or create draft purchase receipts | Bearer (`inventory.read+cost.read` / `inventory.write`) |
| `POST` | `/api/purchase-receipts/{id}/post` | Post draft receipt and recalculate moving-average COGS | Bearer (`inventory.write`) |
| `GET` / `POST` | `/api/inventory/transfers` | List or dispatch inter-branch stock transfers | Bearer (`inventory.read` / `inventory.write`) |
| `POST` | `/api/inventory/transfers/{id}/receive` | Confirm receipt of shipped stock at destination branch | Bearer (`inventory.write`) |
| `GET` | `/api/reports/sales` | Aggregate daily, product, branch, and cashier metrics | Bearer (`reports.read`) |
| `GET` | `/api/reports/sales/export` | Export formula-neutralized daily sales report as CSV | Bearer (`reports.read`) |
| `GET` | `/api/audit-logs` | Query read-only security and mutation audit trail | Bearer (`audit.read`) |
| `GET` / `POST` / `PUT` | `/api/{table}` | Manage `products`, `categories`, `suppliers`, `customers`, `users`, `branches` | Bearer (Role-scoped) |

Example atomic checkout request and response:

```http
POST /api/sales
Authorization: Bearer <token>
Idempotency-Key: 599218c7-1e93-4b14-95df-513cde7dcbd9
Content-Type: application/json

{
  "branch_id": 1,
  "customer_id": null,
  "discount": 1000,
  "note": "Counter checkout",
  "items": [{"product_id": 2, "quantity": 2, "discount": 0}],
  "payments": [{"method": "cash", "amount": 6660, "received": 10000}]
}
```

```json
{
  "id": 142,
  "number": "SP-JKT-261124-A9F3K2M1",
  "total": 6660,
  "change_amount": 3340
}
```

## Database Configuration

SmartPOS uses MySQL 8.4 (InnoDB) as its primary relational store in development and production, with SQLite in-memory configured exclusively for PHPUnit feature tests (`backend/phpunit.xml`). Key tables defined in `backend/database/migrations/2026_11_12_000001_create_retail_tables.php` include `branches`, `users`, `user_branches`, `api_tokens`, `categories`, `products`, `product_barcodes`, `branch_stocks`, `suppliers`, `customers`, `sales`, `sale_items`, `payments`, `sale_returns`, `return_items`, `purchase_receipts`, `purchase_receipt_items`, `stock_movements`, `stock_transfers`, `held_carts`, `audit_logs`, `idempotency_records`, and `store_settings`.

1. Verify your MySQL server is running and update `DB_*` settings in `backend/.env`.
2. Execute all schema migrations:
   ```bash
   cd backend
   php artisan migrate
   ```
3. Populate the demonstration dataset (`DatabaseSeeder` / `RetailDemoSeeder` / `RetailOperationsSeeder`):
   ```bash
   php artisan db:seed
   ```

## Authentication & Authorization

Authentication relies on opaque 80-character bearer tokens stored exclusively as SHA-256 digests (`token_hash`) in `api_tokens` with a 12-hour expiration window, kept in browser `sessionStorage` to prevent cookie-based CSRF vectors. Passwords require a minimum of 10 characters on reset/change, are hashed with Bcrypt, and revoke all existing tokens upon password change, reset, role update, or account deactivation.

- **Owner (`owner`):** Unrestricted wildcard (`*`) permissions and automatic access to every branch in the organization.
- **Admin (`admin`):** Full catalog, people, user, branch, settings, sales, inventory, reporting, and audit permissions across assigned `user_branches`; restricted from creating or modifying `owner`/`admin` accounts or users outside their branch scope.
- **Manager (`manager`):** Operational oversight (`sales.write`, `sales.reverse`, `inventory.write`, `people.write`, `reports.read`, `audit.read`, `cost.read`) within assigned branches.
- **Cashier (`cashier`):** Scoped to `catalog.read`, `sales.read`, `sales.write`, and `customers.write` within assigned branches; subject to `store_settings.cashier_discount_limit` and denied `cost.read`.
- **Inventory (`inventory`):** Scoped to `catalog.read`, `inventory.read`, `inventory.write`, and `cost.read` for stock control, receipts, and transfers within assigned branches.
- **Auditor (`auditor`):** Read-only access (`catalog.read`, `sales.read`, `inventory.read`, `reports.read`, `audit.read`, `cost.read`) within assigned branches.

## Testing

The repository includes an automated PHPUnit feature/unit test suite, a live HTTP integration smoke test against the Vite/Nginx proxy, and a multi-process Python/PHP concurrency race test targeting MySQL InnoDB row locks.

- **PHPUnit Feature & Unit Suite:** Validates authentication, password recovery, checkout atomicity, idempotency conflict detection (`409`), stock rollback, returns/voids, branch isolation, COGS calculations, and reconciliation using in-memory SQLite (`backend/tests/Feature/RetailWorkflowTest.php`).
- **HTTP Smoke Test:** Verifies live endpoints, pagination, report reconciliation, branch isolation, and cost visibility against a running instance (`backend/tests/http-smoke.mjs`).
- **MySQL Concurrency Race Test:** Spawns parallel PHP worker processes against `smartpos_race_test` to prove that simultaneous last-stock checkouts and duplicate `Idempotency-Key` retries sell each unit at most once (`backend/tests/Concurrency/run.py`).

```bash
# Run PHPUnit test suite
cd backend
php artisan test

# Run HTTP integration smoke test (requires running backend & frontend)
SMARTPOS_URL=http://127.0.0.1:5173 node backend/tests/http-smoke.mjs

# Run MySQL concurrency race test (requires dedicated smartpos_race_test MySQL schema)
python backend/tests/Concurrency/run.py
```

## Build & Deployment

Production builds compile the React TypeScript bundle into static assets served by Nginx (`frontend/Dockerfile`), while the Laravel API runs on `php:8.3-fpm-alpine` (`backend/Dockerfile`) alongside MySQL 8.4 and Redis 7 as orchestrated in [compose.yaml](compose.yaml).

1. Build and type-check the frontend production bundle locally:
   ```bash
   cd frontend
   npm run build
   ```
2. Build and launch the full production container stack with Docker Compose:
   ```bash
   docker compose up -d --build
   ```
3. Run database migrations and confirm container health:
   ```bash
   docker compose exec backend php artisan migrate --force
   docker compose ps
   ```

## Contributing

Contributions are welcome to improve stability, test coverage, or retail workflow capabilities. Please follow this standard workflow:

1. Fork the repository.
2. Create a feature or bugfix branch (`git checkout -b feature/your-feature`).
3. Implement and test your changes (`php artisan test` and `npm run build`).
4. Commit and push your branch (`git commit -m "feat: describe change"` and `git push origin feature/your-feature`).
5. Open a pull request with a clear explanation of the changes and verification performed.

## License

This project is licensed under the MIT License.
See the [LICENSE](LICENSE) file for details.

## Author & Contact

**Yohanes Dimas Pratama**

- GitHub: [github.com/weztcy](https://github.com/weztcy)
- Portfolio: [yohanesdimas.com](https://yohanesdimas.com)
- LinkedIn: [linkedin.com/in/yohanes-dimas](https://www.linkedin.com/in/yohanes-dimas)
