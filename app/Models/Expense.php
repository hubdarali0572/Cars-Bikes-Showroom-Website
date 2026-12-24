<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Expense extends Model
{
    protected $fillable = [
        'expense_number',
        'category_id',
        'vehicle_id',
        'created_by',
        'expense_at',
        'amount',
        'description',
        'attachment_path',
        'status',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'expense_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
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
            ->whereIn('payment_type', [
                'expense_vehicle',
                'expense_general',
                'expense_vehicle_reversal',
                'expense_general_reversal',
            ])
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    public function paidAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();

        return $payments->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount)
            * ($payment->direction === 'out' ? 1 : -1));
    }

    public function dueAmountInMinorUnits(): int
    {
        return max(0, Money::toMinorUnits($this->amount) - $this->paidAmountInMinorUnits());
    }
}
