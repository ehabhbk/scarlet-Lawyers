<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'clients';

    protected $fillable = ['code', 'type', 'name', 'national_id', 'nationality', 'birth_date', 'primary_phone', 'secondary_phone', 'email', 'address', 'city', 'country', 'occupation', 'employer', 'contact_person', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class);
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function contracts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function powersOfAttorney(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PowerOfAttorney::class);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function journalEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function getBalanceAttribute(): float
    {
        $invoiced = (float) $this->invoices()->sum("total");
        $received = (float) $this->receipts()->sum("amount");
        $caseFees = (float) $this->cases()->sum("agreed_fee");
        return round($invoiced + $caseFees - $received, 2);
    }
}