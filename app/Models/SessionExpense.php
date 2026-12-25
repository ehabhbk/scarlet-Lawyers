<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SessionExpense extends Model
{
    use HasFactory;

    protected $table = 'session_expenses';

    protected $fillable = ['session_id', 'description', 'amount', 'date', 'payment_method', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'date' => 'date'];
    }
    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CaseSession::class, 'session_id');
    }
}