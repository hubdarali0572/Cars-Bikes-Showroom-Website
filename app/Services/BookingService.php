<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Party;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function expireDueBookings(): void
    {
        $bookingIds = Booking::query()
            ->where('status', 'active')
            ->where('expires_at', '<=', now()->utc())
            ->orderBy('id')
            ->pluck('id');

        foreach ($bookingIds as $bookingId) {
            $vehicleId = Booking::query()->whereKey($bookingId)->value('vehicle_id');
            if (! $vehicleId) {
                continue;
            }

            DB::transaction(function () use ($bookingId, $vehicleId) {
                $vehicle = Vehicle::withTrashed()->whereKey($vehicleId)->lockForUpdate()->first();
                $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->first();

                if (! $vehicle || ! $booking || $booking->status !== 'active' || $booking->expires_at->isFuture()) {
                    return;
                }

                $tokenReceived = $booking->tokenReceivedAmountInMinorUnits();
                $booking->update([
                    'status' => 'expired',
                    'token_resolution' => $tokenReceived > 0 ? 'pending' : null,
                ]);

                $this->synchronizeVehicleStatus($vehicle, $booking->expires_at, $booking->id);
            });
        }
    }

    public function create(
        int $vehicleId,
        int $customerId,
        Carbon $bookedAt,
        Carbon $expiresAt,
        string $tokenAmount,
        string $paymentMethod,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Booking {
        if ($expiresAt->copy()->utc()->lte(now()->utc())) {
            throw ValidationException::withMessages([
                'expires_at' => __('ui.bookings.expiry_must_be_future'),
            ]);
        }

        return DB::transaction(function () use (
            $vehicleId,
            $customerId,
            $bookedAt,
            $expiresAt,
            $tokenAmount,
            $paymentMethod,
            $reference,
            $notes,
            $createdBy
        ) {
            $vehicle = Vehicle::query()->whereKey($vehicleId)->lockForUpdate()->firstOrFail();
            if ($vehicle->status !== 'available'
                || $this->hasActiveBookingForVehicle($vehicle->id)
                || Sale::query()->where('vehicle_id', $vehicle->id)->where('status', 'completed')->exists()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('ui.bookings.vehicle_not_available'),
                ]);
            }

            $customer = Party::customers()->whereKey($customerId)->lockForUpdate()->firstOrFail();
            $booking = Booking::create([
                'booking_number' => null,
                'vehicle_id' => $vehicle->id,
                'party_id' => $customer->id,
                'created_by' => $createdBy,
                'booked_at' => $bookedAt->copy()->utc(),
                'expires_at' => $expiresAt->copy()->utc(),
                'token_amount' => Money::fromMinorUnits(Money::toMinorUnits($tokenAmount)),
                'status' => 'active',
                'notes' => $notes,
            ]);

            $booking->booking_number = 'BOK-'.$bookedAt->copy()
                ->timezone('Asia/Karachi')
                ->format('Ymd').'-'.str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT);
            $booking->save();

            $vehicle->setStatusChangeContext($bookedAt, 'booking', $booking->id);
            $vehicle->status = 'booked';
            $vehicle->save();

            $this->payments->recordBookingToken(
                $booking,
                $tokenAmount,
                $paymentMethod,
                $bookedAt,
                $reference,
                __('ui.bookings.token_payment_note'),
                $createdBy,
            );

            return $booking;
        });
    }

    public function cancel(
        Booking $booking,
        string $reason,
        ?string $refundMethod,
        ?string $reference,
        Carbon $cancelledAt,
        ?int $cancelledBy
    ): Booking {
        return DB::transaction(function () use ($booking, $reason, $refundMethod, $reference, $cancelledAt, $cancelledBy) {
            $vehicle = Vehicle::withTrashed()->whereKey($booking->vehicle_id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== 'active' || $lockedBooking->expires_at->lte($cancelledAt->copy()->utc())) {
                throw ValidationException::withMessages([
                    'booking' => __('ui.bookings.not_cancellable'),
                ]);
            }

            $tokenReceived = $lockedBooking->tokenReceivedAmountInMinorUnits();
            if ($tokenReceived > 0 && ! $refundMethod) {
                throw ValidationException::withMessages([
                    'refund_method' => __('validation.required', ['attribute' => __('ui.bookings.refund_method')]),
                ]);
            }

            if ($tokenReceived > 0) {
                $this->payments->recordBookingRefund(
                    $lockedBooking,
                    $tokenReceived,
                    $refundMethod,
                    $cancelledAt,
                    $reference,
                    $reason,
                    $cancelledBy,
                );
            }

            $lockedBooking->update([
                'status' => 'cancelled',
                'token_resolution' => $tokenReceived > 0 ? 'refunded' : null,
                'token_resolution_reason' => $tokenReceived > 0 ? $reason : null,
                'token_resolved_by' => $tokenReceived > 0 ? $cancelledBy : null,
                'token_resolved_at' => $tokenReceived > 0 ? $cancelledAt->copy()->utc() : null,
                'cancellation_reason' => $reason,
                'cancelled_by' => $cancelledBy,
                'cancelled_at' => $cancelledAt->copy()->utc(),
            ]);

            $this->synchronizeVehicleStatus($vehicle, $cancelledAt, $lockedBooking->id);

            return $lockedBooking->fresh();
        });
    }

    public function resolveExpiredToken(
        Booking $booking,
        string $resolution,
        ?string $method,
        ?string $reference,
        string $reason,
        Carbon $resolvedAt,
        ?int $resolvedBy
    ): Booking {
        return DB::transaction(function () use ($booking, $resolution, $method, $reference, $reason, $resolvedAt, $resolvedBy) {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== 'expired' || $lockedBooking->token_resolution !== 'pending') {
                throw ValidationException::withMessages([
                    'booking' => __('ui.bookings.token_already_resolved'),
                ]);
            }

            $tokenReceived = $lockedBooking->tokenReceivedAmountInMinorUnits();
            if ($resolution === 'refund') {
                if (! $method || $tokenReceived <= 0) {
                    throw ValidationException::withMessages([
                        'refund_method' => __('ui.bookings.invalid_token_refund'),
                    ]);
                }

                $this->payments->recordBookingRefund(
                    $lockedBooking,
                    $tokenReceived,
                    $method,
                    $resolvedAt,
                    $reference,
                    $reason,
                    $resolvedBy,
                );
            }

            $lockedBooking->update([
                'token_resolution' => $resolution === 'refund' ? 'refunded' : 'retained',
                'token_resolution_reason' => $reason,
                'token_resolved_by' => $resolvedBy,
                'token_resolved_at' => $resolvedAt->copy()->utc(),
            ]);

            return $lockedBooking->fresh();
        });
    }

    public function lockForSale(int $bookingId, int $vehicleId, int $customerId): Booking
    {
        $booking = Booking::query()->whereKey($bookingId)->lockForUpdate()->firstOrFail();
        if ($booking->status !== 'active'
            || $booking->expires_at->lte(now()->utc())
            || $booking->vehicle_id !== $vehicleId
            || $booking->party_id !== $customerId) {
            throw ValidationException::withMessages([
                'booking_id' => __('ui.bookings.booking_not_convertible'),
            ]);
        }

        return $booking;
    }

    public function markConverted(Booking $booking, Sale $sale): void
    {
        $booking->update([
            'status' => 'converted',
            'converted_sale_id' => $sale->id,
        ]);
    }

    public function hasActiveBookingForVehicle(int $vehicleId): bool
    {
        return Booking::query()
            ->where('vehicle_id', $vehicleId)
            ->where('status', 'active')
            ->where('expires_at', '>', now()->utc())
            ->exists();
    }

    private function synchronizeVehicleStatus(Vehicle $vehicle, Carbon $changedAt, int $bookingId): void
    {
        if (Sale::query()->where('vehicle_id', $vehicle->id)->where('status', 'completed')->exists()) {
            $status = 'sold';
        } elseif ($this->hasActiveBookingForVehicle($vehicle->id)) {
            $status = 'booked';
        } else {
            $status = 'available';
        }

        if ($vehicle->status !== $status) {
            $vehicle->setStatusChangeContext($changedAt, 'booking', $bookingId);
            $vehicle->status = $status;
            $vehicle->save();
        }
    }
}
