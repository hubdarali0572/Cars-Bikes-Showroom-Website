<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Date-wise dashboard analytics built entirely from real database records.
 * Every amount is returned as a decimal string in major units.
 */
class DashboardAnalytics
{
    private string $timezone;

    private Carbon $today;

    private string $period = 'monthly';

    private Carbon $start;

    private Carbon $end;

    private array $filters;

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
        $current = $this->summarize($this->start, $this->end);
        $previous = $this->summarize(...$this->previousRange());

        $anchored = [
            'weekly' => $this->weekRange($this->today),
            'monthly' => $this->monthRange($this->today->format('Y-m')),
            'yearly' => $this->yearRange($this->today->year),
        ];
        $periodMetrics = [];
        foreach ($anchored as $key => [$from, $to]) {
            $periodMetrics[$key] = $this->summarize($from, $to)['metrics'];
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
                'value' => $metrics['vehicles_sold'],
                'change' => $this->percentChange($metrics['vehicles_sold'], $prevMetrics['vehicles_sold']),
                'periods' => [
                    'weekly' => $periodMetrics['weekly']['vehicles_sold'],
                    'monthly' => $periodMetrics['monthly']['vehicles_sold'],
                    'yearly' => $periodMetrics['yearly']['vehicles_sold'],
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
            'kpis' => $kpis,
            'chart' => $this->buildChart($current['data']),
            'stock' => $this->buildStock($current['metrics']),
            'income_sources' => $this->buildIncomeSources($current['data']['payments']),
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
     * All figures for one [start, end] window, filtered in UTC to match stored timestamps.
     */
    private function summarize(Carbon $start, Carbon $end): array
    {
        $from = $start->copy()->utc();
        $to = $end->copy()->utc();

        $payments = Payment::query()
            ->whereBetween('paid_at', [$from, $to])
            ->get(['id', 'payment_type', 'direction', 'amount', 'paid_at']);

        $expenses = Expense::query()
            ->with('category')
            ->where('status', 'active')
            ->whereBetween('expense_at', [$from, $to])
            ->get(['id', 'category_id', 'vehicle_id', 'amount', 'expense_at']);

        $sales = Sale::query()
            ->with(['party', 'vehicle', 'vehicle.purchase', 'vehicle.expenses.category', 'payments', 'bookings.payments'])
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$from, $to])
            ->get();

        $bookings = Booking::query()
            ->with(['party', 'vehicle', 'payments'])
            ->whereBetween('booked_at', [$from, $to])
            ->get();

        $purchases = Purchase::query()
            ->where('status', 'completed')
            ->whereBetween('purchased_at', [$from, $to])
            ->get(['id', 'total_amount', 'purchased_at']);

        $incomeMinor = $payments->where('direction', 'in')
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $salesIncomeMinor = $payments->where('direction', 'in')
            ->filter(fn (Payment $payment) => str_starts_with((string) $payment->payment_type, 'sale'))
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $bookingIncomeMinor = $payments->where('direction', 'in')
            ->filter(fn (Payment $payment) => str_starts_with((string) $payment->payment_type, 'booking'))
            ->sum(fn (Payment $payment) => $this->minor($payment->amount));
        $otherIncomeMinor = $incomeMinor - $salesIncomeMinor - $bookingIncomeMinor;

        $expensesMinor = $expenses->sum(fn (Expense $expense) => $this->minor($expense->amount));
        $salesRevenueMinor = $sales->sum(fn (Sale $sale) => $this->minor($sale->total_amount));
        $purchaseCostMinor = $sales->sum(fn (Sale $sale) => $this->costOfSaleInMinorUnits($sale));
        $grossProfitMinor = $salesRevenueMinor - $purchaseCostMinor;
        $netProfitMinor = $grossProfitMinor - $expensesMinor;
        $receivableMinor = $sales->sum(fn (Sale $sale) => $sale->dueAmountInMinorUnits());

        $vehicles = $this->vehicleStatusCounts($from, $to);

        $activeBookings = $bookings->where('status', 'active')->count();
        $convertedBookings = $bookings->where('status', 'converted')->count();
        $cancelledBookings = $bookings->where('status', 'cancelled')->count();
        $expiredBookings = $bookings->where('status', 'expired')->count();

        return [
            'metrics' => [
                'total_income' => Money::fromMinorUnits($incomeMinor),
                'sales_income' => Money::fromMinorUnits($salesIncomeMinor),
                'bookings_income' => Money::fromMinorUnits($bookingIncomeMinor),
                'other_income' => Money::fromMinorUnits($otherIncomeMinor),
                'total_expenses' => Money::fromMinorUnits($expensesMinor),
                'sales_revenue' => Money::fromMinorUnits($salesRevenueMinor),
                'purchase_cost' => Money::fromMinorUnits($purchaseCostMinor),
                'gross_profit' => Money::fromMinorUnits($grossProfitMinor),
                'net_profit' => Money::fromMinorUnits($netProfitMinor),
                'total_receivable' => Money::fromMinorUnits($receivableMinor),
                'purchases_total' => Money::fromMinorUnits(
                    $purchases->sum(fn (Purchase $purchase) => $this->minor($purchase->total_amount)),
                ),
                'sales_count' => $sales->count(),
                'purchases_count' => $purchases->count(),
                'bookings_count' => $bookings->count(),
                'bookings_active' => $activeBookings,
                'bookings_converted' => $convertedBookings,
                'bookings_cancelled' => $cancelledBookings,
                'bookings_expired' => $expiredBookings,
                'booking_advances' => Money::fromMinorUnits(
                    $bookings->where('status', '!=', 'cancelled')
                        ->sum(fn (Booking $booking) => $this->minor($booking->token_amount)),
                ),
                'payments_count' => $payments->count(),
                'expenses_count' => $expenses->count(),
                'vehicles_sold' => $vehicles['sold'],
                'vehicles_booked' => $vehicles['booked'],
                'vehicles_available' => $vehicles['available'],
                'vehicles_total' => $vehicles['total'],
            ],
            'data' => [
                'payments' => $payments,
                'expenses' => $expenses,
                'sales' => $sales,
                'bookings' => $bookings,
            ],
        ];
    }

    /**
     * Counts vehicles by their real status, using transaction dates where present
     * and the vehicle's own timestamp otherwise, so bulk-imported stock is included.
     */
    private function vehicleStatusCounts(Carbon $from, Carbon $to): array
    {
        $vehicles = OwnerScope::apply(Vehicle::query())
            ->get(['id', 'status', 'created_at', 'updated_at']);

        $soldAt = Sale::query()->where('status', 'completed')
            ->get(['vehicle_id', 'sold_at'])
            ->groupBy('vehicle_id')
            ->map(fn (Collection $rows) => $rows->max('sold_at'));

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

    private function costOfSaleInMinorUnits(Sale $sale): int
    {
        $vehicle = $sale->vehicle;
        if (! $vehicle) {
            return 0;
        }

        $purchaseMinor = $vehicle->purchase
            ? $this->minor($vehicle->purchase->total_amount)
            : ($vehicle->purchase_price ? $this->minor($vehicle->purchase_price) : 0);

        $vehicleExpensesMinor = $vehicle->expenses
            ->where('category.type', 'vehicle')
            ->sum(fn (Expense $expense) => $this->minor($expense->amount));

        return $purchaseMinor + $vehicleExpensesMinor;
    }

    private function buildChart(array $data): array
    {
        return [
            'weekly' => $this->buckets('weekly', $data),
            'monthly' => $this->buckets('monthly', $data),
        ];
    }

    private function buckets(string $view, array $data): array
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
            $windows[] = [
                'start' => $cursor->copy()->startOfDay()->utc(),
                'end' => $view === 'weekly'
                    ? $cursor->copy()->endOfWeek()->endOfDay()->utc()
                    : $cursor->copy()->endOfMonth()->endOfDay()->utc(),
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

        return array_map(function (array $window) use ($data) {
            $sales = $data['sales']->filter(fn (Sale $sale) => $this->inWindow($sale->sold_at, $window));
            $payments = $data['payments']->filter(fn (Payment $payment) => $this->inWindow($payment->paid_at, $window));
            $expenses = $data['expenses']->filter(fn (Expense $expense) => $this->inWindow($expense->expense_at, $window));
            $bookings = $data['bookings']->filter(fn (Booking $booking) => $this->inWindow($booking->booked_at, $window));

            $salesMinor = $sales->sum(fn (Sale $sale) => $this->minor($sale->total_amount));
            $incomeMinor = $payments->where('direction', 'in')
                ->sum(fn (Payment $payment) => $this->minor($payment->amount));
            $expensesMinor = $expenses->sum(fn (Expense $expense) => $this->minor($expense->amount));
            $profitMinor = $salesMinor - $sales->sum(fn (Sale $sale) => $this->costOfSaleInMinorUnits($sale)) - $expensesMinor;

            return [
                'label' => $window['label'],
                'full_label' => $window['full_label'],
                'sales' => Money::fromMinorUnits($salesMinor),
                'income' => Money::fromMinorUnits($incomeMinor),
                'expenses' => Money::fromMinorUnits($expensesMinor),
                'profit' => Money::fromMinorUnits($profitMinor),
                'sold' => $sales->count(),
                'bookings' => $bookings->count(),
            ];
        }, $windows);
    }

    private function inWindow($timestamp, array $window): bool
    {
        if (! $timestamp) {
            return false;
        }
        $utc = $timestamp->copy()->utc();

        return $utc->greaterThanOrEqualTo($window['start']) && $utc->lessThanOrEqualTo($window['end']);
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

    private function buildIncomeSources(Collection $payments): array
    {
        $incoming = $payments->where('direction', 'in');
        $groups = [
            'sales' => ['label' => 'Sales', 'color' => 'primary'],
            'bookings' => ['label' => 'Bookings Advance', 'color' => 'info'],
            'other' => ['label' => 'Workshop & Other', 'color' => 'warning'],
        ];
        $amounts = ['sales' => 0, 'bookings' => 0, 'other' => 0];

        foreach ($incoming as $payment) {
            $type = (string) $payment->payment_type;
            $key = str_starts_with($type, 'sale')
                ? 'sales'
                : (str_starts_with($type, 'booking') ? 'bookings' : 'other');
            $amounts[$key] += $this->minor($payment->amount);
        }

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
                ];
            }, array_keys($groups), array_values($groups)),
        ];
    }

    private function buildRecentDeals(array $data, array $canView): array
    {
        $deals = [];

        if (! empty($canView['total_sales'])) {
            foreach ($data['sales'] as $sale) {
                $deals[] = [
                    'type' => 'sale',
                    'reference' => $sale->invoice_number,
                    'customer' => $sale->party?->name ?: '—',
                    'vehicle' => $sale->vehicle?->title ?: '—',
                    'total_deal' => Money::fromMinorUnits($this->minor($sale->total_amount)),
                    'advance_paid' => Money::fromMinorUnits($sale->receivedAmountInMinorUnits()),
                    'remaining_balance' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
                    'date' => $sale->sold_at?->toISOString(),
                    'status' => $sale->status,
                ];
            }
        }

        if (! empty($canView['bookings'])) {
            foreach ($data['bookings'] as $booking) {
                $dealMinor = $this->vehicleDealValueInMinorUnits($booking->vehicle, $booking->token_amount);
                $advanceMinor = $booking->tokenReceivedAmountInMinorUnits();
                $deals[] = [
                    'type' => 'booking',
                    'reference' => $booking->booking_number,
                    'customer' => $booking->party?->name ?: '—',
                    'vehicle' => $booking->vehicle?->title ?: '—',
                    'total_deal' => Money::fromMinorUnits($dealMinor),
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
