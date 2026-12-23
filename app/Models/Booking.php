<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Booking extends Model
{
    protected $fillable = [
        'booking_number',
        'vehicle_id',
        'party_id',
        'created_by',
        'converted_sale_id',
        'booked_at',
        'expires_at',
        'token_amount',
        'status',
        'token_resolution',
        'token_resolution_reason',
        'token_resolved_by',
        'token_resolved_at',
        'notes',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'booked_at' => 'datetime',
            'expires_at' => 'datetime',
            'token_amount' => 'decimal:2',
            'token_resolved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function tokenResolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'token_resolved_by');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'converted_sale_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->whereIn('payment_type', ['booking_token', 'booking_refund'])
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    public function tokenReceivedAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();

        return $payments->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount)
            * ($payment->direction === 'in' ? 1 : -1));
    }

    public function refundedAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();

        return $payments->sum(fn (Payment $payment) => $payment->direction === 'out'
            ? Money::toMinorUnits($payment->amount)
            : 0);
    }

    public function refundableBalanceInMinorUnits(): int
    {
        return max(0, $this->tokenReceivedAmountInMinorUnits());
    }
}
