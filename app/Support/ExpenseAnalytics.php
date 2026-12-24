<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Expense dashboard analytics derived strictly from recorded, non-voided expense rows
 * and their payment ledger entries.
 *
 * All figures are decimal strings in major units (Money::fromMinorUnits), and every
 * summary, category share, period comparison and voucher total uses the exact same
 * expense set, so displayed totals always reconcile with the voucher list.
 */
class ExpenseAnalytics
{
    private string $timezone;

    private Carbon $today;

    private string $period = 'monthly';

    private Carbon $start;

    private Carbon $end;

    private array $filters;

    private ?Collection $expenses = null;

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
        ];
    }

    public function build(): array
    {
        $all = $this->expenses();
        [$previousStart, $previousEnd] = $this->previousRange();

        $current = $this->inWindow($all, $this->start, $this->end);
        $previous = $this->inWindow($all, $previousStart, $previousEnd);

        $anchored = [
            'weekly' => $this->weekRange($this->today),
            'monthly' => $this->monthRange($this->today->format('Y-m')),
            'yearly' => $this->yearRange($this->today->year),
        ];
        $anchoredTotals = [];
        $comparison = [];
        foreach ($anchored as $key => [$from, $to]) {
            $amount = $this->sumMinor($this->inWindow($all, $from, $to));
            $anchoredTotals[$key] = $amount;
            [$prevAnchorFrom, $prevAnchorTo] = $this->precedingRange($from, $to);
            $prevAmount = $this->sumMinor($this->inWindow($all, $prevAnchorFrom, $prevAnchorTo));
            $comparison[$key] = [
                'total' => Money::fromMinorUnits($amount),
                'previous' => Money::fromMinorUnits($prevAmount),
                'change' => $this->percentChange($amount, $prevAmount),
                'count' => $this->inWindow($all, $from, $to)->count(),
            ];
        }

        $totalMinor = $this->sumMinor($current);
        $previousTotalMinor = $this->sumMinor($previous);

        $categoryGroups = $current
            ->groupBy(fn (array $row) => (string) ($row['category_id'] ?? 'uncategorized'))
            ->map(function (Collection $rows, string $key) use ($all, $anchored, $totalMinor) {
                $first = $rows->first();
                $name = (string) ($first['category_name'] ?: 'Uncategorized');
                $amount = $this->sumMinor($rows);
                $periods = [];
                foreach ($anchored as $periodKey => [$from, $to]) {
                    $periods[$periodKey] = $this->sumMinor(
                        $this->inWindow($all, $from, $to)->filter(fn (array $row) => ($row['category_key'] ?? 'uncategorized') === $key),
                    );
                }

                return [
                    'key' => 'category_'.$key,
                    'category_id' => $first['category_id'],
                    'name' => $name,
                    'type' => $first['category_type'],
                    'amount' => Money::fromMinorUnits($amount),
                    'percent' => $totalMinor > 0 ? round(($amount / $totalMinor) * 100, 1) : 0.0,
                    'count' => $rows->count(),
                    'periods' => array_map(fn (int $value) => Money::fromMinorUnits($value), $periods),
                ];
            })
            ->sortByDesc('amount')
            ->values();

        $topCategories = $categoryGroups->take(3)->values()->map(function (array $category) use ($all, $previous, $anchored) {
            $key = $category['category_id'] === null ? 'uncategorized' : (string) $category['category_id'];
            $currentAmount = Money::toMinorUnits($category['amount']);
            $previousAmount = $this->sumMinor(
                $previous->filter(fn (array $row) => ($row['category_key'] ?? 'uncategorized') === $key),
            );
            $currentCount = $category['count'];
            $previousCount = $previous->filter(fn (array $row) => ($row['category_key'] ?? 'uncategorized') === $key)->count();

            return [
                'key' => $category['key'],
                'title' => $category['name'],
                'value' => $category['amount'],
                'previous' => Money::fromMinorUnits($previousAmount),
                'change' => $this->percentChange($currentAmount, $previousAmount),
                'count' => $currentCount,
                'previous_count' => $previousCount,
                'percent' => $category['percent'],
                'periods' => $category['periods'],
            ];
        })->all();

        $cards = array_merge([
            [
                'key' => 'total',
                'title' => 'Total Expenses',
                'value' => Money::fromMinorUnits($totalMinor),
                'previous' => Money::fromMinorUnits($previousTotalMinor),
                'change' => $this->percentChange($totalMinor, $previousTotalMinor),
                'count' => $current->count(),
                'previous_count' => $previous->count(),
                'percent' => $totalMinor > 0 ? 100.0 : 0.0,
                'periods' => array_map(fn (int $value) => Money::fromMinorUnits($value), $anchoredTotals),
            ],
        ], $topCategories);

        $lastMonthStart = $this->today->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $lastMonthStart->copy()->endOfMonth()->endOfDay();
        $topCategory = $categoryGroups->first();

        return [
            'period' => $this->period(),
            'cards' => $cards,
            'breakdown' => [
                'total' => Money::fromMinorUnits($totalMinor),
                'count' => $current->count(),
                'items' => $categoryGroups->all(),
            ],
            'comparison' => $comparison,
            'highlights' => [
                'total' => Money::fromMinorUnits($totalMinor),
                'total_change' => $this->percentChange($totalMinor, $previousTotalMinor),
                'this_month' => $comparison['monthly']['total'],
                'this_month_change' => $comparison['monthly']['change'],
                'last_month' => Money::fromMinorUnits($this->sumMinor($this->inWindow($all, $lastMonthStart, $lastMonthEnd))),
                'top_category' => $topCategory ? [
                    'name' => $topCategory['name'],
                    'amount' => $topCategory['amount'],
                    'percent' => $topCategory['percent'],
                    'count' => $topCategory['count'],
                ] : null,
            ],
        ];
    }

    /**
     * Normalized, non-voided expenses with their payment-derived fields.
     */
    public function expenses(): Collection
    {
        if ($this->expenses !== null) {
            return $this->expenses;
        }

        $expenses = Expense::query()
            ->with(['category', 'vehicle', 'creator', 'payments'])
            ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '!=', 'voided'))
            ->orderByDesc('expense_at')
            ->orderByDesc('id')
            ->get();

        return $this->expenses = $expenses->map(function (Expense $expense) {
            $netByMethod = [];
            foreach ($expense->payments as $payment) {
                $method = (string) ($payment->method ?: 'other');
                $minor = Money::toMinorUnits((string) $payment->amount)
                    * ($payment->direction === 'out' ? 1 : -1);
                $netByMethod[$method] = ($netByMethod[$method] ?? 0) + $minor;
            }
            arsort($netByMethod);
            $activeMethods = array_keys(array_filter($netByMethod, fn (int $value) => $value > 0));
            $paidMinor = array_sum(array_filter($netByMethod, fn (int $value) => $value > 0));
            $amountMinor = Money::toMinorUnits((string) $expense->amount);
            $dueMinor = max(0, $amountMinor - $paidMinor);

            return [
                'model' => $expense,
                'at' => $expense->expense_at ? $expense->expense_at->copy()->utc() : null,
                'category_id' => $expense->category_id,
                'category_key' => $expense->category_id === null ? 'uncategorized' : (string) $expense->category_id,
                'category_name' => $expense->category?->name,
                'category_type' => $expense->category?->type,
                'amount_minor' => $amountMinor,
                'paid_minor' => $paidMinor,
                'due_minor' => $dueMinor,
                'methods' => $activeMethods,
            ];
        })->filter(fn (array $row) => $this->matchesFilters($row))->values();
    }

    /**
     * Vouchers matching all filters, including the free-text search box.
     */
    public function vouchers(): Collection
    {
        $needle = mb_strtolower(trim((string) ($this->filters['search'] ?? '')));
        if ($needle === '') {
            return $this->expenses();
        }

        return $this->expenses()->filter(function (array $row) use ($needle) {
            $expense = $row['model'];
            $haystack = mb_strtolower((string) $expense->expense_number.' '.($expense->description ?? ''));

            return str_contains($haystack, $needle);
        })->values();
    }

    public static function formatVoucher(array $row): array
    {
        $expense = $row['model'];

        return [
            'id' => $expense->id,
            'expense_number' => $expense->expense_number,
            'expense_at' => $expense->expense_at?->timezone(Setting::timezone())->format('d-m-Y'),
            'date' => $expense->expense_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'amount' => Money::fromMinorUnits($row['amount_minor']),
            'paid_amount' => Money::fromMinorUnits($row['paid_minor']),
            'due_amount' => Money::fromMinorUnits($row['due_minor']),
            'description' => $expense->description,
            'has_attachment' => (bool) $expense->attachment_path,
            'paid_from' => $row['methods'],
            'approved_by' => $expense->creator?->name,
            'status' => $row['due_minor'] <= 0 ? 'paid' : ($row['paid_minor'] > 0 ? 'partial' : 'unpaid'),
            'category' => $expense->category ? [
                'id' => $expense->category->id,
                'name' => $expense->category->name,
                'type' => $expense->category->type,
            ] : null,
            'vehicle' => $expense->vehicle ? [
                'id' => $expense->vehicle->id,
                'title' => $expense->vehicle->title,
                'registration_number' => $expense->vehicle->registration_number,
            ] : null,
        ];
    }

    public static function paymentMethods(): array
    {
        return Payment::METHODS;
    }

    private function matchesFilters(array $row): bool
    {
        $filters = $this->filters;
        $expense = $row['model'];

        if (! empty($filters['type']) && ($row['category_type'] ?? null) !== $filters['type']) {
            return false;
        }
        if (! empty($filters['category_id']) && (int) ($row['category_id'] ?? 0) !== (int) $filters['category_id']) {
            return false;
        }
        if (! empty($filters['vehicle_id']) && (int) ($expense->vehicle_id ?? 0) !== (int) $filters['vehicle_id']) {
            return false;
        }
        if (! empty($filters['method']) && ($row['methods'] ?? []) !== [] && ! in_array($filters['method'], $row['methods'], true)) {
            return false;
        }
        if (! empty($filters['method']) && ($row['methods'] ?? []) === []) {
            return false;
        }

        return true;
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
        $this->period = in_array($period, ['weekly', 'monthly', 'yearly', 'custom'], true) ? $period : 'monthly';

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
        return $this->precedingRange($this->start, $this->end);
    }

    private function precedingRange(Carbon $start, Carbon $end): array
    {
        $days = (int) $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();

        return [$prevStart, $prevEnd];
    }

    private function inWindow(Collection $items, Carbon $from, Carbon $to): Collection
    {
        return $items->filter(fn (array $row) => $row['at'] !== null
            && $row['at']->greaterThanOrEqualTo($from)
            && $row['at']->lessThanOrEqualTo($to))->values();
    }

    private function sumMinor(Collection $items): int
    {
        return (int) $items->sum('amount_minor');
    }

    private function percentChange(int $current, int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
