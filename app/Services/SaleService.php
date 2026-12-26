<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SaleService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function cancel(
        Sale $sale,
        ?string $refundMethod,
        Carbon $cancelledAt,
        ?string $refundAmount,
        string $reason,
        ?int $cancelledBy
    ): Sale {
        return DB::transaction(function () use ($sale, $refundMethod, $cancelledAt, $refundAmount, $reason, $cancelledBy) {
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($lockedSale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'sale' => __('ui.sales.already_cancelled'),
                ]);
            }

            $vehicleIds = $lockedSale->vehicleIdsInTransaction();
            $vehicles = Vehicle::withTrashed()
                ->whereIn('id', $vehicleIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($vehicleIds as $vehicleId) {
                $vehicle = $vehicles->get($vehicleId);
                if (! $vehicle || $vehicle->status !== 'sold') {
                    throw ValidationException::withMessages([
                        'sale' => __('ui.sales.vehicle_status_changed'),
                    ]);
                }
            }

            $availableRefund = $lockedSale->refundableBalanceInMinorUnits();
            $remainingRefund = $availableRefund > 0
                ? $this->parseRefundAmount($refundAmount, $availableRefund, 'refund_amount')
                : 0;

            if ($remainingRefund > 0 && ! $refundMethod) {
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
                $tokenReceived = $booking->refundableBalanceInMinorUnits();
                $chunk = min($remainingRefund, $tokenReceived);
                if ($chunk > 0) {
                    $this->payments->recordBookingRefund(
                        $booking,
                        $chunk,
                        $refundMethod,
                        $cancelledAt,
                        null,
                        $reason,
                        $cancelledBy,
                    );
                    $remainingRefund -= $chunk;
                }

                $bookingTokenRemaining = $tokenReceived - $chunk;
                $booking->unsetRelation('payments');
                $booking->update([
                    'status' => 'cancelled',
                    'token_resolution' => $chunk > 0
                        ? ($bookingTokenRemaining === 0 ? 'refunded' : 'partial')
                        : null,
                    'token_resolution_reason' => $chunk > 0 ? $reason : null,
                    'token_resolved_by' => $chunk > 0 ? $cancelledBy : null,
                    'token_resolved_at' => $chunk > 0 ? $cancelledAt->copy()->utc() : null,
                    'cancellation_reason' => $reason,
                    'cancelled_by' => $cancelledBy,
                    'cancelled_at' => $cancelledAt->copy()->utc(),
                ]);
            }

            $lockedSale->unsetRelation('bookings')->unsetRelation('payments');
            $salePaymentRefund = min($remainingRefund, $lockedSale->refundableBalanceInMinorUnits());
            if ($salePaymentRefund > 0) {
                $this->payments->recordSaleRefund(
                    $lockedSale,
                    $salePaymentRefund,
                    $refundMethod,
                    $cancelledAt,
                    null,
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

            foreach ($vehicles as $vehicle) {
                $vehicle->restore();
                $vehicle->setStatusChangeContext($cancelledAt, 'sale', $lockedSale->id);
                $vehicle->status = 'available';
                $vehicle->save();
            }

            return $lockedSale->fresh();
        });
    }

    public function issueRefund(
        Sale $sale,
        string $amount,
        string $method,
        ?string $reason,
        Carbon $refundedAt,
        ?int $createdBy
    ): Sale {
        return DB::transaction(function () use ($sale, $amount, $method, $reason, $refundedAt, $createdBy) {
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $lockedSale->unsetRelation('bookings')->unsetRelation('payments');

            if ($lockedSale->status !== 'cancelled') {
                throw ValidationException::withMessages([
                    'sale' => __('ui.sales.refund_not_available'),
                ]);
            }

            $refundMinor = $this->parseRefundAmount($amount, $lockedSale->refundableBalanceInMinorUnits(), 'amount');
            $this->payments->recordSaleRefund(
                $lockedSale,
                $refundMinor,
                $method,
                $refundedAt,
                null,
                $reason,
                $createdBy,
            );

            return $lockedSale->fresh();
        });
    }

    private function parseRefundAmount(?string $amount, int $available, string $field): int
    {
        $raw = trim((string) ($amount ?? ''));
        if ($raw === '') {
            return $available;
        }

        try {
            $minor = Money::toMinorUnits($raw);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                $field => __('ui.sales.invalid_refund_amount'),
            ]);
        }

        if ($minor <= 0 || $minor > $available) {
            throw ValidationException::withMessages([
                $field => __('ui.sales.refund_exceeds_balance', [
                    'amount' => Money::fromMinorUnits($available),
                ]),
            ]);
        }

        return $minor;
    }
}
