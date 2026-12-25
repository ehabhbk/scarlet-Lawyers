<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AccountingPeriod extends Model
{
    use HasFactory;

    protected $table = 'accounting_periods';

    protected $fillable = ['fiscal_year_id', 'name', 'start_date', 'end_date', 'is_closed', 'closed_by', 'closed_at'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_closed' => 'boolean', 'closed_at' => 'datetime'];
    }

    public function fiscalYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }
}