<?php

namespace App\Support;

use Illuminate\Support\Str;

class ContentSlug
{
    public static function from(string $value): string
    {
        $plainText = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::slug($plainText);
    }

    public static function normalizeLegacyTitleSlug(string $title, string $existingSlug): string
    {
        return $existingSlug === Str::slug($title)
            ? self::from($title)
            : $existingSlug;
    }
}
