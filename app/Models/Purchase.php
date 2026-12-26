<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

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
        'down_payment',
        'markup_amount',
        'installment_total',
        'installment_months',
        'monthly_installment',
        'notes',
        'attachment_path',
        'status',
        'payment_type',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'datetime',
            'purchase_price' => 'decimal:2',
            'additional_charges' => 'decimal:2',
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
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')
            ->whereIn('payment_type', ['purchase', 'purchase_reversal'])
            ->orderBy('paid_at')
            ->orderBy('id');
    }
    public function installmentSchedules(): MorphMany
    {
        return $this->morphMany(InstallmentSchedule::class, 'planable')->orderBy('installment_number');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseVehicle::class)->orderBy('sort_order')->orderBy('id');
    }

    public function vehicleIdsInTransaction(): array
    {
        $ids = $this->vehicle_id ? [(int) $this->vehicle_id] : [];
        if ($this->relationLoaded('items')) {
            $ids = array_merge($ids, $this->items->pluck('vehicle_id')->map(fn ($id) => (int) $id)->all());
        } else {
            $ids = array_merge($ids, $this->items()->pluck('vehicle_id')->map(fn ($id) => (int) $id)->all());
        }

        return array_values(array_unique($ids));
    }

    /**
     * Per-vehicle lines for this invoice, with a fallback to the primary vehicle
     * for legacy single-vehicle purchases created before multi-vehicle support.
     */
    public function lineItems(): Collection
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('vehicle')->get();
        if ($items->isNotEmpty()) {
            return $items->map(fn (PurchaseVehicle $item) => [
                'vehicle' => $item->vehicle,
                'purchase_price' => $item->purchase_price,
                'additional_charges' => $item->additional_charges,
                'line_total' => $item->line_total,
            ])->values();
        }

        $vehicle = $this->vehicle;
        if (! $vehicle) {
            return collect();
        }

        return collect([[
            'vehicle' => $vehicle,
            'purchase_price' => $this->purchase_price,
            'additional_charges' => $this->additional_charges,
            'line_total' => $this->total_amount,
        ]]);
    }

    public function paidAmountInMinorUnits(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->getRelation('payments') : $this->payments()->get();

        return $payments->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount)
            * ($payment->payment_type === 'purchase' ? 1 : -1));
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
        return max(0, $this->grossPayableInMinorUnits() - $this->paidAmountInMinorUnits());
    }
}
