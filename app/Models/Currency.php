<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Currency extends Model
{
    use HasFactory;

    protected $table = 'currencies';

    protected $fillable = ['code', 'name', 'symbol', 'is_base', 'rate_to_base', 'active'];

    protected function casts(): array
    {
        return ['is_base' => 'boolean', 'active' => 'boolean', 'rate_to_base' => 'decimal:6'];
    }

}