<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LawyerCommission extends Model
{
    use HasFactory;

    protected $table = 'lawyer_commissions';

    protected $fillable = ['lawyer_id', 'case_id', 'session_id', 'revenue_id', 'base_amount', 'rate', 'amount', 'calculation_basis', 'description', 'paid', 'journal_entry_id', 'created_by'];

    protected function casts(): array
    {
        return ['base_amount' => 'decimal:2', 'rate' => 'decimal:2', 'amount' => 'decimal:2', 'paid' => 'boolean'];
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }
}