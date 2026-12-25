<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FiscalYear extends Model
{
    use HasFactory;

    protected $table = 'fiscal_years';

    protected $fillable = ['name', 'start_date', 'end_date', 'is_closed'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_closed' => 'boolean'];
    }

    public function periods(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AccountingPeriod::class);
    }
}