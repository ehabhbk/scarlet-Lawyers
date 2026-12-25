<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LegalCase extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cases';

    protected $fillable = ['code', 'court_case_number', 'title', 'category', 'type', 'litigation_degree', 'status', 'opened_at', 'registered_at', 'lawyer_id', 'secretary_id', 'associated_lawyers', 'court_id', 'court_name', 'court_type', 'court_address', 'city', 'circuit', 'circuit_number', 'judge_id', 'judge_name', 'court_president', 'client_id', 'client_address', 'client_phone', 'client_email', 'plaintiff_name', 'plaintiff_address', 'plaintiff_phone', 'defendant_name', 'defendant_address', 'defendant_phone', 'defendant_capacity', 'legal_classification', 'subject', 'facts', 'claims', 'defenses', 'article', 'article_number', 'law_name', 'law_year', 'legal_text', 'legal_notes', 'registration_fee', 'court_fees', 'agreed_fee', 'paid_amount', 'remaining_amount', 'payment_method', 'due_date', 'financial_notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['opened_at' => 'date', 'registered_at' => 'date', 'due_date' => 'date', 'associated_lawyers' => 'array', 'registration_fee' => 'decimal:2', 'court_fees' => 'decimal:2', 'agreed_fee' => 'decimal:2', 'paid_amount' => 'decimal:2', 'remaining_amount' => 'decimal:2'];
    }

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
        return $this->hasMany(CaseParty::class, 'case_id');
    }

    public function caseLawyers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseLawyer::class, 'case_id');
    }

    public function lawyers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Lawyer::class, "case_lawyers", "case_id", "lawyer_id")->withPivot(["role", "commission_rate"]);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class, 'case_id');
    }

    public function judgments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Judgment::class, 'case_id');
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class, 'case_id');
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Document::class, "case_documents", "case_id", "document_id")->withPivot(["category", "notes"]);
    }

    public function caseDocuments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseDocument::class, 'case_id');
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class, 'case_id');
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class, 'case_id');
    }

    public function receipts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Receipt::class, 'case_id');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class, 'case_id');
    }

    public function expenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Expense::class, 'case_id');
    }

    public function revenues(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Revenue::class, 'case_id');
    }

    public function journalEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntry::class, 'case_id');
    }

    public function powersOfAttorney(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PowerOfAttorney::class, 'case_id');
    }
}