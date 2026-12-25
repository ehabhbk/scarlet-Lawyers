<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'contracts';

    protected $fillable = ['code', 'type', 'client_id', 'counterparty', 'contract_date', 'start_date', 'end_date', 'value', 'terms', 'lawyer_id', 'document_path', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['contract_date' => 'date', 'start_date' => 'date', 'end_date' => 'date', 'value' => 'decimal:2'];
    }

    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }
}