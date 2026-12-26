<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleStatusHistory;
use App\Support\Money;
use App\Support\Permissions;
use App\Services\ReportDashboardService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ReportController extends Controller
{
    public const REPORT_TYPES = [
        'overview',
        'stock',
        'purchases',
        'sales',
        'vehicle_profit',
        'monthly_pl',
        'vehicle_expenses',
        'general_expenses',
        'customer_receivables',
        'supplier_payables',
        'payment_history',
        'cash_book',
        'monthly_summary',
    ];

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_FINANCIAL_REPORT);

        $filters = $this->validateFilters($request);
        $reportType = $filters['report'] ?? 'overview';
        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;

        $dashboard = $reportType === 'overview' ? app(ReportDashboardService::class)->build($filters) : null;
        if ($reportType === 'overview' && $request->expectsJson()) {
            return response()->json($dashboard);
        }
        $built = $reportType === 'overview'
            ? ['columns' => [], 'rows' => collect(), 'totals' => []]
            : $this->buildReport($reportType, $filters, $from, $to);
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = 20;
        $rows = $built['rows'];
        $paginated = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('Reports/Index', [
            'reportTypes' => self::REPORT_TYPES,
            'report' => $reportType,
            'dashboard' => $dashboard,
            'vehicleCategories' => \App\Models\Category::orderBy('name')->get(['id', 'name']),
            'columns' => $built['columns'],
            'rows' => $paginated,
            'totals' => $built['totals'],
            'stockAsOf' => $built['stockAsOf'] ?? null,
            'filters' => [
                'report' => $reportType,
                'search' => $filters['search'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'vehicle_id' => $filters['vehicle_id'] ?? '',
                'party_id' => $filters['party_id'] ?? '',
                'category_id' => $filters['category_id'] ?? '',
                'method' => $filters['method'] ?? '',
                'status' => $filters['status'] ?? '',
                'period' => $filters['period'] ?? 'monthly',
                'vehicle_category_id' => $filters['vehicle_category_id'] ?? '',
                'booking_status' => $filters['booking_status'] ?? '',
            ],
            'vehicles' => Vehicle::withTrashed()
                ->when(in_array($reportType, ['vehicle_profit', 'sales', 'customer_receivables'], true), fn (Builder $query) => $query
                    ->whereHas('sales', fn (Builder $saleQuery) => $saleQuery->where('status', 'completed')))
                ->when(in_array($reportType, ['purchases', 'supplier_payables'], true), fn (Builder $query) => $query
                    ->whereHas('purchase'))
                ->when($reportType === 'vehicle_expenses', fn (Builder $query) => $query
                    ->whereHas('expenses'))
                ->when(in_array($reportType, ['payment_history', 'cash_book'], true), fn (Builder $query) => $query
                    ->whereIn('id', Payment::query()->whereNotNull('vehicle_id')->distinct()->pluck('vehicle_id')))
                ->orderBy('title')
                ->get(['id', 'title', 'registration_number']),
            'parties' => Party::query()
                ->when(in_array($reportType, ['customer_receivables', 'sales'], true), fn (Builder $query) => $query->where('is_customer', true))
                ->when(in_array($reportType, ['supplier_payables', 'purchases'], true), fn (Builder $query) => $query->where('is_supplier', true))
                ->orderBy('name')
                ->get(['id', 'name']),
            'categories' => ExpenseCategory::orderBy('name')->get(['id', 'name', 'type']),
            'methods' => Payment::METHODS,
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize(Permissions::VIEW_FINANCIAL_REPORT);

        $filters = $this->validateFilters($request);
        $reportType = $filters['report'] ?? 'overview';
        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;
        $built = $reportType === 'overview'
            ? app(ReportDashboardService::class)->export($filters)
            : $this->buildReport($reportType, $filters, $from, $to);

        $filename = 'report-'.$reportType.'-'.now(Setting::timezone())->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($built) {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_map(fn (array $column) => $column['label'], $built['columns']));
            foreach ($built['rows'] as $row) {
                fputcsv($output, array_map(
                    fn (array $column) => $this->csvSafe($row[$column['key']] ?? ''),
                    $built['columns'],
                ));
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'report' => ['nullable', Rule::in(self::REPORT_TYPES)],
            'search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'vehicle_id' => ['nullable', 'integer'],
            'party_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'method' => ['nullable', Rule::in(array_merge(Payment::METHODS, ['']))],
            'status' => ['nullable', 'string', 'max:30'],
            'period' => ['nullable', Rule::in(['weekly', 'monthly', 'yearly', 'custom'])],
            'vehicle_category_id' => ['nullable', 'integer'],
            'booking_status' => ['nullable', Rule::in(['active', 'converted', 'expired', 'cancelled'])],
        ]);
    }

    private function buildReport(
        string $reportType,
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): array {
        return match ($reportType) {
            'purchases' => $this->purchaseReport($filters, $from, $to),
            'sales' => $this->salesReport($filters, $from, $to),
            'vehicle_profit' => $this->vehicleProfitReport($filters, $from, $to),
            'monthly_pl' => $this->monthlyProfitLossReport($filters, $from, $to),
            'vehicle_expenses' => $this->vehicleExpenseReport($filters, $from, $to),
            'general_expenses' => $this->generalExpenseReport($filters, $from, $to),
            'customer_receivables' => $this->customerReceivablesReport($filters, $from, $to),
            'supplier_payables' => $this->supplierPayablesReport($filters, $from, $to),
            'payment_history' => $this->paymentHistoryReport($filters, $from, $to),
            'cash_book' => $this->cashBookReport($filters, $from, $to),
            'monthly_summary' => $this->monthlySummaryReport($filters, $from, $to),
            default => $this->stockReport($filters, $from, $to),
        };
    }

    private function stockReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'registration', 'label' => 'Registration'],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'brand', 'label' => 'Brand'],
            ['key' => 'model', 'label' => 'Model'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'asking_price', 'label' => 'Asking price', 'money' => true],
            ['key' => 'purchase_total', 'label' => 'Purchase total', 'money' => true],
            ['key' => 'vehicle_cost', 'label' => 'Vehicle total cost', 'money' => true],
            ['key' => 'status_history', 'label' => __('ui.reports.columns.status_history')],
        ]);
        $snapshotAt = $to?->copy() ?? now()->utc();

        $vehicles = Vehicle::query()
            ->with(['category', 'brand', 'model', 'purchase', 'purchaseItems.purchase', 'expenses.category'])
            ->where('created_at', '<=', $snapshotAt)
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%");
            }))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->whereKey($vehicleId))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->latest('id')
            ->get();

        $vehicleIds = $vehicles->modelKeys();
        $histories = $vehicleIds
            ? VehicleStatusHistory::query()
                ->whereIn('vehicle_id', $vehicleIds)
                ->where('changed_at', '<=', $snapshotAt)
                ->orderBy('changed_at')
                ->orderBy('id')
                ->get()
                ->groupBy('vehicle_id')
            : collect();

        $vehicles = $vehicles->map(function (Vehicle $vehicle) use ($histories, $filters, $from, $snapshotAt) {
            $vehicleHistory = $histories->get($vehicle->id, collect());
            $status = $vehicleHistory->last()?->to_status
                ?? ($snapshotAt->timestamp >= now()->timestamp - 1 ? ($vehicle->status ?? 'unknown') : 'unknown');

            return [
                'vehicle_model' => $vehicle,
                'status_value' => $status,
                'history' => $vehicleHistory
                    ->filter(fn (VehicleStatusHistory $history) => ! $from || $history->changed_at->gte($from))
                    ->reject(fn (VehicleStatusHistory $history) => $history->source_type === 'legacy_snapshot')
                    ->map(fn (VehicleStatusHistory $history) => sprintf(
                        '%s: %s -> %s',
                        $history->changed_at->timezone(Setting::timezone())->format('Y-m-d H:i'),
                        $history->from_status ? ucwords(str_replace('_', ' ', $history->from_status)) : '-',
                        ucwords(str_replace('_', ' ', $history->to_status)),
                    ))
                    ->implode('; '),
            ];
        })
            ->when($filters['status'] ?? null, fn (Collection $items, string $status) => $items
                ->where('status_value', $status))
            ->values();

        $rows = $vehicles->map(function (array $item) use ($snapshotAt) {
            /** @var Vehicle $vehicle */
            $vehicle = $item['vehicle_model'];
            $purchaseLine = $vehicle->purchaseItems->first(
                fn ($line) => ($line->purchase?->status ?? 'completed') !== 'cancelled'
                    && (! $line->purchase?->purchased_at || $line->purchase->purchased_at->copy()->utc()->lte($snapshotAt))
            );
            $purchase = $vehicle->purchase;
            $hasPurchaseBySnapshot = $purchase && $purchase->purchased_at?->lte($snapshotAt);
            $purchaseCost = $purchaseLine
                ? Money::toMinorUnits($purchaseLine->line_total)
                : ($hasPurchaseBySnapshot
                    ? Money::toMinorUnits($purchase->total_amount)
                    : ($purchase ? 0 : ($vehicle->purchase_price ? Money::toMinorUnits($vehicle->purchase_price) : 0)));
            $purchaseTotal = Money::fromMinorUnits($purchaseCost);
            $vehicleExpenses = $vehicle->expenses
                ->filter(fn (Expense $expense) => $expense->expense_at?->lte($snapshotAt)
                    && $expense->category?->type === 'vehicle')
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));

            return [
                'vehicle' => $vehicle->title,
                'registration' => $vehicle->registration_number ?: '-',
                'category' => $vehicle->category?->name ?: '-',
                'brand' => $vehicle->brand?->name ?: '-',
                'model' => $vehicle->model?->name ?: '-',
                'status' => ucwords(str_replace('_', ' ', $item['status_value'])),
                'asking_price' => Money::fromMinorUnits($this->moneyToMinorUnitsSafe($vehicle->price_note)),
                'purchase_total' => $purchaseTotal,
                'vehicle_cost' => Money::fromMinorUnits($purchaseCost + $vehicleExpenses),
                'status_history' => $item['history'] ?: '-',
            ];
        });

        $vehicleModels = $vehicles->pluck('vehicle_model');
        $askingTotal = $vehicleModels->sum(fn (Vehicle $vehicle) => $this->moneyToMinorUnitsSafe($vehicle->price_note));
        $purchaseTotal = $vehicleModels->sum(function (Vehicle $vehicle) use ($snapshotAt) {
            $purchaseLine = $vehicle->purchaseItems->first(
                fn ($line) => ($line->purchase?->status ?? 'completed') !== 'cancelled'
                    && (! $line->purchase?->purchased_at || $line->purchase->purchased_at->copy()->utc()->lte($snapshotAt))
            );
            if ($purchaseLine) {
                return Money::toMinorUnits($purchaseLine->line_total);
            }
            if ($vehicle->purchase) {
                return $vehicle->purchase->purchased_at?->lte($snapshotAt)
                    ? Money::toMinorUnits($vehicle->purchase->total_amount)
                    : 0;
            }

            return $vehicle->purchase_price ? Money::toMinorUnits($vehicle->purchase_price) : 0;
        });
        $vehicleIds = $vehicleModels->pluck('id')->all();
        $periodPurchases = $vehicleIds
            ? Purchase::query()
                ->where(function (Builder $query) use ($vehicleIds) {
                    $query->whereIn('vehicle_id', $vehicleIds)
                        ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->whereIn('vehicle_id', $vehicleIds));
                })
                ->when($from, fn (Builder $query) => $query->where('purchased_at', '>=', $from))
                ->where('purchased_at', '<=', $snapshotAt)
                ->get()
            : collect();
        $periodSales = $vehicleIds
            ? Sale::query()
                ->where('status', 'completed')
                ->where(function (Builder $query) use ($vehicleIds) {
                    $query->whereIn('vehicle_id', $vehicleIds)
                        ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->whereIn('vehicle_id', $vehicleIds));
                })
                ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
                ->where('sold_at', '<=', $snapshotAt)
                ->get()
            : collect();

        return [
            'columns' => $columns,
            'rows' => $rows,
            'totals' => [
                'vehicles' => (string) $vehicleModels->count(),
                'asking_value' => Money::fromMinorUnits($askingTotal),
                'purchase_value' => Money::fromMinorUnits($purchaseTotal),
                'available' => (string) $vehicles->where('status_value', 'available')->count(),
                'booked' => (string) $vehicles->where('status_value', 'booked')->count(),
                'sold' => (string) $vehicles->where('status_value', 'sold')->count(),
                'unknown' => (string) $vehicles->where('status_value', 'unknown')->count(),
                'purchase_total' => Money::fromMinorUnits($periodPurchases->sum(
                    fn (Purchase $purchase) => $purchase->grossPayableInMinorUnits(),
                )),
                'sales_total' => Money::fromMinorUnits($periodSales->sum(
                    fn (Sale $sale) => $sale->grossPayableInMinorUnits(),
                )),
            ],
            'stockAsOf' => $snapshotAt->timezone(Setting::timezone())->toDateString(),
        ];
    }

    private function purchaseReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'invoice', 'label' => 'Invoice'],
            ['key' => 'supplier', 'label' => 'Supplier'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'purchase_price', 'label' => 'Purchase price', 'money' => true],
            ['key' => 'additional_charges', 'label' => 'Additional charges', 'money' => true],
            ['key' => 'total', 'label' => 'Total', 'money' => true],
            ['key' => 'paid', 'label' => 'Paid', 'money' => true],
            ['key' => 'due', 'label' => 'Payable due', 'money' => true],
        ]);

        $purchases = Purchase::query()
            ->with(['party', 'vehicle', 'items.vehicle', 'payments'])
            ->when($from, fn (Builder $query) => $query->where('purchased_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('purchased_at', '<=', $to))
            ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where(function (Builder $query) use ($vehicleId) {
                $query->where('vehicle_id', $vehicleId)
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
            }))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"))
                        ->orWhereHas('items.vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"));
                });
            })
            ->latest('purchased_at')
            ->get();

        $rows = $purchases->map(fn (Purchase $purchase) => [
            'date' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'invoice' => $purchase->invoice_number,
            'supplier' => $purchase->party?->name ?: '-',
            'vehicle' => $this->transactionVehicleNames($purchase),
            'purchase_price' => $purchase->purchase_price,
            'additional_charges' => $purchase->additional_charges,
            'total' => Money::fromMinorUnits($purchase->grossPayableInMinorUnits()),
            'paid' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
            'due' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
        ]);

        $total = $purchases->sum(fn (Purchase $purchase) => $purchase->grossPayableInMinorUnits());
        $paid = $purchases->sum(fn (Purchase $purchase) => $purchase->paidAmountInMinorUnits());
        $due = $purchases->sum(fn (Purchase $purchase) => $purchase->dueAmountInMinorUnits());

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'purchase_total' => Money::fromMinorUnits($total),
            'paid' => Money::fromMinorUnits($paid),
            'payable_due' => Money::fromMinorUnits($due),
        ]];
    }

    private function salesReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'invoice', 'label' => 'Invoice'],
            ['key' => 'customer', 'label' => 'Customer'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'sale_price', 'label' => 'Sale price', 'money' => true],
            ['key' => 'discount', 'label' => 'Discount', 'money' => true],
            ['key' => 'total', 'label' => 'Final total', 'money' => true],
            ['key' => 'received', 'label' => 'Received', 'money' => true],
            ['key' => 'due', 'label' => 'Receivable due', 'money' => true],
            ['key' => 'status', 'label' => 'Status'],
        ]);

        $sales = Sale::query()
            ->with(['party', 'vehicle', 'items.vehicle', 'payments', 'bookings.payments'])
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where(function (Builder $query) use ($vehicleId) {
                $query->where('vehicle_id', $vehicleId)
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
            }))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"))
                        ->orWhereHas('items.vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"));
                });
            })
            ->latest('sold_at')
            ->get();

        $completed = $sales->where('status', 'completed');
        $rows = $sales->map(fn (Sale $sale) => [
            'date' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'invoice' => $sale->invoice_number,
            'customer' => $sale->party?->name ?: '-',
            'vehicle' => $this->transactionVehicleNames($sale),
            'sale_price' => $sale->sale_price,
            'discount' => $sale->discount,
            'total' => Money::fromMinorUnits($sale->grossPayableInMinorUnits()),
            'received' => Money::fromMinorUnits(max(0, $sale->receivedAmountInMinorUnits())),
            'due' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
            'status' => ucfirst($sale->status),
        ]);

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'sales_total' => Money::fromMinorUnits($completed->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits())),
            'received' => Money::fromMinorUnits($completed->sum(fn (Sale $sale) => max(0, $sale->receivedAmountInMinorUnits()))),
            'receivable_due' => Money::fromMinorUnits($completed->sum(fn (Sale $sale) => $sale->dueAmountInMinorUnits())),
        ]];
    }

    private function vehicleProfitReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'date', 'label' => 'Sale date'],
            ['key' => 'invoice', 'label' => 'Sale invoice'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'sale_total', 'label' => 'Sale total', 'money' => true],
            ['key' => 'purchase_total', 'label' => 'Purchase total', 'money' => true],
            ['key' => 'vehicle_expenses', 'label' => 'Vehicle expenses', 'money' => true],
            ['key' => 'vehicle_cost', 'label' => 'Total vehicle cost', 'money' => true],
            ['key' => 'gross_profit', 'label' => 'Gross profit', 'money' => true],
        ]);

        $sales = Sale::query()
            ->with(['vehicle.purchase', 'vehicle.purchaseItems.purchase', 'vehicle.expenses.category', 'items.vehicle.purchase', 'items.vehicle.purchaseItems.purchase', 'items.vehicle.expenses.category'])
            ->where('status', 'completed')
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where(function (Builder $query) use ($vehicleId) {
                $query->where('vehicle_id', $vehicleId)
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
            }))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"))
                        ->orWhereHas('items.vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"));
                });
            })
            ->latest('sold_at')
            ->get();

        $rows = $sales->map(function (Sale $sale) {
            $purchaseCostMinor = $this->saleTransactionPurchaseCostMinor($sale);
            $expenseMinor = $this->saleTransactionExpenseMinor($sale);
            $costMinor = $purchaseCostMinor + $expenseMinor;
            $saleMinor = $sale->grossPayableInMinorUnits();

            return [
                'date' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'invoice' => $sale->invoice_number,
                'vehicle' => $this->transactionVehicleNames($sale),
                'sale_total' => Money::fromMinorUnits($saleMinor),
                'purchase_total' => Money::fromMinorUnits($purchaseCostMinor),
                'vehicle_expenses' => Money::fromMinorUnits($expenseMinor),
                'vehicle_cost' => Money::fromMinorUnits($costMinor),
                'gross_profit' => Money::fromMinorUnits($saleMinor - $costMinor),
            ];
        });

        $saleTotal = $sales->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits());
        $costTotal = $sales->sum(fn (Sale $sale) => $this->saleTransactionCostMinor($sale));

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'sales_total' => Money::fromMinorUnits($saleTotal),
            'vehicle_cost' => Money::fromMinorUnits($costTotal),
            'gross_profit' => Money::fromMinorUnits($saleTotal - $costTotal),
        ]];
    }

    private function monthlyProfitLossReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'gross_profit', 'label' => 'Vehicle gross profit', 'money' => true],
            ['key' => 'general_expenses', 'label' => 'General expenses', 'money' => true],
            ['key' => 'net_profit', 'label' => 'Net profit', 'money' => true],
        ]);

        $sales = Sale::query()
            ->with(['vehicle.purchase', 'vehicle.purchaseItems.purchase', 'vehicle.expenses.category', 'items.vehicle.purchase', 'items.vehicle.purchaseItems.purchase', 'items.vehicle.expenses.category'])
            ->where('status', 'completed')
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->get();
        $generalExpenses = Expense::query()
            ->with('category')
            ->where('status', '!=', 'voided')
            ->whereHas('category', fn (Builder $query) => $query->where('type', 'general'))
            ->when($from, fn (Builder $query) => $query->where('expense_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('expense_at', '<=', $to))
            ->get();

        $months = collect();
        $sales->each(fn (Sale $sale) => $months->push($sale->sold_at->timezone(Setting::timezone())->format('Y-m')));
        $generalExpenses->each(fn (Expense $expense) => $months->push($expense->expense_at->timezone(Setting::timezone())->format('Y-m')));
        $months = $months->unique()->sortDesc();

        $rows = $months->map(function (string $month) use ($sales, $generalExpenses) {
            $grossMinor = $sales
                ->filter(fn (Sale $sale) => $sale->sold_at->timezone(Setting::timezone())->format('Y-m') === $month)
                ->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits() - $this->saleTransactionCostMinor($sale));
            $generalMinor = $generalExpenses
                ->filter(fn (Expense $expense) => $expense->expense_at->timezone(Setting::timezone())->format('Y-m') === $month)
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));

            return [
                'month' => $month,
                'gross_profit' => Money::fromMinorUnits($grossMinor),
                'general_expenses' => Money::fromMinorUnits($generalMinor),
                'net_profit' => Money::fromMinorUnits($grossMinor - $generalMinor),
            ];
        })->values();

        $grossTotal = $rows->sum(fn (array $row) => $this->moneyToMinorUnitsSafe($row['gross_profit']));
        $expenseTotal = $rows->sum(fn (array $row) => Money::toMinorUnits($row['general_expenses']));

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'gross_profit' => Money::fromMinorUnits($grossTotal),
            'general_expenses' => Money::fromMinorUnits($expenseTotal),
            'net_profit' => Money::fromMinorUnits($grossTotal - $expenseTotal),
        ]];
    }

    private function vehicleExpenseReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        return $this->expenseReport('vehicle', $filters, $from, $to);
    }

    private function generalExpenseReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        return $this->expenseReport('general', $filters, $from, $to);
    }

    private function expenseReport(string $type, array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'expense_number', 'label' => 'Expense number'],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'amount', 'label' => 'Amount', 'money' => true],
            ['key' => 'paid', 'label' => 'Paid', 'money' => true],
            ['key' => 'due', 'label' => 'Due', 'money' => true],
            ['key' => 'description', 'label' => 'Description'],
        ]);

        $expenses = Expense::query()
            ->with(['category', 'vehicle', 'payments'])
            ->where('status', '!=', 'voided')
            ->whereHas('category', fn (Builder $query) => $query->where('type', $type))
            ->when($from, fn (Builder $query) => $query->where('expense_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('expense_at', '<=', $to))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where('vehicle_id', $vehicleId))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('expense_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('expense_at')
            ->get();

        $rows = $expenses->map(fn (Expense $expense) => [
            'date' => $expense->expense_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'expense_number' => $expense->expense_number,
            'category' => $expense->category?->name ?: '-',
            'vehicle' => $expense->vehicle?->title ?: '-',
            'amount' => $expense->amount,
            'paid' => Money::fromMinorUnits($expense->paidAmountInMinorUnits()),
            'due' => Money::fromMinorUnits($expense->dueAmountInMinorUnits()),
            'description' => $expense->description ?: '-',
        ]);

        $amount = $expenses->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));
        $paid = $expenses->sum(fn (Expense $expense) => $expense->paidAmountInMinorUnits());

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'expense_total' => Money::fromMinorUnits($amount),
            'paid' => Money::fromMinorUnits($paid),
            'due' => Money::fromMinorUnits($amount - $paid),
        ]];
    }

    private function customerReceivablesReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'invoice', 'label' => 'Sale invoice'],
            ['key' => 'date', 'label' => 'Sale date'],
            ['key' => 'customer', 'label' => 'Customer'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'total', 'label' => 'Sale total', 'money' => true],
            ['key' => 'received', 'label' => 'Received', 'money' => true],
            ['key' => 'due', 'label' => 'Receivable', 'money' => true],
        ]);

        $sales = Sale::query()
            ->with(['party', 'vehicle', 'items.vehicle', 'payments', 'bookings.payments'])
            ->where('status', 'completed')
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where(function (Builder $query) use ($vehicleId) {
                $query->where('vehicle_id', $vehicleId)
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
            }))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('sold_at')
            ->get()
            ->filter(fn (Sale $sale) => $sale->dueAmountInMinorUnits() > 0);

        $rows = $sales->map(fn (Sale $sale) => [
            'invoice' => $sale->invoice_number,
            'date' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'customer' => $sale->party?->name ?: '-',
            'vehicle' => $this->transactionVehicleNames($sale),
            'total' => Money::fromMinorUnits($sale->grossPayableInMinorUnits()),
            'received' => Money::fromMinorUnits(max(0, $sale->receivedAmountInMinorUnits())),
            'due' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
        ]);

        $total = $sales->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits());
        $received = $sales->sum(fn (Sale $sale) => max(0, $sale->receivedAmountInMinorUnits()));
        $due = $sales->sum(fn (Sale $sale) => $sale->dueAmountInMinorUnits());

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'sale_total' => Money::fromMinorUnits($total),
            'received' => Money::fromMinorUnits($received),
            'receivable' => Money::fromMinorUnits($due),
        ]];
    }

    private function supplierPayablesReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'invoice', 'label' => 'Purchase invoice'],
            ['key' => 'date', 'label' => 'Purchase date'],
            ['key' => 'supplier', 'label' => 'Supplier'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'total', 'label' => 'Purchase total', 'money' => true],
            ['key' => 'paid', 'label' => 'Paid', 'money' => true],
            ['key' => 'due', 'label' => 'Payable', 'money' => true],
        ]);

        $purchases = Purchase::query()
            ->with(['party', 'vehicle', 'items.vehicle', 'payments'])
            ->when($from, fn (Builder $query) => $query->where('purchased_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('purchased_at', '<=', $to))
            ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where(function (Builder $query) use ($vehicleId) {
                $query->where('vehicle_id', $vehicleId)
                    ->orWhereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
            }))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('purchased_at')
            ->get()
            ->filter(fn (Purchase $purchase) => $purchase->dueAmountInMinorUnits() > 0);

        $rows = $purchases->map(fn (Purchase $purchase) => [
            'invoice' => $purchase->invoice_number,
            'date' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'supplier' => $purchase->party?->name ?: '-',
            'vehicle' => $this->transactionVehicleNames($purchase),
            'total' => Money::fromMinorUnits($purchase->grossPayableInMinorUnits()),
            'paid' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
            'due' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
        ]);

        $total = $purchases->sum(fn (Purchase $purchase) => $purchase->grossPayableInMinorUnits());
        $paid = $purchases->sum(fn (Purchase $purchase) => max(0, $purchase->paidAmountInMinorUnits()));
        $due = $purchases->sum(fn (Purchase $purchase) => $purchase->dueAmountInMinorUnits());

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'purchase_total' => Money::fromMinorUnits($total),
            'paid' => Money::fromMinorUnits($paid),
            'payable' => Money::fromMinorUnits($due),
        ]];
    }

    private function paymentHistoryReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        return $this->paymentReportRows($filters, $from, $to, 'payment_history');
    }

    private function cashBookReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        return $this->paymentReportRows($filters, $from, $to, 'cash_book');
    }

    private function paymentReportRows(array $filters, ?Carbon $from, ?Carbon $to, string $reportType): array
    {
        $columns = $this->columns([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'payment_number', 'label' => 'Payment number'],
            ['key' => 'direction', 'label' => 'Direction'],
            ['key' => 'type', 'label' => 'Type'],
            ['key' => 'party', 'label' => 'Party'],
            ['key' => 'vehicle', 'label' => 'Vehicle'],
            ['key' => 'method', 'label' => 'Method'],
            ['key' => 'reference', 'label' => 'Reference'],
            ['key' => 'amount', 'label' => 'Amount', 'money' => true],
        ]);

        $payments = Payment::query()
            ->with(['party', 'vehicle', 'payable', 'creator'])
            ->when($from, fn (Builder $query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('paid_at', '<=', $to))
            ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
            ->when($filters['vehicle_id'] ?? null, function (Builder $query, int $vehicleId) {
                $query->where(function (Builder $query) use ($vehicleId) {
                    $query->where('vehicle_id', $vehicleId)
                        ->orWhereHasMorph('payable', [Sale::class, Purchase::class], function (Builder $payableQuery) use ($vehicleId) {
                            $payableQuery->whereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
                        });
                });
            })
            ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('method', $method))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search) {
                $query->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->where('title', 'like', "%{$search}%"))
                    ->orWhereHasMorph('payable', [Sale::class, Purchase::class], function (Builder $payableQuery) use ($search) {
                        $payableQuery->whereHas('items.vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%"));
                    });
            }))
            ->latest('paid_at')
            ->latest('id')
            ->get();

        $rows = $payments->map(fn (Payment $payment) => [
            'date' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'payment_number' => $payment->payment_number,
            'direction' => strtoupper($payment->direction),
            'type' => str_replace('_', ' ', ucwords($payment->payment_type, '_')),
            'party' => $payment->party?->name ?: '-',
            'vehicle' => $this->paymentVehicleNames($payment),
            'method' => ucwords(str_replace('_', ' ', $payment->method)),
            'reference' => $payment->reference ?: '-',
            'amount' => $payment->amount,
        ]);

        $moneyIn = $payments->where('direction', 'in')->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount));
        $moneyOut = $payments->where('direction', 'out')->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount));

        return ['columns' => $columns, 'rows' => $rows, 'totals' => [
            'money_in' => Money::fromMinorUnits($moneyIn),
            'money_out' => Money::fromMinorUnits($moneyOut),
            'net' => Money::fromMinorUnits($moneyIn - $moneyOut),
        ]];
    }

    private function monthlySummaryReport(array $filters, ?Carbon $from, ?Carbon $to): array
    {
        $columns = $this->columns([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'purchases', 'label' => 'Purchases', 'money' => true],
            ['key' => 'sales', 'label' => 'Sales', 'money' => true],
            ['key' => 'gross_profit', 'label' => 'Gross profit', 'money' => true],
            ['key' => 'vehicle_expenses', 'label' => 'Vehicle expenses', 'money' => true],
            ['key' => 'general_expenses', 'label' => 'General expenses', 'money' => true],
            ['key' => 'net_profit', 'label' => 'Net profit', 'money' => true],
            ['key' => 'money_in', 'label' => 'Cash in', 'money' => true],
            ['key' => 'money_out', 'label' => 'Cash out', 'money' => true],
            ['key' => 'cash_balance', 'label' => 'Cash movement', 'money' => true],
        ]);

        $purchases = Purchase::query()
            ->when($from, fn (Builder $query) => $query->where('purchased_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('purchased_at', '<=', $to))
            ->get();
        $sales = Sale::query()
            ->with(['vehicle.purchase', 'vehicle.purchaseItems.purchase', 'vehicle.expenses.category', 'items.vehicle.purchase', 'items.vehicle.purchaseItems.purchase', 'items.vehicle.expenses.category'])
            ->where('status', 'completed')
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->get();
        $expenses = Expense::query()
            ->with('category')
            ->where('status', '!=', 'voided')
            ->when($from, fn (Builder $query) => $query->where('expense_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('expense_at', '<=', $to))
            ->get();
        $payments = Payment::query()
            ->when($from, fn (Builder $query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('paid_at', '<=', $to))
            ->get();

        $months = collect()
            ->merge($purchases->map(fn (Purchase $purchase) => $purchase->purchased_at->timezone(Setting::timezone())->format('Y-m')))
            ->merge($sales->map(fn (Sale $sale) => $sale->sold_at->timezone(Setting::timezone())->format('Y-m')))
            ->merge($expenses->map(fn (Expense $expense) => $expense->expense_at->timezone(Setting::timezone())->format('Y-m')))
            ->merge($payments->map(fn (Payment $payment) => $payment->paid_at->timezone(Setting::timezone())->format('Y-m')))
            ->unique()
            ->sortDesc();

        $completedSaleIds = Sale::query()->where('status', 'completed')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $rows = $months->map(function (string $month) use ($purchases, $sales, $expenses, $payments, $completedSaleIds) {
            $purchaseMinor = $purchases
                ->filter(fn (Purchase $purchase) => $purchase->purchased_at->timezone(Setting::timezone())->format('Y-m') === $month)
                ->sum(fn (Purchase $purchase) => $purchase->grossPayableInMinorUnits());
            $saleMinor = $sales
                ->filter(fn (Sale $sale) => $sale->sold_at->timezone(Setting::timezone())->format('Y-m') === $month)
                ->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits());
            $grossMinor = $sales
                ->filter(fn (Sale $sale) => $sale->sold_at->timezone(Setting::timezone())->format('Y-m') === $month)
                ->sum(fn (Sale $sale) => $sale->grossPayableInMinorUnits() - $this->saleTransactionCostMinor($sale));
            $vehicleExpenseMinor = $expenses
                ->filter(fn (Expense $expense) => $expense->expense_at->timezone(Setting::timezone())->format('Y-m') === $month
                    && $expense->category?->type === 'vehicle')
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));
            $generalExpenseMinor = $expenses
                ->filter(fn (Expense $expense) => $expense->expense_at->timezone(Setting::timezone())->format('Y-m') === $month
                    && $expense->category?->type === 'general')
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));
            $monthPayments = $payments->filter(fn (Payment $payment) => $payment->paid_at->timezone(Setting::timezone())->format('Y-m') === $month);
            $moneyIn = $monthPayments
                ->where('direction', 'in')
                ->filter(function (Payment $payment) use ($completedSaleIds) {
                    if (in_array($payment->payment_type, ['sale', 'sale_refund_reversal'], true)
                        && in_array($payment->payable_type, ['sale', Sale::class], true)) {
                        return in_array((int) $payment->payable_id, $completedSaleIds, true);
                    }
                    return true;
                })
                ->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount));
            $moneyOut = $monthPayments->where('direction', 'out')->sum(fn (Payment $payment) => Money::toMinorUnits($payment->amount));

            return [
                'month' => $month,
                'purchases' => Money::fromMinorUnits($purchaseMinor),
                'sales' => Money::fromMinorUnits($saleMinor),
                'gross_profit' => Money::fromMinorUnits($grossMinor),
                'vehicle_expenses' => Money::fromMinorUnits($vehicleExpenseMinor),
                'general_expenses' => Money::fromMinorUnits($generalExpenseMinor),
                'net_profit' => Money::fromMinorUnits($grossMinor - $generalExpenseMinor),
                'money_in' => Money::fromMinorUnits($moneyIn),
                'money_out' => Money::fromMinorUnits($moneyOut),
                'cash_balance' => Money::fromMinorUnits($moneyIn - $moneyOut),
            ];
        })->values();

        $totals = [
            'purchases' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['purchases']))),
            'sales' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['sales']))),
            'gross_profit' => Money::fromMinorUnits($rows->sum(fn (array $row) => $this->moneyToMinorUnitsSafe($row['gross_profit']))),
            'vehicle_expenses' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['vehicle_expenses']))),
            'general_expenses' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['general_expenses']))),
            'net_profit' => Money::fromMinorUnits($rows->sum(fn (array $row) => $this->moneyToMinorUnitsSafe($row['net_profit']))),
            'money_in' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['money_in']))),
            'money_out' => Money::fromMinorUnits($rows->sum(fn (array $row) => Money::toMinorUnits($row['money_out']))),
            'cash_balance' => Money::fromMinorUnits($rows->sum(fn (array $row) => $this->moneyToMinorUnitsSafe($row['cash_balance']))),
        ];

        return ['columns' => $columns, 'rows' => $rows, 'totals' => $totals];
    }

    private function paymentVehicleNames(Payment $payment): string
    {
        if ($payment->payable instanceof Sale || $payment->payable instanceof Purchase) {
            $names = $payment->payable->lineItems()->pluck('vehicle.title')->filter()->implode(', ');
            if ($names !== '') {
                return $names;
            }
        }

        return $payment->vehicle?->title ?: '-';
    }

    private function transactionVehicleNames(Sale|Purchase $record): string
    {
        return $record->lineItems()
            ->pluck('vehicle.title')
            ->filter()
            ->implode(', ') ?: '-';
    }

    private function vehicleCostMinor(Vehicle $vehicle): int
    {
        $purchaseMinor = $vehicle->purchaseCostInMinorUnits() ?? 0;
        $expenseMinor = $vehicle->expenses
            ->where('category.type', 'vehicle')->where('status', '!=', 'voided')
            ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount));

        return $purchaseMinor + $expenseMinor;
    }

    private function saleTransactionPurchaseCostMinor(Sale $sale): int
    {
        return $sale->lineItems()->sum(fn (array $line) => $line['vehicle']
            ? ($line['vehicle']->purchaseCostInMinorUnits() ?? 0)
            : 0);
    }

    private function saleTransactionExpenseMinor(Sale $sale): int
    {
        return $sale->lineItems()->sum(fn (array $line) => $line['vehicle']
            ? $line['vehicle']->expenses
                ->where('category.type', 'vehicle')->where('status', '!=', 'voided')
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount))
            : 0);
    }

    private function saleTransactionCostMinor(Sale $sale): int
    {
        return $this->saleTransactionPurchaseCostMinor($sale) + $this->saleTransactionExpenseMinor($sale);
    }

    private function vehicleCostString(Vehicle $vehicle): string
    {
        return Money::fromMinorUnits($this->vehicleCostMinor($vehicle));
    }

    private function columns(array $columns): array
    {
        return array_map(fn (array $column) => [
            'key' => $column['key'],
            'label' => $column['label'],
            'align' => $column['money'] ?? false ? 'right' : 'left',
            'money' => $column['money'] ?? false,
        ], $columns);
    }

    private function csvSafe(string|int|float|null $value): string
    {
        $value = (string) ($value ?? '');
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }
        return $value;
    }

    private function moneyToMinorUnitsSafe(mixed $value): int
    {
        $amount = trim((string) ($value ?? ''));
        if ($amount === '' || strtolower($amount) === 'null') {
            return 0;
        }

        // Accept common numeric formats (commas/spaces/currency symbols) for price_note.
        $normalized = preg_replace('/[,\sRsPKR₨]/i', '', $amount) ?? $amount;
        $normalized = trim($normalized);

        if (preg_match('/^-?\d+(?:\.\d+)?$/', $normalized) !== 1) {
            return 0;
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '-');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);
        $minor = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$minor : $minor;
    }
}
