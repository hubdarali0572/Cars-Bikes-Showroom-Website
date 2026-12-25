<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number',
        'party_id',
        'vehicle_id',
        'created_by',
        'sold_at',
        'sale_price',
        'discount',
        'total_amount',
        'down_payment',
        'markup_amount',
        'installment_total',
        'installment_months',
        'monthly_installment',
        'notes',
        'status',
        'payment_type',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'sale_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'down_payment' => 'decimal:2',
            'markup_amount' => 'decimal:2',
            'installment_total' => 'decimal:2',
            'monthly_installment' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function party(): BelongsTo { return $this->belongsTo(Party::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class)->withTrashed(); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->whereIn('payment_type', ['sale', 'sale_refund', 'sale_reversal', 'sale_refund_reversal'])
            ->orderBy('paid_at')
            ->orderBy('id');
    }

    public function installmentSchedules(): MorphMany
    {
        return $this->morphMany(InstallmentSchedule::class, 'planable')->orderBy('installment_number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'converted_sale_id');
    }

    public function receivedAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();
        $bookings = $this->relationLoaded('bookings')
            ? $this->getRelation('bookings')
            : $this->bookings()->where('status', 'converted')->with('payments')->get();

        $salePayments = $payments->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount)
            * ($payment->direction === 'in' ? 1 : -1));
        $bookingTokens = $bookings->where('status', 'converted')
            ->sum(fn (Booking $booking) => $booking->tokenReceivedAmountInMinorUnits());

        return $salePayments + $bookingTokens;
    }

    public function grossPayableInMinorUnits(): int
    {
        $gross = Money::toMinorUnits($this->total_amount);
        if ($this->payment_type === 'installment') {
            $gross += Money::toMinorUnits($this->markup_amount ?? '0');
        }
        return $gross;
    }

    public function dueAmountInMinorUnits(): int
    {
        if ($this->status !== 'completed') {
            return 0;
        }
        return max(0, $this->grossPayableInMinorUnits() - $this->receivedAmountInMinorUnits());
    }

    public function refundedAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();
        $bookings = ($this->relationLoaded('bookings')
            ? $this->getRelation('bookings')
            : $this->bookings()->where('status', 'cancelled')->with('payments')->get())
            ->where('status', 'cancelled');

        return $payments->sum(fn (Payment $payment) => $payment->direction === 'out'
            && in_array($payment->payment_type, ['sale_refund', 'sale_refund_reversal'], true)
            ? Money::toMinorUnits($payment->amount) * ($payment->payment_type === 'sale_refund' ? 1 : -1)
            : 0)
            + $bookings->sum(fn (Booking $booking) => $booking->refundedAmountInMinorUnits());
    }

    public function refundableBalanceInMinorUnits(): int
    {
        return max(0, $this->receivedAmountInMinorUnits());
    }
}
