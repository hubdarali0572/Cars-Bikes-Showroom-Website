<?php

namespace App\Services;

use App\Models\Setting;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function recordBookingToken(
        Booking $booking,
        string $amount,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($booking, $amount, $method, $paidAt, $reference, $notes, $createdBy) {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $amountInMinorUnits = Money::toMinorUnits($amount);

            if ($lockedBooking->status !== 'active'
                || $amountInMinorUnits <= 0
                || $amountInMinorUnits !== Money::toMinorUnits($lockedBooking->token_amount)
                || $lockedBooking->payments()->exists()) {
                throw ValidationException::withMessages([
                    'token_amount' => __('ui.bookings.invalid_token_payment'),
                ]);
            }

            return $this->createLedgerPayment(
                $lockedBooking,
                'booking_token',
                'in',
                $lockedBooking->party_id,
                $lockedBooking->vehicle_id,
                $amountInMinorUnits,
                $method,
                $paidAt,
                $reference,
                $notes,
                $createdBy,
            );
        });
    }

    public function recordBookingRefund(
        Booking $booking,
        int $amountInMinorUnits,
        string $method,
        Carbon $refundedAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($booking, $amountInMinorUnits, $method, $refundedAt, $reference, $notes, $createdBy) {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $lockedBooking->unsetRelation('payments');
            $remainingToken = $lockedBooking->refundableBalanceInMinorUnits();

            if (! in_array($lockedBooking->status, ['active', 'expired', 'converted', 'cancelled'], true)
                || $lockedBooking->token_resolution === 'retained'
                || $amountInMinorUnits <= 0
                || $amountInMinorUnits > $remainingToken) {
                throw ValidationException::withMessages([
                    'refund_amount' => __('ui.bookings.invalid_token_refund'),
                ]);
            }

            return $this->createLedgerPayment(
                $lockedBooking,
                'booking_refund',
                'out',
                $lockedBooking->party_id,
                $lockedBooking->vehicle_id,
                $amountInMinorUnits,
                $method,
                $refundedAt,
                null,
                $notes,
                $createdBy,
                null,
                null,
                true,
            );
        });
    }

    public function recordPurchasePayment(
        Purchase $purchase,
        string $amount,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($purchase, $amount, $method, $paidAt, $reference, $notes, $createdBy) {
            $lockedPurchase = Purchase::query()
                ->whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            $amountInMinorUnits = Money::toMinorUnits($amount);
            if ($amountInMinorUnits <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.positive'),
                ]);
            }

            if ($amountInMinorUnits > $lockedPurchase->dueAmountInMinorUnits()) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.exceeds_due'),
                ]);
            }

            return $this->createLedgerPayment(
                $lockedPurchase,
                'purchase',
                'out',
                $lockedPurchase->party_id,
                $lockedPurchase->vehicle_id,
                $amountInMinorUnits,
                $method,
                $paidAt,
                $reference,
                $notes,
                $createdBy,
            );
        });
    }

    public function recordSalePayment(
        Sale $sale,
        string $amount,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($sale, $amount, $method, $paidAt, $reference, $notes, $createdBy) {
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($lockedSale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'amount' => __('ui.sales.already_cancelled'),
                ]);
            }

            $amountInMinorUnits = Money::toMinorUnits($amount);
            if ($amountInMinorUnits <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.positive'),
                ]);
            }
            if ($amountInMinorUnits > $lockedSale->dueAmountInMinorUnits()) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.exceeds_due'),
                ]);
            }

            return $this->createLedgerPayment(
                $lockedSale,
                'sale',
                'in',
                $lockedSale->party_id,
                $lockedSale->vehicle_id,
                $amountInMinorUnits,
                $method,
                $paidAt,
                $reference,
                $notes,
                $createdBy,
            );
        });
    }

    public function recordSaleRefund(
        Sale $sale,
        int $amountInMinorUnits,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($sale, $amountInMinorUnits, $method, $paidAt, $reference, $notes, $createdBy) {
            $lockedSale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedSale->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'sale' => __('ui.sales.already_cancelled'),
                ]);
            }
            if ($amountInMinorUnits <= 0 || $amountInMinorUnits > $lockedSale->refundableBalanceInMinorUnits()) {
                throw ValidationException::withMessages([
                    'refund_amount' => __('ui.sales.invalid_refund'),
                ]);
            }

            return $this->createLedgerPayment(
                $lockedSale,
                'sale_refund',
                'out',
                $lockedSale->party_id,
                $lockedSale->vehicle_id,
                $amountInMinorUnits,
                $method,
                $paidAt,
                null,
                $notes,
                $createdBy,
                null,
                null,
                true,
            );
        });
    }

    public function recordExpensePayment(
        Expense $expense,
        string $amount,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($expense, $amount, $method, $paidAt, $reference, $notes, $createdBy) {
            $lockedExpense = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            $amountInMinorUnits = Money::toMinorUnits($amount);
            if ($amountInMinorUnits <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.positive'),
                ]);
            }
            if ($amountInMinorUnits > $lockedExpense->dueAmountInMinorUnits()) {
                throw ValidationException::withMessages([
                    'amount' => __('validation.custom.payment.exceeds_due'),
                ]);
            }

            $categoryType = $lockedExpense->category()->value('type');
            if (! in_array($categoryType, ExpenseCategory::TYPES, true)
                || ($categoryType === 'vehicle' && ! $lockedExpense->vehicle_id)
                || ($categoryType === 'general' && $lockedExpense->vehicle_id)) {
                throw ValidationException::withMessages([
                    'expense' => __('ui.expenses.invalid_category_type'),
                ]);
            }

            $paymentType = $categoryType === 'vehicle' ? 'expense_vehicle' : 'expense_general';

            return $this->createLedgerPayment(
                $lockedExpense,
                $paymentType,
                'out',
                null,
                $lockedExpense->vehicle_id,
                $amountInMinorUnits,
                $method,
                $paidAt,
                $reference,
                $notes ?? $lockedExpense->description,
                $createdBy,
            );
        });
    }

    public function reversePayment(
        Payment $payment,
        string $amount,
        string $method,
        Carbon $reversedAt,
        ?string $reference,
        string $reason,
        ?int $createdBy
    ): Payment {
        return DB::transaction(function () use ($payment, $amount, $method, $reversedAt, $reference, $reason, $createdBy) {
            $original = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $reversalTypes = [
                'purchase' => ['original_direction' => 'out', 'type' => 'purchase_reversal', 'direction' => 'in'],
                'sale' => ['original_direction' => 'in', 'type' => 'sale_reversal', 'direction' => 'out'],
                'sale_refund' => ['original_direction' => 'out', 'type' => 'sale_refund_reversal', 'direction' => 'in'],
                'expense_vehicle' => ['original_direction' => 'out', 'type' => 'expense_vehicle_reversal', 'direction' => 'in'],
                'expense_general' => ['original_direction' => 'out', 'type' => 'expense_general_reversal', 'direction' => 'in'],
            ];
            $reversal = $reversalTypes[$original->payment_type] ?? null;

            if (! $reversal || $original->direction !== $reversal['original_direction']) {
                throw ValidationException::withMessages([
                    'payment' => __('ui.payments.not_reversible'),
                ]);
            }

            $payable = $original->payable;
            $validPayable = match ($original->payment_type) {
                'purchase' => $payable instanceof Purchase,
                'sale', 'sale_refund' => $payable instanceof Sale,
                'expense_vehicle', 'expense_general' => $payable instanceof Expense,
                default => false,
            };
            if (! $validPayable) {
                throw ValidationException::withMessages([
                    'payment' => __('ui.payments.not_reversible'),
                ]);
            }
            if ($payable instanceof Sale) {
                $payable = Sale::query()->whereKey($payable->id)->lockForUpdate()->firstOrFail();
            } elseif ($payable instanceof Expense) {
                $payable = Expense::query()->whereKey($payable->id)->lockForUpdate()->firstOrFail();
            }
            if ($payable instanceof Expense) {
                $expectedCategoryType = $original->payment_type === 'expense_vehicle' ? 'vehicle' : 'general';
                if ($payable->category()->value('type') !== $expectedCategoryType) {
                    throw ValidationException::withMessages([
                        'payment' => __('ui.payments.not_reversible'),
                    ]);
                }
            }
            if ($payable instanceof Sale && $payable->status !== 'completed') {
                throw ValidationException::withMessages([
                    'payment' => __('ui.payments.cancelled_sale'),
                ]);
            }

            $amountInMinorUnits = Money::toMinorUnits($amount);
            $originalAmount = Money::toMinorUnits($original->amount);
            $alreadyReversed = Payment::query()
                ->where('reverses_payment_id', $original->id)
                ->lockForUpdate()
                ->get()
                ->sum(fn (Payment $reversalPayment) => Money::toMinorUnits($reversalPayment->amount));
            $remainingReversible = $originalAmount - $alreadyReversed;

            if ($amountInMinorUnits <= 0 || $amountInMinorUnits > $remainingReversible) {
                throw ValidationException::withMessages([
                    'amount' => __('ui.payments.exceeds_reversible_amount'),
                ]);
            }

            if ($payable instanceof Sale && $original->payment_type === 'sale') {
                $payable->unsetRelation('payments');
                if ($amountInMinorUnits > max(0, $payable->receivedAmountInMinorUnits())) {
                    throw ValidationException::withMessages([
                        'amount' => __('ui.payments.exceeds_reversible_amount'),
                    ]);
                }
            }

            return $this->createLedgerPayment(
                $payable,
                $reversal['type'],
                $reversal['direction'],
                $original->party_id,
                $original->vehicle_id,
                $amountInMinorUnits,
                $method,
                $reversedAt,
                $reference,
                $reason,
                $createdBy,
                $original->id,
                $reason,
            );
        });
    }

    private function createLedgerPayment(
        Model $payable,
        string $paymentType,
        string $direction,
        ?int $partyId,
        ?int $vehicleId,
        int $amountInMinorUnits,
        string $method,
        Carbon $paidAt,
        ?string $reference,
        ?string $notes,
        ?int $createdBy,
        ?int $reversesPaymentId = null,
        ?string $reversalReason = null,
        bool $generateRefundReference = false
    ): Payment {
        $payment = Payment::create([
            'payment_number' => null,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'reverses_payment_id' => $reversesPaymentId,
            'payment_type' => $paymentType,
            'direction' => $direction,
            'party_id' => $partyId,
            'vehicle_id' => $vehicleId,
            'amount' => Money::fromMinorUnits($amountInMinorUnits),
            'method' => $method,
            'reference' => $reference,
            'notes' => $notes,
            'reversal_reason' => $reversalReason,
            'paid_at' => $paidAt->copy()->utc(),
            'created_by' => $createdBy,
        ]);

        $payment->payment_number = Setting::referenceNumber('payment', $paidAt, $payment->id);
        if ($generateRefundReference) {
            $payment->reference = $this->generateRefundReference($paidAt, $payment->id);
        }
        $payment->save();

        return $payment;
    }

    private function generateRefundReference(Carbon $refundedAt, int $paymentId): string
    {
        $base = Setting::referenceNumber('refund', $refundedAt, $paymentId);
        $reference = $base;
        $suffix = 1;

        while (Payment::query()->where('reference', $reference)->exists()) {
            $reference = $base.'-'.$suffix++;
        }

        return $reference;
    }
}
