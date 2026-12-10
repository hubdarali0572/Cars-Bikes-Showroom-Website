<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class OwnerScope
{
    public static function apply(Builder $query, string $ownerColumn = 'user_id'): Builder
    {
        $user = auth()->user();

        if ($user && ! $user->isSuperAdmin()) {
            $query->where($ownerColumn, $user->id);
        }

        return $query;
    }
}
