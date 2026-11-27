# Portfolio Project Data — SmartPOS - Point of Sales & Retail Management System

- **Category:** `web-development` (`Web Development`)
- **Accent Color:** `cyan`
- **Target Assets Folder:** `public/images/projects/smartpos_point_of_sales/`
- **Required Local Images:** `banner.webp`, `image01.webp` .. `image25.webp`

## TypeScript Data (`ProjectCaseStudy`)

```typescript
{
  "id": "smartpos-point-of-sales-retail-management-system",
  "code": "PRO-103 // WEB-28",
  "title": "SmartPOS - Point of Sales & Retail Management System",
  "category": "web-development",
  "categoryLabel": "Website",
  "year": "2026",
  "status": "Completed",
  "accentColor": "cyan",
  "repoUrl": "https://github.com/weztcy/SmartPOS-Point-of-Sales-Retail-Management-System",
  "license": "MIT License",
  "banner": "/images/projects/smartpos_point_of_sales/banner.webp",
  "summary": "Full-stack multi-branch POS and retail management platform with ACID checkout, idempotency, moving-average COGS, and stock reconciliation.",
  "projectDescription": "SmartPOS is a full-stack multi-branch retail management and POS platform built with Laravel and React. It guarantees inventory accuracy and financial integrity via pessimistic row locks, idempotent checkout transactions, moving-average COGS tracking, RBAC isolation, and audit logs.",
  "architectureSummary": "Same-origin React SPA proxied via Vite or Nginx to a Laravel REST API backed by MySQL InnoDB row locks and Redis throttling.",
  "techStack": [
    "TypeScript",
    "React",
    "Vite",
    "Bootstrap",
    "Recharts",
    "Lucide React",
    "PHP",
    "Laravel",
    "MySQL",
    "Redis",
    "Nginx",
    "Docker",
    "PHPUnit"
  ],
  "telemetryMatrix": {
    "projectType": "Full-Stack Retail & POS Web App",
    "targetPlatform": "Web Browser & Docker Container",
    "primaryDomain": "Retail Operations & Point of Sale",
    "architecturePipeline": "React SPA -> Nginx -> Laravel -> MySQL",
    "testingAndAudit": "Passed",
    "projectStatus": "Completed",
    "projectYear": "2026"
  },
  "projectInfo": {
    "projectType": "Full-Stack Retail ERP & POS Web Application",
    "developmentStatus": "Completed",
    "developmentYear": "2026",
    "platform": "Web Browser & Docker",
    "projectCategory": "Web Development"
  },
  "projectBackground": "Multi-branch retail stores often suffer from stock discrepancies, duplicate checkout charges on unstable networks, and fragmented financial reporting. SmartPOS addresses these operational gaps by centralizing point-of-sale billing, purchasing, inter-branch transfers, and ledger auditing under strict server-side ACID transactions.",
  "problemStatements": [
    {
      "title": "Concurrent Checkout Overselling & Race Conditions",
      "description": "Simultaneous cashier checkouts targeting the last available units in a branch can oversell inventory if stock validation relies on non-locking reads or client-side balances.",
      "issueCode": "ISSUE_01"
    },
    {
      "title": "Duplicate Transactions on Network Retries",
      "description": "POS terminals experiencing unstable connections may resend payment requests, creating duplicate sales records and double stock deductions without server-side request deduplication.",
      "issueCode": "ISSUE_02"
    },
    {
      "title": "Cross-Branch Data Leakage & Discount Abuse",
      "description": "Multi-branch retail operations require strict server-side branch scoping, hidden wholesale cost prices for front-desk staff, and enforced cashier discount ceilings.",
      "issueCode": "ISSUE_03"
    },
    {
      "title": "Unreconciled Inventory Valuation & Return Drift",
      "description": "Manual stock edits, unposted purchase receipts, and damaged returns can desynchronize stock balances from financial reports unless tracked through an append-only ledger and moving-average COGS model.",
      "issueCode": "ISSUE_04"
    }
  ],
  "projectObjectives": [
    {
      "title": "Guarantee Zero-Oversell Transactional Checkout",
      "description": "Serialize concurrent stock deductions using sorted product IDs and MySQL InnoDB SELECT FOR UPDATE row locks inside atomic database transactions.",
      "targetTag": "TARGET_01"
    },
    {
      "title": "Enforce Idempotent Mutation Replay & Conflict Detection",
      "description": "Require unique Idempotency-Key headers paired with SHA-256 request payload hashes so retries return cached responses while mismatched payloads return HTTP 409.",
      "targetTag": "TARGET_02"
    },
    {
      "title": "Isolate Multi-Branch Access Across Six Fixed Roles",
      "description": "Enforce server-side permission checks and user_branches assignment scoping across owner, admin, manager, cashier, inventory, and auditor roles.",
      "targetTag": "TARGET_03"
    },
    {
      "title": "Provide Automated End-to-End Ledger Reconciliation",
      "description": "Verify movement ledger chains, branch stock totals, payment allocations, purchase postings, and return restocks via an on-demand reconciliation engine.",
      "targetTag": "TARGET_04"
    }
  ],
  "coreFeatures": [
    {
      "title": "Atomic POS Checkout & Held Carts",
      "description": "Supports F2 barcode scanning, SKU lookup, cart suspension, per-item and order discounts within role limits, exclusive branch tax calculation, and split cash/non-cash payments.",
      "badge": "Point of Sale"
    },
    {
      "title": "Full Voids & Item-Level Partial Returns",
      "description": "Validates return windows and cumulative return quantities under row locks, restocking resellable items while quarantining damaged goods with audit entries.",
      "badge": "Order Reversal"
    },
    {
      "title": "Moving-Average COGS & Stock Ledger",
      "description": "Maintains an immutable stock_movements ledger for every sale, return, receipt, transfer, and stocktake while recalculating per-branch moving-average unit cost on receiving.",
      "badge": "Inventory Control"
    },
    {
      "title": "Two-Stage Purchase Receipts & Branch Transfers",
      "description": "Separates draft purchase receipts from locked posting and tracks inter-branch stock transfers across distinct shipped and received states.",
      "badge": "Supply Chain"
    },
    {
      "title": "Automated Ledger Reconciliation Engine",
      "description": "Audits stock_movements before/after chain continuity, branch stock balances, sale/payment/tax parity, and receipt/return ledger consistency in a single transaction.",
      "badge": "Data Integrity"
    },
    {
      "title": "Multi-Branch Analytics & CSV/PDF Reports",
      "description": "Aggregates daily revenue trends, top-selling SKUs, branch comparisons, and cashier performance with formula-neutralized CSV exports.",
      "badge": "Business Intelligence"
    },
    {
      "title": "SHA-256 Bearer Auth & Immutable Audit Trail",
      "description": "Issues 12-hour bearer tokens stored as SHA-256 hashes, enforces endpoint throttling, and logs before/after JSON diffs for every critical mutation.",
      "badge": "Security & Audit"
    }
  ],
  "interfaceShowcase": [
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image01.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image02.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image03.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image04.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image05.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image06.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image07.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image08.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image09.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image10.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image11.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image12.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image13.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image14.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image15.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image16.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image17.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image18.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image19.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image20.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image21.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image22.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image23.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image24.webp"
    },
    {
      "imageUrl": "/images/projects/smartpos_point_of_sales/image25.webp"
    }
  ],
  "userFlow": {
    "summary": "Operators authenticate into a branch-scoped workspace, process barcode-assisted checkouts or hold carts, post supplier receipts and branch transfers, handle partial returns or voids, and verify financial and ledger integrity through automated reconciliation and reporting.",
    "steps": [
      {
        "step": "01",
        "title": "Workspace Authentication & Branch Selection",
        "description": "User logs in via email/password to receive a 12-hour SHA-256 bearer token stored in sessionStorage, then selects an authorized branch from their assigned scope.",
        "actorOrNode": "Login / PosAuth / Access"
      },
      {
        "step": "02",
        "title": "Catalog Scanning, Cart Building & Hold",
        "description": "Cashier searches products by name, SKU, or F2 barcode scanner, applies item or order discounts within cashier limits, optionally links a customer, or saves a held cart.",
        "actorOrNode": "POS Terminal / Held Carts"
      },
      {
        "step": "03",
        "title": "Idempotent Atomic Checkout & Payment",
        "description": "Frontend submits the cart with a UUID Idempotency-Key; Laravel locks branch_stocks rows in sorted product order, validates stock, snapshots prices, records payments, and deducts inventory.",
        "actorOrNode": "Idempotency / SalesService"
      },
      {
        "step": "04",
        "title": "Goods Receiving, Transfers & Stocktake",
        "description": "Inventory staff create and post purchase receipts to update moving-average COGS, dispatch and receive inter-branch transfers, or submit expected-quantity-verified stock adjustments.",
        "actorOrNode": "InventoryController / InventoryService"
      },
      {
        "step": "05",
        "title": "Returns, Reconciliation & Analytics Export",
        "description": "Managers or owners process partial returns or voids, run full ledger reconciliation checks, inspect multi-tab sales reports, and audit all mutations in the read-only audit log.",
        "actorOrNode": "ReconciliationService / ReportingService"
      }
    ]
  },
  "systemArchitecture": {
    "summary": "A same-origin architecture routes React TypeScript SPA requests through Vite or Nginx to a stateless Laravel REST API. Business rules, SHA-256 bearer auth, idempotency locks, and pessimistic MySQL InnoDB row locking execute transactionally on the server alongside Redis throttling.",
    "layers": [
      {
        "name": "Client Presentation Layer",
        "role": "Renders role-filtered navigation, POS terminal workflows, master data CRUD modals, and Recharts dashboards while holding only draft cart state and bearer tokens in sessionStorage.",
        "components": [
          "React 19 SPA",
          "WorkspaceContext",
          "POS & Reports Pages",
          "CSV Export Utility"
        ]
      },
      {
        "name": "Same-Origin Gateway & Auth Layer",
        "role": "Serves static assets and proxies /api requests under a single origin while enforcing SHA-256 token verification, rate limiting, and RBAC branch isolation.",
        "components": [
          "Nginx FastCGI / Vite Proxy",
          "PosAuth Middleware",
          "RateLimiter",
          "Access Policy Gate"
        ]
      },
      {
        "name": "Transactional Domain Service Layer",
        "role": "Coordinates idempotent mutation replay, deadlock retries, sorted pessimistic locking, moving-average COGS math, return allocations, and ledger reconciliation.",
        "components": [
          "Idempotency Coordinator",
          "SalesService",
          "InventoryService",
          "ReconciliationService",
          "ReportingService"
        ]
      },
      {
        "name": "Persistence & Cache Layer",
        "role": "Stores relational retail records, immutable stock movements, audit diffs, and idempotency records in InnoDB alongside Redis cache and throttling state.",
        "components": [
          "MySQL InnoDB",
          "Redis Cache Store",
          "Database Queue & Sessions"
        ]
      }
    ]
  },
  "databaseDataFlow": {
    "type": "Database Schema / ERD",
    "summary": "Relational schema enforcing branch-isolated inventory balances, immutable sale item snapshots, append-only stock movement ledgers, idempotency constraints, and structured audit trails.",
    "entitiesOrPipelines": [
      {
        "name": "branches & user_branches",
        "type": "Table",
        "fields": [
          "id",
          "code",
          "name",
          "timezone",
          "tax_rate",
          "negative_stock",
          "user_id",
          "branch_id"
        ]
      },
      {
        "name": "products & product_barcodes",
        "type": "Table",
        "fields": [
          "id",
          "category_id",
          "sku",
          "name",
          "price",
          "cost",
          "min_stock",
          "barcode"
        ]
      },
      {
        "name": "branch_stocks & stock_movements",
        "type": "Table",
        "fields": [
          "branch_id",
          "product_id",
          "quantity",
          "average_cost",
          "type",
          "before_qty",
          "after_qty",
          "reference"
        ]
      },
      {
        "name": "sales, sale_items & payments",
        "type": "Table",
        "fields": [
          "number",
          "branch_id",
          "user_id",
          "status",
          "subtotal",
          "discount",
          "net",
          "tax",
          "total",
          "method"
        ]
      },
      {
        "name": "sale_returns & return_items",
        "type": "Table",
        "fields": [
          "sale_id",
          "number",
          "type",
          "reason",
          "sale_item_id",
          "quantity",
          "restock",
          "condition",
          "amount"
        ]
      },
      {
        "name": "purchase_receipts & stock_transfers",
        "type": "Table",
        "fields": [
          "number",
          "supplier_id",
          "from_branch_id",
          "to_branch_id",
          "status",
          "total",
          "quantity",
          "cost"
        ]
      },
      {
        "name": "idempotency_records & audit_logs",
        "type": "Table",
        "fields": [
          "user_id",
          "request_key",
          "request_hash",
          "response",
          "action",
          "entity",
          "before_data",
          "after_data"
        ]
      }
    ]
  },
  "technicalImplementation": [
    {
      "category": "Concurrency",
      "title": "Deadlock-Safe Pessimistic Row Locking on Checkout",
      "description": "SalesService sorts checkout line items by ascending product_id before acquiring SELECT FOR UPDATE locks on branch_stocks rows, preventing lock-order deadlocks and guaranteeing atomic last-unit validation under concurrent POS load.",
      "badge": "Row Locking"
    },
    {
      "category": "Reliability",
      "title": "SHA-256 Request-Hashed Idempotency Layer",
      "description": "Idempotency::run wraps mutations in a 5-retry DB transaction using insertOrIgnore and lockForUpdate on unique (user_id, request_key) pairs, replaying stored JSON responses on retries and returning 409 Conflict on payload mismatches.",
      "badge": "Idempotency"
    },
    {
      "category": "Accounting",
      "title": "Moving-Average COGS & Formula-Safe Reporting",
      "description": "InventoryService recalculates per-branch average_cost on posted purchase receipts and resellable returns while excluding damaged returns from COGS reversal. CSV exports neutralize spreadsheet formula prefixes.",
      "badge": "COGS Ledger"
    },
    {
      "category": "Security",
      "title": "Stateless Bearer Tokens & Branch-Scoped RBAC",
      "description": "PosAuth validates 80-character tokens against SHA-256 database hashes without cookies to eliminate CSRF exposure, while Access enforces 6 fixed roles and user_branches boundaries with automatic session revocation on password or role edits.",
      "badge": "RBAC & Auth"
    }
  ],
  "primaryTechSpecs": {
    "programmingLanguage": "TypeScript & PHP",
    "framework": "Laravel & React",
    "database": "MySQL & Redis"
  },
  "architectureQuality": {
    "badges": [
      "ACID Row Locking",
      "Idempotent Checkout",
      "Branch RBAC Isolation",
      "Automated Stock Ledger"
    ]
  }
}
```
