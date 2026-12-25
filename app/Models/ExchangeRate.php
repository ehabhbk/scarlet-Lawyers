<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $table = 'exchange_rates';

    protected $fillable = ['from_currency_id', 'to_currency_id', 'rate', 'effective_date'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:6', 'effective_date' => 'date'];
    }

}