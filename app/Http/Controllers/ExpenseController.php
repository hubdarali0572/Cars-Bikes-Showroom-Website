<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;

class ExpenseController extends Controller implements HasMiddleware
{
    private const TIMEZONE = 'Asia/Karachi';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_EXPENSE),
            new Middleware('permission:'.Permissions::CREATE_EXPENSE, only: ['create', 'store', 'recordPayment']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_EXPENSE);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(ExpenseCategory::TYPES)],
            'category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')],
            'vehicle_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], self::TIMEZONE)->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], self::TIMEZONE)->endOfDay()->utc()
            : null;

        $expenses = Expense::query()
            ->with(['category', 'vehicle'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('expense_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('type', $type)))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['vehicle_id'] ?? null, fn (Builder $query, int $vehicleId) => $query->where('vehicle_id', $vehicleId))
            ->when($from, fn (Builder $query) => $query->where('expense_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('expense_at', '<=', $to))
            ->latest('expense_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Expense $expense) => $this->formatExpense($expense));

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'type' => $filters['type'] ?? '',
                'category_id' => $filters['category_id'] ?? '',
                'vehicle_id' => $filters['vehicle_id'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'categories' => ExpenseCategory::query()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']),
            'vehicles' => Vehicle::withTrashed()
                ->orderBy('title')
                ->get(['id', 'title', 'registration_number'])
                ->map(fn (Vehicle $vehicle) => $this->formatVehicle($vehicle)),
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_EXPENSE);

        return Inertia::render('Expenses/Create', [
            'categories' => ExpenseCategory::query()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']),
            'vehicles' => Vehicle::query()
                ->orderBy('title')
                ->get(['id', 'title', 'registration_number'])
                ->map(fn (Vehicle $vehicle) => $this->formatVehicle($vehicle)),
            'paymentMethods' => Payment::METHODS,
            'defaultExpenseAt' => now(self::TIMEZONE)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request, PaymentService $payments)
    {
        $this->authorize(Permissions::CREATE_EXPENSE);

        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')],
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->whereNull('deleted_at'),
            ],
            'expense_at' => ['required', 'date'],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $amount = Money::toMinorUnits($data['amount']);
        $expenseAt = Carbon::parse($data['expense_at'], self::TIMEZONE);
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $storedPath = $request->file('attachment')->store('expenses', 'local');
            if (! is_string($storedPath) || $storedPath === '') {
                throw new RuntimeException('Unable to store the expense receipt attachment.');
            }
            $attachmentPath = $storedPath;
        }

        $transactionCommitted = false;
        try {
            $expense = DB::transaction(function () use ($data, $amount, $expenseAt, $payments, $request, $attachmentPath) {
                $category = ExpenseCategory::query()->whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
                if ($category->type === 'vehicle' && empty($data['vehicle_id'])) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => __('validation.required', ['attribute' => __('ui.expenses.vehicle')]),
                    ]);
                }
                if ($category->type === 'general' && ! empty($data['vehicle_id'])) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => __('ui.expenses.general_must_not_have_vehicle'),
                    ]);
                }

                if (! in_array($category->type, ExpenseCategory::TYPES, true)) {
                    throw ValidationException::withMessages([
                        'category_id' => __('ui.expenses.invalid_category_type'),
                    ]);
                }

                $vehicle = null;
                if ($category->type === 'vehicle') {
                    $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
                }

                $expense = Expense::create([
                    'expense_number' => null,
                    'category_id' => $category->id,
                    'vehicle_id' => $vehicle?->id,
                    'created_by' => $request->user()->id,
                    'expense_at' => $expenseAt->copy()->utc(),
                    'amount' => Money::fromMinorUnits($amount),
                    'description' => $data['description'] ?? null,
                    'attachment_path' => $attachmentPath,
                ]);
                $expense->expense_number = 'EXP-'.$expenseAt->copy()
                    ->timezone(self::TIMEZONE)
                    ->format('Ymd').'-'.str_pad((string) $expense->id, 6, '0', STR_PAD_LEFT);
                $expense->save();

                $payments->recordExpensePayment(
                    $expense,
                    Money::fromMinorUnits($amount),
                    $data['method'],
                    $expenseAt,
                    $data['reference'] ?? null,
                    $data['description'] ?? null,
                    $request->user()->id,
                );

                return $expense;
            });
            $transactionCommitted = true;
        } finally {
            if (! $transactionCommitted && $attachmentPath !== null) {
                Storage::disk('local')->delete($attachmentPath);
            }
        }

        return redirect()->route('expenses.show', $expense)->with('success', __('ui.flash.expense_created'));
    }

    public function recordPayment(Request $request, Expense $expense, PaymentService $payments)
    {
        $this->authorize(Permissions::CREATE_EXPENSE);

        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_at' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $paidAt = isset($data['paid_at'])
            ? Carbon::parse($data['paid_at'], self::TIMEZONE)
            : now(self::TIMEZONE);

        $payments->recordExpensePayment(
            $expense,
            (string) $data['amount'],
            $data['method'],
            $paidAt,
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            $request->user()->id,
        );

        return redirect()->route('expenses.show', $expense)->with('success', __('ui.flash.payment_created'));
    }

    public function show(Request $request, Expense $expense)
    {
        $this->authorize(Permissions::VIEW_EXPENSE);
        $expense->load(['category', 'vehicle', 'payments.creator', 'payments.reversesPayment', 'creator']);

        return Inertia::render('Expenses/Show', [
            'expense' => $this->formatExpense($expense, true),
            'paymentMethods' => Payment::METHODS,
            'defaultPaidAt' => now(self::TIMEZONE)->format('Y-m-d\TH:i'),
            'canRecordPayment' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CREATE_EXPENSE))
                && $expense->dueAmountInMinorUnits() > 0,
        ]);
    }

    public function downloadAttachment(Expense $expense)
    {
        $this->authorize(Permissions::VIEW_EXPENSE);
        abort_unless($expense->attachment_path && Storage::disk('local')->exists($expense->attachment_path), 404);

        return Storage::disk('local')->download($expense->attachment_path);
    }

    private function formatExpense(Expense $expense, bool $withPayments = false): array
    {
        $data = [
            'id' => $expense->id,
            'expense_number' => $expense->expense_number,
            'expense_at' => $expense->expense_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
            'amount' => $expense->amount,
            'description' => $expense->description,
            'has_attachment' => (bool) $expense->attachment_path,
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

        if ($withPayments) {
            $data['paid_amount'] = Money::fromMinorUnits($expense->paidAmountInMinorUnits());
            $data['due_amount'] = Money::fromMinorUnits($expense->dueAmountInMinorUnits());
            $data['payments'] = $expense->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                'amount' => $payment->amount,
                'payment_type' => $payment->payment_type,
                'direction' => $payment->direction,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
            ])->values()->all();
        }

        return $data;
    }

    private function formatVehicle(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'title' => $vehicle->title,
            'registration_number' => $vehicle->registration_number,
        ];
    }
}
