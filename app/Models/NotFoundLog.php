<?php

namespace App\Models;

use App\Support\UserAgent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotFoundLog extends Model
{
    /**
     * The table only stores a created_at timestamp.
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'requested_url',
        'request_method',
        'ip_address',
        'user_agent',
        'referrer_url',
        'status_code',
        'created_at',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'browser_info',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status_code' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{browser: string, platform: string, device: string}
     */
    public function getBrowserInfoAttribute(): array
    {
        return UserAgent::parse($this->user_agent);
    }
}
