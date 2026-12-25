<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Judge extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'judges';

    protected $fillable = ['name', 'court_id', 'title'];

    protected function casts(): array
    {
        return [];
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }
}