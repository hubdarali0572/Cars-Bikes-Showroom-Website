<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use HasFactory, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['question', 'answer', 'meta_title', 'meta_description'];
    }

    protected $fillable = [
        'user_id',
        'question',
        'slug',
        'answer',
        'status',
        'published_at',
        'status_checking',
        'is_featured',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured'  => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}