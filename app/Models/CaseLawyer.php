<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CaseLawyer extends Model
{
    use HasFactory;

    protected $table = 'case_lawyers';

    protected $fillable = ['case_id', 'lawyer_id', 'role', 'commission_rate'];

    protected function casts(): array
    {
        return ['commission_rate' => 'decimal:2'];
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }
}