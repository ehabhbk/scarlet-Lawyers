<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CaseParty extends Model
{
    use HasFactory;

    protected $table = 'case_parties';

    protected $fillable = ['case_id', 'side', 'name', 'address', 'phone', 'legal_capacity', 'notes'];

    protected function casts(): array
    {
        return [];
    }

}