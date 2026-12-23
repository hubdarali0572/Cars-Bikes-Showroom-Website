<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopJob extends Model
{
    public const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];

    protected $fillable = [
        'job_number',
        'job_date',
        'customer_name',
        'customer_phone',
        'customer_address',
        'vehicle_name',
        'registration_number',
        'description',
        'assigned_user_id',
        'user_id',
        'status',
        'estimated_cost',
    ];

    protected function casts(): array
    {
        return [
            'job_date' => 'date',
            'estimated_cost' => 'decimal:2',
        ];
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
