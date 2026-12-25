<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LegalArticle extends Model
{
    use HasFactory;

    protected $table = 'legal_articles';

    protected $fillable = ['law_name', 'law_year', 'article_number', 'title', 'text'];

    protected function casts(): array
    {
        return [];
    }

}