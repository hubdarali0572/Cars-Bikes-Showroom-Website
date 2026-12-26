<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportDashboardService
{
    public function build(array $filters): array
    {
        $zone = Setting::timezone();
        $today = now($zone)->startOfDay();
        $period = $filters['period'] ?? 'monthly';
        $end = $period === 'custom' && ! empty($filters['to'])
            ? Carbon::parse($filters['to'], $zone)->endOfDay()
            : $today->copy()->endOfDay();
        $ranges = [
            'weekly' => [$end->copy()->startOfWeek(), $end->copy()],
            'monthly' => [$end->copy()->startOfMonth(), $end->copy()],
            'yearly' => [$end->copy()->startOfYear(), $end->copy()],
        ];
        $start = $period === 'custom'
            ? (! empty($filters['from']) ? Carbon::parse($filters['from'], $zone)->startOfDay() : $end->copy()->startOfMonth())
            : $ranges[$period][0]->copy();
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $start->copy()->subDays((int) $start->diffInDays($end->copy()->startOfDay()) + 1);
        $earliest = $start->lt($ranges['yearly'][0]) ? $start->copy() : $ranges['yearly'][0]->copy();
        if ($previousStart->lt($earliest)) {
            $earliest = $previousStart->copy();
        }
        // A week can start in the preceding year.
        if ($ranges['weekly'][0]->lt($earliest)) {
            $earliest = $ranges['weekly'][0]->copy();
        }
        $from = $earliest->utc();
        $to = $end->copy()->utc();
        $categoryId = $filters['vehicle_category_id'] ?? null;
        $status = in_array($filters['status'] ?? '', ['completed', 'cancelled'], true) ? $filters['status'] : null;

        $sales = Sale::query()->with([
            'vehicle.category',
            'vehicle.purchase',
            'vehicle.purchaseItems.purchase',
            'items.vehicle.category',
            'items.vehicle.purchase',
            'items.vehicle.purchaseItems.purchase',
            'payments',
            'bookings.payments',
        ])
            ->whereBetween('sold_at', [$from, $to])
            ->when($categoryId, fn (Builder $query) => $query->where(function (Builder $query) use ($categoryId) {
                $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->where('category_id', $categoryId))
                    ->orWhereHas('items.vehicle', fn (Builder $vehicle) => $vehicle->where('category_id', $categoryId));
            }))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->get()->map(function (Sale $sale) {
                $vehicle = $sale->vehicle;
                $lines = $sale->lineItems();
                $cost = 0;
                $hasMissingCost = false;
                foreach ($lines as $line) {
                    $lineCost = $line['vehicle']?->purchaseCostInMinorUnits();
                    if ($lineCost === null) {
                        $hasMissingCost = true;
                        break;
                    }
                    $cost += $lineCost;
                }
                if ($hasMissingCost || $lines->isEmpty()) {
                    $cost = null;
                }
                $agreedRevenue = $sale->grossPayableInMinorUnits();
                $received = $sale->status === 'completed' ? max(0, $sale->receivedAmountInMinorUnits()) : 0;
                $receivable = $sale->status === 'completed' ? $sale->dueAmountInMinorUnits() : 0;
                return [
                    'at' => $sale->sold_at,
                    'category' => $vehicle?->category_id,
                    'status' => $sale->status,
                    'revenue' => $agreedRevenue,
                    'received' => $received,
                    'receivable' => $receivable,
                    'cost' => $cost,
                ];
            });
        $expenses = Expense::query()->with(['category', 'vehicle' => fn ($query) => $query->withTrashed()])
            ->whereBetween('expense_at', [$from, $to])
            ->where(fn (Builder $query) => $query->whereNull('status')->orWhere('status', '!=', 'voided'))
            ->when($categoryId, fn (Builder $query) => $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->where('category_id', $categoryId)))
            ->get()->map(fn (Expense $expense) => [
                'at' => $expense->expense_at,
                'category' => $expense->vehicle?->category_id,
                'expenseCategory' => $expense->category?->name ?? 'Uncategorized',
                'amount' => Money::toMinorUnits($expense->amount),
            ]);
        $bookings = Booking::query()->with('vehicle')
            ->whereBetween('booked_at', [$from, $to])
            ->when($categoryId, fn (Builder $query) => $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->where('category_id', $categoryId)))
            ->when($filters['booking_status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->get()->map(fn (Booking $booking) => [
                'at' => $booking->booked_at,
                'category' => $booking->vehicle?->category_id,
                'status' => $booking->status,
            ]);

        $within = fn (Collection $items, Carbon $a, Carbon $b) => $items->filter(
            fn (array $item) => $item['at'] && $item['at']->betweenIncluded($a, $b)
        )->values();
        $summarize = function (Collection $s, Collection $e, Collection $b) {
            $completed = $s->where('status', 'completed');
            $revenue = $completed->sum('revenue');
            $received = $completed->sum('received');
            $receivable = $completed->sum('receivable');
            $expense = $e->sum('amount');
            $missingCosts = $completed->whereNull('cost')->count();
            $cost = $missingCosts ? null : $completed->sum('cost');
            return [
                'revenue' => $revenue, 'received' => $received, 'receivable' => $receivable,
                'expenses' => $expense, 'cost' => $cost,
                'profit' => $cost === null ? null : $revenue - $cost - $expense,
                'sold' => $completed->count(), 'cancelledSales' => $s->where('status', 'cancelled')->count(),
                'bookings' => $b->count(), 'missingCosts' => $missingCosts,
            ];
        };
        $summaries = [];
        foreach ($ranges as $key => [$a, $b]) {
            $summaries[$key] = $summarize($within($sales, $a, $b), $within($expenses, $a, $b), $within($bookings, $a, $b));
        }
        $selectedSales = $within($sales, $start, $end);
        $selectedExpenses = $within($expenses, $start, $end);
        $selectedBookings = $within($bookings, $start, $end);
        $categories = Category::withTrashed()->orderBy('name')->get(['id', 'name'])
            ->when($categoryId, fn (Collection $items) => $items->where('id', $categoryId))
            ->map(function (Category $category) use ($summarize, $selectedSales, $selectedExpenses, $selectedBookings, $ranges, $within, $sales, $expenses, $bookings) {
                $periods = [];
                foreach ($ranges as $key => [$a, $b]) {
                    $periods[$key] = $summarize(
                        $within($sales->where('category', $category->id), $a, $b),
                        $within($expenses->where('category', $category->id), $a, $b),
                        $within($bookings->where('category', $category->id), $a, $b),
                    );
                }
                return [
                    'id' => $category->id, 'name' => $category->name, 'periods' => $periods,
                    ...$summarize($selectedSales->where('category', $category->id), $selectedExpenses->where('category', $category->id), $selectedBookings->where('category', $category->id)),
                ];
            })->values();
        $expenseBreakdown = $selectedExpenses->groupBy('expenseCategory')
            ->map(fn (Collection $items, string $name) => ['name' => $name, 'amount' => $items->sum('amount')])
            ->sortByDesc('amount')->values();
        $days = $start->diffInDays($end);
        $step = $days <= 31 ? 'day' : ($days <= 180 ? 'week' : ($days <= 730 ? 'month' : 'year'));
        $trend = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $next = match ($step) {
                'day' => $cursor->copy()->addDay()->startOfDay(),
                'week' => $cursor->copy()->addWeek()->startOfDay(),
                'month' => $cursor->copy()->addMonthNoOverflow()->startOfDay(),
                default => $cursor->copy()->addYearNoOverflow()->startOfDay(),
            };
            $bucketEnd = $next->copy()->subSecond();
            if ($bucketEnd->gt($end)) {
                $bucketEnd = $end->copy();
            }
            $trend[] = [
                'label' => $cursor->format(match ($step) { 'month' => 'M Y', 'year' => 'Y', default => 'd M' }),
                ...$summarize($within($selectedSales, $cursor, $bucketEnd), $within($selectedExpenses, $cursor, $bucketEnd), $within($selectedBookings, $cursor, $bucketEnd)),
            ];
            $cursor = $next;
        }
        return [
            'from' => $start->toDateString(), 'to' => $end->toDateString(),
            'labels' => array_merge(trans('ui.report_dashboard', [], 'en'), trans('ui.report_dashboard')),
            'summary' => $summarize($selectedSales, $selectedExpenses, $selectedBookings),
            'previous' => $summarize($within($sales, $previousStart, $previousEnd), $within($expenses, $previousStart, $previousEnd), $within($bookings, $previousStart, $previousEnd)),
            'periodRanges' => collect($ranges)->map(fn ($range) => [
                'from' => $range[0]->toDateString(), 'to' => $range[1]->toDateString(),
            ]),
            'periods' => $summaries, 'categories' => $categories, 'expenseBreakdown' => $expenseBreakdown,
            'trend' => $trend,
        ];
    }

    public function export(array $filters): array
    {
        $data = $this->build($filters);
        $keys = ['name', 'sold', 'bookings', 'revenue', 'received', 'receivable', 'expenses', 'cost', 'profit'];
        $columns = array_map(fn ($key) => ['key' => $key, 'label' => ucfirst($key)], $keys);
        $rows = $data['categories']->push(['name' => 'Overall total', ...$data['summary']])->map(function ($row) {
            foreach (['revenue', 'received', 'receivable', 'expenses', 'cost', 'profit'] as $key) {
                $row[$key] = $row[$key] === null ? null : Money::fromMinorUnits($row[$key]);
            }
            return $row;
        });
        return ['columns' => $columns, 'rows' => $rows];
    }
}
