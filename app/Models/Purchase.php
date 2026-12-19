<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Purchase extends Model
{
    protected $fillable = [
        'invoice_number',
        'party_id',
        'vehicle_id',
        'created_by',
        'purchased_at',
        'purchase_price',
        'additional_charges',
        'total_amount',
        'notes',
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'datetime',
            'purchase_price' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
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

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->whereIn('payment_type', ['purchase', 'purchase_reversal'])
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    public function paidAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();

        return $payments->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount)
            * ($payment->payment_type === 'purchase' ? 1 : -1));
    }

    public function dueAmountInMinorUnits(): int
    {
        return max(0, Money::toMinorUnits($this->total_amount) - $this->paidAmountInMinorUnits());
    }
}
