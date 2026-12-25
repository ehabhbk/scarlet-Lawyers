<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaseSession extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'case_sessions';

    protected $fillable = ['code', 'case_id', 'court_id', 'court_name', 'judge_name', 'hearing_date', 'hearing_time', 'lawyer_id', 'type', 'location', 'attendance_status', 'status', 'fee', 'expenses', 'outcome', 'summary', 'parties_statements', 'lawyer_requests', 'court_decision', 'postponed', 'postpone_reason', 'next_hearing_date', 'next_hearing_time', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['hearing_date' => 'date', 'next_hearing_date' => 'date', 'fee' => 'decimal:2', 'expenses' => 'decimal:2', 'postponed' => 'boolean'];
    }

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
        return $this->hasMany(SessionExpense::class, 'session_id');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class, "session_id");
    }
}