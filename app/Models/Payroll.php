<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payroll extends Model
{
    use HasFactory;

    protected $table = 'payrolls';

    protected $fillable = ['code', 'lawyer_id', 'month', 'year', 'basic_salary', 'allowances', 'deductions', 'bonuses', 'commission_total', 'net_salary', 'paid_at', 'status', 'journal_entry_id', 'created_by'];

    protected function casts(): array
    {
        return ['basic_salary' => 'decimal:2', 'allowances' => 'decimal:2', 'deductions' => 'decimal:2', 'bonuses' => 'decimal:2', 'commission_total' => 'decimal:2', 'net_salary' => 'decimal:2', 'paid_at' => 'date'];
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }
    public function journalEntry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}