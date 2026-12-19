<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Booking;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function cancel(
        Sale $sale,
        ?string $refundMethod,
        Carbon $cancelledAt,
        ?string $reference,
        string $reason,
        ?int $cancelledBy
    ): Sale {
        return DB::transaction(function () use ($sale, $refundMethod, $cancelledAt, $reference, $reason, $cancelledBy) {
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($lockedSale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'sale' => __('ui.sales.already_cancelled'),
                ]);
            }

            $vehicle = Vehicle::withTrashed()
                ->whereKey($lockedSale->vehicle_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($vehicle->status !== 'sold') {
                throw ValidationException::withMessages([
                    'sale' => __('ui.sales.vehicle_status_changed'),
                ]);
            }

            $refundAmount = $lockedSale->receivedAmountInMinorUnits();
            if ($refundAmount > 0 && ! $refundMethod) {
                throw ValidationException::withMessages([
                    'refund_method' => __('validation.required', ['attribute' => __('ui.sales.refund_method')]),
                ]);
            }

            $convertedBookings = Booking::query()
                ->where('converted_sale_id', $lockedSale->id)
                ->where('status', 'converted')
                ->lockForUpdate()
                ->get();

            foreach ($convertedBookings as $booking) {
                $tokenReceived = $booking->tokenReceivedAmountInMinorUnits();
                if ($tokenReceived > 0) {
                    $this->payments->recordBookingRefund(
                        $booking,
                        $tokenReceived,
                        $refundMethod,
                        $cancelledAt,
                        $reference,
                        $reason,
                        $cancelledBy,
                    );
                }

                $booking->update([
                    'status' => 'cancelled',
                    'token_resolution' => $tokenReceived > 0 ? 'refunded' : null,
                    'token_resolution_reason' => $tokenReceived > 0 ? $reason : null,
                    'token_resolved_by' => $tokenReceived > 0 ? $cancelledBy : null,
                    'token_resolved_at' => $tokenReceived > 0 ? $cancelledAt->copy()->utc() : null,
                    'cancellation_reason' => $reason,
                    'cancelled_by' => $cancelledBy,
                    'cancelled_at' => $cancelledAt->copy()->utc(),
                ]);
            }

            $salePaymentRefund = $lockedSale->receivedAmountInMinorUnits();
            if ($salePaymentRefund > 0) {
                $this->payments->recordSaleRefund(
                    $lockedSale,
                    $salePaymentRefund,
                    $refundMethod,
                    $cancelledAt,
                    $reference,
                    $reason,
                    $cancelledBy,
                );
            }

            $lockedSale->update([
                'status' => 'cancelled',
                'cancelled_at' => $cancelledAt->copy()->utc(),
                'cancelled_by' => $cancelledBy,
                'cancellation_reason' => $reason,
            ]);

            $vehicle->restore();
            $vehicle->setStatusChangeContext($cancelledAt, 'sale', $lockedSale->id);
            $vehicle->status = 'available';
            $vehicle->save();

            return $lockedSale->fresh();
        });
    }
}
