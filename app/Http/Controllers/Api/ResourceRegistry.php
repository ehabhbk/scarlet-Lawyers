<?php

namespace App\Http\Controllers\Api;

use App\Models\AccountingPeriod;
use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\CaseParty;
use App\Models\CaseSession;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Court;
use App\Models\Currency;
use App\Models\Document;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\Judge;
use App\Models\Judgment;
use App\Models\JournalEntry;
use App\Models\Lawyer;
use App\Models\LawyerCommission;
use App\Models\LegalArticle;
use App\Models\LegalCase;
use App\Models\Notification;
use App\Models\Payroll;
use App\Models\Payment;
use App\Models\PowerOfAttorney;
use App\Models\Receipt;
use App\Models\Revenue;
use App\Models\Role;
use App\Models\SessionExpense;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;

class ResourceRegistry
{
    public static function all(): array
    {
        return [
            'lawyers' => [
                'model' => Lawyer::class, 'permission' => 'lawyers', 'softDeletes' => true,
                'with' => ['user.roles', 'cases'],
                'search' => ['full_name', 'employee_code', 'phone', 'email', 'license_number', 'specialization'],
                'filters' => ['employment_status', 'specialization'],
                'sort' => 'id',
                'rules' => [
                    'full_name' => ['required', 'string', 'max:255'],
                    'employee_code' => ['nullable', 'string', 'max:50', 'unique:lawyers,employee_code'],
                    'user_id' => ['nullable', 'exists:users,id'],
                    'phone' => ['nullable', 'string', 'max:50'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'license_number' => ['nullable', 'string', 'max:100'],
                    'license_expiry' => ['nullable', 'date'],
                    'specialization' => ['nullable', 'string', 'max:255'],
                    'hire_date' => ['nullable', 'date'],
                    'notes' => ['nullable', 'string'],
                    'salary' => ['nullable', 'numeric', 'min:0'],
                    'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
                    'employment_status' => ['nullable', 'in:active,on_leave,suspended,terminated'],
                ],
            ],
            'clients' => [
                'model' => Client::class, 'permission' => 'clients', 'softDeletes' => true,
                'with' => ['cases'],
                'search' => ['name', 'code', 'national_id', 'primary_phone', 'email', 'city', 'contact_person'],
                'filters' => ['type', 'city', 'nationality'],
                'sort' => 'id',
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'code' => ['nullable', 'string', 'max:50', 'unique:clients,code'],
                    'type' => ['required', 'in:individual,company,institution'],
                    'national_id' => ['nullable', 'string', 'max:100'],
                    'primary_phone' => ['nullable', 'string', 'max:50'],
                    'secondary_phone' => ['nullable', 'string', 'max:50'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'contact_person' => ['nullable', 'string', 'max:255'],
                    'nationality' => ['nullable', 'string', 'max:100'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'address' => ['nullable', 'string', 'max:1000'],
                    'notes' => ['nullable', 'string'],
                ],
            ],
            'courts' => [
                'model' => Court::class, 'permission' => 'courts', 'softDeletes' => true,
                'search' => ['name', 'type', 'city'],
                'filters' => ['type', 'city'],
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'type' => ['nullable', 'string', 'max:100'],
                    'city' => ['nullable', 'string', 'max:100'],
                    'address' => ['nullable', 'string', 'max:500'],
                ],
            ],
            'judges' => [
                'model' => Judge::class, 'permission' => 'courts', 'softDeletes' => true,
                'with' => ['court'],
                'search' => ['name', 'title'],
                'filters' => ['court_id'],
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'title' => ['nullable', 'string', 'max:255'],
                    'court_id' => ['nullable', 'exists:courts,id'],
                ],
            ],
            'cases' => [
                'model' => LegalCase::class, 'permission' => 'cases', 'softDeletes' => true,
                'with' => ['client', 'lawyer', 'court', 'judge', 'caseLawyers.lawyer', 'parties'],
                'search' => ['code', 'court_case_number', 'title', 'category', 'type', 'court_name', 'plaintiff_name', 'defendant_name'],
                'filters' => ['status', 'category', 'type', 'court_id', 'lawyer_id', 'client_id', 'litigation_degree'],
                'sort' => 'id', 'scope' => 'cases',
                'rules' => [
                    'title' => ['required', 'string', 'max:255'],
                    'code' => ['nullable', 'string', 'max:50', 'unique:cases,code'],
                    'client_id' => ['required', 'exists:clients,id'],
                    'lawyer_id' => ['required', 'exists:lawyers,id'],
                    'status' => ['nullable', 'string', 'max:50'],
                    'agreed_fee' => ['nullable', 'numeric', 'min:0'],
                    'paid_amount' => ['nullable', 'numeric', 'min:0'],
                    'registration_fee' => ['nullable', 'numeric', 'min:0'],
                    'court_fees' => ['nullable', 'numeric', 'min:0'],
                    'court_id' => ['nullable', 'exists:courts,id'],
                    'court_name' => ['nullable', 'string', 'max:255'],
                    'court_case_number' => ['nullable', 'string', 'max:255'],
                    'type' => ['nullable', 'string', 'max:100'],
                    'category' => ['nullable', 'string', 'max:100'],
                    'litigation_degree' => ['nullable', 'string', 'max:100'],
                    'plaintiff_name' => ['nullable', 'string', 'max:255'],
                    'defendant_name' => ['nullable', 'string', 'max:255'],
                    'subject' => ['nullable', 'string'],
                    'facts' => ['nullable', 'string'],
                    'opened_at' => ['nullable', 'date'],
                    'registered_at' => ['nullable', 'date'],
                    'due_date' => ['nullable', 'date'],
                ],
            ],
            'case-parties' => [
                'model' => CaseParty::class, 'permission' => 'cases',
                'search' => ['name', 'phone'], 'filters' => ['case_id', 'side'],
                'rules' => [
                    'case_id' => ['required', 'exists:cases,id'],
                    'name' => ['required', 'string', 'max:255'],
                    'side' => ['nullable', 'in:plaintiff,defendant,third_party'],
                    'phone' => ['nullable', 'string', 'max:255'],
                    'address' => ['nullable', 'string', 'max:255'],
                ],
            ],
            'hearings' => [
                'model' => CaseSession::class, 'permission' => 'hearings', 'softDeletes' => true,
                'with' => ['case.client', 'case.lawyer', 'court', 'lawyer', 'sessionExpenses'],
                'search' => ['code', 'court_name', 'judge_name', 'outcome'],
                'filters' => ['status', 'case_id', 'lawyer_id', 'court_id', 'hearing_date'],
                'sort' => 'hearing_date', 'scope' => 'case_related',
                'rules' => [
                    'case_id' => ['required', 'exists:cases,id'],
                    'hearing_date' => ['required', 'date'],
                    'hearing_time' => ['nullable', 'date_format:H:i'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                    'court_id' => ['nullable', 'exists:courts,id'],
                    'court_name' => ['nullable', 'string', 'max:255'],
                    'location' => ['nullable', 'string', 'max:255'],
                    'status' => ['nullable', 'in:upcoming,held,postponed,cancelled,absent_lawyer,absent_client'],
                    'fee' => ['nullable', 'numeric', 'min:0'],
                    'expenses' => ['nullable', 'numeric', 'min:0'],
                ],
            ],
            'session-expenses' => [
                'model' => SessionExpense::class, 'permission' => 'hearings',
                'with' => ['session'],
                'rules' => [
                    'session_id' => ['required', 'exists:case_sessions,id'],
                    'description' => ['required', 'string'],
                    'amount' => ['required', 'numeric', 'min:0'],
                    'date' => ['nullable', 'date'],
                ],
            ],
            'judgments' => [
                'model' => Judgment::class, 'permission' => 'judgments', 'softDeletes' => true,
                'with' => ['case', 'court'],
                'search' => ['court_name', 'judge_name', 'result', 'operative_part'],
                'filters' => ['case_id', 'court_id', 'is_final'],
                'rules' => [
                    'case_id' => ['required', 'exists:cases,id'],
                    'judgment_date' => ['required', 'date'],
                    'court_id' => ['nullable', 'exists:courts,id'],
                    'court_name' => ['nullable', 'string', 'max:255'],
                    'judge_name' => ['nullable', 'string', 'max:255'],
                    'result' => ['nullable', 'string', 'max:255'],
                    'received_at' => ['nullable', 'date'],
                    'operative_part' => ['nullable', 'string'],
                    'reasons' => ['nullable', 'string'],
                    'notes' => ['nullable', 'string'],
                    'type' => ['nullable', 'string', 'max:100'],
                    'is_final' => ['nullable', 'boolean'],
                ],
            ],
            'appeals' => [
                'model' => Appeal::class, 'permission' => 'appeals', 'softDeletes' => true,
                'with' => ['case', 'judgment', 'court', 'lawyer'],
                'search' => ['code', 'court_name', 'appellant', 'respondent'],
                'filters' => ['case_id', 'court_id', 'lawyer_id'],
                'rules' => [
                    'case_id' => ['required', 'exists:cases,id'],
                    'filed_at' => ['required', 'date'],
                    'judgment_id' => ['nullable', 'exists:judgments,id'],
                    'court_name' => ['nullable', 'string', 'max:255'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                    'appellant' => ['nullable', 'string', 'max:255'],
                    'respondent' => ['nullable', 'string', 'max:255'],
                    'reasons' => ['nullable', 'string'],
                    'requests' => ['nullable', 'string'],
                    'result' => ['nullable', 'string', 'max:255'],
                    'fees' => ['nullable', 'numeric', 'min:0'],
                    'legal_deadline' => ['nullable', 'date'],
                    'hearing_date' => ['nullable', 'date'],
                ],
            ],
            'legal-articles' => [
                'model' => LegalArticle::class, 'permission' => 'legal_articles',
                'search' => ['law_name', 'article_number', 'title', 'text'],
                'filters' => ['law_name', 'law_year'],
                'rules' => [
                    'law_name' => ['required', 'string'],
                    'article_number' => ['required', 'string'],
                    'title' => ['nullable', 'string', 'max:255'],
                    'law_year' => ['nullable', 'string', 'max:20'],
                    'text' => ['required', 'string'],
                ],
            ],
            'contracts' => [
                'model' => Contract::class, 'permission' => 'contracts', 'softDeletes' => true,
                'with' => ['client', 'lawyer'],
                'search' => ['code', 'type', 'counterparty'],
                'filters' => ['status', 'client_id', 'lawyer_id'],
                'rules' => [
                    'client_id' => ['required', 'exists:clients,id'],
                    'type' => ['nullable', 'string', 'max:100'],
                    'counterparty' => ['nullable', 'string', 'max:255'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                    'terms' => ['nullable', 'string'],
                    'contract_date' => ['nullable', 'date'],
                    'start_date' => ['nullable', 'date'],
                    'end_date' => ['nullable', 'date'],
                    'value' => ['nullable', 'numeric', 'min:0'],
                    'status' => ['nullable', 'string', 'max:50'],
                ],
            ],
            'powers-of-attorney' => [
                'model' => PowerOfAttorney::class, 'permission' => 'powers_of_attorney', 'softDeletes' => true,
                'with' => ['client', 'case'],
                'search' => ['code', 'official_number', 'issuing_authority', 'scope'],
                'filters' => ['status', 'client_id', 'case_id'],
                'rules' => [
                    'client_id' => ['required', 'exists:clients,id'],
                    'official_number' => ['nullable', 'string'],
                    'issuing_authority' => ['nullable', 'string', 'max:255'],
                    'scope' => ['nullable', 'string'],
                    'issue_date' => ['nullable', 'date'],
                    'expiry_date' => ['nullable', 'date'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'status' => ['nullable', 'string', 'max:50'],
                ],
            ],
            'tasks' => [
                'model' => Task::class, 'permission' => 'tasks', 'softDeletes' => true,
                'with' => ['case', 'lawyer', 'assignee'],
                'search' => ['code', 'title', 'description'],
                'filters' => ['status', 'priority', 'case_id', 'lawyer_id', 'assigned_to'],
                'scope' => 'case_related_nullable',
                'rules' => [
                    'title' => ['required', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                    'assigned_to' => ['nullable', 'exists:users,id'],
                    'start_date' => ['nullable', 'date'],
                    'due_date' => ['nullable', 'date'],
                    'priority' => ['nullable', 'in:low,medium,high,urgent'],
                    'status' => ['nullable', 'in:new,in_progress,completed,overdue,cancelled'],
                ],
            ],
            'chart-of-accounts' => [
                'model' => ChartOfAccount::class, 'permission' => 'accounting', 'softDeletes' => true,
                'with' => ['parent'],
                'search' => ['code', 'name', 'name_ar'],
                'filters' => ['type', 'parent_id', 'is_group', 'active'],
                'sort' => 'code',
                'rules' => [
                    'code' => ['required', 'string', 'max:30', 'unique:chart_of_accounts,code'],
                    'name' => ['required', 'string', 'max:255'],
                    'name_ar' => ['nullable', 'string', 'max:255'],
                    'type' => ['required', 'in:asset,liability,equity,revenue,expense'],
                    'nature' => ['required', 'in:debit,credit'],
                    'parent_id' => ['nullable', 'exists:chart_of_accounts,id'],
                    'is_group' => ['nullable', 'boolean'],
                    'allows_entries' => ['nullable', 'boolean'],
                ],
            ],
            'journal-entries' => [
                'model' => JournalEntry::class, 'permission' => 'accounting', 'softDeletes' => true,
                'with' => ['lines.account', 'case', 'client', 'creator'],
                'search' => ['code', 'description', 'reference', 'type'],
                'filters' => ['status', 'type', 'case_id', 'client_id', 'from', 'to'],
                'sort' => 'entry_date',
                'rules' => [
                    'entry_date' => ['required', 'date'],
                    'description' => ['required', 'string', 'max:500'],
                    'type' => ['nullable', 'string', 'max:50'],
                    'reference' => ['nullable', 'string', 'max:100'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'client_id' => ['nullable', 'exists:clients,id'],
                    'lines' => ['required', 'array', 'min:2'],
                    'lines.*.account_id' => ['required'],
                    'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
                    'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
                ],
            ],
            'receipts' => [
                'model' => Receipt::class, 'permission' => 'receipts', 'softDeletes' => true,
                'with' => ['client', 'case', 'depositAccount', 'journalEntry.lines.account'],
                'search' => ['code', 'description', 'payment_method'],
                'filters' => ['client_id', 'case_id', 'payment_method', 'from', 'to'],
                'sort' => 'receipt_date',
                'service' => \App\Services\Finance\ReceiptService::class,
                'rules' => [
                    'client_id' => ['required', 'exists:clients,id'],
                    'amount' => ['required', 'numeric', 'min:0.01'],
                    'receipt_date' => ['nullable', 'date'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'payment_method' => ['nullable', 'string', 'max:50'],
                    'description' => ['nullable', 'string', 'max:255'],
                    'deposit_account_id' => ['nullable', 'exists:chart_of_accounts,id'],
                ],
            ],
            'payments' => [
                'model' => Payment::class, 'permission' => 'payments', 'softDeletes' => true,
                'with' => ['case', 'session', 'expenseAccount', 'journalEntry.lines.account'],
                'search' => ['code', 'beneficiary', 'expense_type', 'description'],
                'filters' => ['case_id', 'session_id', 'lawyer_id', 'payment_method', 'from', 'to'],
                'sort' => 'payment_date',
                'service' => \App\Services\Finance\PaymentService::class,
                'rules' => [
                    'beneficiary' => ['required', 'string', 'max:255'],
                    'amount' => ['required', 'numeric', 'min:0.01'],
                    'payment_method' => ['nullable', 'string', 'max:255'],
                    'description' => ['nullable', 'string', 'max:255'],
                    'payment_date' => ['nullable', 'date'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'session_id' => ['nullable', 'exists:case_sessions,id'],
                    'expense_account_id' => ['nullable', 'exists:chart_of_accounts,id'],
                ],
            ],
            'invoices' => [
                'model' => Invoice::class, 'permission' => 'invoices', 'softDeletes' => true,
                'with' => ['client', 'case', 'items', 'journalEntry.lines.account'],
                'search' => ['code', 'type', 'notes'],
                'filters' => ['status', 'client_id', 'case_id', 'from', 'to'],
                'sort' => 'issue_date',
                'service' => \App\Services\Finance\InvoiceService::class,
                'rules' => [
                    'client_id' => ['required', 'exists:clients,id'],
                    'issue_date' => ['nullable', 'date'],
                    'due_date' => ['nullable', 'date'],
                    'type' => ['nullable', 'string', 'max:100'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'notes' => ['nullable', 'string'],
                    'items' => ['nullable', 'array'],
                    'items.*.description' => ['required_with:items', 'string'],
                    'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
                    'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
                    'items.*.discount' => ['nullable', 'numeric', 'min:0'],
                    'items.*.tax' => ['nullable', 'numeric', 'min:0'],
                ],
            ],
            'expenses' => [
                'model' => Expense::class, 'permission' => 'expenses', 'softDeletes' => true,
                'with' => ['journalEntry.lines.account'],
                'search' => ['code', 'category', 'beneficiary', 'description'],
                'filters' => ['category', 'case_id', 'session_id', 'lawyer_id', 'from', 'to'],
                'sort' => 'expense_date',
                'service' => \App\Services\Finance\ExpenseService::class,
                'rules' => [
                    'category' => ['required', 'string', 'max:100'],
                    'amount' => ['required', 'numeric', 'min:0.01'],
                    'beneficiary' => ['nullable', 'string', 'max:255'],
                    'description' => ['nullable', 'string', 'max:255'],
                    'expense_date' => ['nullable', 'date'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'session_id' => ['nullable', 'exists:case_sessions,id'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                    'account_id' => ['nullable', 'exists:chart_of_accounts,id'],
                ],
            ],
            'revenues' => [
                'model' => Revenue::class, 'permission' => 'revenues', 'softDeletes' => true,
                'with' => ['case', 'client', 'journalEntry.lines.account'],
                'search' => ['code', 'category', 'description'],
                'filters' => ['category', 'case_id', 'client_id', 'lawyer_id', 'from', 'to'],
                'sort' => 'revenue_date',
                'service' => \App\Services\Finance\RevenueService::class,
                'rules' => [
                    'category' => ['required', 'string', 'max:100'],
                    'amount' => ['required', 'numeric', 'min:0.01'],
                    'description' => ['nullable', 'string', 'max:255'],
                    'revenue_date' => ['nullable', 'date'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'client_id' => ['nullable', 'exists:clients,id'],
                    'lawyer_id' => ['nullable', 'exists:lawyers,id'],
                ],
            ],
            'payrolls' => [
                'model' => Payroll::class, 'permission' => 'lawyer_accounts',
                'with' => ['lawyer', 'journalEntry.lines.account'],
                'search' => ['code'], 'filters' => ['lawyer_id', 'month', 'year', 'status'],
                'service' => \App\Services\Finance\PayrollService::class,
                'rules' => [
                    'lawyer_id' => ['required', 'exists:lawyers,id'],
                    'month' => ['required', 'integer', 'between:1,12'],
                    'year' => ['required', 'integer', 'between:2020,2100'],
                    'basic_salary' => ['nullable', 'numeric', 'min:0'],
                    'allowances' => ['nullable', 'numeric', 'min:0'],
                    'deductions' => ['nullable', 'numeric', 'min:0'],
                    'bonuses' => ['nullable', 'numeric', 'min:0'],
                ],
            ],
            'lawyer-commissions' => [
                'model' => LawyerCommission::class, 'permission' => 'lawyer_accounts',
                'with' => ['lawyer', 'case'],
                'search' => ['description', 'calculation_basis'],
                'filters' => ['lawyer_id', 'case_id', 'paid'],
                'rules' => [
                    'lawyer_id' => ['required', 'exists:lawyers,id'],
                    'case_id' => ['nullable', 'exists:cases,id'],
                    'description' => ['nullable', 'string'],
                    'base_amount' => ['required', 'numeric', 'min:0'],
                    'rate' => ['required', 'numeric', 'min:0', 'max:100'],
                    'amount' => ['required', 'numeric', 'min:0'],
                ],
            ],
            'bank-accounts' => [
                'model' => BankAccount::class, 'permission' => 'accounting_settings', 'softDeletes' => true,
                'with' => ['account', 'currency'],
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'account_id' => ['required', 'exists:chart_of_accounts,id'],
                    'bank_name' => ['nullable', 'string', 'max:255'],
                    'account_number' => ['nullable', 'string', 'max:255'],
                    'iban' => ['nullable', 'string', 'max:255'],
                    'currency_id' => ['nullable', 'exists:currencies,id'],
                ],
            ],
            'cashboxes' => [
                'model' => Cashbox::class, 'permission' => 'accounting_settings', 'softDeletes' => true,
                'with' => ['account', 'currency'],
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'account_id' => ['required', 'exists:chart_of_accounts,id'],
                    'currency_id' => ['nullable', 'exists:currencies,id'],
                ],
            ],
            'fiscal-years' => [
                'model' => FiscalYear::class, 'permission' => 'accounting_settings',
                'rules' => ['name' => ['required', 'string'], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date']],
            ],
            'accounting-periods' => [
                'model' => AccountingPeriod::class, 'permission' => 'accounting_settings',
                'with' => ['fiscalYear'],
                'rules' => ['fiscal_year_id' => ['required', 'exists:fiscal_years,id'], 'name' => ['required', 'string'], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date']],
            ],
            'currencies' => [
                'model' => Currency::class, 'permission' => 'accounting_settings',
                'rules' => [
                    'code' => ['required', 'string', 'max:10', 'unique:currencies,code'],
                    'name' => ['required', 'string', 'max:255'],
                    'symbol' => ['nullable', 'string', 'max:10'],
                    'is_base' => ['nullable', 'boolean'],
                ],
            ],
            'exchange-rates' => [
                'model' => ExchangeRate::class, 'permission' => 'accounting_settings',
                'rules' => ['from_currency_id' => ['required', 'exists:currencies,id'], 'to_currency_id' => ['required', 'exists:currencies,id'], 'rate' => ['required', 'numeric', 'min:0'], 'effective_date' => ['required', 'date']],
            ],
            'users' => [
                'model' => User::class, 'permission' => 'users', 'softDeletes' => true,
                'with' => ['roles', 'lawyer'],
                'search' => ['name', 'username', 'email', 'phone'],
                'filters' => ['status'],
                'rules' => [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                    'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
                    'phone' => ['nullable', 'string', 'max:255'],
                    'job_title' => ['nullable', 'string', 'max:255'],
                    'preferred_locale' => ['nullable', 'string', 'max:5'],
                    'password' => ['required', 'string', 'min:8'],
                    'status' => ['nullable', 'in:active,inactive,suspended'],
                    'role_ids' => ['nullable', 'array'],
                    'role_ids.*' => ['exists:roles,id'],
                ],
            ],
            'roles' => [
                'model' => Role::class, 'permission' => 'roles',
                'with' => ['permissions'],
                'rules' => [
                    'name' => ['required', 'string', 'unique:roles,name'],
                    'slug' => ['required', 'string', 'unique:roles,slug'],
                    'label_ar' => ['nullable', 'string', 'max:255'],
                    'description' => ['nullable', 'string'],
                ],
            ],
            'audit-logs' => [
                'model' => AuditLog::class, 'permission' => 'audit_logs',
                'with' => ['user'],
                'search' => ['action', 'model_type', 'route'],
                'filters' => ['user_id', 'action', 'model_type', 'from', 'to'],
                'sort' => 'id', 'readonly' => true,
            ],
            'notifications' => [
                'model' => Notification::class, 'permission' => 'notifications',
                'search' => ['title', 'body', 'type'],
                'filters' => ['user_id', 'type', 'read_at'],
                'rules' => ['title' => ['required', 'string'], 'body' => ['nullable', 'string']],
            ],
            'settings' => [
                'model' => Setting::class, 'permission' => 'settings',
                'search' => ['key', 'group'], 'filters' => ['group'],
                'rules' => [
                    'key' => ['required', 'string', 'unique:settings,key'],
                    'value' => ['nullable', 'string'],
                    'group' => ['nullable', 'string', 'max:255'],
                    'type' => ['nullable', 'string', 'max:255'],
                ],
            ],
            'documents' => [
                'model' => Document::class, 'permission' => 'documents', 'softDeletes' => true,
                'with' => ['case', 'client', 'uploader'],
                'search' => ['title', 'code', 'original_name', 'description'],
                'filters' => ['category', 'case_id', 'client_id', 'is_archived'],
                'rules' => ['title' => ['required', 'string'], 'category' => ['nullable', 'string']],
            ],
        ];
    }

    public static function get(string $resource): ?array
    {
        return self::all()[$resource] ?? null;
    }

    public static function permissionModule(string $resource): ?string
    {
        $spec = self::get($resource);

        return $spec['permission'] ?? null;
    }
}
