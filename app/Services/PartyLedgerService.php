<?php

namespace App\Services;

use App\Models\Setting;

use App\Models\Booking;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Support\Money;
use Illuminate\Support\Carbon;

class PartyLedgerService
{
    /**
     * Build a chronological double-sided ledger statement (debits, credits, running balance)
     * for a customer, supplier, or dual-role party.
     */
    public function build(Party $party, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $entries = collect();

        if ($party->is_supplier) {
            Purchase::query()
                ->where('party_id', $party->id)
                ->with(['vehicle:id,title,registration_number', 'items.vehicle:id,title'])
                ->when($from, fn ($q) => $q->where('purchased_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('purchased_at', '<=', $to))
                ->get()
                ->each(function (Purchase $purchase) use ($entries) {
                    $entries->push([
                        'date' => $purchase->purchased_at?->copy()->utc(),
                        'date_display' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                        'type' => 'purchase',
                        'reference' => $purchase->invoice_number,
                        'description' => trim('Vehicle Purchase: ' . $purchase->lineItems()->pluck('vehicle.title')->filter()->implode(', ')),
                        'debit' => 0,
                        'credit' => Money::toMinorUnits((string) $purchase->total_amount),
                        'url' => route('purchases.show', $purchase),
                    ]);
                });
        }

        if ($party->is_customer) {
            Sale::query()
                ->where('party_id', $party->id)
                ->where('status', 'completed')
                ->with(['vehicle:id,title,registration_number', 'items.vehicle:id,title'])
                ->when($from, fn ($q) => $q->where('sold_at', '>=', $from))
                ->when($to, fn ($q) => $q->where('sold_at', '<=', $to))
                ->get()
                ->each(function (Sale $sale) use ($entries) {
                    $entries->push([
                        'date' => $sale->sold_at?->copy()->utc(),
                        'date_display' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                        'type' => 'sale',
                        'reference' => $sale->invoice_number,
                        'description' => trim('Vehicle Sale: ' . $sale->lineItems()->pluck('vehicle.title')->filter()->implode(', ')),
                        'debit' => Money::toMinorUnits((string) $sale->total_amount),
                        'credit' => 0,
                        'url' => route('sales.show', $sale),
                    ]);
                });
        }

        Payment::query()
            ->where('party_id', $party->id)
            ->with('vehicle:id,title,registration_number')
            ->when($from, fn ($q) => $q->where('paid_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('paid_at', '<=', $to))
            ->get()
            ->each(function (Payment $payment) use ($entries) {
                $amount = Money::toMinorUnits((string) $payment->amount);
                $isIn = $payment->direction === 'in';

                $entries->push([
                    'date' => $payment->paid_at?->copy()->utc(),
                    'date_display' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                    'type' => $payment->payment_type,
                    'reference' => $payment->payment_number,
                    'description' => trim(str_replace('_', ' ', ucwords($payment->payment_type, '_')) . ($payment->reference ? " ({$payment->reference})" : '')),
                    'debit' => $isIn ? 0 : $amount,
                    'credit' => $isIn ? $amount : 0,
                    'url' => route('payments.receipt', $payment),
                ]);
            });

        $sorted = $entries->sortBy(fn (array $row) => $row['date']?->timestamp ?? 0)->values();

        $running = 0;
        $totalDebit = 0;
        $totalCredit = 0;

        $rows = $sorted->map(function (array $row) use (&$running, &$totalDebit, &$totalCredit) {
            $totalDebit += $row['debit'];
            $totalCredit += $row['credit'];
            $running += ($row['debit'] - $row['credit']);

            return [
                'date_display' => $row['date_display'],
                'type' => $row['type'],
                'reference' => $row['reference'],
                'description' => $row['description'],
                'debit' => Money::fromMinorUnits($row['debit']),
                'credit' => Money::fromMinorUnits($row['credit']),
                'balance' => Money::fromMinorUnits($running),
                'url' => $row['url'],
            ];
        })->all();

        return [
            'rows' => $rows,
            'totals' => [
                'debit' => Money::fromMinorUnits($totalDebit),
                'credit' => Money::fromMinorUnits($totalCredit),
                'net_balance' => Money::fromMinorUnits($running),
                'label' => $running > 0 ? 'receivable' : ($running < 0 ? 'payable' : 'settled'),
            ],
        ];
    }
}
