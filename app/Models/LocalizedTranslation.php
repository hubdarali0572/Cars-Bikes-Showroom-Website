<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalizedTranslation extends Model
{
    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'locale',
        'attribute',
        'value',
    ];
}
