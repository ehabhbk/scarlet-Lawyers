<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChartOfAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'chart_of_accounts';

    protected $fillable = ['code', 'name', 'name_ar', 'parent_id', 'type', 'nature', 'level', 'is_group', 'allows_entries', 'active', 'description'];

    protected function casts(): array
    {
        return ['is_group' => 'boolean', 'allows_entries' => 'boolean', 'active' => 'boolean', 'level' => 'integer'];
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, "parent_id");
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ChartOfAccount::class, "parent_id");
    }

    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntryLine::class, "account_id");
    }

    public function getBalanceAttribute(): float
    {
        $debit = (float) $this->lines()->whereHas("journalEntry", fn ($q) => $q->where("status", "posted"))->sum("debit");
        $credit = (float) $this->lines()->whereHas("journalEntry", fn ($q) => $q->where("status", "posted"))->sum("credit");
        return $this->nature === "debit" ? round($debit - $credit, 2) : round($credit - $debit, 2);
    }
}