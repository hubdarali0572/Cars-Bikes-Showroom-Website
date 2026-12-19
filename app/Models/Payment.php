<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    public const METHODS = ['cash', 'bank_transfer', 'cheque', 'card', 'online', 'other'];
    public const TYPES = [
        'purchase',
        'purchase_reversal',
        'sale',
        'sale_refund',
        'sale_reversal',
        'sale_refund_reversal',
        'expense_vehicle',
        'expense_general',
        'expense_vehicle_reversal',
        'expense_general_reversal',
        'booking_token',
        'booking_refund',
    ];
    public const REVERSIBLE_TYPES = [
        'purchase',
        'sale',
        'sale_refund',
        'expense_vehicle',
        'expense_general',
    ];

    protected $fillable = [
        'payment_number',
        'payable_type',
        'payable_id',
        'reverses_payment_id',
        'payment_type',
        'direction',
        'party_id',
        'vehicle_id',
        'amount',
        'method',
        'reference',
        'notes',
        'reversal_reason',
        'paid_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reversesPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_payment_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reverses_payment_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
