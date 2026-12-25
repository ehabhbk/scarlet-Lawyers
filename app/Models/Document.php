<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'documents';

    protected $fillable = ['code', 'title', 'category', 'document_type', 'description', 'original_name', 'file_path', 'mime_type', 'size', 'version', 'parent_document_id', 'case_id', 'client_id', 'uploaded_by', 'is_archived'];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean', 'size' => 'integer', 'version' => 'integer'];
    }

    public function case(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LegalCase::class, "case_id");
    }

    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function uploader(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "uploaded_by");
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Document::class, "parent_document_id");
    }
}