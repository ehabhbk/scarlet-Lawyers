<?php
/**
 * One-time model generator for SCARLET Eloquent models.
 * Run: php scripts/generate_models.php
 */

$models = [
    'Role' => ['table' => 'roles', 'fillable' => ['name', 'slug', 'label_ar', 'description', 'is_system'], 'casts' => ['is_system' => 'boolean'], 'relations' => '
    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, "role_user");
    }

    public function permissions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Permission::class, "permission_role");
    }'],

    'Permission' => ['table' => 'permissions', 'fillable' => ['name', 'module', 'label_ar'], 'relations' => '
    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Role::class, "permission_role");
    }'],

    'Lawyer' => ['table' => 'lawyers', 'softDeletes' => true, 'fillable' => ['user_id', 'employee_code', 'full_name', 'avatar_path', 'phone', 'email', 'address', 'license_number', 'license_authority', 'license_expiry', 'specialization', 'hire_date', 'salary', 'commission_rate', 'employment_status', 'notes', 'created_by', 'updated_by'], 'casts' => ['license_expiry' => 'date', 'hire_date' => 'date', 'salary' => 'decimal:2', 'commission_rate' => 'decimal:2'], 'relations' => '
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class, "lawyer_id");
    }

    public function associatedCases(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(LegalCase::class, "case_lawyers")->withPivot(["role", "commission_rate"]);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class, "lawyer_id");
    }

    public function commissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LawyerCommission::class);
    }

    public function payrolls(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function contracts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class);
    }'],

    'Client' => ['table' => 'clients', 'softDeletes' => true, 'fillable' => ['code', 'type', 'name', 'national_id', 'nationality', 'birth_date', 'primary_phone', 'secondary_phone', 'email', 'address', 'city', 'country', 'occupation', 'employer', 'contact_person', 'notes', 'created_by', 'updated_by'], 'casts' => ['birth_date' => 'date'], 'relations' => '
    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function contracts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function powersOfAttorney(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PowerOfAttorney::class);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function journalEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function getBalanceAttribute(): float
    {
        $invoiced = (float) $this->invoices()->sum("total");
        $received = (float) $this->receipts()->sum("amount");
        $caseFees = (float) $this->cases()->sum("agreed_fee");
        return round($invoiced + $caseFees - $received, 2);
    }'],

    'Court' => ['table' => 'courts', 'softDeletes' => true, 'fillable' => ['name', 'type', 'address', 'city'], 'relations' => '
    public function judges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Judge::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class);
    }'],

    'Judge' => ['table' => 'judges', 'softDeletes' => true, 'fillable' => ['name', 'court_id', 'title'], 'relations' => '
    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }'],

    'LegalCase' => ['table' => 'cases', 'softDeletes' => true, 'fillable' => ['code', 'court_case_number', 'title', 'category', 'type', 'litigation_degree', 'status', 'opened_at', 'registered_at', 'lawyer_id', 'secretary_id', 'associated_lawyers', 'court_id', 'court_name', 'court_type', 'court_address', 'city', 'circuit', 'circuit_number', 'judge_id', 'judge_name', 'court_president', 'client_id', 'client_address', 'client_phone', 'client_email', 'plaintiff_name', 'plaintiff_address', 'plaintiff_phone', 'defendant_name', 'defendant_address', 'defendant_phone', 'defendant_capacity', 'legal_classification', 'subject', 'facts', 'claims', 'defenses', 'article', 'article_number', 'law_name', 'law_year', 'legal_text', 'legal_notes', 'registration_fee', 'court_fees', 'agreed_fee', 'paid_amount', 'remaining_amount', 'payment_method', 'due_date', 'financial_notes', 'created_by', 'updated_by'], 'casts' => ['opened_at' => 'date', 'registered_at' => 'date', 'due_date' => 'date', 'associated_lawyers' => 'array', 'registration_fee' => 'decimal:2', 'court_fees' => 'decimal:2', 'agreed_fee' => 'decimal:2', 'paid_amount' => 'decimal:2', 'remaining_amount' => 'decimal:2'], 'relations' => '
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class, "lawyer_id");
    }

    public function secretary(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "secretary_id");
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function judge(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Judge::class);
    }

    public function parties(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseParty::class);
    }

    public function caseLawyers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseLawyer::class);
    }

    public function lawyers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Lawyer::class, "case_lawyers")->withPivot(["role", "commission_rate"]);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class);
    }

    public function judgments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Judgment::class);
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Document::class, "case_documents")->withPivot(["category", "notes"]);
    }

    public function caseDocuments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseDocument::class);
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function revenues(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Revenue::class);
    }

    public function journalEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function powersOfAttorney(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PowerOfAttorney::class);
    }'],

    'CaseParty' => ['table' => 'case_parties', 'fillable' => ['case_id', 'side', 'name', 'address', 'phone', 'legal_capacity', 'notes']],

    'CaseLawyer' => ['table' => 'case_lawyers', 'fillable' => ['case_id', 'lawyer_id', 'role', 'commission_rate'], 'casts' => ['commission_rate' => 'decimal:2'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }'],

    'CaseSession' => ['table' => 'case_sessions', 'softDeletes' => true, 'fillable' => ['code', 'case_id', 'court_id', 'court_name', 'judge_name', 'hearing_date', 'hearing_time', 'lawyer_id', 'type', 'location', 'attendance_status', 'status', 'fee', 'expenses', 'outcome', 'summary', 'parties_statements', 'lawyer_requests', 'court_decision', 'postponed', 'postpone_reason', 'next_hearing_date', 'next_hearing_time', 'notes', 'created_by', 'updated_by'], 'casts' => ['hearing_date' => 'date', 'next_hearing_date' => 'date', 'fee' => 'decimal:2', 'expenses' => 'decimal:2', 'postponed' => 'boolean'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function sessionExpenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SessionExpense::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class, "session_id");
    }'],

    'SessionExpense' => ['table' => 'session_expenses', 'fillable' => ['session_id', 'description', 'amount', 'date', 'payment_method', 'created_by'], 'casts' => ['amount' => 'decimal:2', 'date' => 'date']],

    'Judgment' => ['table' => 'judgments', 'softDeletes' => true, 'fillable' => ['case_id', 'court_id', 'court_name', 'judge_name', 'judgment_date', 'type', 'operative_part', 'reasons', 'result', 'is_final', 'received_at', 'document_path', 'notes', 'created_by'], 'casts' => ['judgment_date' => 'date', 'received_at' => 'date', 'is_final' => 'boolean'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class);
    }'],

    'Appeal' => ['table' => 'appeals', 'softDeletes' => true, 'fillable' => ['code', 'case_id', 'judgment_id', 'filed_at', 'court_id', 'court_name', 'lawyer_id', 'appellant', 'respondent', 'reasons', 'requests', 'fees', 'legal_deadline', 'hearing_date', 'result', 'judgment_text', 'document_path', 'created_by'], 'casts' => ['filed_at' => 'date', 'legal_deadline' => 'date', 'hearing_date' => 'date', 'fees' => 'decimal:2'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function judgment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Judgment::class);
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }'],

    'LegalArticle' => ['table' => 'legal_articles', 'fillable' => ['law_name', 'law_year', 'article_number', 'title', 'text']],

    'Contract' => ['table' => 'contracts', 'softDeletes' => true, 'fillable' => ['code', 'type', 'client_id', 'counterparty', 'contract_date', 'start_date', 'end_date', 'value', 'terms', 'lawyer_id', 'document_path', 'status', 'created_by'], 'casts' => ['contract_date' => 'date', 'start_date' => 'date', 'end_date' => 'date', 'value' => 'decimal:2'], 'relations' => '
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }'],

    'PowerOfAttorney' => ['table' => 'powers_of_attorney', 'softDeletes' => true, 'fillable' => ['code', 'client_id', 'official_number', 'issue_date', 'issuing_authority', 'expiry_date', 'scope', 'case_id', 'document_path', 'status', 'created_by'], 'casts' => ['issue_date' => 'date', 'expiry_date' => 'date'], 'relations' => '
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }'],

    'Document' => ['table' => 'documents', 'softDeletes' => true, 'fillable' => ['code', 'title', 'category', 'document_type', 'description', 'original_name', 'file_path', 'mime_type', 'size', 'version', 'parent_document_id', 'case_id', 'client_id', 'uploaded_by', 'is_archived'], 'casts' => ['is_archived' => 'boolean', 'size' => 'integer', 'version' => 'integer'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function uploader(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "uploaded_by");
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Document::class, "parent_document_id");
    }'],

    'CaseDocument' => ['table' => 'case_documents', 'fillable' => ['case_id', 'document_id', 'category', 'notes', 'created_by'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function document(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Document::class);
    }'],

    'Task' => ['table' => 'tasks', 'softDeletes' => true, 'fillable' => ['code', 'title', 'description', 'case_id', 'lawyer_id', 'assigned_to', 'start_date', 'due_date', 'priority', 'status', 'document_path', 'created_by'], 'casts' => ['start_date' => 'date', 'due_date' => 'date'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function assignee(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "assigned_to");
    }'],

    'ChartOfAccount' => ['table' => 'chart_of_accounts', 'softDeletes' => true, 'fillable' => ['code', 'name', 'name_ar', 'parent_id', 'type', 'nature', 'level', 'is_group', 'allows_entries', 'active', 'description'], 'casts' => ['is_group' => 'boolean', 'allows_entries' => 'boolean', 'active' => 'boolean', 'level' => 'integer'], 'relations' => '
    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "parent_id");
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ChartOfAccount::class, "parent_id");
    }

    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntryLine::class, "account_id");
    }

    public function getBalanceAttribute(): float
    {
        $debit = (float) $this->lines()->whereHas("journalEntry", fn ($q) => $q->where("status", "posted"))->sum("debit");
        $credit = (float) $this->lines()->whereHas("journalEntry", fn ($q) => $q->where("status", "posted"))->sum("credit");
        return $this->nature === "debit" ? round($debit - $credit, 2) : round($credit - $debit, 2);
    }'],

    'JournalEntry' => ['table' => 'journal_entries', 'softDeletes' => true, 'fillable' => ['code', 'entry_date', 'type', 'description', 'reference', 'case_id', 'client_id', 'status', 'total_debit', 'total_credit', 'posted_at', 'posted_by', 'reversed_by_id', 'created_by', 'updated_by'], 'casts' => ['entry_date' => 'date', 'total_debit' => 'decimal:2', 'total_credit' => 'decimal:2', 'posted_at' => 'datetime'], 'relations' => '
    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function reversedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, "reversed_by_id");
    }'],

    'JournalEntryLine' => ['table' => 'journal_entry_lines', 'fillable' => ['journal_entry_id', 'account_id', 'debit', 'credit', 'description', 'case_id', 'client_id'], 'casts' => ['debit' => 'decimal:2', 'credit' => 'decimal:2'], 'relations' => '
    public function journalEntry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "account_id");
    }'],

    'Receipt' => ['table' => 'receipts', 'softDeletes' => true, 'fillable' => ['code', 'receipt_date', 'client_id', 'case_id', 'amount', 'currency_code', 'payment_method', 'deposit_account_id', 'description', 'attachment_path', 'journal_entry_id', 'user_id'], 'casts' => ['receipt_date' => 'date', 'amount' => 'decimal:2'], 'relations' => '
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function depositAccount(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "deposit_account_id");
    }

    public function journalEntry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }'],

    'Payment' => ['table' => 'payments', 'softDeletes' => true, 'fillable' => ['code', 'payment_date', 'beneficiary', 'expense_type', 'case_id', 'session_id', 'lawyer_id', 'amount', 'currency_code', 'payment_method', 'expense_account_id', 'description', 'attachment_path', 'journal_entry_id', 'user_id'], 'casts' => ['payment_date' => 'date', 'amount' => 'decimal:2'], 'relations' => '
    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CaseSession::class, "session_id");
    }

    public function expenseAccount(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "expense_account_id");
    }

    public function journalEntry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }'],

    'Invoice' => ['table' => 'invoices', 'softDeletes' => true, 'fillable' => ['code', 'client_id', 'case_id', 'type', 'issue_date', 'due_date', 'status', 'subtotal', 'discount', 'tax', 'total', 'paid', 'remaining', 'notes', 'journal_entry_id', 'created_by'], 'casts' => ['issue_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2', 'paid' => 'decimal:2', 'remaining' => 'decimal:2'], 'relations' => '
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function journalEntry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }'],

    'InvoiceItem' => ['table' => 'invoice_items', 'fillable' => ['invoice_id', 'service_type', 'description', 'quantity', 'unit_price', 'discount', 'tax', 'total'], 'casts' => ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2']],

    'Expense' => ['table' => 'expenses', 'softDeletes' => true, 'fillable' => ['code', 'expense_date', 'category', 'case_id', 'session_id', 'lawyer_id', 'beneficiary', 'amount', 'payment_method', 'account_id', 'description', 'journal_entry_id', 'created_by'], 'casts' => ['expense_date' => 'date', 'amount' => 'decimal:2']],

    'Revenue' => ['table' => 'revenues', 'softDeletes' => true, 'fillable' => ['code', 'revenue_date', 'category', 'case_id', 'client_id', 'lawyer_id', 'amount', 'description', 'journal_entry_id', 'created_by'], 'casts' => ['revenue_date' => 'date', 'amount' => 'decimal:2']],

    'BankAccount' => ['table' => 'bank_accounts', 'softDeletes' => true, 'fillable' => ['name', 'bank_name', 'account_number', 'iban', 'currency_id', 'account_id', 'opening_balance', 'active'], 'casts' => ['opening_balance' => 'decimal:2', 'active' => 'boolean'], 'relations' => '
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "account_id");
    }'],

    'Cashbox' => ['table' => 'cashboxes', 'softDeletes' => true, 'fillable' => ['name', 'currency_id', 'account_id', 'opening_balance', 'active'], 'casts' => ['opening_balance' => 'decimal:2', 'active' => 'boolean'], 'relations' => '
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "account_id");
    }'],

    'FiscalYear' => ['table' => 'fiscal_years', 'fillable' => ['name', 'start_date', 'end_date', 'is_closed'], 'casts' => ['start_date' => 'date', 'end_date' => 'date', 'is_closed' => 'boolean'], 'relations' => '
    public function periods(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AccountingPeriod::class);
    }'],

    'AccountingPeriod' => ['table' => 'accounting_periods', 'fillable' => ['fiscal_year_id', 'name', 'start_date', 'end_date', 'is_closed', 'closed_by', 'closed_at'], 'casts' => ['start_date' => 'date', 'end_date' => 'date', 'is_closed' => 'boolean', 'closed_at' => 'datetime'], 'relations' => '
    public function fiscalYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }'],

    'Currency' => ['table' => 'currencies', 'fillable' => ['code', 'name', 'symbol', 'is_base', 'rate_to_base', 'active'], 'casts' => ['is_base' => 'boolean', 'active' => 'boolean', 'rate_to_base' => 'decimal:6']],

    'ExchangeRate' => ['table' => 'exchange_rates', 'fillable' => ['from_currency_id', 'to_currency_id', 'rate', 'effective_date'], 'casts' => ['rate' => 'decimal:6', 'effective_date' => 'date']],

    'Payroll' => ['table' => 'payrolls', 'fillable' => ['code', 'lawyer_id', 'month', 'year', 'basic_salary', 'allowances', 'deductions', 'bonuses', 'commission_total', 'net_salary', 'paid_at', 'status', 'journal_entry_id', 'created_by'], 'casts' => ['basic_salary' => 'decimal:2', 'allowances' => 'decimal:2', 'deductions' => 'decimal:2', 'bonuses' => 'decimal:2', 'commission_total' => 'decimal:2', 'net_salary' => 'decimal:2', 'paid_at' => 'date'], 'relations' => '
    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }'],

    'LawyerCommission' => ['table' => 'lawyer_commissions', 'fillable' => ['lawyer_id', 'case_id', 'session_id', 'revenue_id', 'base_amount', 'rate', 'amount', 'calculation_basis', 'description', 'paid', 'journal_entry_id', 'created_by'], 'casts' => ['base_amount' => 'decimal:2', 'rate' => 'decimal:2', 'amount' => 'decimal:2', 'paid' => 'boolean'], 'relations' => '
    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }'],

    'Notification' => ['table' => 'notifications', 'fillable' => ['user_id', 'type', 'title', 'body', 'data', 'channel', 'read_at', 'scheduled_for', 'sent_at'], 'casts' => ['data' => 'array', 'read_at' => 'datetime', 'scheduled_for' => 'datetime', 'sent_at' => 'datetime'], 'relations' => '
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }'],

    'AuditLog' => ['table' => 'audit_logs', 'fillable' => ['user_id', 'action', 'model_type', 'model_id', 'old_values', 'new_values', 'route', 'method', 'ip_address', 'user_agent'], 'casts' => ['old_values' => 'array', 'new_values' => 'array'], 'relations' => '
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }'],

    'Setting' => ['table' => 'settings', 'fillable' => ['key', 'value', 'group', 'type']],

    'LoginAttempt' => ['table' => 'login_attempts', 'fillable' => ['email', 'ip_address', 'user_agent', 'successful', 'reason'], 'casts' => ['successful' => 'boolean']],
];

$stub = <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
__SOFTDELETE__

class __CLASS__ extends Model
{
    use HasFactory__SOFTDELETETRAIT__;

    protected $table = '__TABLE__';

    protected $fillable = [__FILLABLE__];

    protected function casts(): array
    {
        return [__CASTS__];
    }
__RELATIONS__
}
PHP;

foreach ($models as $class => $spec) {
    $soft = $spec['softDeletes'] ?? false;
    $fillable = implode(', ', array_map(fn ($f) => "'{$f}'", $spec['fillable']));
    $castEntries = [];
    foreach ($spec['casts'] ?? [] as $field => $cast) {
        $castEntries[] = "'{$field}' => '{$cast}'";
    }
    $content = str_replace(
        ['__SOFTDELETE__', '__CLASS__', '__SOFTDELETETRAIT__', '__TABLE__', '__FILLABLE__', '__CASTS__', '__RELATIONS__'],
        [
            $soft ? 'use Illuminate\Database\Eloquent\SoftDeletes;' : '',
            $class,
            $soft ? ', SoftDeletes' : '',
            $spec['table'],
            $fillable,
            implode(', ', $castEntries),
            $spec['relations'] ?? '',
        ],
        $stub
    );
    $content = preg_replace("/\n{3,}/", "\n\n", $content);
    $content = str_replace("use Illuminate\Database\Eloquent\Factories\HasFactory;\n\n\n", "use Illuminate\Database\Eloquent\Factories\HasFactory;\n", $content);
    file_put_contents(__DIR__ . '/../app/Models/' . $class . '.php', $content);
}

echo 'Generated ' . count($models) . " models.\n";
