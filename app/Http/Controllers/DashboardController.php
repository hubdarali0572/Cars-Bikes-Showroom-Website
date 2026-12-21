<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\Faq;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Service;
use App\Models\Team;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Money;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);
        $month = $filters['month'] ?? now(Setting::timezone())->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $month, Setting::timezone())->startOfMonth()->utc();
        $monthEnd = Carbon::createFromFormat('Y-m', $month, Setting::timezone())->endOfMonth()->utc();

        $canView = [
            'users' => $user->can(Permissions::VIEW_USER),
            'categories' => $user->can(Permissions::VIEW_CATEGORY),
            'brands' => $user->can(Permissions::VIEW_BRAND),
            'vehicle_models' => $user->can(Permissions::VIEW_VEHICLE_MODEL),
            'vehicles' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_sold' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_available' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_booked' => $user->can(Permissions::VIEW_VEHICLE),
            'faqs' => $user->can(Permissions::VIEW_FAQ),
            'services' => $user->can(Permissions::VIEW_SERVICE),
            'galleries' => $user->can(Permissions::VIEW_GALLERY),
            'clients' => $user->can(Permissions::VIEW_CLIENT),
            'teams' => $user->can(Permissions::VIEW_TEAM),
            'roles' => $user->can(Permissions::VIEW_ROLE),
            'payments' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_PAYMENT),
            'financial_reports' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_FINANCIAL_REPORT),
            'total_purchases' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_PURCHASE),
            'total_sales' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_SALE),
            'total_receivable' => $user->isSuperAdmin() || ($user->can(Permissions::VIEW_SALE) && $user->can(Permissions::VIEW_CUSTOMER)),
            'total_payable' => $user->isSuperAdmin() || ($user->can(Permissions::VIEW_PURCHASE) && $user->can(Permissions::VIEW_SUPPLIER)),
            'monthly_expenses' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_EXPENSE),
            'monthly_gross_profit' => $user->isSuperAdmin()
                || ($user->can(Permissions::VIEW_SALE) && $user->can(Permissions::VIEW_VEHICLE_PROFIT)),
            'monthly_net_profit' => $user->isSuperAdmin()
                || ($user->can(Permissions::VIEW_FINANCIAL_REPORT)
                    && $user->can(Permissions::VIEW_SALE)
                    && $user->can(Permissions::VIEW_EXPENSE)),
        ];

        // One grouped query keeps the vehicle status counts consistent.
        $vehicleStatusCounts = $canView['vehicles']
            ? OwnerScope::apply(Vehicle::query())
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        $purchaseQuery = Purchase::query()->with(['party', 'vehicle', 'payments']);

        $totalPurchases = $canView['total_purchases']
            ? $purchaseQuery->get()->sum(fn (Purchase $purchase) => Money::toMinorUnits($purchase->total_amount))
            : null;
        $totalSales = $canView['total_sales']
            ? Sale::query()->with(['party', 'vehicle', 'payments', 'vehicle.purchase', 'vehicle.expenses.category', 'bookings.payments'])
                ->where('status', 'completed')->get()
                ->sum(fn (Sale $sale) => Money::toMinorUnits($sale->total_amount))
            : null;
        $totalReceivable = $canView['total_receivable']
            ? Sale::query()->with(['payments', 'vehicle.purchase', 'vehicle.expenses.category', 'bookings.payments'])
                ->where('status', 'completed')->get()
                ->sum(fn (Sale $sale) => $sale->dueAmountInMinorUnits())
            : null;
        $totalPayable = $canView['total_payable']
            ? Purchase::query()->with(['payments'])->get()
                ->sum(fn (Purchase $purchase) => $purchase->dueAmountInMinorUnits())
            : null;

        $monthlyExpenses = $canView['monthly_expenses']
            ? Expense::query()->with(['category', 'vehicle', 'payments'])
                ->where('expense_at', '>=', $monthStart)
                ->where('expense_at', '<=', $monthEnd)
                ->get()
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount))
            : null;

        $monthlySales = $canView['monthly_gross_profit'] || $canView['monthly_net_profit']
            ? Sale::query()
                ->with(['vehicle.purchase', 'vehicle.expenses.category'])
                ->where('status', 'completed')
                ->where('sold_at', '>=', $monthStart)
                ->where('sold_at', '<=', $monthEnd)
                ->get()
            : collect();

        $monthlyGrossProfit = $canView['monthly_gross_profit'] || $canView['monthly_net_profit']
            ? $monthlySales->sum(function (Sale $sale) {
                $vehicle = $sale->vehicle;
                $purchaseMinor = $vehicle?->purchase
                    ? Money::toMinorUnits($vehicle->purchase->total_amount)
                    : ($vehicle?->purchase_price ? Money::toMinorUnits($vehicle->purchase_price) : 0);
                $vehicleExpenseMinor = $vehicle
                    ? $vehicle->expenses->where('category.type', 'vehicle')
                        ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount))
                    : 0;
                return Money::toMinorUnits($sale->total_amount) - $purchaseMinor - $vehicleExpenseMinor;
            })
            : null;

        $monthlyGeneralExpenses = $canView['monthly_net_profit']
            ? Expense::query()->with(['category'])
                ->whereHas('category', fn ($query) => $query->where('type', 'general'))
                ->where('expense_at', '>=', $monthStart)
                ->where('expense_at', '<=', $monthEnd)
                ->get()
                ->sum(fn (Expense $expense) => Money::toMinorUnits($expense->amount))
            : null;
        $monthlyNetProfit = $canView['monthly_net_profit'] && $monthlyGrossProfit !== null
            ? $monthlyGrossProfit - ($monthlyGeneralExpenses ?? 0)
            : null;

        $stats = [
            'users' => $user->isSuperAdmin() && $canView['users']
                    ? OwnerScope::apply(User::query(), 'created_by')
                        ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'superadmin'))
                        ->count()
                    : null,
            'categories' => $canView['categories'] ? OwnerScope::apply(Category::query())->count() : null,
            'brands' => $canView['brands'] ? OwnerScope::apply(Brand::query())->count() : null,
            'vehicle_models' => $canView['vehicle_models'] ? OwnerScope::apply(VehicleModel::query())->count() : null,
            'vehicles' => $canView['vehicles'] ? OwnerScope::apply(Vehicle::query())->count() : null,
            'vehicles_sold' => $canView['vehicles_sold'] ? (int) ($vehicleStatusCounts['sold'] ?? 0) : null,
            'vehicles_available' => $canView['vehicles_available'] ? (int) ($vehicleStatusCounts['available'] ?? 0) : null,
            'vehicles_booked' => $canView['vehicles_booked'] ? (int) ($vehicleStatusCounts['booked'] ?? 0) : null,
            'services' => $canView['services'] ? OwnerScope::apply(Service::query())->count() : null,
            'clients' => $canView['clients'] ? OwnerScope::apply(Client::query())->count() : null,
            'teams' => $canView['teams'] ? OwnerScope::apply(Team::query())->count() : null,
            'total_purchases' => $totalPurchases === null ? null : Money::fromMinorUnits($totalPurchases),
            'total_sales' => $totalSales === null ? null : Money::fromMinorUnits($totalSales),
            'total_receivable' => $totalReceivable === null ? null : Money::fromMinorUnits($totalReceivable),
            'total_payable' => $totalPayable === null ? null : Money::fromMinorUnits($totalPayable),
            'monthly_expenses' => $monthlyExpenses === null ? null : Money::fromMinorUnits($monthlyExpenses),
            'monthly_gross_profit' => $monthlyGrossProfit === null ? null : Money::fromMinorUnits($monthlyGrossProfit),
            'monthly_net_profit' => $monthlyNetProfit === null ? null : Money::fromMinorUnits($monthlyNetProfit),
        ];

        $recent = [
            'vehicles' => $canView['vehicles']
                ? OwnerScope::apply(Vehicle::query())->latest()->limit(11)
                    ->get(['id', 'title', 'status', 'published_at', 'created_at'])
                    ->map(fn (Vehicle $vehicle) => [
                        'title' => $vehicle->title,
                        'status' => $vehicle->status,
                        'published_at' => $vehicle->published_at?->toISOString(),
                        'created_at' => $vehicle->created_at?->toISOString(),
                    ])
                : [],
            'sales' => $canView['total_sales']
                ? Sale::query()->with(['party', 'vehicle'])
                    ->latest('sold_at')
                    ->limit(5)
                    ->get(['id', 'invoice_number', 'party_id', 'vehicle_id', 'sold_at', 'total_amount', 'status'])
                    ->map(fn (Sale $sale) => [
                        'title' => $sale->invoice_number,
                        'party' => $sale->party?->name,
                        'vehicle' => $sale->vehicle?->title,
                        'amount' => $sale->total_amount,
                        'status' => $sale->status,
                        'created_at' => $sale->sold_at?->toISOString(),
                    ])
                : [],
            'purchases' => $canView['total_purchases']
                ? Purchase::query()->with(['party', 'vehicle'])
                    ->latest('purchased_at')
                    ->limit(5)
                    ->get(['id', 'invoice_number', 'party_id', 'vehicle_id', 'purchased_at', 'total_amount'])
                    ->map(fn (Purchase $purchase) => [
                        'title' => $purchase->invoice_number,
                        'party' => $purchase->party?->name,
                        'vehicle' => $purchase->vehicle?->title,
                        'amount' => $purchase->total_amount,
                        'created_at' => $purchase->purchased_at?->toISOString(),
                    ])
                : [],
            'payments' => ($user->isSuperAdmin() || $user->can(Permissions::VIEW_PAYMENT))
                ? Payment::query()->with(['party', 'vehicle'])
                    ->latest('paid_at')
                    ->limit(5)
                    ->get(['id', 'payment_number', 'party_id', 'vehicle_id', 'paid_at', 'amount', 'direction', 'payment_type'])
                    ->map(fn (Payment $payment) => [
                        'title' => $payment->payment_number,
                        'party' => $payment->party?->name,
                        'vehicle' => $payment->vehicle?->title,
                        'amount' => $payment->amount,
                        'direction' => $payment->direction,
                        'created_at' => $payment->paid_at?->toISOString(),
                    ])
                : [],
        ];

        $quickActions = [
            'users' => $user->can(Permissions::CREATE_USER),
            'roles' => $user->can(Permissions::CREATE_ROLE),
            'categories' => $user->can(Permissions::CREATE_CATEGORY),
            'brands' => $user->can(Permissions::CREATE_BRAND),
            'vehicle_models' => $user->can(Permissions::CREATE_VEHICLE_MODEL),
            'vehicles' => $user->can(Permissions::CREATE_VEHICLE),
            'faqs' => $user->can(Permissions::CREATE_FAQ),
            'services' => $user->can(Permissions::CREATE_SERVICE),
            'galleries' => $user->can(Permissions::CREATE_GALLERY),
            'clients' => $user->can(Permissions::CREATE_CLIENT),
            'teams' => $user->can(Permissions::CREATE_TEAM),
            'purchases' => $user->isSuperAdmin() || $user->can(Permissions::CREATE_PURCHASE),
            'sales' => $user->isSuperAdmin() || $user->can(Permissions::CREATE_SALE),
            'expenses' => $user->isSuperAdmin() || $user->can(Permissions::CREATE_EXPENSE),
            'payments' => $user->isSuperAdmin() || $user->can(Permissions::VIEW_PAYMENT),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'canView' => $canView,
            'quickActions' => $quickActions,
            'recent' => $recent,
            'financialMonth' => $month,
        ]);
    }
}
