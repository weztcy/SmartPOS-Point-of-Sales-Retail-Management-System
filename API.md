# SmartPOS - Point of Sales & Retail Management System — API Documentation

This documentation is the official, accurate specification of the entire **SmartPOS** backend REST API interface based on the actual source code implementation.

SmartPOS is a multi-branch Point of Sales (POS) & retail management system within a single organization featuring bearer-token authentication, role-based access control (RBAC) and branch scoping, catalog & master data management, atomic cashier/sales checkout with multi-tender & idempotency, void & partial/full returns, held carts management, inventory tracking (stock movement ledger, stocktake with optimistic locking, purchase/PO receiving, inter-branch transfers, integrity reconciliation), sales reporting & CSV export, and immutable audit logs.

**Backend Architecture Summary:**
- **Language & Runtime:** PHP `^8.2` (verified on PHP `8.3.36` CLI; Docker image `php:8.3-fpm-alpine`)
- **Framework:** Laravel Framework `^12.0` (`v12.72.0`)
- **Database:** MySQL `8.4` (`utf8mb4` / `utf8mb4_unicode_ci`) — port `3308` in local setup, internal port `3306` in Docker Compose
- **Cache & Session Store:** File/Database locally; Redis `7-alpine` (`CACHE_STORE=redis`, `phpredis`) in Docker Compose
- **Queue & Mail:** `QUEUE_CONNECTION=database`; `MAIL_MAILER=log` (default development/Docker, configurable to SMTP)
- **Default Ports:**
  - Backend API (`php artisan serve`): `http://127.0.0.1:8000` (fallback `8001` via `start-local.ps1`)
  - Frontend Dev Proxy (Vite): `http://127.0.0.1:5173` (proxies `/api` to backend)
  - Docker Nginx Gateway: `http://localhost:8080` (proxies `/api` and `/up` to `backend:9000` PHP-FPM)

---

## 1. General Information & Base URL

### 1.1 Base URL

| Environment | API Base URL | Notes |
|---|---|---|
| **Local Development (Direct Backend)** | `http://127.0.0.1:8000/api` | Run via `php artisan serve --host=127.0.0.1 --port=8000` (or port `8001` if `8000` is in use). |
| **Local Development (Vite Proxy)** | `http://127.0.0.1:5173/api` | Vite proxies `/api` to `SMARTPOS_API_TARGET` (default `http://127.0.0.1:8000`). |
| **Docker Compose (Nginx)** | `http://localhost:8080/api` | Nginx listens on `127.0.0.1:8080` and forwards `/api/*` and `/up` to `backend:9000`. |

> **Route Prefix Note:** All routes in `backend/routes/api.php` automatically carry the `/api` prefix per Laravel configuration in `backend/bootstrap/app.php`. Additionally, there is a non-`/api` route in `backend/routes/web.php` (`GET /`) and Laravel's built-in health check (`GET /up`).

### 1.2 Request & Response Format

- **Request Content-Type:** `application/json` (no endpoints accept `multipart/form-data` or binary file uploads).
- **Accept Header:** Strongly recommended to include `Accept: application/json`, although `bootstrap/app.php` configures `$exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*'))` so all errors on `api/*` paths are rendered as JSON.
- **Response Content-Type:**
  - `application/json` for all JSON endpoints.
  - `text/csv; charset=UTF-8` (with UTF-8 BOM `\xEF\xBB\xBF` and semicolon `;` delimiter) specifically for `GET /api/reports/sales/export`.
  - `text/html` for `GET /up` (Laravel's built-in health check page).
- **ID Type:** All primary keys & foreign keys use positive integers (`unsignedBigInteger` / `bigint` auto-increment).
- **Monetary & Tax Units:**
  - All monetary values (`price`, `cost`, `average_cost`, `subtotal`, `discount`, `net`, `tax`, `total`, `amount`, `received`, `change_amount`) are stored and transmitted as **integer Rupiah (IDR)** without decimals.
  - Tax rates (`tax_rate` in the `branches` table) use **basis points** (hundredths of a percent): `1100` means `11.00%` (calculated as `round(net * tax_rate / 10000)`).
- **Timestamp & Date Format:**
  - The backend application runs in `UTC` timezone (`config/app.php`). Database timestamps (`created_at`, `updated_at`, `expires_at`) are stored in UTC (SQL string format `YYYY-MM-DD HH:MM:SS` on `DB::table(...)` query builder).
  - The `checked_at` field on `GET /api/inventory/reconciliation` uses ISO-8601 format (`now()->toIso8601String()`).
  - Date filter query parameters (`from`, `to`) must use `YYYY-MM-DD` format (`date_format:Y-m-d`) and are converted to UTC based on the relevant branch timezone (for sales & reports) or `Asia/Jakarta` (for `inventory/movements`, `audit-logs`, and consolidated/`branch_id=all` reports).

---

## 2. Authentication & Authorization

### 2.1 Authentication Mechanism

SmartPOS uses **custom Bearer Token authentication** implemented in `App\Http\Middleware\PosAuth` and `App\Http\Controllers\AuthController` (not JWT, not cookie sessions, and not Laravel Sanctum).

1. **Token Issuance (`POST /api/auth/login`):**
   - The server generates an 80-character random string (`Str::random(80)`).
   - The server stores its **SHA-256** hash (`hash('sha256', $token)`) in the `api_tokens` table with a **12-hour** expiration (`expires_at = now()->addHours(12)`).
   - The raw token is returned only once in the login response.
2. **Token Usage:**
   - Every request to a protected endpoint (`pos.auth`) must send the header:
     ```http
     Authorization: Bearer <token>
     ```
   - `PosAuth` middleware verifies token presence, a matching unexpired `token_hash` in `api_tokens` (`expires_at > now()`), and that the user account has `active = true`.
3. **Token Revocation:**
   - `POST /api/auth/logout`: Deletes the currently used session token (`session_id`) from `api_tokens`.
   - `POST /api/auth/password`: Changes own password and deletes **all** tokens belonging to that user.
   - `POST /api/auth/reset-password`: Resets password via email token and deletes **all** tokens belonging to that user.
   - `PUT /api/users/{id}`: Any user update by `owner`/`admin` automatically deletes **all** tokens belonging to the target user so role, active status, or branch changes take effect immediately.

### 2.2 Authentication & Account Recovery Flow

```text
[Client] -- POST /api/auth/login (email, password) --> [AuthController]
         <-- 200 OK { token, user (incl. permissions & branch_ids) } --

[Client] -- Request with Header "Authorization: Bearer <token>" --> [PosAuth Middleware]
         --> Validate SHA-256(token), expires_at > now(), user.active == true
         --> Forward to Controller with actor & session_id attributes

[Client] -- POST /api/auth/forgot-password (email) --> [Password::sendResetLink]
         --> Sends link <FRONTEND_URL>/#reset?token=<token>&email=<email>
[Client] -- POST /api/auth/reset-password (email, token, password, password_confirmation) -->
         --> Reset password & revoke all user api_tokens
```

### 2.3 Roles & Permissions (RBAC)

Roles are fixed (`Access::ROLES`) and there is no endpoint to create custom roles. Permission mappings are defined in `App\Support\Access`:

| Role | Description | Permission List | Branch Scope |
|---|---|---|---|
| `owner` | Business owner (full access) | `*` (all permissions) | **All branches** in `branches` table automatically. |
| `admin` | Operational administrator | `catalog.read`, `catalog.write`, `sales.read`, `sales.write`, `sales.reverse`, `inventory.read`, `inventory.write`, `people.write`, `users.write`, `branches.write`, `settings.write`, `reports.read`, `audit.read`, `cost.read` | Only branches assigned in `user_branches`. Cannot create/modify `owner` or `admin`. |
| `manager` | Store / branch manager | `catalog.read`, `sales.read`, `sales.write`, `sales.reverse`, `inventory.read`, `inventory.write`, `people.write`, `reports.read`, `audit.read`, `cost.read` | Only branches assigned in `user_branches`. |
| `cashier` | POS cashier | `catalog.read`, `sales.read`, `sales.write`, `customers.write` | Only branches assigned in `user_branches`. Discounts are capped by `store_settings.cashier_discount_limit`. |
| `inventory` | Warehouse / inventory staff | `catalog.read`, `inventory.read`, `inventory.write`, `cost.read` | Only branches assigned in `user_branches`. |
| `auditor` | Read-only auditor | `catalog.read`, `sales.read`, `inventory.read`, `reports.read`, `audit.read`, `cost.read` | Only branches assigned in `user_branches`. Has no write permissions. |

**Additional Authorization Rules in Code:**
- **Branch Isolation (`Access::branch`, `Access::filterIds`):**
  - Sending a `branch_id` or accessing a transaction/receipt/transfer ID belonging to a branch outside the user's assignment is rejected with `403`.
  - Passing `branch_id=all` (or omitting `branch_id` on list/report filter endpoints) aggregates all branches authorized for that account, not other branches.
- **COGS / Cost Visibility (`cost.read`):**
  - Users without `cost.read` permission (i.e., `cashier`) do not receive the `cost` field on `GET /api/products`, do not receive `cost` on `GET /api/sales/{id}` (neither header nor `items`), only receive limited summary columns on `GET /api/sales` (without `subtotal`, `discount`, `net`, `tax`, `cost`, `tax_rate`, `received`, `change_amount`, `note`), do not receive `average_cost` on `GET /api/inventory/stocks`, and are rejected (`403`) when accessing `/api/purchase-receipts`.
- **User Management (`users.write`):**
  - Both reading (`GET /api/users`) and writing (`POST/PUT /api/users`) require `users.write` permission (`owner` or `admin`).
  - An account cannot edit itself via `PUT /api/users/{id}` (`403`).
  - `admin` cannot create/edit users with `owner`/`admin` roles, and cannot take over users who have branches outside that admin's scope (`403`).
- **Shared Master Data:**
  - `products`, `categories`, `suppliers`, and `customers` are shared across the organization (not tied to a single branch), whereas stock (`branch_stocks`) and operational documents are scoped per branch.

---

## 3. Standard Response Format & Error Handling

### 3.1 Success Response Patterns

1. **Single Resource / Action Result:**
   Controllers return a flat JSON object directly without a `data` wrapper (HTTP status `200 OK` for `GET`, `POST`, `PUT`, and `DELETE`).
   ```json
   {
     "id": 15,
     "number": "SP-JKT-261127-A1B2C3D4",
     "total": 22200,
     "change_amount": 27800
   }
   ```
2. **Direct Array / Special Wrapper:**
   - `GET /api/held-carts` returns a direct JSON array (`[ ... ]`).
   - `GET /api/reports/cashiers` returns `{"data": [ ... ]}`.
3. **Paginated Collection (Laravel LengthAwarePaginator):**
   Used by `GET /api/{table}`, `GET /api/customers/{id}/history`, `GET /api/sales`, `GET /api/inventory/stocks`, `GET /api/inventory/movements`, `GET /api/purchase-receipts`, `GET /api/inventory/transfers`, and `GET /api/audit-logs`:
   ```json
   {
     "current_page": 1,
     "data": [],
     "first_page_url": "http://127.0.0.1:8000/api/products?page=1",
     "from": 1,
     "last_page": 1,
     "last_page_url": "http://127.0.0.1:8000/api/products?page=1",
     "links": [
       { "url": null, "label": "&laquo; Previous", "active": false },
       { "url": "http://127.0.0.1:8000/api/products?page=1", "label": "1", "active": true },
       { "url": null, "label": "Next &raquo;", "active": false }
     ],
     "next_page_url": null,
     "path": "http://127.0.0.1:8000/api/products",
     "per_page": 100,
     "prev_page_url": null,
     "to": 50,
     "total": 50
   }
   ```
   > **Pagination Parameter Note:** All paginated endpoints support `?page=<int>`. Only `GET /api/{table}` supports `?per_page=<int>` (range `1`–`200`, default `100`). Other endpoints use server-fixed page sizes (`30`, `50`, or `100`).

### 3.2 Error Response Patterns

All requests to `/api/*` are rendered in JSON format by Laravel's exception handler (`bootstrap/app.php`):

1. **Validation Error (`422 Unprocessable Entity` from `$r->validate(...)`):**
   ```json
   {
     "message": "The email field is required.",
     "errors": {
       "email": [
         "The email field is required."
       ]
     }
   }
   ```
2. **Business / Authorization / Session / Conflict Error (`abort(...)` / `abort_if(...)` / `abort_unless(...)`):**
   ```json
   {
     "message": "Stok tidak cukup untuk produk #1."
   }
   ```
   *(Note: In development mode with `APP_DEBUG=true`, Laravel includes extra debug properties such as `exception`, `file`, `line`, `trace` on some HTTP/server exceptions; in production `APP_DEBUG=false`, only `message` is returned.)*
3. **Database Integrity Error (`409 Conflict`):**
   A custom handler in `backend/bootstrap/app.php` catches `Illuminate\Database\QueryException` with SQLSTATE code `'23000'` (constraint/unique/foreign key violation) on `api/*` routes and returns:
   ```json
   {
     "message": "Data sudah digunakan atau referensi berubah. Muat ulang dan periksa kembali."
   }
   ```

### 3.3 HTTP Status Code Table

| Status Code | Meaning | Usage Context in SmartPOS |
|---|---|---|
| `200 OK` | Success | All successful requests (`GET`, `POST`, `PUT`, `DELETE`), including cached `Idempotency-Key` replays and CSV downloads. |
| `401 Unauthorized` | Unauthenticated | Missing `Authorization: Bearer` header, invalid/expired (>12 hours) or revoked token, or inactive user account. |
| `403 Forbidden` | Forbidden / out of scope | Role lacks required permission, branch access outside `user_branches`, cashier discount exceeds limit, or restrictions on managing `owner`/`admin`/own account. |
| `404 Not Found` | Not found | Resource ID (`sales`, `products`, `branches`, `held-carts`, `purchase-receipts`, `stock_transfers`, etc.) not found or invalid `{table}` name. |
| `409 Conflict` | State / idempotency conflict | Same `Idempotency-Key` reused with different payload, `expected_quantity` on stock adjustment does not match current balance, or DB constraint violation (`SQLSTATE 23000`). |
| `422 Unprocessable Entity` | Validation / business rule failed | Invalid input fields, missing `Idempotency-Key` or length not `8–120`, failed login, invalid reset token, inactive branch/product/customer/supplier, insufficient stock, payment mismatch, document already posted/received/voided, or report period > 366 days. |
| `429 Too Many Requests` | Rate limit exceeded | Failed login attempts limit (5x/min per IP+email) or route throttle limit (`3/min`, `6/min`, `30/min`, `240/min`) exceeded. |
| `500 Internal Server Error` | Server error | Unexpected server or database failure. |

---

## 4. Endpoint Summary (Quick Reference)

There are **36 route definitions** in `backend/routes/api.php` (expanding into **51 operational endpoints** because 3 dynamic `{table}` routes apply to 6 master tables), plus **2 system/web routes** (`GET /` and `GET /up`).

| Module | Method | Endpoint | Auth / Role | Description |
|---|---|---|---|---|
| **Health & Web** | `GET` | `/api/health` | Public | Check SmartPOS API health status. |
| **Health & Web** | `GET` | `/` *(web)* | Public | Brief application info, health & frontend URLs. |
| **Health & Web** | `GET` | `/up` *(laravel)* | Public | Built-in Laravel health check. |
| **Authentication** | `POST` | `/api/auth/login` | Public | Email & password login, returns 12-hour token. |
| **Authentication** | `POST` | `/api/auth/forgot-password` | Public | Send password reset link email (generic response). |
| **Authentication** | `POST` | `/api/auth/reset-password` | Public | Reset password using token and revoke all sessions. |
| **Authentication** | `GET` | `/api/auth/me` | `pos.auth` (All roles) | Profile, permissions, and branches of logged-in user. |
| **Authentication** | `POST` | `/api/auth/logout` | `pos.auth` (All roles) | Sign out and revoke current session token. |
| **Authentication** | `POST` | `/api/auth/password` | `pos.auth` (All roles) | Change own password and revoke all sessions. |
| **Settings** | `GET` | `/api/settings` | `pos.auth` (All roles) | Get global store settings (`store_settings`). |
| **Settings** | `PUT` | `/api/settings` | `settings.write` (`owner`, `admin`) | Update global store settings. |
| **Master Data** | `GET` | `/api/products` | `catalog.read` (All roles) | Paginated product list + filter + branch-scoped stock. |
| **Master Data** | `POST` | `/api/products` | `catalog.write` (`owner`, `admin`) | Add new product with barcodes and initialize branch stocks. |
| **Master Data** | `PUT` | `/api/products/{id}` | `catalog.write` (`owner`, `admin`) | Update product data & its barcode list. |
| **Master Data** | `GET` | `/api/categories` | `catalog.read` (All roles) | Paginated product category list. |
| **Master Data** | `POST` | `/api/categories` | `catalog.write` (`owner`, `admin`) | Add new product category. |
| **Master Data** | `PUT` | `/api/categories/{id}` | `catalog.write` (`owner`, `admin`) | Update product category. |
| **Master Data** | `GET` | `/api/branches` | `catalog.read` (All roles) | List branches within user's scope. |
| **Master Data** | `POST` | `/api/branches` | `branches.write` (`owner`, `admin`) | Add new branch & initialize stock for all products. |
| **Master Data** | `PUT` | `/api/branches/{id}` | `branches.write` (`owner`, `admin`) | Update branch (within user's scope). |
| **Master Data** | `GET` | `/api/users` | `users.write` (`owner`, `admin`) | List users within branch scope. |
| **Master Data** | `POST` | `/api/users` | `users.write` (`owner`, `admin`) | Create new user account and branch assignments. |
| **Master Data** | `PUT` | `/api/users/{id}` | `users.write` (`owner`, `admin`) | Update user account & revoke all active sessions. |
| **Master Data** | `GET` | `/api/suppliers` | `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | Paginated supplier list. |
| **Master Data** | `POST` | `/api/suppliers` | `people.write` (`owner`, `admin`, `manager`) | Add new supplier. |
| **Master Data** | `PUT` | `/api/suppliers/{id}` | `people.write` (`owner`, `admin`, `manager`) | Update supplier data. |
| **Master Data** | `GET` | `/api/customers` | `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`) | Paginated customer list. |
| **Master Data** | `POST` | `/api/customers` | `people.write` / `customers.write` (`owner`, `admin`, `manager`, `cashier`) | Add new customer. |
| **Master Data** | `PUT` | `/api/customers/{id}` | `people.write` / `customers.write` (`owner`, `admin`, `manager`, `cashier`) | Update customer data. |
| **Master Data** | `GET` | `/api/customers/{id}/history` | `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`) | Sales transaction history for a specific customer. |
| **Sales (POS)** | `GET` | `/api/sales` | `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`) | Paginated & filtered sales transaction list. |
| **Sales (POS)** | `POST` | `/api/sales` | `sales.write` (`owner`, `admin`, `manager`, `cashier`) + `Idempotency-Key` | Atomic & idempotent multi-tender sales checkout. |
| **Sales (POS)** | `GET` | `/api/sales/{id}` | `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`) | Full transaction details (items, payments, returns, receipt). |
| **Sales (POS)** | `POST` | `/api/sales/{id}/void` | `sales.reverse` (`owner`, `admin`, `manager`) + `Idempotency-Key` | Full transaction void & restore resellable stock. |
| **Sales (POS)** | `POST` | `/api/sales/{id}/returns` | `sales.reverse` (`owner`, `admin`, `manager`) + `Idempotency-Key` | Partial/full item return with `resellable`/`damaged` condition. |
| **Held Carts** | `GET` | `/api/held-carts` | `sales.write` (`owner`, `admin`, `manager`, `cashier`) | List actor's held carts at selected branch. |
| **Held Carts** | `POST` | `/api/held-carts` | `sales.write` (`owner`, `admin`, `manager`, `cashier`) | Save temporary shopping cart (without locking stock). |
| **Held Carts** | `DELETE` | `/api/held-carts/{id}` | `sales.write` (`owner`, `admin`, `manager`, `cashier`) | Delete own held cart after restoring. |
| **Inventory** | `GET` | `/api/inventory/reconciliation` | `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | Integrity audit of stock ledger, balances, sales, receipts & returns. |
| **Inventory** | `GET` | `/api/inventory/stocks` | `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | Stock balances per branch & product. |
| **Inventory** | `GET` | `/api/inventory/movements` | `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | Stock movement history (stock card) per branch/product. |
| **Inventory** | `POST` | `/api/inventory/adjustments` | `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `Idempotency-Key` | Stock adjustment / stocktake with optimistic locking. |
| **PO Receiving** | `GET` | `/api/purchase-receipts` | `inventory.read` + `cost.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | List supplier purchase receipt documents. |
| **PO Receiving** | `GET` | `/api/purchase-receipts/{id}` | `inventory.read` + `cost.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | Purchase receipt document detail with items. |
| **PO Receiving** | `POST` | `/api/purchase-receipts` | `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `Idempotency-Key` | Create purchase receipt (`draft` or directly `posted`). |
| **PO Receiving** | `POST` | `/api/purchase-receipts/{id}/post` | `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `Idempotency-Key` | Post `draft` receipt to `posted` & add stock + COGS. |
| **Stock Transfers** | `GET` | `/api/inventory/transfers` | `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`) | List inter-branch stock transfer documents. |
| **Stock Transfers** | `POST` | `/api/inventory/transfers` | `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `Idempotency-Key` | Ship stock out from origin branch (`status: shipped`). |
| **Stock Transfers** | `POST` | `/api/inventory/transfers/{id}/receive` | `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `Idempotency-Key` | Receive stock at destination branch (`status: received`). |
| **Reports & Audit** | `GET` | `/api/reports/cashiers` | `reports.read` (`owner`, `admin`, `manager`, `auditor`) | Minimal cashier/manager user list for report filter dropdown. |
| **Reports & Audit** | `GET` | `/api/reports/sales` | `reports.read` (`owner`, `admin`, `manager`, `auditor`) | Aggregated sales, tax, COGS, profit, product & branch report. |
| **Reports & Audit** | `GET` | `/api/reports/sales/export` | `reports.read` (`owner`, `admin`, `manager`, `auditor`) | Download daily sales CSV matching report filters. |
| **Reports & Audit** | `GET` | `/api/audit-logs` | `audit.read` (`owner`, `admin`, `manager`, `auditor`) | Immutable audit log list (filter branch, actor, action, entity). |

---

## 5. Endpoint Details by Module

### 5.1 Health & Service Information

#### 1) `GET /api/health`
- **Description & Business Behavior:** Checks whether the SmartPOS API service is active and ready to accept requests. Used by startup scripts (`start-local.ps1`) and monitoring. Not subject to `pos.auth` or `throttle` middleware.
- **Access / Authentication:** Public (no token).
- **Success Response (`200 OK`):**
  ```json
  {
    "status": "ok",
    "app": "SmartPOS"
  }
  ```
- **Example `curl`:**
  ```bash
  curl -s http://127.0.0.1:8000/api/health
  ```

#### 2) `GET /` *(Web Route)* & `GET /up` *(Laravel Health)*
- **`GET /`** (`backend/routes/web.php`): Returns basic API info JSON and frontend URL:
  ```json
  {
    "app": "SmartPOS API",
    "health": "/api/health",
    "frontend": "http://127.0.0.1:5173"
  }
  ```
- **`GET /up`** (`backend/bootstrap/app.php`): Laravel's built-in internal health check (also forwarded by Nginx in Docker Compose) returning `200 OK` HTML if the app booted successfully.

---

### 5.2 Authentication & Accounts

#### 1) `POST /api/auth/login`
- **Description & Business Behavior:** Authenticates a user by email (case-insensitive, lowercased) and bcrypt password. Validates that the user exists, password matches, and `active = true`. On success, clears failure rate limiter, generates an 80-character token stored as a SHA-256 hash in `api_tokens` with a 12-hour lifetime, writes a `login` audit log, and returns the token along with user profile & permissions. On failure, records a rate limiter hit (max 5 failures per IP + email per 60 seconds) and writes a `login.failed` audit log with the SHA-256 hash of the email.
- **Access / Authentication:** Public (Route rate limit: `30` req/min + manual `5` failures/60s per IP & email combination).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `email` | string | Yes | `required\|email\|max:255` | User account email. |
| `password` | string | Yes | `required\|string\|max:200` | User account password. |

```json
{
  "email": "owner@smartpos.test",
  "password": "SmartPOS123!"
}
```

- **Success Response (`200 OK`):**
  ```json
  {
    "token": "80-character-random-bearer-token...",
    "user": {
      "id": 1,
      "name": "Dimas Pratama",
      "email": "owner@smartpos.test",
      "role": "owner",
      "active": true,
      "permissions": ["*"],
      "branch_ids": [1, 2, 3]
    }
  }
  ```
- **Error Responses:**
  - `422 Unprocessable Entity`: Invalid email/password format, account not found, wrong password, or inactive account (`"Email atau kata sandi tidak valid."`).
  - `429 Too Many Requests`: Exceeded 5 failures in 60 seconds (`"Terlalu banyak percobaan. Coba lagi dalam satu menit."`) or exceeded `30/min` limit.
- **Example `curl`:**
  ```bash
  curl -X POST http://127.0.0.1:8000/api/auth/login \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d '{"email":"owner@smartpos.test","password":"SmartPOS123!"}'
  ```

#### 2) `POST /api/auth/forgot-password`
- **Description & Business Behavior:** Requests a password reset link email. If the email is found and `active = true`, Laravel sends a reset link (`<FRONTEND_URL>/#reset?token=...&email=...`) via the configured mailer and writes a `password.reset_requested` audit log. To prevent account enumeration, always returns a generic success message even if the email is unregistered/inactive.
- **Access / Authentication:** Public (Rate limit: `3` req/min; password reset broker throttle `60` seconds in `config/auth.php`).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `email` | string | Yes | `required\|email\|max:255` | User email to reset. |

- **Success Response (`200 OK`):**
  ```json
  {
    "message": "Jika akun aktif ditemukan, tautan reset akan dikirim ke email tersebut."
  }
  ```
- **Error Responses:** `422` (invalid email format), `429` (rate limit `3/min`).

#### 3) `POST /api/auth/reset-password`
- **Description & Business Behavior:** Resets password using the reset token sent via email (token lifetime 60 minutes per `config/auth.php`). Inside a database transaction, updates password hash, updates `remember_token`, **deletes all `api_tokens` belonging to the user**, and writes a `password.reset` audit log.
- **Access / Authentication:** Public (Rate limit: `6` req/min).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `email` | string | Yes | `required\|email` | User email. |
| `token` | string | Yes | `required\|string` | Reset token from email. |
| `password` | string | Yes | `required\|string\|min:10\|confirmed` | New password (minimum 10 characters). |
| `password_confirmation` | string | Yes | Must match `password` | New password confirmation. |

- **Success Response (`200 OK`):**
  ```json
  {
    "message": "Kata sandi diperbarui. Silakan masuk kembali."
  }
  ```
- **Error Responses:** `422` (input validation failed or invalid/expired reset token: `"Tautan reset tidak valid atau sudah kedaluwarsa."`), `429` (rate limit `6/min`).

#### 4) `GET /api/auth/me`
- **Description & Business Behavior:** Returns identity data, `permissions` list, and `branch_ids` list of the currently authenticated user.
- **Access / Authentication:** `pos.auth` (All active roles).
- **Success Response (`200 OK`):**
  ```json
  {
    "id": 4,
    "name": "Siti Rahma",
    "email": "cashier@smartpos.test",
    "role": "cashier",
    "active": true,
    "permissions": ["catalog.read", "sales.read", "sales.write", "customers.write"],
    "branch_ids": [1]
  }
  ```
- **Error Responses:** `401` (missing, invalid, expired token, or inactive account).

#### 5) `POST /api/auth/logout`
- **Description & Business Behavior:** Deletes the currently used session token (`session_id`) from `api_tokens` and writes a `logout` audit log. Other sessions on different devices are not affected.
- **Access / Authentication:** `pos.auth` (All active roles).
- **Request Body:** None.
- **Success Response (`200 OK`):**
  ```json
  {
    "message": "Berhasil keluar."
  }
  ```
- **Error Responses:** `401`.

#### 6) `POST /api/auth/password`
- **Description & Business Behavior:** Changes the logged-in user's password after verifying `current_password`. Inside a single DB transaction, updates the password, **revokes all active user tokens in `api_tokens`**, and writes a `password.changed` audit log.
- **Access / Authentication:** `pos.auth` (All active roles).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `current_password` | string | Yes | `required\|string` | Current password. |
| `password` | string | Yes | `required\|string\|min:10\|confirmed` | New password (minimum 10 characters). |
| `password_confirmation` | string | Yes | Must match `password` | New password confirmation. |

- **Success Response (`200 OK`):**
  ```json
  {
    "message": "Kata sandi diperbarui. Silakan login kembali."
  }
  ```
- **Error Responses:** `401`, `422` (`"Kata sandi lama tidak cocok."` or validation error).

---

### 5.3 Store Settings

#### 1) `GET /api/settings`
- **Description & Business Behavior:** Retrieves the global store settings row from `store_settings` (store name, receipt footer, return days limit, cashier discount limit, currency).
- **Access / Authentication:** `pos.auth` (All active roles).
- **Success Response (`200 OK`):**
  ```json
  {
    "id": 1,
    "name": "Nusantara Mart",
    "receipt_footer": "Terima kasih sudah berbelanja di Nusantara Mart. Sampai jumpa kembali!",
    "return_days": 30,
    "cashier_discount_limit": 10,
    "currency": "IDR"
  }
  ```
- **Error Responses:** `401`.

#### 2) `PUT /api/settings`
- **Description & Business Behavior:** Updates global store settings and logs *before/after* changes to `audit_logs` (`entity: settings`, `action: updated`). The `currency` field cannot be changed through this endpoint.
- **Access / Authentication:** `settings.write` (`owner`, `admin`).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:120` | Store name displayed on receipts/app. |
| `receipt_footer` | string | Yes | `required\|string\|max:500` | Footer text on sales receipts. |
| `return_days` | integer | Yes | `required\|integer\|min:0\|max:365` | Maximum days allowed for returns after transaction date. |
| `cashier_discount_limit` | integer | Yes | `required\|integer\|min:0\|max:100` | Maximum total discount percentage (`(itemDiscount + orderDiscount) <= floor(subtotal * limit / 100)`) for `cashier` role. |

- **Success Response (`200 OK`):** Returns the newly saved data object (the 4 fields above):
  ```json
  {
    "name": "Nusantara Mart",
    "receipt_footer": "Terima kasih sudah berbelanja!",
    "return_days": 30,
    "cashier_discount_limit": 10
  }
  ```
- **Error Responses:** `401`, `403`, `422`.

---

### 5.4 Master Data & Catalog

Master data CRUD endpoints are served by `CatalogController` via dynamic routes `/api/{table}` where `{table}` must be one of: `products`, `categories`, `suppliers`, `customers`, `users`, `branches`. Other table names return `404`.

#### A. Common List Pattern `GET /api/{table}`

- **Common Query Parameters:**

| Parameter | Type | Required | Applies To | Description |
|---|---|---|---|---|
| `page` | integer | No | All `{table}` | Pagination page (default `1`). |
| `per_page` | integer | No | All `{table}` | Items per page (`1`–`200`, default `100`). |
| `search` | string | No | All `{table}` | `LIKE %search%` search on `name` column. For `products`, also matches `sku` (`LIKE %search%`) and `product_barcodes.barcode` (exact match). |
| `active` | boolean | No | All `{table}` | Active status filter (`true`/`false`/`1`/`0`). |
| `category_id` | integer | No | `products` only | Filter products by `category_id`. |
| `branch_id` | integer / `"all"` | No | `products` (stock) only | Determines scope for summing product `stock` field per branch (using `Access::filterIds`). |

#### B. Products (`/api/products` & `/api/products/{id}`)

1. **`GET /api/products`**
   - **Access / Authentication:** `catalog.read` (All active roles).
   - **Business Behavior:** Returns paginated products. Each item includes `barcodes` (string array), `category` (category name), and `stock` (sum of `branch_stocks.quantity` for selected/scoped branches). If the user lacks `cost.read` permission (e.g., `cashier`), the `cost` field is removed from the response.
   - **Success Response (`200 OK`):**
     ```json
     {
       "current_page": 1,
       "data": [
         {
           "id": 1,
           "category_id": 1,
           "sku": "NSM-0001",
           "name": "Chitato Sapi Panggang 68g",
           "unit": "pcs",
           "price": 12500,
           "cost": 8500,
           "min_stock": 15,
           "active": 1,
           "emoji": "🥔",
           "description": "Produk pilihan Nusantara Mart. Tersedia di seluruh cabang.",
           "image_url": null,
           "variant": null,
           "created_at": "2026-11-27 07:00:00",
           "updated_at": "2026-11-27 07:00:00",
           "barcodes": ["8990000000001"],
           "category": "Makanan & Snack",
           "stock": 950
         }
       ],
       "per_page": 100,
       "total": 50
     }
     ```
2. **`POST /api/products` & `PUT /api/products/{id}`**
   - **Access / Authentication:** `catalog.write` (`owner`, `admin`).
   - **Business Behavior & Side-Effects:**
     - Saves or updates the product, then replaces all `product_barcodes` rows for that product.
     - Ensures `branch_stocks` entries exist in **all branches** (`insertOrIgnore` with `quantity = 0`, `average_cost = cost`).
     - Changing product price does not affect past sales transactions because `sale_items` stores *snapshots* of `name`, `sku`, and `price`.
     - Writes `created`/`updated` audit log on entity `products` with `before`/`after` data (including `barcodes`).
   - **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:180` | Product name. |
| `sku` | string | Yes | `required\|string\|max:80\|unique:products,sku` (ignore `{id}` on PUT) | Unique SKU code. |
| `category_id` | integer | Yes | `required\|exists:categories,id` | Product category ID. |
| `unit` | string | Yes | `required\|string\|max:30` | Sales unit (e.g., `pcs`, `kg`, `botol`). |
| `price` | integer | Yes | `required\|integer\|min:0\|max:1000000000` | Selling price (IDR, may be `0`). |
| `cost` | integer | Yes | `required\|integer\|min:0\|max:1000000000` | Initial / standard COGS (IDR). |
| `min_stock` | integer | Yes | `required\|integer\|min:0\|max:1000000` | Low-stock warning threshold. |
| `active` | boolean | Yes | `required\|boolean` | Product active status. |
| `barcodes` | array | Yes | `present\|array\|max:10` (empty array `[]` allowed) | Product barcode list. |
| `barcodes.*` | string | If elements present | `required\|string\|max:100\|distinct\|unique` on `product_barcodes.barcode` for other products | Unique barcode value. |
| `emoji` | string\|null | No | `nullable\|string\|max:20` | POS display emoji icon. |
| `description` | string\|null | No | `nullable\|string\|max:3000` | Product description. |
| `image_url` | string\|null | No | `nullable\|url\|max:1000` | Product image URL. |
| `variant` | string\|null | No | `nullable\|string\|max:100` | Product variant label. |

   - **Success Response (`200 OK`):**
     ```json
     {
       "id": 51,
       "message": "Data berhasil disimpan."
     }
     ```
   - **Error Responses:** `401`, `403`, `404` (on `PUT` if ID does not exist), `422`.

#### C. Categories (`/api/categories` & `/api/categories/{id}`)

- **`GET /api/categories`** (`catalog.read` — all roles): Paginated category list.
- **`POST /api/categories` & `PUT /api/categories/{id}`** (`catalog.write` — `owner`, `admin`):

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:80\|unique:categories` (ignore `{id}`) | Unique category name. |
| `active` | boolean | Yes | `required\|boolean` | Category active status. |
| `icon` | string | No | `sometimes\|string\|max:30` | Category icon name (DB default: `'package'`). |

- **Success Response (`200 OK`):** `{"id": <int>, "message": "Data berhasil disimpan."}` for `POST`/`PUT`.

#### D. Branches (`/api/branches` & `/api/branches/{id}`)

- **`GET /api/branches`** (`catalog.read` — all roles): Returns only branches within `Access::ids($r)` scope.
- **`POST /api/branches` & `PUT /api/branches/{id}`** (`branches.write` — `owner`, `admin`):
  - **Business Behavior:** On `PUT`, validates that the target branch is within the user's scope (`Access::branch($r, $id)`). On `POST` (new branch), automatically assigns the branch to its creator in `user_branches` and initializes `branch_stocks` rows for all active/inactive products with `quantity = 0` and `average_cost = product.cost`.

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:120` | Branch name. |
| `code` | string | Yes | `required\|alpha_dash\|max:15\|unique:branches` (ignore `{id}`) | Unique branch code (used as prefix for receipt & PO numbers). |
| `address` | string | Yes | `required\|string\|max:500` | Full branch address. |
| `phone` | string\|null | No | `nullable\|string\|max:30` | Branch phone number. |
| `timezone` | string | Yes | `required\|timezone` | Valid IANA timezone (e.g., `Asia/Jakarta`, `Asia/Makassar`). |
| `tax_rate` | integer | Yes | `required\|integer\|min:0\|max:10000` | Tax rate in basis points (`1100` = `11%`, max `10000` = `100%`). |
| `negative_stock` | boolean | Yes | `required\|boolean` | Allow sales when branch stock < sold quantity. |
| `active` | boolean | Yes | `required\|boolean` | Branch active status (inactive branches cannot be used for new transactions). |

- **Success Response (`200 OK`):** `{"id": <int>, "message": "Data berhasil disimpan."}` for `POST`/`PUT`.

#### E. Users (`/api/users` & `/api/users/{id}`)

- **`GET /api/users`** (`users.write` — `owner`, `admin`): Returns users (formatted with `Access::user($row)` without `password`/`remember_token`, complete with `permissions` and `branch_ids`) who have at least one branch within the actor's branch scope.
- **`POST /api/users` & `PUT /api/users/{id}`** (`users.write` — `owner`, `admin`):
  - **Strict Authorization Rules:**
    1. Actor cannot modify their own account via `PUT /api/users/{id}` (`403`: `"Gunakan profil untuk mengganti kata sandi; akses akun sendiri tidak dapat diubah."`).
    2. Only `owner` may create/edit users with role `owner` or `admin`, and an `admin` cannot downgrade/modify users who previously had role `owner`/`admin` (`403`: `"Hanya owner dapat mengelola owner/admin."`).
    3. On `PUT`, all existing branches of the target user must be within the actor's scope (`403`: `"Akun berada di luar cakupan cabang Anda."`).
    4. All new `branch_ids` must be within the actor's scope (`403`: `"Penugasan melebihi cakupan cabang Anda."`).
    5. Email is normalized to lowercase (`strtolower`), all `user_branches` assignments are replaced, and **all `api_tokens` belonging to that user are revoked**.

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:120` | User's full name. |
| `email` | string | Yes | `required\|email\|max:180\|unique:users` (ignore `{id}`) | Unique login email. |
| `password` | string\|null | Yes on `POST`, Optional on `PUT` | `POST`: `required\|string\|min:10\|max:200`; `PUT`: `nullable\|string\|min:10\|max:200` | Password minimum 10 characters. |
| `role` | string | Yes | `required\|in:owner,admin,manager,cashier,inventory,auditor` | User role. |
| `active` | boolean | Yes | `required\|boolean` | Account active status. |
| `branch_ids` | array | Yes | `required\|array\|min:1` | List of assigned branch IDs. |
| `branch_ids.*` | integer | Yes | `integer\|exists:branches,id\|distinct` | Valid & unique branch ID in array. |

- **Success Response (`200 OK`):** `{"id": <int>, "message": "Data berhasil disimpan."}` for `POST`/`PUT`.
- **Error Responses:** `401`, `403`, `404`, `422`.

#### F. Suppliers (`/api/suppliers` & `/api/suppliers/{id}`) & Customers (`/api/customers` & `/api/customers/{id}`)

- **`GET /api/suppliers`**: Requires `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **`POST /api/suppliers` & `PUT /api/suppliers/{id}`**: Requires `people.write` (`owner`, `admin`, `manager`).
- **`GET /api/customers`**: Requires `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`).
- **`POST /api/customers` & `PUT /api/customers/{id}`**: Requires `people.write` or `customers.write` (`owner`, `admin`, `manager`, `cashier`).
- **Request Body (`suppliers` & `customers`):**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `name` | string | Yes | `required\|string\|max:180` | Supplier or customer name. |
| `email` | string\|null | No | `nullable\|email\|max:180` | Email address. |
| `phone` | string\|null | No | `nullable\|string\|max:30` | Phone number. |
| `address` | string\|null | No | `nullable\|string\|max:500` | Full address. |
| `active` | boolean | Yes | `required\|boolean` | Active status (inactive suppliers/customers cannot be used in new transactions). |

- **Example `curl` (Add Product):**
  ```bash
  curl -X POST http://127.0.0.1:8000/api/products \
    -H "Authorization: Bearer <token>" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d '{
      "name": "Teh Hijau 350ml",
      "sku": "NSM-0099",
      "category_id": 2,
      "unit": "pcs",
      "price": 6000,
      "cost": 4000,
      "min_stock": 10,
      "active": true,
      "barcodes": ["8991234567890"]
    }'
  ```

#### G. `GET /api/customers/{id}/history`
- **Description & Business Behavior:** Retrieves sales transaction history (`sales`) belonging to customer `{id}` across branches within the actor's scope (`Access::ids($r)`), ordered newest first (`id desc`), paginated at **30 items per page**.
- **Access / Authentication:** `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`).
- **Path Parameters:** `id` (`integer`, customer ID).
- **Query Parameters:** `page` (`integer`, optional).
- **Success Response (`200 OK`):** Laravel paginator with `per_page: 30` containing `sales` table rows.

---

### 5.5 Sales (POS), Void, Returns & Held Carts

#### 1) `GET /api/sales`
- **Description & Business Behavior:** Displays a paginated list of sales transactions (**30 items per page**), ordered by `created_at desc, id desc`. Only returns transactions from branches within the user's scope (or a specific branch via `branch_id`). Users **without** `cost.read` permission (`cashier`) only receive summary columns (`id`, `number`, `branch_id`, `user_id`, `status`, `total`, `created_at`, `cashier`, `branch`, `customer`), without detailed financial columns (`subtotal`, `discount`, `net`, `tax`, `cost`, `tax_rate`, `received`, `change_amount`, `note`, `customer_id`).
- **Access / Authentication:** `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`).
- **Query Parameters:**

| Parameter | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer / `"all"` | No | Branch must be within user scope | Filter specific branch or `"all"` for all authorized branches. |
| `search` | string | No | - | `LIKE %search%` search on `sales.number`. |
| `status` | string | No | - | Filter transaction status (`paid`, `partial_return`, `returned`, `void`). |
| `from` | string | No | `date_format:Y-m-d` | Start date (based on `branch_id` timezone, or `Asia/Jakarta` if `all`/empty). |
| `to` | string | No | `date_format:Y-m-d` | End date (inclusive up to `23:59:59` of relevant timezone). |
| `page` | integer | No | - | Page number. |

- **Success Response (`200 OK`):** Laravel paginator (`per_page: 30`).

#### 2) `POST /api/sales`
- **Description & Business Behavior:** Processes sales checkout **atomically and idempotently**:
  1. Validates `Idempotency-Key` header (8–120 characters). If the same key & body previously succeeded, returns the saved response without deducting stock again.
  2. Ensures target branch is active and within user scope, and customer (if provided) has `active = true`.
  3. Sorts items by `product_id` to prevent database deadlocks, locks `branch_stocks` rows (`lockForUpdate`), and validates active products and sufficient stock (unless `branch.negative_stock = true`).
  4. Calculates item & order discounts. If the user's role is `cashier`, total discount (`itemDiscount + orderDiscount`) cannot exceed `floor(subtotal * cashier_discount_limit / 100)` (`403` if exceeded).
  5. Distributes order discount proportionally per item (rounding remainder goes to the last item) and calculates tax per line: `round(line_net * branch.tax_rate / 10000)`.
  6. Validates payment allocation (`sum(payments[].amount) === total`). Non-cash payments (`qris`, `debit`, `transfer`) must have `received === amount` and a non-empty `reference`. Change is only calculated from excess `received - amount` (typically cash).
  7. Saves `sales`, `sale_items` (snapshots of price, name, SKU, and `average_cost` at transaction time), deducts `branch_stocks` & writes `stock_movements` (`type: sale`), saves `payments`, and writes `audit_logs` (`sale.paid`).
- **Access / Authentication:** `sales.write` (`owner`, `admin`, `manager`, `cashier`).
- **Special Request Headers:**
  - `Idempotency-Key`: **Required**, string length `8`–`120` characters.
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer | Yes | `required\|integer` (active branch within user scope) | Transaction branch ID. |
| `customer_id` | integer\|null | No | `nullable\|integer\|exists:customers,id` (must be `active = true`) | Customer ID (optional). |
| `discount` | integer | No | `sometimes\|integer\|min:0\|max:1000000000` | Order/receipt-level discount (IDR). |
| `note` | string\|null | No | `nullable\|string\|max:1000` | Transaction note. |
| `items` | array | Yes | `required\|array\|min:1\|max:100` | Cart items list. |
| `items.*.product_id` | integer | Yes | `required\|integer\|distinct\|exists:products,id` (must be `active = true`) | Product ID (cannot be duplicated in one request). |
| `items.*.quantity` | integer | Yes | `required\|integer\|min:1\|max:100000` | Purchase quantity. |
| `items.*.discount` | integer | No | `sometimes\|integer\|min:0\|max:1000000000` | Item-level discount (cannot exceed `price * quantity`). |
| `payments` | array | Yes | `required\|array\|min:1\|max:5` | Payment allocations (max 5 methods). |
| `payments.*.method` | string | Yes | `required\|in:cash,qris,debit,transfer` | Payment method. |
| `payments.*.amount` | integer | Yes | `required\|integer\|min:0\|max:1000000000000` | Bill amount allocated to this method. |
| `payments.*.received` | integer | No | `sometimes\|integer\|min:0\|max:1000000000000` (default = `amount`) | Amount received (`>= amount`; for non-cash must be `=== amount`). |
| `payments.*.reference` | string\|null | Conditional | `nullable\|string\|max:120` (required if `method !== 'cash'`) | Non-cash reference/approval number. |

```json
{
  "branch_id": 1,
  "customer_id": null,
  "discount": 1000,
  "note": "Contoh transaksi",
  "items": [
    { "product_id": 2, "quantity": 2, "discount": 0 }
  ],
  "payments": [
    { "method": "cash", "amount": 6660, "received": 10000 }
  ]
}
```

- **Success Response (`200 OK`):**
  ```json
  {
    "id": 701,
    "number": "SP-JKT-261127-X9Y8Z7W6",
    "total": 6660,
    "change_amount": 3340
  }
  ```
- **Error Responses:**
  - `401`: Unauthenticated.
  - `403`: Missing `sales.write` permission, branch out of scope, or cashier discount exceeds limit.
  - `404`: Branch not found.
  - `409`: Same `Idempotency-Key` used for a different payload.
  - `422`: Validation failed, invalid `Idempotency-Key`, inactive branch/product/customer, insufficient stock, discount exceeds value, payment allocation does not equal `total`, or empty non-cash reference.
- **Example `curl`:**
  ```bash
  curl -X POST http://127.0.0.1:8000/api/sales \
    -H "Authorization: Bearer <token>" \
    -H "Idempotency-Key: 599218c7-1e93-4b14-95df-513cde7dcbd9" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d '{"branch_id":1,"discount":0,"items":[{"product_id":2,"quantity":2}],"payments":[{"method":"cash","amount":7770,"received":10000}]}'
  ```

#### 3) `GET /api/sales/{id}`
- **Description & Business Behavior:** Retrieves full sales transaction details including `items`, `payments`, `returns`, `branch` data, `cashier` name, `customer` name (or `"Pelanggan umum"` if null), and `settings` (`store_settings`) for receipt printing or auditing. If the user lacks `cost.read` permission, the `cost` field on the transaction header and each `items` row is removed.
- **Access / Authentication:** `sales.read` (`owner`, `admin`, `manager`, `cashier`, `auditor`) + transaction branch within user scope.
- **Path Parameters:** `id` (`integer`, sales transaction ID).
- **Success Response (`200 OK`):**
  ```json
  {
    "id": 701,
    "number": "SP-JKT-261127-X9Y8Z7W6",
    "branch_id": 1,
    "user_id": 4,
    "customer_id": null,
    "status": "paid",
    "subtotal": 7000,
    "discount": 0,
    "net": 7000,
    "tax": 770,
    "total": 7770,
    "cost": 4760,
    "tax_rate": 1100,
    "received": 10000,
    "change_amount": 2230,
    "note": null,
    "created_at": "2026-11-27 07:30:00",
    "updated_at": "2026-11-27 07:30:00",
    "items": [
      {
        "id": 1501,
        "sale_id": 701,
        "product_id": 2,
        "name": "Indomie Goreng Original",
        "sku": "NSM-0002",
        "quantity": 2,
        "returned_quantity": 0,
        "price": 3500,
        "cost": 2380,
        "discount": 0,
        "net": 7000,
        "tax": 770,
        "total": 7770
      }
    ],
    "payments": [
      {
        "id": 701,
        "sale_id": 701,
        "method": "cash",
        "amount": 7770,
        "received": 10000,
        "reference": null,
        "created_at": "2026-11-27 07:30:00"
      }
    ],
    "returns": [],
    "branch": { "id": 1, "code": "JKT", "name": "Jakarta Pusat", "address": "Jl. Cikini Raya No. 24, Jakarta Pusat", "phone": "021-555-0124", "timezone": "Asia/Jakarta", "tax_rate": 1100, "active": 1, "negative_stock": 0 },
    "cashier": "Siti Rahma",
    "customer": "Pelanggan umum",
    "settings": { "id": 1, "name": "Nusantara Mart", "receipt_footer": "...", "return_days": 30, "cashier_discount_limit": 10, "currency": "IDR" }
  }
  ```
- **Error Responses:** `401`, `403`, `404`.

#### 4) `POST /api/sales/{id}/void`
- **Description & Business Behavior:** Voids an entire sales transaction (`status` becomes `'void'`) without deleting the original transaction record. Only allowed if the transaction is not already `void` and has no returned items (`returned_quantity == 0`). Restores all stock with movement type `'void'` (using `unit_cost` from `sale_items.cost` snapshot), creates a record in `sale_returns` (`type: 'void'`, number prefix `VD-`), and writes a `sale.void` audit log.
- **Access / Authentication:** `sales.reverse` (`owner`, `admin`, `manager`) + transaction branch within user scope.
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Path Parameters:** `id` (`integer`, sales transaction ID).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `reason` | string | Yes | `required\|string\|min:5\|max:1000` | Transaction void reason. |
| `method` | string | Yes | `required\|in:cash,qris,debit,transfer,store_credit` | Refund method. |

- **Success Response (`200 OK`):**
  ```json
  {
    "id": 12,
    "number": "VD-A1B2C3D4E5F6",
    "amount": 22200
  }
  ```
- **Error Responses:** `401`, `403`, `404`, `409` (idempotency conflict), `422` (already voided or already has partial returns).

#### 5) `POST /api/sales/{id}/returns`
- **Description & Business Behavior:** Processes a partial or full sales return without deleting the original transaction:
  - Checks the return window against `store_settings.return_days` (`now()->diffInDays(created_at, true) <= return_days`).
  - Validates each `sale_item_id` belongs to the transaction and cumulative return quantity does not exceed `quantity - returned_quantity`.
  - Refund values (`net` & `tax`) are calculated using cumulative rounding differences so staged partial returns up to 100% refund the exact original total.
  - Items with `condition: "resellable"` restore stock (`type: 'return'`, using sales snapshot `unit_cost`); items with `condition: "damaged"` do **not** restore stock and are logged in `return.quarantine` audit log.
  - Transaction status becomes `'partial_return'` if unreturned items remain, or `'returned'` if all items have been returned.
- **Access / Authentication:** `sales.reverse` (`owner`, `admin`, `manager`) + transaction branch within user scope.
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Path Parameters:** `id` (`integer`, sales transaction ID).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `reason` | string | Yes | `required\|string\|min:5\|max:1000` | Return reason. |
| `method` | string | Yes | `required\|in:cash,qris,debit,transfer,store_credit` | Refund settlement method. |
| `items` | array | Yes | `required\|array\|min:1\|max:100` | Returned items list. |
| `items.*.sale_item_id` | integer | Yes | `required\|integer\|distinct` (belonging to transaction `{id}`) | `sale_items` row ID. |
| `items.*.quantity` | integer | Yes | `required\|integer\|min:1\|max:100000` | Return quantity (`<= quantity - returned_quantity`). |
| `items.*.condition` | string | Yes | `required\|in:resellable,damaged` | Returned item condition. |

- **Success Response (`200 OK`):**
  ```json
  {
    "id": 13,
    "number": "RT-9F8E7D6C5B4A",
    "amount": 11100
  }
  ```
- **Error Responses:** `401`, `403`, `404`, `409`, `422` (past `return_days`, transaction already `void`, item mismatch, or excess quantity).

#### 6) `GET /api/held-carts`
- **Description & Business Behavior:** Retrieves the list of held carts belonging to the **currently logged-in user only** at branches within the filter scope (`branch_id`). Returns a direct JSON array (no pagination).
- **Access / Authentication:** `sales.write` (`owner`, `admin`, `manager`, `cashier`).
- **Query Parameters:** `branch_id` (integer or `"all"`, optional).
- **Success Response (`200 OK`):**
  ```json
  [
    {
      "id": 3,
      "branch_id": 1,
      "user_id": 4,
      "name": "Pelanggan Meja 2",
      "cart": {
        "items": [{ "product_id": 1, "quantity": 3 }],
        "discount": 0,
        "customer_id": null,
        "note": null
      },
      "created_at": "2026-11-27 07:15:00"
    }
  ]
  ```

#### 7) `POST /api/held-carts`
- **Description & Business Behavior:** Saves a temporary cart for later restoration. Does not deduct or reserve physical branch stock. Requires an active branch within user scope.
- **Access / Authentication:** `sales.write` (`owner`, `admin`, `manager`, `cashier`).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer | Yes | Active branch within user scope (`Access::branch($r, null, true)`) | Branch ID. |
| `name` | string | Yes | `required\|string\|max:100` | Held cart label. |
| `cart` | object | Yes | `required\|array` | Cart contents payload. |
| `cart.items` | array | Yes | `required\|array\|min:1\|max:100` | Item list. |
| `cart.items.*.product_id` | integer | Yes | `required\|integer\|exists:products,id` | Product ID. |
| `cart.items.*.quantity` | integer | Yes | `required\|integer\|min:1\|max:100000` | Item quantity. |
| `cart.discount` | integer | No | `sometimes\|integer\|min:0` | Saved discount. |
| `cart.customer_id` | integer\|null | No | `nullable\|integer` | Selected customer ID. |
| `cart.note` | string\|null | No | `nullable\|string\|max:1000` | Cart note. |

- **Success Response (`200 OK`):**
  ```json
  {
    "id": 3
  }
  ```

#### 8) `DELETE /api/held-carts/{id}`
- **Description & Business Behavior:** Deletes the user's own held cart (typically called by the frontend after restoring the cart to the cashier). Only the `held_carts` owner within its branch scope can delete it.
- **Access / Authentication:** `sales.write` (`owner`, `admin`, `manager`, `cashier`).
- **Path Parameters:** `id` (`integer`, held cart ID).
- **Success Response (`200 OK`):**
  ```json
  {
    "message": "Keranjang dipulihkan."
  }
  ```
- **Error Responses:** `401`, `403`, `404` (does not exist or not owned by that user).

---

### 5.6 Inventory, Purchase Receiving & Stock Transfers

#### 1) `GET /api/inventory/reconciliation`
- **Description & Business Behavior:** Runs data integrity checks inside a single DB transaction on selected/scoped branches:
  - `ledger_chain`: chained `before_qty` and `after_qty` consistency in `stock_movements`.
  - `stock_balance`: match between final ledger balance and `branch_stocks.quantity`.
  - `sale_payment_totals` & `sale_stock`: match of sale total/net/tax vs `sale_items`, `payments` total, and `sale` outbound movements.
  - `receipt_stock`: match of `purchase` inbound movements against `posted` `purchase_receipts`.
  - `return_stock`: match of `return`/`void` movements against `return_items` with `restock = true`.
  Returns up to 100 discovered issues (`issues`).
- **Access / Authentication:** `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Query Parameters:** `branch_id` (integer or `"all"`, optional).
- **Success Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "checked_at": "2026-11-27T07:25:00+00:00",
    "balances_checked": 150,
    "movements_checked": 1240,
    "sales_checked": 520,
    "receipts_checked": 2,
    "returns_checked": 1,
    "issue_count": 0,
    "issues": []
  }
  ```

#### 2) `GET /api/inventory/stocks`
- **Description & Business Behavior:** Displays stock balances per branch and product, ordered by lowest `quantity` first (so critical stock is easily visible), paginated at **100 items per page**. The `average_cost` column is only returned if the user has `cost.read` permission.
- **Access / Authentication:** `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Query Parameters:**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `branch_id` | integer / `"all"` | No | Filter specific branch or all branches in scope. |
| `search` | string | No | `LIKE %search%` filter on `products.name`. |
| `low` | boolean | No | If truthy (`true`/`1`), only shows stock with `quantity <= min_stock`. |
| `page` | integer | No | Page number (`per_page: 100`). |

- **Success Response (`200 OK`):** Laravel paginator (`per_page: 100`) containing `id`, `branch_id`, `product_id`, `quantity`, `name`, `sku`, `emoji`, `min_stock`, `branch`, and (if `cost.read`) `average_cost`.

#### 3) `GET /api/inventory/movements`
- **Description & Business Behavior:** Displays the stock movement ledger history (`stock_movements`) ordered newest first (`id desc`), paginated at **50 items per page**. `from`/`to` dates are interpreted in the `Asia/Jakarta` timezone.
- **Access / Authentication:** `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Query Parameters:**

| Parameter | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer / `"all"` | No | Within user scope | Branch filter. |
| `product_id` | integer | No | - | Product ID filter. |
| `type` | string | No | - | Movement type (`opening`, `sale`, `void`, `return`, `purchase`, `adjustment`, `stocktake`, `transfer_out`, `transfer_in`). |
| `from` | string | No | `date_format:Y-m-d` | Start date (`Asia/Jakarta`). |
| `to` | string | No | `date_format:Y-m-d` | End date (`Asia/Jakarta`). |
| `page` | integer | No | - | Page number (`per_page: 50`). |

#### 4) `POST /api/inventory/adjustments`
- **Description & Business Behavior:** Performs manual stock adjustment or stocktake to a target final quantity (`quantity`). Uses *optimistic locking* via `expected_quantity`: if the current database balance differs from `expected_quantity`, the request is rejected with `409 Conflict` to avoid overwriting concurrent stock movements. If the delta is zero (`quantity === current`), rejected with `422`. Records a stock movement prefixed with `ADJ-` and audit log `stock.adjustment` or `stock.stocktake`.
- **Access / Authentication:** `inventory.write` (`owner`, `admin`, `manager`, `inventory`).
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer | Yes | Active branch within user scope | Branch ID. |
| `product_id` | integer | Yes | `required\|integer\|exists:products,id` | Product ID. |
| `quantity` | integer | Yes | `required\|integer\|min:0\|max:1000000` | Desired final physical stock quantity. |
| `expected_quantity` | integer | Yes | `required\|integer` | Last stock balance seen by client (optimistic lock). |
| `reason` | string | Yes | `required\|string\|min:5\|max:1000` | Adjustment/stocktake reason. |
| `type` | string | Yes | `required\|in:adjustment,stocktake` | Adjustment type. |

- **Success Response (`200 OK`):**
  ```json
  {
    "reference": "ADJ-9A8B7C6D5E",
    "before": 10,
    "after": 7,
    "cost": 6000
  }
  ```
- **Error Responses:** `401`, `403`, `404`, `409` (balance changed or idempotency conflict), `422` (0 delta / validation / inactive branch).

#### 5) `GET /api/purchase-receipts`
- **Description & Business Behavior:** Lists purchase receipt documents (`purchase_receipts`) with supplier and branch names, paginated at **50 items per page**. Requires **both** `inventory.read` and `cost.read` permissions.
- **Access / Authentication:** `inventory.read` + `cost.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Query Parameters:** `branch_id` (integer or `"all"`, optional), `page` (integer, optional).

#### 6) `GET /api/purchase-receipts/{id}`
- **Description & Business Behavior:** Displays details of a single purchase receipt document including `items` (plus product names), `supplier` name, and `branch` name. Ensures the document is within the user's branch scope.
- **Access / Authentication:** `inventory.read` + `cost.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Path Parameters:** `id` (`integer`, purchase receipt ID).

#### 7) `POST /api/purchase-receipts`
- **Description & Business Behavior:** Creates a goods receipt document from an active supplier (`number` formatted as `PO-<BRANCH_CODE>-<10_ALNUM>`). If `status = "draft"`, only saves header & item details without changing stock. If `status = "posted"`, immediately increments branch stock and recalculates moving average cost for each item (ordered by `product_id`). Writes `purchase.draft` or `purchase.posted` audit log.
- **Access / Authentication:** `inventory.write` (`owner`, `admin`, `manager`, `inventory`).
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer | Yes | Active branch within user scope | Receiving branch ID. |
| `supplier_id` | integer | Yes | `required\|exists:suppliers,id` (must be `active = true`) | Active supplier ID. |
| `status` | string | Yes | `required\|in:draft,posted` | Initial document status. |
| `note` | string\|null | No | `nullable\|string\|max:1000` | Note/supplier delivery order number. |
| `items` | array | Yes | `required\|array\|min:1\|max:100` | Received items list. |
| `items.*.product_id` | integer | Yes | `required\|integer\|exists:products,id\|distinct` | Unique product ID in document. |
| `items.*.quantity` | integer | Yes | `required\|integer\|min:1\|max:1000000` | Inbound quantity. |
| `items.*.cost` | integer | Yes | `required\|integer\|min:0\|max:1000000000` | Purchase cost per unit (IDR). |

- **Success Response (`200 OK`):**
  ```json
  {
    "id": 5,
    "number": "PO-JKT-K1L2M3N4P5"
  }
  ```

#### 8) `POST /api/purchase-receipts/{id}/post`
- **Description & Business Behavior:** Posts a `draft` purchase receipt to `posted` exactly once (`lockForUpdate`). Increments `branch_stocks`, updates `average_cost`, records `stock_movements` (`type: 'purchase'`), and writes a `purchase.posted` audit log. Documents already `posted` are rejected with `422`.
- **Access / Authentication:** `inventory.write` (`owner`, `admin`, `manager`, `inventory`).
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Path Parameters:** `id` (`integer`, receipt document ID).
- **Request Body:** Empty (`{}`).
- **Success Response (`200 OK`):** `{"id": 5}`.
- **Error Responses:** `401`, `403`, `404`, `409`, `422` (`"Penerimaan sudah diposting."`).

#### 9) `GET /api/inventory/transfers`
- **Description & Business Behavior:** Lists inter-branch stock transfers where either origin branch (`from_branch_id`) **or** destination branch (`to_branch_id`) is within the user's branch scope filter (`Access::filterIds`), paginated at **50 items per page**.
- **Access / Authentication:** `inventory.read` (`owner`, `admin`, `manager`, `inventory`, `auditor`).
- **Query Parameters:** `branch_id` (integer or `"all"`, optional), `page` (integer, optional).

#### 10) `POST /api/inventory/transfers`
- **Description & Business Behavior:** Creates an inter-branch stock transfer document (`number` formatted as `TR-<10_ALNUM>`). Both branches (origin `branch_id` and destination `to_branch_id`) must be active, distinct, and within user scope. Origin branch stock is immediately deducted (`type: 'transfer_out'`, fails `422` if insufficient stock) and the origin branch's current average cost is copied to `stock_transfers.cost` with `status = 'shipped'`. Destination branch stock is not incremented until `receive` is called.
- **Access / Authentication:** `inventory.write` (`owner`, `admin`, `manager`, `inventory`).
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer | Yes | Active origin branch within user scope | Sending branch ID. |
| `to_branch_id` | integer | Yes | `required\|integer\|different:branch_id` (active branch within user scope) | Receiving branch ID. |
| `product_id` | integer | Yes | `required\|integer\|exists:products,id` | Transferred product ID. |
| `quantity` | integer | Yes | `required\|integer\|min:1\|max:1000000` | Transfer quantity. |

- **Success Response (`200 OK`):** `{"id": 4}`.
- **Example `curl`:**
  ```bash
  curl -X POST http://127.0.0.1:8000/api/inventory/transfers \
    -H "Authorization: Bearer <token>" \
    -H "Idempotency-Key: transfer-req-0001" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d '{"branch_id":1,"to_branch_id":2,"product_id":1,"quantity":3}'
  ```

#### 11) `POST /api/inventory/transfers/{id}/receive`
- **Description & Business Behavior:** Confirms receipt of a stock transfer at the destination branch exactly once (`lockForUpdate`). Verifies the user has access to `to_branch_id` and the transfer is still `'shipped'`. Increments destination branch stock (`type: 'transfer_in'`) with inbound COGS `t.cost` (recalculating destination `average_cost`), updates status to `'received'`, and writes a `transfer.received` audit log.
- **Access / Authentication:** `inventory.write` (`owner`, `admin`, `manager`, `inventory`) + `to_branch_id` branch scope.
- **Special Request Headers:** `Idempotency-Key` (required, `8`–`120` characters).
- **Path Parameters:** `id` (`integer`, stock transfer ID).
- **Request Body:** Empty (`{}`).
- **Success Response (`200 OK`):** `{"id": 4}`.
- **Error Responses:** `401`, `403`, `404`, `409`, `422` (`"Transfer sudah diterima."`).

---

### 5.7 Reports & Audit Logs

#### 1) `GET /api/reports/cashiers`
- **Description & Business Behavior:** Returns a compact list of users (`id`, `name`) with roles `owner`, `admin`, `manager`, or `cashier` within the filtered branch scope, ordered by `name`. Used for the `user_id` filter dropdown on sales reports.
- **Access / Authentication:** `reports.read` (`owner`, `admin`, `manager`, `auditor`).
- **Query Parameters:** `branch_id` (integer or `"all"`, optional).
- **Success Response (`200 OK`):**
  ```json
  {
    "data": [
      { "id": 2, "name": "Anisa Putri" },
      { "id": 1, "name": "Dimas Pratama" },
      { "id": 4, "name": "Siti Rahma" }
    ]
  }
  ```

#### 2) `GET /api/reports/sales`
- **Description & Business Behavior:** Generates aggregated sales analytics based on the original transaction date period (not return date). Returns and voids adjust `net`, `tax`, `cost`, `quantity`, and `profit` in the original transaction date period. `net` and `profit` **exclude tax**; `total = net + tax`; `profit = net - cost`; `average = round(net / transactions)`. Maximum period range is **366 days** (`422` if exceeded). If `from`/`to` are omitted, defaults to the start of the current month through today in the branch timezone (or `Asia/Jakarta` if `branch_id` is empty/`all`).
- **Access / Authentication:** `reports.read` (`owner`, `admin`, `manager`, `auditor`).
- **Query Parameters:**

| Parameter | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `from` | string | No | `nullable\|date_format:Y-m-d` | Start date (default: start of current month). |
| `to` | string | No | `nullable\|date_format:Y-m-d\|after_or_equal:from` | End date (default: today; max `from + 366 days`). |
| `branch_id` | integer / `"all"` | No | Branch must be within user scope | Filter branch or `"all"`. |
| `category_id` | integer | No | `nullable\|integer` | Filter product category. |
| `product_id` | integer | No | `nullable\|integer` | Filter specific product. |
| `user_id` | integer | No | `nullable\|integer` | Filter cashier/user who created the transaction. |

- **Success Response (`200 OK`):**
  ```json
  {
    "totals": {
      "gross": 20000,
      "discount": 0,
      "refund": 11100,
      "net": 10000,
      "tax": 1100,
      "total": 11100,
      "cost": 6000,
      "profit": 4000,
      "quantity": 1,
      "transactions": 1,
      "voids": 0,
      "average": 10000
    },
    "daily": [
      {
        "id": "2026-11-27",
        "name": "2026-11-27",
        "net": 10000,
        "tax": 1100,
        "quantity": 1,
        "cost": 6000,
        "emoji": "📦",
        "transactions": 1,
        "profit": 4000
      }
    ],
    "products": [],
    "branches": [],
    "cashiers": [],
    "low_stock": [],
    "stock_value": 54000000,
    "recent": [],
    "period": {
      "from": "2026-11-01",
      "to": "2026-11-27",
      "timezone": "Asia/Jakarta"
    },
    "definition": "Penjualan menurut tanggal transaksi asal; seluruh retur/void terkait mengoreksi periode asal. Neto dan laba tidak termasuk pajak. HPP rata-rata bergerak per cabang (asumsi demo)."
  }
  ```

#### 3) `GET /api/reports/sales/export`
- **Description & Business Behavior:** Exports `daily` data from the sales report using identical filters into a UTF-8 BOM-encoded CSV file (`Content-Type: text/csv; charset=UTF-8`, delimiter `;`, filename `smartpos-sales-{from}.csv`). CSV column headers: `Tanggal;Penjualan neto IDR;Pajak IDR;HPP IDR;Laba kotor IDR;Transaksi`.
- **Access / Authentication:** `reports.read` (`owner`, `admin`, `manager`, `auditor`).
- **Query Parameters:** Identical to `GET /api/reports/sales`.
- **Success Response (`200 OK`):** CSV file stream (`smartpos-sales-YYYY-MM-DD.csv`).

#### 4) `GET /api/audit-logs`
- **Description & Business Behavior:** Retrieves system audit records (`audit_logs`) ordered newest first (`id desc`), paginated at **50 items per page**. There are no `POST`, `PUT`, or `DELETE` endpoints for `audit-logs`, making audit records *append-only/immutable* from the API side.
  - For `owner` and `admin` roles, the query also includes logs with `branch_id IS NULL` (organization-level activities such as login, password reset, settings updates, or master products/categories/users).
  - `from`/`to` filters are interpreted in the `Asia/Jakarta` timezone.
- **Access / Authentication:** `audit.read` (`owner`, `admin`, `manager`, `auditor`).
- **Query Parameters:**

| Parameter | Type | Required | Validation / Rules | Description |
|---|---|---|---|---|
| `branch_id` | integer / `"all"` | No | Branch must be within user scope | Branch filter. |
| `user_id` | integer | No | - | Filter actor user ID. |
| `action` | string | No | - | Filter action name (e.g., `login`, `sale.paid`, `sale.void`, `stock.stocktake`). |
| `entity` | string | No | - | Filter target entity (e.g., `sales`, `products`, `users`, `settings`). |
| `from` | string | No | `date_format:Y-m-d` | Start date (`Asia/Jakarta`). |
| `to` | string | No | `date_format:Y-m-d` | End date (`Asia/Jakarta`). |
| `page` | integer | No | - | Page number (`per_page: 50`). |

---

## 6. Real-Time / WebSocket / SSE / Webhooks

The SmartPOS backend API **only uses synchronous HTTP REST communication (request-response)**.

Based on a thorough inspection of the source code and configuration:
- There is no WebSocket implementation (Laravel Reverb / Pusher / Echo), Server-Sent Events (SSE), or event broadcasting (`BROADCAST_CONNECTION=log` in `.env.example` is only Laravel's default value, and no `ShouldBroadcast` event classes exist).
- There are no inbound webhook receiver endpoints or outbound webhook delivery mechanisms.

---

## 7. Rate Limiting, Security & Operational Notes

### 7.1 Rate Limiting

Request limits are defined directly in `backend/routes/api.php` and `AuthController.php`:

| Scope | Limit | Notes |
|---|---|---|
| **Login (`POST /api/auth/login`)** | `30` req/min (route) + **`5` failed attempts / 60 seconds** per `IP + email` combination | The 6th failure returns `429` with an Indonesian message; a successful login resets the failure counter. |
| **Forgot Password (`POST /api/auth/forgot-password`)** | `3` req/min (`pos-forgot` route) + `60`-second password reset broker throttle | Prevents abuse of reset email delivery. |
| **Reset Password (`POST /api/auth/reset-password`)** | `6` req/min (`pos-reset` route) | Limits brute-force guessing of reset tokens. |
| **All Authenticated Endpoints (`pos.auth`)** | **`240` req/min** (`throttle:240,1,pos-api:`) | Applies to all endpoints inside the `pos.auth` group (including bulk product imports from the frontend). |
| **Health Check (`GET /api/health`)** | No specific throttle | Freely accessible for readiness/liveness probes. |

### 7.2 Critical Transaction Idempotency

8 financial/stock mutation endpoints require the `Idempotency-Key` header (string of **8–120 characters**):
- `POST /api/sales`
- `POST /api/sales/{id}/void`
- `POST /api/sales/{id}/returns`
- `POST /api/inventory/adjustments`
- `POST /api/purchase-receipts`
- `POST /api/purchase-receipts/{id}/post`
- `POST /api/inventory/transfers`
- `POST /api/inventory/transfers/{id}/receive`

**Mechanism (`App\Services\Idempotency`):**
- Keys are scoped per `(user_id, request_key)` and compared against `sha256(method + path + json_encode(payload))`.
- Execution is wrapped in `DB::transaction(..., 5)` (automatically retries up to 5 times on database deadlock).
- If a request fails/aborts (`422`, `403`, `404`, `409`), the transaction is rolled back so `idempotency_records` is not saved and the `Idempotency-Key` can be safely reused after fixing the issue without leaving broken records.
- If a request with the same `user_id`, `request_key`, and `request_hash` is resent after succeeding, the server immediately returns the previous JSON response (`200 OK`) without mutating stock or financials again.
- If the same `request_key` is used for a different payload/path, the server returns `409 Conflict`.

### 7.3 Security, CORS & Proxy Configuration

- **CORS:** The backend has no custom `backend/config/cors.php` file and uses Laravel's default configuration. In the default architecture, frontend and backend are *same-origin* via the Vite proxy (`127.0.0.1:5173/api`) during development or Nginx (`localhost:8080/api`) in Docker Compose.
- **Nginx Security Headers (`frontend/nginx.conf`):** In Docker deployments, Nginx adds `X-Content-Type-Options: nosniff` and `Referrer-Policy: same-origin`, and forwards the `Authorization` header to PHP-FPM (`fastcgi_param HTTP_AUTHORIZATION $http_authorization`).
- **Hashing & Tokens:** Passwords use Bcrypt (`BCRYPT_ROUNDS=12` in `.env.example`, minimum 10 characters on account endpoints). API session tokens are hashed with SHA-256 before being stored in the database.
- **Deadlock & Race Condition Prevention:** Multi-item mutations in `SalesService::checkout`, `InventoryController::receipt`, and `postReceipt` always sort items by `product_id` before executing `SELECT ... FOR UPDATE` on `branch_stocks`.

### 7.4 Request Size Limits, File Uploads & Pagination

- **Request / Upload Size:** The backend provides no multipart file upload endpoints. In Docker Nginx configuration (`frontend/nginx.conf`), request body size is capped at `client_max_body_size 3m`. *(Note: Laravel 12 registers an internal `storage/{path}` route from `FilesystemServiceProvider` because `serve => true` on the `local` disk, but it is not used by SmartPOS API features.)*
- **Default & Maximum Pagination Summary:**
  - `GET /api/{table}`: Default `100`, configurable via `per_page` between **`1` and `200`**.
  - `GET /api/inventory/stocks`: Fixed at **`100`** per page.
  - `GET /api/inventory/movements`, `GET /api/purchase-receipts`, `GET /api/inventory/transfers`, `GET /api/audit-logs`: Fixed at **`50`** per page.
  - `GET /api/sales`, `GET /api/customers/{id}/history`: Fixed at **`30`** per page.
  - `GET /api/held-carts`, `GET /api/reports/cashiers`: Unpaginated (returns all results matching scope/filter).
