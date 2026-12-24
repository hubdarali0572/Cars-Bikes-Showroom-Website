<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Support\ExpenseAnalytics;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_EXPENSE),
            new Middleware('permission:'.Permissions::CREATE_EXPENSE, only: ['create', 'store', 'recordPayment', 'void']),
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
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'period' => ['nullable', Rule::in(['weekly', 'monthly', 'yearly', 'custom'])],
            'week' => ['nullable', 'regex:/^\d{4}-W\d{2}$/'],
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $analytics = new ExpenseAnalytics($filters);
        $vouchers = $analytics->vouchers();
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = 15;
        $expenses = new LengthAwarePaginator(
            $vouchers->forPage($page, $perPage)->map(fn (array $row) => ExpenseAnalytics::formatVoucher($row))->values(),
            $vouchers->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'dashboard' => $analytics->build(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'type' => $filters['type'] ?? '',
                'category_id' => $filters['category_id'] ?? '',
                'vehicle_id' => $filters['vehicle_id'] ?? '',
                'method' => $filters['method'] ?? '',
                'period' => $filters['period'] ?? 'monthly',
                'week' => $filters['week'] ?? '',
                'month' => $filters['month'] ?? '',
                'year' => $filters['year'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'categories' => ExpenseCategory::query()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']),
            'vehicles' => Vehicle::withTrashed()
                ->whereHas('expenses', fn ($query) => $query
                    ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'voided')))
                ->with(['category:id,name', 'brand:id,name', 'model:id,name'])
                ->orderBy('title')
                ->get()
                ->map(fn (Vehicle $vehicle) => $this->formatVehicle($vehicle)),
            'paymentMethods' => Payment::METHODS,
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_EXPENSE);

        return Inertia::render('Expenses/Create', [
            'categories' => ExpenseCategory::query()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']),
            'vehicles' => Vehicle::query()
                ->with(['category:id,name', 'brand:id,name', 'model:id,name'])
                ->orderBy('title')
                ->get()
                ->map(fn (Vehicle $vehicle) => $this->formatVehicle($vehicle)),
            'paymentMethods' => Payment::METHODS,
            'defaultExpenseAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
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
            'initial_payment' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $amount = Money::toMinorUnits($data['amount']);
        $initialPayment = $request->has('initial_payment') && $data['initial_payment'] !== null
            ? Money::toMinorUnits((string) $data['initial_payment'])
            : $amount;
        if ($initialPayment > $amount) {
            throw ValidationException::withMessages([
                'initial_payment' => __('validation.custom.payment.exceeds_due'),
            ]);
        }
        if ($initialPayment > 0 && empty($data['method'])) {
            throw ValidationException::withMessages([
                'method' => __('validation.required', ['attribute' => 'payment method']),
            ]);
        }
        $expenseAt = Carbon::parse($data['expense_at'], Setting::timezone());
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
            $expense = DB::transaction(function () use ($data, $amount, $initialPayment, $expenseAt, $payments, $request, $attachmentPath) {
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
                    'party_id' => $data['party_id'] ?? null,
                    'created_by' => $request->user()->id,
                    'expense_at' => $expenseAt->copy()->utc(),
                    'amount' => Money::fromMinorUnits($amount),
                    'description' => $data['description'] ?? null,
                    'status' => 'active',
                    'attachment_path' => $attachmentPath,
                ]);
                $expense->expense_number = Setting::referenceNumber('expense', $expenseAt, $expense->id);
                $expense->save();

                if ($initialPayment > 0) {
                    $payments->recordExpensePayment(
                        $expense,
                        Money::fromMinorUnits($initialPayment),
                        $data['method'],
                        $expenseAt,
                        $data['reference'] ?? null,
                        $data['description'] ?? null,
                        $request->user()->id,
                    );
                }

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
            ? Carbon::parse($data['paid_at'], Setting::timezone())
            : now(Setting::timezone());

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
            'defaultPaidAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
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

    public function voucher(Expense $expense)
    {
        $this->authorize(Permissions::VIEW_EXPENSE);
        $expense->load(['category', 'vehicle', 'payments.creator', 'creator']);

        return Inertia::render('Expenses/Voucher', [
            'expense' => $this->formatExpense($expense, true),
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
        ]);
    }

    public function void(Request $request, Expense $expense, PaymentService $payments)
    {
        $this->authorize(Permissions::CREATE_EXPENSE);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'refund_reference' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($expense, $data, $payments, $request) {
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if (($locked->status ?? 'active') === 'voided') {
                throw ValidationException::withMessages([
                    'expense' => 'This expense has already been voided.',
                ]);
            }

            $netPaid = $locked->paidAmountInMinorUnits();
            if ($netPaid > 0 && empty($data['refund_method'])) {
                throw ValidationException::withMessages([
                    'refund_method' => 'A refund method is required to reverse paid expense entries.',
                ]);
            }

            if ($netPaid > 0) {
                $remaining = $netPaid;
                $originals = $locked->payments()
                    ->whereIn('payment_type', ['expense_vehicle', 'expense_general'])
                    ->where('direction', 'out')
                    ->orderByDesc('paid_at')
                    ->orderByDesc('id')
                    ->get();

                foreach ($originals as $original) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $alreadyReversed = (int) $original->reversals()->get()
                        ->sum(fn ($r) => Money::toMinorUnits((string) $r->amount));
                    $reversible = max(0, Money::toMinorUnits((string) $original->amount) - $alreadyReversed);
                    if ($reversible <= 0) {
                        continue;
                    }
                    $chunk = min($remaining, $reversible);
                    $payments->reversePayment(
                        $original,
                        Money::fromMinorUnits($chunk),
                        $data['refund_method'],
                        now(Setting::timezone()),
                        $data['refund_reference'] ?? null,
                        $data['reason'],
                        $request->user()->id,
                    );
                    $remaining -= $chunk;
                }
            }

            $locked->update([
                'status' => 'voided',
                'voided_at' => now()->utc(),
                'voided_by' => $request->user()->id,
                'void_reason' => $data['reason'],
            ]);
        });

        return redirect()->route('expenses.show', $expense)->with('success', 'Expense voided successfully.');
    }

    private function formatExpense(Expense $expense, bool $withPayments = false): array
    {
        $data = [
            'id' => $expense->id,
            'expense_number' => $expense->expense_number,
            'expense_at' => $expense->expense_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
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
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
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
            'year' => $vehicle->year,
            'color' => $vehicle->color,
            'engine_number' => $vehicle->engine_number,
            'chassis_number' => $vehicle->chassis_number,
            'category' => $vehicle->category?->name,
            'brand' => $vehicle->brand?->name,
            'model' => $vehicle->model?->name,
        ];
    }
}
