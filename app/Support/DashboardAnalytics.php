<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\WorkshopJob;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Date-wise dashboard analytics built entirely from real database records.
 * Every amount is returned as a decimal string in major units.
 *
 * Accounting basis:
 * - Vehicle sales revenue is the full completed sale invoice total, recognised once on sold_at.
 * - Booking tokens are customer deposits (liabilities) until converted into a sale invoice,
 *   refunded, or forfeited as permitted cancellation income.
 * - Sold-vehicle purchase cost is deducted once, only for vehicles with a completed sale.
 * - Workshop revenue is recognised on job completion; unpaid invoices are receivables.
 * - Refunds are cash outflows, never revenue and never operating expenses.
 */
class DashboardAnalytics
{
    private const NON_REVENUE_INCOMING_PAYMENT_TYPES = [
        'sale',
        'booking_token',
        'sale_refund_reversal',
        'purchase_reversal',
        'expense_vehicle_reversal',
        'expense_general_reversal',
    ];

    private const CUSTOMER_REFUND_PAYMENT_TYPES = [
        'booking_refund',
        'sale_refund',
        'sale_reversal',
    ];

    private string $timezone;

    private Carbon $today;

    private string $period = 'monthly';

    private Carbon $start;

    private Carbon $end;

    private array $filters;

    private ?array $records = null;

    public function __construct(array $filters = [])
    {
        $this->timezone = Setting::timezone();
        $this->today = Carbon::now($this->timezone)->startOfDay();
        $this->filters = $filters;
        $this->resolvePeriod();
    }

    public function period(): array
    {
        return [
            'period' => $this->period,
            'week' => $this->filters['week'] ?? sprintf('%04d-W%02d', $this->today->isoWeekYear, $this->today->isoWeek),
            'month' => $this->start->copy()->format('Y-m'),
            'year' => (int) $this->start->copy()->format('Y'),
            'from' => $this->start->copy()->format('Y-m-d'),
            'to' => $this->end->copy()->format('Y-m-d'),
            'display_from' => $this->start->copy()->format('d-m-Y'),
            'display_to' => $this->end->copy()->format('d-m-Y'),
            'chart_view' => $this->filters['chart_view'] ?? ($this->period === 'weekly' ? 'weekly' : 'monthly'),
        ];
    }

    public function build(array $canView): array
    {
        $records = $this->records();
        $current = $this->summarize($this->start, $this->end, $records);
        [$previousStart, $previousEnd] = $this->previousRange();
        $previous = $this->summarize($previousStart, $previousEnd, $records);

        $anchored = [
            'weekly' => $this->weekRange($this->today),
            'monthly' => $this->monthRange($this->today->format('Y-m')),
            'yearly' => $this->yearRange($this->today->year),
        ];
        $periodMetrics = [];
        foreach ($anchored as $key => [$from, $to]) {
            $periodMetrics[$key] = $this->summarize($from, $to, $records)['metrics'];
        }

        $metrics = $current['metrics'];
        $prevMetrics = $previous['metrics'];

        $kpis = [
            'revenue' => [
                'value' => $metrics['total_income'],
                'change' => $this->percentChange($metrics['total_income'], $prevMetrics['total_income']),
                'periods' => [
                    'weekly' => $periodMetrics['weekly']['total_income'],
                    'monthly' => $periodMetrics['monthly']['total_income'],
                    'yearly' => $periodMetrics['yearly']['total_income'],
                ],
            ],
            'sold' => [
                'value' => $metrics['sales_count'],
                'change' => $this->percentChange($metrics['sales_count'], $prevMetrics['sales_count']),
                'periods' => [
                    'weekly' => $periodMetrics['weekly']['sales_count'],
                    'monthly' => $periodMetrics['monthly']['sales_count'],
                    'yearly' => $periodMetrics['yearly']['sales_count'],
                ],
            ],
            'profit' => [
                'value' => $metrics['net_profit'],
                'change' => $this->percentChange($metrics['net_profit'], $prevMetrics['net_profit']),
                'periods' => [
                    'weekly' => $periodMetrics['weekly']['net_profit'],
                    'monthly' => $periodMetrics['monthly']['net_profit'],
                    'yearly' => $periodMetrics['yearly']['net_profit'],
                ],
            ],
            'bookings' => [
                'value' => $metrics['bookings_active'],
                'change' => $this->percentChange($metrics['bookings_active'], $prevMetrics['bookings_active']),
                'periods' => [
                    'weekly' => $periodMetrics['weekly']['bookings_active'],
                    'monthly' => $periodMetrics['monthly']['bookings_active'],
                    'yearly' => $periodMetrics['yearly']['bookings_active'],
                ],
                'pending' => $metrics['bookings_active'],
                'confirmed' => $metrics['bookings_converted'],
                'cancelled' => $metrics['bookings_cancelled'],
            ],
        ];

        return [
            'period' => $this->period(),
            'metrics' => $metrics,
            'financial_cards' => $this->buildFinancialCards($current, $previous),
            'kpis' => $kpis,
            'chart' => $this->buildChart($records),
            'stock' => $this->buildStock($current['metrics']),
            'income_sources' => $this->buildIncomeSources($current['metrics']),
            'recent_deals' => $this->buildRecentDeals($current['data'], $canView),
            'quick_income' => [
                'weekly' => $periodMetrics['weekly']['total_income'],
                'monthly' => $periodMetrics['monthly']['total_income'],
                'yearly' => $periodMetrics['yearly']['total_income'],
            ],
        ];
    }

    private function resolvePeriod(): void
    {
        $period = $this->filters['period'] ?? null;
        if (! $period) {
            foreach (['week', 'month', 'year', 'from', 'to'] as $key) {
                if (! empty($this->filters[$key])) {
                    $period = match ($key) {
                        'week' => 'weekly',
                        'month' => 'monthly',
                        'year' => 'yearly',
                        default => 'custom',
                    };
                    break;
                }
            }
        }
        $this->period = $period ?: 'monthly';

        [$this->start, $this->end] = match ($this->period) {
            'weekly' => $this->weekRange(
                ! empty($this->filters['week'])
                    ? Carbon::now($this->timezone)->setISODate(
                        (int) substr($this->filters['week'], 0, 4),
                        (int) substr($this->filters['week'], 6, 2),
                    )->startOfDay()
                    : $this->today,
            ),
            'yearly' => $this->yearRange((int) ($this->filters['year'] ?? $this->today->year)),
            'custom' => $this->customRange($this->filters['from'] ?? null, $this->filters['to'] ?? null),
            default => $this->monthRange($this->filters['month'] ?? $this->today->format('Y-m')),
        };
    }

    private function weekRange(Carbon $anchor): array
    {
        $start = $anchor->copy()->startOfWeek();
        $end = $start->copy()->endOfWeek()->endOfDay();

        return [$start, $end->greaterThan($this->today->copy()->endOfDay()) ? $this->today->copy()->endOfDay() : $end];
    }

    private function monthRange(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month, $this->timezone)->startOfMonth();
        $end = $start->copy()->endOfMonth()->endOfDay();

        return [$start, $end->greaterThan($this->today->copy()->endOfDay()) ? $this->today->copy()->endOfDay() : $end];
    }

    private function yearRange(int $year): array
    {
        $start = Carbon::createFromDate($year, 1, 1, $this->timezone)->startOfDay();
        $end = Carbon::createFromDate($year, 12, 31, $this->timezone)->endOfDay();

        return [$start, $end->greaterThan($this->today->copy()->endOfDay()) ? $this->today->copy()->endOfDay() : $end];
    }

    private function customRange(?string $from, ?string $to): array
    {
        $start = Carbon::parse($from ?: $this->today->copy()->startOfMonth()->format('Y-m-d'), $this->timezone)->startOfDay();
        $end = Carbon::parse($to ?: $this->today->format('Y-m-d'), $this->timezone)->endOfDay();

        return $end->lessThan($start) ? [$end->copy()->startOfDay(), $start->copy()->endOfDay()] : [$start, $end];
    }

    private function previousRange(): array
    {
        $days = (int) $this->start->diffInDays($this->end) + 1;
        $prevEnd = $this->start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();

        return [$prevStart, $prevEnd];
    }

    /**
     * Load the real ledger once; every window and snapshot is derived from these records.
     */
    private function records(): array
    {
        if ($this->records !== null) {
            return $this->records;
        }

        return $this->records = [
            'payments' => Payment::query()->orderBy('paid_at')->orderBy('id')->get(),
            'sales' => Sale::query()
                ->with([
                    'party',
                    'vehicle.purchase',
                    'vehicle.purchaseItems.purchase',
                    'vehicle.expenses.category',
                    'items.vehicle.purchase',
                    'items.vehicle.purchaseItems.purchase',
                    'items.vehicle.expenses.category',
                    'payments',
                    'bookings.payments',
                ])
                ->get(),
            'bookings' => Booking::query()->with(['party', 'vehicle', 'payments'])->get(),
            'purchases' => Purchase::query()->get(),
            'expenses' => Expense::query()->with('category')->get(),
            'workshop_jobs' => WorkshopJob::query()->get(),
        ];
    }

    /**
     * All figures for one [start, end] window, filtered in UTC to match stored timestamps.
     * Flow figures use actual recognition/event dates; balance figures are snapshots at $end.
     */
    private function summarize(Carbon $start, Carbon $end, array $records): array
    {
        $from = $start->copy()->utc();
        $to = $end->copy()->utc();

        /** @var Collection<int, Payment> $allPayments */
        $allPayments = $records['payments'];
        /** @var Collection<int, Sale> $allSales */
        $allSales = $records['sales'];
        /** @var Collection<int, Booking> $allBookings */
        $allBookings = $records['bookings'];
        /** @var Collection<int, Purchase> $allPurchases */
        $allPurchases = $records['purchases'];
        /** @var Collection<int, Expense> $allExpenses */
        $allExpenses = $records['expenses'];
        /** @var Collection<int, WorkshopJob> $allWorkshopJobs */
        $allWorkshopJobs = $records['workshop_jobs'];

        $payments = $this->inWindow($allPayments, $from, $to, 'paid_at');
        // Expenses are taken strictly from recorded, non-voided expense rows — never inferred
        // from a vehicle's purchase_price or from a sale record.
        $expenses = $this->inWindow(
            $allExpenses->filter(fn (Expense $expense) => $expense->status !== 'voided'),
            $from,
            $to,
            'expense_at',
        );
        $sales = $this->inWindow(
            $allSales->filter(fn (Sale $sale) => $sale->status === 'completed'),
            $from,
            $to,
            'sold_at',
        );
        $purchases = $this->inWindow(
            $allPurchases->filter(fn (Purchase $purchase) => $purchase->status !== 'cancelled'),
            $from,
            $to,
            'purchased_at',
        );

        // 1. Vehicle sales: use agreed sale value (total_amount for cash/full sales,
        // total_amount + markup_amount for installment sales).
        // Each completed sale is counted once; cancelled sales are excluded.
        $settledSales = $sales->filter(fn (Sale $sale) => $this->saleIsSettledAsOf($sale, $to, $allPayments));
        $salesRevenueMinor = $settledSales->sum(fn (Sale $sale) => $this->saleAgreedAmountInMinorUnits($sale));
        $settledVehiclePurchaseCostMinor = $settledSales->sum(fn (Sale $sale) => $this->soldVehiclePurchaseCostInMinorUnits($sale, $to));
        $totalDealValueMinor = $sales->sum(fn (Sale $sale) => $this->saleAgreedAmountInMinorUnits($sale));
        $allSoldVehiclePurchaseCostMinor = $sales->sum(fn (Sale $sale) => $this->soldVehiclePurchaseCostInMinorUnits($sale, $to));

        // Actual cash received from customers during the period for COMPLETED sales only
        // (full cash sales, installment down payments, and received installment payments
        // minus reversals/refunds). Payments belonging to cancelled sales are excluded.
        $completedSaleIds = $allSales
            ->filter(fn (Sale $sale) => $sale->status === 'completed')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $salePaymentsInWindow = $payments->filter(
            fn (Payment $payment) => in_array($payment->payment_type, ['sale', 'sale_reversal', 'sale_refund', 'sale_refund_reversal'], true)
                && in_array($payment->payable_type, ['sale', Sale::class], true)
                && in_array((int) $payment->payable_id, $completedSaleIds, true),
        );
        $actualSaleReceivedMinor = max(0, $salePaymentsInWindow->sum(
            fn (Payment $payment) => $this->minor($payment->amount) * ($payment->direction === 'in' ? 1 : -1),
        ));

        // 2. Workshop: revenue on completion, direct parts/labour costs separated from general expenses.
        $completedJobs = $allWorkshopJobs->filter(fn (WorkshopJob $job) => $this->isInRange($this->workshopCompletedAt($job), $from, $to));
        $workshopRevenueMinor = $completedJobs->sum(fn (WorkshopJob $job) => $this->minor($job->estimated_cost));
        $workshopDirectCostMinor = $expenses->filter(fn (Expense $expense) => $this->isWorkshopDirectExpense($expense))
            ->sum(fn (Expense $expense) => $this->minor($expense->amount));
        $totalExpensesMinor = $expenses->sum(fn (Expense $expense) => $this->minor($expense->amount));
        $generalExpenseMinor = $totalExpensesMinor - $workshopDirectCostMinor;
        $workshopGrossProfitMinor = $workshopRevenueMinor - $workshopDirectCostMinor;

        // 3. Bookings: deposits, conversion adjustments, cancellations, retained income and refunds.
        $activeAdvanceMinor = 0;
        $activeAdvanceCount = 0;
        $workshopAdvanceMinor = 0;
        $workshopAdvanceCount = 0;
        $convertedAmountMinor = 0;
        $convertedCount = 0;
        $cancelledAmountMinor = 0;
        $cancelledCount = 0;
        $cancellationIncomeMinor = 0;
        $cancellationIncomeCount = 0;
        $expiredCount = 0;
        $activeBookingsSnapshot = 0;

        foreach ($allBookings as $booking) {
            $bookedAt = $this->utc($booking->booked_at);
            if (! $bookedAt || $bookedAt->gt($to)) {
                continue;
            }

            $tokens = $this->bookingTokenTotals($booking, $to);
            $status = $this->bookingStatusAsOf($booking, $to);

            if ($status === 'active') {
                $activeBookingsSnapshot++;
                if ($tokens['net'] > 0) {
                    $activeAdvanceMinor += $tokens['net'];
                    $activeAdvanceCount++;
                }
            } elseif ($status === 'expired') {
                $resolution = $booking->token_resolution;
                if ($resolution === 'retained' || $resolution === 'partial') {
                    if ($tokens['net'] > 0) {
                        $recognitionAt = $this->utc($booking->token_resolved_at)
                            ?? $this->utc($booking->expires_at)
                            ?? $tokens['last_refund_at']
                            ?? $bookedAt;
                        if ($this->isInRange($recognitionAt, $from, $to)) {
                            $cancellationIncomeMinor += $tokens['net'];
                            $cancellationIncomeCount++;
                        }
                    }
                } elseif ($tokens['net'] > 0) {
                    // Expired token not yet refunded or forfeited remains customer money held.
                    $activeAdvanceMinor += $tokens['net'];
                    $activeAdvanceCount++;
                }

                if ($this->isInRange($this->utc($booking->expires_at), $from, $to)) {
                    $expiredCount++;
                }
            } elseif ($status === 'converted') {
                $convertedAt = $this->utc($booking->sale?->sold_at)
                    ?? $this->utc($booking->updated_at)
                    ?? $bookedAt;
                if ($this->isInRange($convertedAt, $from, $to)) {
                    if ($booking->sale && $booking->sale->status === 'completed') {
                        $convertedAmountMinor += $tokens['net'];
                    }
                    $convertedCount++;
                }
            } elseif ($status === 'cancelled') {
                $cancelledAt = $this->utc($booking->cancelled_at) ?? $bookedAt;
                if ($this->isInRange($cancelledAt, $from, $to)) {
                    $cancelledAmountMinor += $tokens['in'];
                    $cancelledCount++;
                }

                if ($tokens['net'] > 0) {
                    $recognitionAt = $this->utc($booking->token_resolved_at)
                        ?? $cancelledAt
                        ?? $tokens['last_refund_at']
                        ?? $bookedAt;
                    if ($this->isInRange($recognitionAt, $from, $to)) {
                        $cancellationIncomeMinor += $tokens['net'];
                        $cancellationIncomeCount++;
                    }
                }
            }
        }

        // Workshop advances / unpaid invoices from the workshop ledger, when recorded.
        $workshopReceivableMinor = 0;
        $workshopReceivableCount = 0;
        foreach ($allWorkshopJobs as $job) {
            $completedAt = $this->workshopCompletedAt($job);
            $invoiceMinor = $this->minor($job->estimated_cost);
            if ($completedAt && $completedAt->lte($to)) {
                $workshopLedger = $this->workshopPaymentTotals($job, $to, $allPayments);
                $due = max(0, $invoiceMinor - $workshopLedger['net']);
                $workshopReceivableMinor += $due;
                if ($due > 0) {
                    $workshopReceivableCount++;
                }
            } else {
                $workshopLedger = $this->workshopPaymentTotals($job, $to, $allPayments);
                $advance = max(0, $workshopLedger['net']);
                if ($advance > 0) {
                    $workshopAdvanceMinor += $advance;
                    $workshopAdvanceCount++;
                }
            }
        }

        // 4. Refunds paid (customer cash outflows) and other recognised business income.
        $refundPayments = $payments->filter(
            fn (Payment $payment) => $payment->direction === 'out'
                && in_array($payment->payment_type, self::CUSTOMER_REFUND_PAYMENT_TYPES, true),
        );
        $refundReversalsMinor = $payments
            ->filter(fn (Payment $payment) => $payment->direction === 'in' && $payment->payment_type === 'sale_refund_reversal')
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $refundsPaidMinor = max(0, $refundPayments->sum(fn (Payment $payment) => $this->minor($payment->amount)) - $refundReversalsMinor);

        $otherIncomePayments = $payments->filter(
            fn (Payment $payment) => $payment->direction === 'in'
                && ! in_array($payment->payment_type, self::NON_REVENUE_INCOMING_PAYMENT_TYPES, true),
        );
        $otherIncomeMinor = $otherIncomePayments->sum(fn (Payment $payment) => $this->minor($payment->amount));

        // 5. Receivables as of period end (completed sale invoices + completed workshop invoices).
        $salesReceivableMinor = 0;
        $salesReceivableCount = 0;
        $unsettledSaleLines = [];
        foreach ($allSales as $sale) {
            $soldAt = $this->utc($sale->sold_at);
            if (! $soldAt || $soldAt->gt($to) || ! $this->saleIsCompletedAsOf($sale, $to)) {
                continue;
            }
            $dealMinor = $this->saleAgreedAmountInMinorUnits($sale);
            $receivedMinor = $this->saleReceivedInMinorUnits($sale, $to, $allPayments);
            $due = max(0, $dealMinor - $receivedMinor);
            $salesReceivableMinor += $due;
            if ($due > 0) {
                $salesReceivableCount++;
                $expectedMargin = $dealMinor - $this->soldVehiclePurchaseCostInMinorUnits($sale, $to);
                $unsettledSaleLines[] = sprintf(
                    '%s: deal %s · paid %s · balance %s · expected margin %s',
                    $sale->invoice_number ?: ('Sale #'.$sale->id),
                    $this->displayMoney($dealMinor),
                    $this->displayMoney($receivedMinor),
                    $this->displayMoney($due),
                    $this->displayMoney($expectedMargin),
                );
            }
        }
        $receivableMinor = $salesReceivableMinor + $workshopReceivableMinor;
        $receivableCount = $salesReceivableCount + $workshopReceivableCount;
        $unsettledTooltipExtra = $unsettledSaleLines
            ? ' Pending sale(s): '.implode('; ', array_slice($unsettledSaleLines, 0, 3))
                .(count($unsettledSaleLines) > 3 ? ' (+'.(count($unsettledSaleLines) - 3).' more)' : '').'.'
            : '';

        // 6. Totals.
        // Total Earnings = actual payments received from customers (cash sales, down payments,
        // received installments, converted booking tokens applied to sales) + workshop + cancellation + other income.
        $totalEarningsMinor = $actualSaleReceivedMinor
            + $convertedAmountMinor
            + $workshopRevenueMinor
            + $cancellationIncomeMinor
            + $otherIncomeMinor;

        // Expected Net Profit = agreed sale value (cash + installment incl. markup) − sold vehicle cost
        // + workshop + cancellation + other income − recorded expenses.
        $vehicleGrossProfitMinor = $totalDealValueMinor - $allSoldVehiclePurchaseCostMinor;
        $netProfitMinor = $vehicleGrossProfitMinor
            + $workshopRevenueMinor
            + $cancellationIncomeMinor
            + $otherIncomeMinor
            - $totalExpensesMinor;

        // Realized Net Profit (settled sales only) retained for auditability and tooltip distinction.
        $realizedProfitMinor = ($salesRevenueMinor - $settledVehiclePurchaseCostMinor)
            + $workshopRevenueMinor
            + $cancellationIncomeMinor
            + $otherIncomeMinor
            - $totalExpensesMinor;

        $revenueTransactions = $salePaymentsInWindow->where('direction', 'in')->count()
            + $convertedCount
            + $completedJobs->count()
            + $cancellationIncomeCount
            + $otherIncomePayments->count();

        // Legacy cash-flow breakdown retained for auditability (not used as recognised revenue).
        $cashInMinor = $payments->where('direction', 'in')
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $saleCashMinor = $payments->where('direction', 'in')
            ->filter(fn (Payment $payment) => str_starts_with((string) $payment->payment_type, 'sale'))
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $bookingCashMinor = $payments->where('direction', 'in')
            ->filter(fn (Payment $payment) => str_starts_with((string) $payment->payment_type, 'booking'))
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));

        $vehicles = $this->vehicleStatusCounts($from, $to);

        return [
            'metrics' => [
                'total_income' => Money::fromMinorUnits($totalEarningsMinor),
                'sales_income' => Money::fromMinorUnits($actualSaleReceivedMinor + $convertedAmountMinor),
                'bookings_income' => Money::fromMinorUnits($bookingCashMinor),
                'cash_income' => Money::fromMinorUnits($cashInMinor),
                'other_income' => Money::fromMinorUnits($otherIncomeMinor),
                'cancellation_income' => Money::fromMinorUnits($cancellationIncomeMinor),
                'workshop_revenue' => Money::fromMinorUnits($workshopRevenueMinor),
                'workshop_direct_cost' => Money::fromMinorUnits($workshopDirectCostMinor),
                'workshop_gross_profit' => Money::fromMinorUnits($workshopGrossProfitMinor),
                'total_expenses' => Money::fromMinorUnits($totalExpensesMinor),
                'total_costs_and_expenses' => Money::fromMinorUnits($totalExpensesMinor),
                'general_expenses' => Money::fromMinorUnits($generalExpenseMinor),
                'sales_revenue' => Money::fromMinorUnits($salesRevenueMinor),
                'total_deal_value' => Money::fromMinorUnits($totalDealValueMinor),
                'settled_sales_revenue' => Money::fromMinorUnits($salesRevenueMinor),
                'unsettled_sales_revenue' => Money::fromMinorUnits($totalDealValueMinor - $salesRevenueMinor),
                'unsettled_sales_detail' => $unsettledTooltipExtra,
                'sold_vehicle_purchase_cost' => Money::fromMinorUnits($allSoldVehiclePurchaseCostMinor),
                'vehicle_gross_profit' => Money::fromMinorUnits($vehicleGrossProfitMinor),
                'gross_profit' => Money::fromMinorUnits($netProfitMinor),
                'net_profit' => Money::fromMinorUnits($netProfitMinor),
                'realized_profit' => Money::fromMinorUnits($realizedProfitMinor),
                'total_receivable' => Money::fromMinorUnits($receivableMinor),
                'sales_receivable' => Money::fromMinorUnits($salesReceivableMinor),
                'workshop_receivable' => Money::fromMinorUnits($workshopReceivableMinor),
                'booking_advances' => Money::fromMinorUnits($activeAdvanceMinor),
                'workshop_advances' => Money::fromMinorUnits($workshopAdvanceMinor),
                'converted_bookings_amount' => Money::fromMinorUnits($convertedAmountMinor),
                'cancelled_bookings_amount' => Money::fromMinorUnits($cancelledAmountMinor),
                'refunds_paid' => Money::fromMinorUnits($refundsPaidMinor),
                'purchases_total' => Money::fromMinorUnits(
                    $purchases->sum(fn (Purchase $purchase) => $this->minor($purchase->total_amount)),
                ),
                'sales_count' => $sales->count(),
                'purchases_count' => $purchases->count(),
                'bookings_count' => $allBookings->filter(fn (Booking $booking) => $this->isInRange($this->utc($booking->booked_at), $from, $to))->count(),
                'bookings_active' => $activeBookingsSnapshot,
                'bookings_converted' => $convertedCount,
                'bookings_cancelled' => $cancelledCount,
                'bookings_expired' => $expiredCount,
                'payments_count' => $payments->count(),
                'expenses_count' => $expenses->count(),
                'vehicles_sold' => $vehicles['sold'],
                'vehicles_booked' => $vehicles['booked'],
                'vehicles_available' => $vehicles['available'],
                'vehicles_total' => $vehicles['total'],
            ],
            'counts' => [
                'revenue_transactions' => $revenueTransactions,
                'profit_transactions' => $revenueTransactions + $expenses->count(),
                'sales' => $sales->count(),
                'settled_sales' => $settledSales->count(),
                'unsettled_sales' => $sales->count() - $settledSales->count(),
                'workshop_jobs_completed' => $completedJobs->count(),
                'active_booking_advances' => $activeAdvanceCount,
                'converted_bookings' => $convertedCount,
                'cancelled_bookings' => $cancelledCount,
                'refunds_paid' => $refundPayments->count(),
                'cancellation_income' => $cancellationIncomeCount,
                'expenses' => $expenses->count(),
                'costs_and_expenses' => $expenses->count(),
                'receivables' => $receivableCount,
            ],
            'data' => [
                'payments' => $payments,
                'expenses' => $expenses,
                'sales' => $sales,
                'bookings' => $allBookings->filter(fn (Booking $booking) => $this->isInRange($this->utc($booking->booked_at), $from, $to))->values(),
            ],
        ];
    }

    private function buildFinancialCards(array $current, array $previous): array
    {
        $m = $current['metrics'];
        $p = $previous['metrics'];
        $c = $current['counts'];
        $pc = $previous['counts'];

        $cards = [
            [
                'key' => 'total_revenue',
                'title' => 'Total Earnings',
                'value' => $m['total_income'],
                'previous' => $p['total_income'],
                'count' => $c['revenue_transactions'],
                'previous_count' => $pc['revenue_transactions'],
                'tooltip' => 'Total actual payments received from customers in the period: cash sales, installment down payments, received installment payments, and converted booking tokens (minus reversals/refunds), plus workshop, cancellation, and other income. Pending/unpaid balances are excluded.',
            ],
            [
                'key' => 'net_profit',
                'title' => 'Net Profit',
                'value' => $m['net_profit'],
                'previous' => $p['net_profit'],
                'count' => $c['profit_transactions'],
                'previous_count' => $pc['profit_transactions'],
                'tooltip' => 'Expected profit from completed cash & installment sales (agreed sale price − vehicle purchase cost) + workshop/cancellation/other income − recorded expenses. Realized profit (fully settled sales only): Rs '.number_format((float) $m['realized_profit'], 0).'. Pending installments are not counted in Total Earnings.',
            ],
            [
                'key' => 'vehicle_sales',
                'title' => 'Total Vehicle Sales',
                'value' => $m['total_deal_value'],
                'previous' => $p['total_deal_value'],
                'count' => $c['sales'],
                'previous_count' => $pc['sales'],
                'tooltip' => 'Total agreed sale value of all completed vehicle sales (cash sale prices + installment agreement prices including down payment and markup). Each sold vehicle is counted once; cancelled sales and unsold vehicles are excluded.',
            ],
            [
                'key' => 'customer_receivables',
                'title' => 'Pending Payments',
                'value' => $m['total_receivable'],
                'previous' => $p['total_receivable'],
                'count' => $c['receivables'],
                'previous_count' => $pc['receivables'],
                'tooltip' => 'Total agreed sale amount − total received payments on completed sales (cash & installment), plus unpaid workshop invoices. Cancelled and fully paid transactions are excluded.'.$m['unsettled_sales_detail'],
            ],
            [
                'key' => 'total_expenses',
                'title' => 'Total Expenses',
                'value' => $m['total_expenses'],
                'previous' => $p['total_expenses'],
                'count' => $c['expenses'],
                'previous_count' => $pc['expenses'],
                'tooltip' => 'Recorded active expense records only (general operating + workshop direct costs). Sold-vehicle purchase price is deducted in Net Profit, not listed here.',
            ],
            [
                'key' => 'active_booking_advances',
                'title' => 'Booking Advances',
                'value' => $m['booking_advances'],
                'previous' => $p['booking_advances'],
                'count' => $c['active_booking_advances'],
                'previous_count' => $pc['active_booking_advances'],
                'tooltip' => 'Net customer deposits held on active or unresolved bookings as of period end. These are liabilities, not revenue.',
            ],
            [
                'key' => 'cancelled_bookings',
                'title' => 'Cancelled Bookings',
                'value' => $m['cancelled_bookings_amount'],
                'previous' => $p['cancelled_bookings_amount'],
                'count' => $c['cancelled_bookings'],
                'previous_count' => $pc['cancelled_bookings'],
                'tooltip' => 'Original token amounts of bookings cancelled during the period; removed from active booking advances.',
            ],
            [
                'key' => 'total_refunds_paid',
                'title' => 'Refunds Paid',
                'value' => $m['refunds_paid'],
                'previous' => $p['refunds_paid'],
                'count' => $c['refunds_paid'],
                'previous_count' => $pc['refunds_paid'],
                'tooltip' => 'Cash refunded to customers on cancelled bookings or sales. Cash outflow only — not revenue and not an additional operating expense.',
            ],
            [
                'key' => 'retained_cancellation_income',
                'title' => 'Cancellation Income',
                'value' => $m['cancellation_income'],
                'previous' => $p['cancellation_income'],
                'count' => $c['cancellation_income'],
                'previous_count' => $pc['cancellation_income'],
                'tooltip' => 'Original token − actual refund on cancelled or forfeited bookings, recognized when retention is permitted. Full refunds leave zero retained income.',
            ],
            [
                'key' => 'workshop_revenue',
                'title' => 'Workshop Income',
                'value' => $m['workshop_revenue'],
                'previous' => $p['workshop_revenue'],
                'count' => $c['workshop_jobs_completed'],
                'previous_count' => $pc['workshop_jobs_completed'],
                'tooltip' => 'Service revenue of workshop jobs completed in the period, recognized on completion. Customer advances are not extra revenue when adjusted.',
            ],
         
          
        ];

        return array_map(function (array $card) {
            $card['change'] = $this->percentChange($card['value'], $card['previous']);
            $card['count_change'] = $this->percentChange($card['count'], $card['previous_count']);

            return $card;
        }, $cards);
    }

    private function inWindow(Collection $items, Carbon $from, Carbon $to, string $field): Collection
    {
        return $items->filter(fn ($item) => $this->isInRange($this->utc($item->{$field}), $from, $to))->values();
    }

    private function isInRange(?Carbon $at, Carbon $from, Carbon $to): bool
    {
        return $at !== null && $at->greaterThanOrEqualTo($from) && $at->lessThanOrEqualTo($to);
    }

    private function utc($timestamp): ?Carbon
    {
        return $timestamp ? $timestamp->copy()->utc() : null;
    }

    private function bookingStatusAsOf(Booking $booking, Carbon $asOf): string
    {
        if ($booking->status === 'cancelled' && $booking->cancelled_at && $booking->cancelled_at->copy()->utc()->gt($asOf)) {
            return $booking->converted_sale_id ? 'converted' : 'active';
        }
        if ($booking->status === 'converted' && $booking->sale?->sold_at && $booking->sale->sold_at->copy()->utc()->gt($asOf)) {
            return 'active';
        }
        if ($booking->status === 'expired' && $booking->expires_at && $booking->expires_at->copy()->utc()->gt($asOf)) {
            return 'active';
        }

        return (string) $booking->status;
    }

    private function bookingTokenTotals(Booking $booking, Carbon $asOf): array
    {
        $payments = $booking->relationLoaded('payments')
            ? $booking->getRelation('payments')
            : $booking->payments()->get();
        $in = 0;
        $out = 0;
        $lastRefundAt = null;

        foreach ($payments as $payment) {
            $paidAt = $this->utc($payment->paid_at);
            if (! $paidAt || $paidAt->gt($asOf)) {
                continue;
            }
            $minor = $this->minor($payment->amount);
            if ($payment->direction === 'in' && $payment->payment_type === 'booking_token') {
                $in += $minor;
            } elseif ($payment->direction === 'out' && $payment->payment_type === 'booking_refund') {
                $out += $minor;
                if (! $lastRefundAt || $paidAt->gt($lastRefundAt)) {
                    $lastRefundAt = $paidAt;
                }
            }
        }

        return [
            'in' => $in,
            'out' => $out,
            'net' => max(0, $in - $out),
            'last_refund_at' => $lastRefundAt,
        ];
    }

    private function saleIsCompletedAsOf(Sale $sale, Carbon $asOf): bool
    {
        if ($sale->status === 'completed') {
            return true;
        }

        return $sale->status === 'cancelled'
            && $sale->cancelled_at
            && $sale->cancelled_at->copy()->utc()->gt($asOf);
    }

    private function saleReceivedInMinorUnits(Sale $sale, Carbon $asOf, Collection $allPayments): int
    {
        $salePayments = $allPayments
            ->filter(fn (Payment $payment) => $payment->payable_type === $sale->getMorphClass()
                && $payment->payable_id === $sale->id
                && in_array($payment->payment_type, ['sale', 'sale_refund', 'sale_reversal', 'sale_refund_reversal'], true))
            ->filter(fn (Payment $payment) => $this->isInRange(
                $this->utc($payment->paid_at),
                $this->utc($sale->sold_at) ?? Carbon::create(2000, 1, 1, 0, 0, 0, 'UTC'),
                $asOf,
            ))
            ->sum(fn (Payment $payment) => $this->minor($payment->amount) * ($payment->direction === 'in' ? 1 : -1));

        $bookingTokens = $sale->getRelation('bookings')
            ->filter(fn (Booking $booking) => $booking->status === 'converted')
            ->sum(fn (Booking $booking) => $this->bookingTokenTotals($booking, $asOf)['net']);

        return $salePayments + $bookingTokens;
    }

    private function workshopCompletedAt(WorkshopJob $job): ?Carbon
    {
        if ($job->status !== 'completed') {
            return null;
        }

        // No completed_at column exists: the last update of a completed job is the
        // recognition timestamp, with the job date as fallback for legacy records.
        return $this->utc($job->updated_at)
            ?? ($job->job_date ? Carbon::parse($job->job_date->toDateString(), $this->timezone)->startOfDay()->utc() : null);
    }

    private function isWorkshopDirectExpense(Expense $expense): bool
    {
        $name = strtolower((string) $expense->category?->name);
        foreach (['workshop', 'spare', 'part', 'labour', 'labor'] as $keyword) {
            if (str_contains($name, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function workshopPaymentTotals(WorkshopJob $job, Carbon $asOf, Collection $allPayments): array
    {
        $rows = $allPayments
            ->filter(fn (Payment $payment) => ($payment->payable_type === WorkshopJob::class && $payment->payable_id === $job->id)
                || str_starts_with((string) $payment->payment_type, 'workshop'))
            ->filter(fn (Payment $payment) => $this->isInRange($this->utc($payment->paid_at), $this->utc($job->job_date), $asOf));

        $in = $rows->where('direction', 'in')->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $out = $rows->where('direction', 'out')->sum(fn (Payment $payment) => $this->minor($payment->amount));

        return ['in' => $in, 'out' => $out, 'net' => $in - $out];
    }

    /**
     * Counts vehicles by their real status, using transaction dates where present
     * and the vehicle's own timestamp otherwise, so bulk-imported stock is included.
     */
    private function vehicleStatusCounts(Carbon $from, Carbon $to): array
    {
        $vehicles = OwnerScope::apply(Vehicle::query())
            ->get(['id', 'status', 'created_at', 'updated_at']);

        $soldAt = collect();
        foreach (Sale::query()->where('status', 'completed')->with('items')->get(['id', 'vehicle_id', 'sold_at']) as $sale) {
            foreach ($sale->vehicleIdsInTransaction() as $vehicleId) {
                $previous = $soldAt->get($vehicleId);
                if (! $previous || $sale->sold_at->gt($previous)) {
                    $soldAt->put($vehicleId, $sale->sold_at);
                }
            }
        }

        $bookedAt = Booking::query()->whereIn('status', ['active', 'converted', 'expired'])
            ->get(['vehicle_id', 'booked_at'])
            ->groupBy('vehicle_id')
            ->map(fn (Collection $rows) => $rows->max('booked_at'));

        $counts = ['available' => 0, 'sold' => 0, 'booked' => 0];

        foreach ($vehicles as $vehicle) {
            $status = $vehicle->status;
            if (! isset($counts[$status])) {
                continue;
            }

            if ($status === 'available') {
                // Snapshot of stock available as of the end of the selected period.
                if ($vehicle->created_at && $vehicle->created_at->copy()->utc()->lessThanOrEqualTo($to)) {
                    $counts['available']++;
                }
                continue;
            }

            $eventAt = $status === 'sold'
                ? ($soldAt->get($vehicle->id) ?? $vehicle->updated_at)
                : ($bookedAt->get($vehicle->id) ?? $vehicle->updated_at);

            if ($eventAt) {
                $eventUtc = $eventAt->copy()->utc();
                if ($eventUtc->greaterThanOrEqualTo($from) && $eventUtc->lessThanOrEqualTo($to)) {
                    $counts[$status]++;
                }
            }
        }

        return $counts + ['total' => array_sum($counts)];
    }

    private function saleAgreedAmountInMinorUnits(Sale $sale): int
    {
        return $sale->grossPayableInMinorUnits();
    }

    private function saleIsSettledAsOf(Sale $sale, Carbon $asOf, Collection $allPayments): bool
    {
        $invoiceMinor = $this->saleAgreedAmountInMinorUnits($sale);

        return $invoiceMinor <= 0
            || $this->saleReceivedInMinorUnits($sale, $asOf, $allPayments) >= $invoiceMinor;
    }

    private function displayMoney(int $minor): string
    {
        $amount = number_format(abs($minor) / 100, $minor % 100 === 0 ? 0 : 2);

        return ($minor < 0 ? '-Rs ' : 'Rs ').$amount;
    }

    /**
     * Cost of the vehicle on a completed sale: its active purchase record total when
     * available, otherwise the vehicle's recorded purchase_price. Deducted once, only
     * for sold vehicles — unsold inventory is never charged to profit.
     */
    private function soldVehiclePurchaseCostInMinorUnits(Sale $sale, Carbon $to): int
    {
        return $sale->lineItems()->sum(function (array $line) use ($to) {
            $vehicle = $line['vehicle'] ?? null;
            if (! $vehicle) {
                return 0;
            }

            $cost = $vehicle->purchaseCostInMinorUnits($to);
            return $cost ?? 0;
        });
    }

    private function buildChart(array $records): array
    {
        return [
            'weekly' => $this->buckets('weekly', $records),
            'monthly' => $this->buckets('monthly', $records),
        ];
    }

    private function buckets(string $view, array $records): array
    {
        $limit = $view === 'weekly' ? 16 : 12;
        $cursor = $view === 'weekly'
            ? $this->start->copy()->startOfWeek()
            : $this->start->copy()->startOfMonth();
        $last = $view === 'weekly'
            ? $this->end->copy()->startOfWeek()
            : $this->end->copy()->startOfMonth();

        $windows = [];
        while ($cursor->lessThanOrEqualTo($last)) {
            $windowEnd = $view === 'weekly'
                ? $cursor->copy()->endOfWeek()->endOfDay()
                : $cursor->copy()->endOfMonth()->endOfDay();
            if ($windowEnd->gt($this->end)) {
                $windowEnd = $this->end->copy();
            }
            $windows[] = [
                'start' => $cursor->copy()->startOfDay(),
                'end' => $windowEnd,
                'label' => $view === 'weekly'
                    ? 'W'.$cursor->isoWeek()
                    : $cursor->format('M'),
                'full_label' => $view === 'weekly'
                    ? 'Week '.$cursor->isoWeek().' · '.$cursor->format('M d')
                    : $cursor->format('M Y'),
            ];
            $cursor = $view === 'weekly' ? $cursor->addWeek() : $cursor->addMonth();
        }

        if (count($windows) > $limit) {
            $windows = array_slice($windows, -$limit);
        }

        return array_map(function (array $window) use ($records) {
            $metrics = $this->summarize($window['start'], $window['end'], $records)['metrics'];

            return [
                'label' => $window['label'],
                'full_label' => $window['full_label'],
                'sales' => $metrics['sales_income'],
                'income' => $metrics['total_income'],
                'expenses' => $metrics['total_costs_and_expenses'],
                'profit' => $metrics['net_profit'],
                'sold' => $metrics['sales_count'],
                'bookings' => $metrics['bookings_count'],
            ];
        }, $windows);
    }

    private function buildStock(array $metrics): array
    {
        $items = [
            ['key' => 'available', 'label' => 'Available', 'count' => $metrics['vehicles_available'], 'color' => 'info'],
            ['key' => 'sold', 'label' => 'Sold', 'count' => $metrics['vehicles_sold'], 'color' => 'primary'],
            ['key' => 'booked', 'label' => 'Booked', 'count' => $metrics['vehicles_booked'], 'color' => 'warning'],
        ];
        $total = array_sum(array_column($items, 'count'));

        return [
            'total' => $total,
            'items' => array_map(function (array $item) use ($total) {
                $item['percent'] = $total > 0 ? round($item['count'] * 100 / $total, 1) : 0;

                return $item;
            }, $items),
        ];
    }

    private function buildIncomeSources(array $metrics): array
    {
        $amounts = [
            'sales' => $this->minor($metrics['sales_income']),
            'workshop' => $this->minor($metrics['workshop_revenue']),
            'other' => $this->minor($metrics['cancellation_income']) + $this->minor($metrics['other_income']),
        ];
        $salesDealMinor = $this->minor($metrics['total_deal_value']);
        $salesCollectedPercent = $salesDealMinor > 0
            ? round($amounts['sales'] * 100 / $salesDealMinor, 1)
            : 0;
        $salesNote = $salesDealMinor > 0
            ? sprintf(
                'Collected %s of %s (%s%%)',
                $this->displayMoney($amounts['sales']),
                $this->displayMoney($salesDealMinor),
                $salesCollectedPercent,
            )
            : null;
        $groups = [
            'sales' => ['label' => 'Vehicle Sales', 'color' => 'primary', 'note' => $salesNote],
            'workshop' => ['label' => 'Workshop', 'color' => 'info', 'note' => null],
            'other' => ['label' => 'Cancellation & Other', 'color' => 'warning', 'note' => null],
        ];
        $total = array_sum($amounts);

        return [
            'total' => Money::fromMinorUnits($total),
            'items' => array_map(function (string $key, array $meta) use ($amounts, $total) {
                $percent = $total > 0 ? round($amounts[$key] * 100 / $total, 1) : 0;

                return [
                    'key' => $key,
                    'label' => $meta['label'],
                    'color' => $meta['color'],
                    'amount' => Money::fromMinorUnits($amounts[$key]),
                    'percent' => $percent,
                    'note' => $meta['note'] ?? null,
                ];
            }, array_keys($groups), array_values($groups)),
        ];
    }

    private function buildRecentDeals(array $data, array $canView): array
    {
        $deals = [];

        if (! empty($canView['total_sales'])) {
            foreach ($data['sales'] as $sale) {
                $dealMinor = $this->saleAgreedAmountInMinorUnits($sale);
                $costMinor = $this->soldVehiclePurchaseCostInMinorUnits($sale, $this->end);
                $profitMinor = $dealMinor - $costMinor;
                $settled = $this->saleIsSettledAsOf($sale, $this->end, $data['payments']);
                $deals[] = [
                    'type' => 'sale',
                    'id' => $sale->id,
                    'reference' => $sale->invoice_number,
                    'customer' => $sale->party?->name ?: '—',
                    'vehicle' => $sale->lineItems()->pluck('vehicle.title')->filter()->implode(', ') ?: '—',
                    'total_deal' => Money::fromMinorUnits($dealMinor),
                    'purchase_cost' => Money::fromMinorUnits($costMinor),
                    'profit' => Money::fromMinorUnits($profitMinor),
                    'profit_display' => ($profitMinor >= 0 ? '+' : '-').'Rs '.number_format(abs($profitMinor) / 100, $profitMinor % 100 === 0 ? 0 : 2),
                    'profit_kind' => $profitMinor > 0 ? 'profit' : ($profitMinor < 0 ? 'loss' : 'break_even'),
                    'profit_note' => 'Agreed sale price − purchase price ('
                        .$this->displayMoney($dealMinor).' − '.$this->displayMoney($costMinor).'). '
                        .($settled ? 'Realized: fully settled.' : 'Expected profit (pending balance remains in Pending Payments).'),
                    'advance_paid' => Money::fromMinorUnits($sale->receivedAmountInMinorUnits()),
                    'remaining_balance' => Money::fromMinorUnits($remainingMinor = $sale->dueAmountInMinorUnits()),
                    'date' => $sale->sold_at?->toISOString(),
                    'status' => $sale->status === 'cancelled'
                        ? 'cancelled'
                        : ($remainingMinor > 0 ? 'pending' : 'completed'),
                ];
            }
        }

        if (! empty($canView['bookings'])) {
            foreach ($data['bookings'] as $booking) {
                $dealMinor = $this->vehicleDealValueInMinorUnits($booking->vehicle, $booking->token_amount);
                $advanceMinor = $booking->tokenReceivedAmountInMinorUnits();
                $deals[] = [
                    'type' => 'booking',
                    'id' => $booking->id,
                    'reference' => $booking->booking_number,
                    'customer' => $booking->party?->name ?: '—',
                    'vehicle' => $booking->vehicle?->title ?: '—',
                    'total_deal' => Money::fromMinorUnits($dealMinor),
                    'purchase_cost' => null,
                    'profit' => null,
                    'profit_display' => null,
                    'profit_kind' => 'pending',
                    'profit_note' => 'Booking token only; profit is calculated when the booking converts to a completed sale.',
                    'advance_paid' => Money::fromMinorUnits($advanceMinor),
                    'remaining_balance' => Money::fromMinorUnits(max(0, $dealMinor - $advanceMinor)),
                    'date' => $booking->booked_at?->toISOString(),
                    'status' => $booking->status,
                ];
            }
        }

        usort($deals, fn (array $a, array $b) => strcmp((string) $b['date'], (string) $a['date']));

        return array_slice($deals, 0, 6);
    }

    private function vehicleDealValueInMinorUnits(?Vehicle $vehicle, $fallback): int
    {
        if (! $vehicle) {
            return $this->minor($fallback);
        }

        $price = $this->minor($vehicle->price);
        if ($price > 0) {
            return $price;
        }

        return $this->minor($vehicle->price_note) ?: $this->minor($fallback);
    }

    private function percentChange($current, $previous): ?float
    {
        if (! is_numeric($current) || ! is_numeric($previous) || (float) $previous === 0.0) {
            return (float) $current > 0 ? null : 0.0;
        }

        return round(((float) $current - (float) $previous) / abs((float) $previous) * 100, 1);
    }

    private function minor($value): int
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '' || strtolower($text) === 'null') {
            return 0;
        }
        $normalized = preg_replace('/[,\sRsPKR₨]/i', '', $text) ?? $text;
        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $normalized)) {
            return 0;
        }

        return (int) round((float) $normalized * 100);
    }
}
