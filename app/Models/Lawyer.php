<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lawyer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lawyers';

    protected $fillable = ['user_id', 'employee_code', 'full_name', 'avatar_path', 'phone', 'email', 'address', 'license_number', 'license_authority', 'license_expiry', 'specialization', 'hire_date', 'salary', 'commission_rate', 'employment_status', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['license_expiry' => 'date', 'hire_date' => 'date', 'salary' => 'decimal:2', 'commission_rate' => 'decimal:2'];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LegalCase::class, "lawyer_id");
    }

    public function associatedCases(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(LegalCase::class, "case_lawyers", "lawyer_id", "case_id")->withPivot(["role", "commission_rate"]);
    }

    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CaseSession::class, "lawyer_id");
    }

    public function commissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LawyerCommission::class);
    }

    public function payrolls(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function contracts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class);
    }
}