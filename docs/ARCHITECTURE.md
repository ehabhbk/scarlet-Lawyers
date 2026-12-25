# SCARLET — Architecture & Implementation Plan

## 1. System Overview
SCARLET is a multi-tenant-ready Law Firm ERP covering case lifecycle, hearings, judgments, appeals, contracts, powers of attorney, document archiving, double-entry accounting, invoicing, payroll/commissions, tasks, notifications, and audit trail.

**Backend:** `C:\xampp\htdocs\scarlet-Lawyers` — Laravel 12 (PHP 8.2+/8.3+), MySQL 8+/MariaDB 10.4+, Sanctum token auth, REST API under `/api/v1`.
**Frontend:** `C:\xampp\htdocs\scarlet-Lawyers-front` — React 19 + TypeScript + Vite + Tailwind CSS v4 + TanStack Query + React Hook Form + Zod + Recharts + Lucide.

## 2. Layered Architecture (Backend)
```
HTTP Request
  -> routes/api.php (versioned, auth:sanctum, throttle)
  -> FormRequest (validation + authorization via Gate/Policy)
  -> Controller (thin: HTTP concerns only)
  -> Service (business logic, transactions, posting, isolation)
  -> Eloquent Model / Repository
  -> MySQL (foreign keys, indexes, decimal(14,2), soft deletes)
  -> Events / Listeners / Queued Jobs / Notifications / AuditLog
```

Key services:
- `AccountingService`: chart validation, balanced double-entry posting, immutable posted entries, reversal entries, closed-period guard, duplicate-posting guard.
- `FinancialDocumentService` (`ReceiptService`, `PaymentService`, `InvoiceService`, `ExpenseService`, `RevenueService`): every financial document produces a balanced journal entry inside a DB transaction, never double-posted.
- `CaseService`: auto internal case number, mandatory client + responsible lawyer, pivot sync of participating lawyers, status transitions, audit.
- `HearingService`: session creation, result recording, postponement (suggested next date never auto-confirmed), fees/expenses.
- `DocumentService`: private storage (`storage/app/private/documents`), versioning, authorization-gated download, archive.
- `AccessService`: Lawyer data isolation (`cases.view_all` / `access_other_lawyer_data` gates), scoping queries for cases, hearings, documents, tasks, invoices.
- `AuditService`: records sensitive CRUD, posting, login attempts, IP/user-agent.

## 3. Security Model
- **RBAC**: `roles`, `permissions`, `role_user`, `permission_role` with least privilege. Permission format `module.action` (view, create, update, delete, export, print, post).
- **7 Roles**: Super Admin, Office Manager, Lawyer, Accountant, Secretary, Receptionist, Viewer.
- **Policies/Gates**: `CasePolicy`, `DocumentPolicy`, `JournalEntryPolicy`, `UserPolicy`, plus `view-all-cases`, `post-accounting`, `view-all-accounts` gates.
- **Lawyer isolation**: Lawyers can only see cases assigned via `case_lawyers` or `cases.lawyer_id` unless granted `cases.view_all`. Documents/hearings/tasks/invoices follow the same scope.
- **Accounting guardrails**: posted journal entries cannot be edited/deleted; reversal creates a compensating entry; closed fiscal periods reject postings; all money uses `decimal(14,2)`.
- **File security**: uploads stored outside `public/`, streamed only after policy check with `Content-Disposition` and MIME validation.
- **Rate limiting** on auth (`throttle:auth`) and API (`throttle:api`), CSRF-safe token auth, bcrypt passwords, login attempt logging, soft deletes, audit logs.

## 4. Implementation Phases
| Phase | Scope | Status |
|---|---|---|
| 1 | Architecture, DB migrations, Laravel/React setup, Sanctum auth, RBAC, Policies | In progress |
| 2 | Lawyers, Clients, Cases (full fields, tabs, lawyer assignment) | Planned |
| 3 | Hearings, Calendar, Judgments, Appeals, Contracts, POA | Planned |
| 4 | Chart of Accounts, Journal Entries, Receipts, Payments | Planned |
| 5 | Invoices, Revenues, Expenses, Client/Lawyer Accounts, Financial Reports, Payroll & Commissions | Planned |
| 6 | Dashboard, Notifications, Documents Archive, Tasks, Global Search, Settings | Planned |
| 7 | Tests (accounting, RBAC, isolation, relations), seeders, docs, verification | Planned |

## 5. API Conventions
- Base: `/api/v1`
- Auth: `POST /auth/login` -> `{token, user, permissions, roles}`, `POST /auth/logout`, `GET /auth/me`, `POST /auth/forgot-password`, `POST /auth/reset-password`.
- Standard response: `{data, meta}` or `{message, data}`; errors `{message, errors}` with proper HTTP status.
- Query params: `q` (search), `page`, `per_page` (default 20, max 100), `sort`, `dir`, plus resource-specific filters (`status`, `client_id`, `lawyer_id`, `case_id`, `from`, `to`).
- Export: `GET /{resource}/export?format=xlsx|csv|pdf`; printable views via frontend print styles + `/reports/{name}?format=pdf|xlsx`.

## 6. Development / Production Notes
- Local environment runs PHP 8.2.4; code targets PHP 8.2+/8.3+ and Laravel 12.
- `.env.example` documents all required variables; `APP_KEY` generated per install.
- Demo data is created strictly by `php artisan db:seed --class=DemoDataSeeder` and is separate from production setup (`php artisan migrate` only).
