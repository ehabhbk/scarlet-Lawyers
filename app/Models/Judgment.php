<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Judgment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'judgments';

    protected $fillable = ['case_id', 'court_id', 'court_name', 'judge_name', 'judgment_date', 'type', 'operative_part', 'reasons', 'result', 'is_final', 'received_at', 'document_path', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['judgment_date' => 'date', 'received_at' => 'date', 'is_final' => 'boolean'];
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function court(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function appeals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appeal::class);
    }
}