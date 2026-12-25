<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Court extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'courts';

    protected $fillable = ['name', 'type', 'address', 'city'];

    protected function casts(): array
    {
        return [];
    }

    public function judges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Judge::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class);
    }
}