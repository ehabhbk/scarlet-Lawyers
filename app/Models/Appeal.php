<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appeal extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'appeals';

    protected $fillable = ['code', 'case_id', 'judgment_id', 'filed_at', 'court_id', 'court_name', 'lawyer_id', 'appellant', 'respondent', 'reasons', 'requests', 'fees', 'legal_deadline', 'hearing_date', 'result', 'judgment_text', 'document_path', 'created_by'];

    protected function casts(): array
    {
        return ['filed_at' => 'date', 'legal_deadline' => 'date', 'hearing_date' => 'date', 'fees' => 'decimal:2'];
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function judgment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Judgment::class);
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function lawyer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }
}