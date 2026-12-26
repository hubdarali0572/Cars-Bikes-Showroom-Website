<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function cancel(
        Purchase $purchase,
        ?string $refundMethod,
        Carbon $cancelledAt,
        ?string $reference,
        string $reason,
        ?int $cancelledBy
    ): Purchase {
        return DB::transaction(function () use ($purchase, $refundMethod, $cancelledAt, $reference, $reason, $cancelledBy) {
            $locked = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if (($locked->status ?? 'completed') === 'cancelled') {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been cancelled.',
                ]);
            }

            $vehicleIds = $locked->vehicleIdsInTransaction();
            $vehicles = Vehicle::withTrashed()
                ->whereIn('id', $vehicleIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $hasActiveBooking = Booking::query()
                ->whereIn('vehicle_id', $vehicleIds)
                ->where('status', 'active')
                ->where('expires_at', '>', now()->utc())
                ->exists();

            $hasCompletedSale = Sale::query()
                ->where('status', 'completed')
                ->where(function ($query) use ($vehicleIds) {
                    $query->whereIn('vehicle_id', $vehicleIds)
                        ->orWhereHas('items', fn ($itemQuery) => $itemQuery->whereIn('vehicle_id', $vehicleIds));
                })
                ->exists();

            if ($hasActiveBooking || $hasCompletedSale) {
                throw ValidationException::withMessages([
                    'purchase' => 'Cannot cancel a purchase while the vehicle has an active booking or completed sale.',
                ]);
            }

            $netPaid = $locked->paidAmountInMinorUnits();
            if ($netPaid > 0 && ! $refundMethod) {
                throw ValidationException::withMessages([
                    'refund_method' => 'A refund method is required to reverse supplier payments.',
                ]);
            }

            if ($netPaid > 0) {
                $remainingToReverse = $netPaid;
                $originalPayments = $locked->payments()
                    ->where('payment_type', 'purchase')
                    ->where('direction', 'out')
                    ->orderByDesc('paid_at')
                    ->orderByDesc('id')
                    ->get();

                foreach ($originalPayments as $originalPayment) {
                    if ($remainingToReverse <= 0) {
                        break;
                    }
                    $alreadyReversed = (int) $originalPayment->reversals()->get()
                        ->sum(fn ($r) => Money::toMinorUnits((string) $r->amount));
                    $reversible = max(0, Money::toMinorUnits((string) $originalPayment->amount) - $alreadyReversed);
                    if ($reversible <= 0) {
                        continue;
                    }
                    $chunk = min($remainingToReverse, $reversible);
                    $this->payments->reversePayment(
                        $originalPayment,
                        Money::fromMinorUnits($chunk),
                        $refundMethod,
                        $cancelledAt,
                        $reference,
                        $reason,
                        $cancelledBy,
                    );
                    $remainingToReverse -= $chunk;
                }
            }

            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => $cancelledAt->copy()->utc(),
                'cancelled_by' => $cancelledBy,
                'cancellation_reason' => $reason,
            ]);

            foreach ($vehicles as $vehicle) {
                $vehicle->setStatusChangeContext($cancelledAt, 'purchase_cancelled', $locked->id);
                $vehicle->status = 'available';
                $vehicle->save();
            }

            return $locked->fresh();
        });
    }
}
