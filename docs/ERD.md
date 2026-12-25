# SCARLET — Entity Relationship Diagram

Core relationships (all foreign keys enforced; money columns `decimal(14,2)`; most tables `soft_deletes`).

```mermaid
erDiagram
    users ||--o| lawyers : "has profile"
    users }o--o{ roles : role_user
    roles }o--o{ permissions : permission_role
    users ||--o{ audit_logs : performs
    users ||--o{ notifications : receives
    users ||--o{ tasks : assigned

    clients ||--o{ cases : "principal in"
    clients ||--o{ contracts : signs
    clients ||--o{ powers_of_attorney : grants
    clients ||--o{ invoices : billed
    clients ||--o{ receipts : pays
    clients ||--o{ documents : owns

    courts ||--o{ judges : employs
    courts ||--o{ cases : "hears"
    judges ||--o{ cases : "presides"

    cases ||--o{ case_parties : has
    cases ||--o{ case_lawyers : "assigned to"
    lawyers }o--o{ case_lawyers : participates
    cases ||--o{ case_sessions : schedules
    case_sessions ||--o{ session_expenses : incurs
    cases ||--o{ judgments : receives
    judgments ||--o{ appeals : "appealed via"
    cases ||--o{ appeals : "appeals from"
    cases ||--o{ case_documents : links
    documents ||--o{ case_documents : links
    documents ||--o{ documents : "version of"
    cases ||--o{ tasks : "task for"

    chart_of_accounts ||--o{ chart_of_accounts : "parent of"
    chart_of_accounts ||--o{ journal_entry_lines : posted_to
    journal_entries ||--|{ journal_entry_lines : contains
    cases ||--o{ journal_entries : references
    clients ||--o{ journal_entries : references
    journal_entries ||--o| receipts : "posted by"
    journal_entries ||--o| payments : "posted by"
    journal_entries ||--o| invoices : "posted by"
    journal_entries ||--o| expenses : "posted by"
    journal_entries ||--o| revenues : "posted by"
    journal_entries ||--o| payrolls : "posted by"
    journal_entries ||--o| lawyer_commissions : "posted by"

    cases ||--o{ receipts : receives
    cases ||--o{ payments : spends
    case_sessions ||--o{ payments : "session cost"
    cases ||--o{ invoices : billed_under
    invoices ||--|{ invoice_items : contains
    cases ||--o{ expenses : costs
    cases ||--o{ revenues : earns
    lawyers ||--o{ lawyer_commissions : earns
    lawyers ||--o{ payrolls : paid
    bank_accounts ||--o| chart_of_accounts : maps_to
    cashboxes ||--o| chart_of_accounts : maps_to
    fiscal_years ||--o{ accounting_periods : contains
    currencies ||--o{ exchange_rates : from
    currencies ||--o{ exchange_rates : to
```

## Table Inventory (44 tables)
| Domain | Tables |
|---|---|
| Auth & RBAC | `users`, `roles`, `permissions`, `role_user`, `permission_role`, `personal_access_tokens`, `login_attempts` |
| People | `lawyers`, `clients`, `courts`, `judges` |
| Legal | `cases`, `case_parties`, `case_lawyers`, `case_sessions`, `session_expenses`, `judgments`, `appeals`, `legal_articles`, `contracts`, `powers_of_attorney`, `tasks` |
| Archive | `documents`, `case_documents` |
| Accounting | `chart_of_accounts`, `journal_entries`, `journal_entry_lines`, `receipts`, `payments`, `invoices`, `invoice_items`, `expenses`, `revenues`, `bank_accounts`, `cashboxes`, `fiscal_years`, `accounting_periods`, `currencies`, `exchange_rates`, `payrolls`, `lawyer_commissions` |
| System | `notifications`, `audit_logs`, `settings` |

## Indexing & Integrity
- Unique auto codes: `clients.code`, `cases.code`, `case_sessions.code`, `appeals.code`, `contracts.code`, `powers_of_attorney.code`, `documents.code`, `journal_entries.code`, `receipts.code`, `payments.code`, `invoices.code`, `expenses.code`, `revenues.code`, `payrolls.code`, `chart_of_accounts.code`.
- Composite indexes on `(case_id, status)`, `(hearing_date, hearing_time)`, `(journal_entry_id, account_id)`, `(client_id, date)`, `(model_type, model_id)`, `(user_id, read_at)`.
- `onDelete('restrict')` for accounts/cases/clients referenced by posted financial rows; `onDelete('cascade')` for child lines/items/pivots.
