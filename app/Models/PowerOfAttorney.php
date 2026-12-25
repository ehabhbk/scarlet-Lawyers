<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class PowerOfAttorney extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'powers_of_attorney';

    protected $fillable = ['code', 'client_id', 'official_number', 'issue_date', 'issuing_authority', 'expiry_date', 'scope', 'case_id', 'document_path', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date'];
    }

    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }
}