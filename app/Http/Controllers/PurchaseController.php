<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\BookingService;
use App\Services\PurchaseService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PurchaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_PURCHASE, only: ['index', 'show', 'paymentReceipt', 'downloadAttachment', 'invoice']),
            new Middleware('permission:'.Permissions::CREATE_PURCHASE, only: ['create', 'store', 'recordPayment', 'cancel']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;

        $purchases = Purchase::query()
            ->with(['party', 'vehicle.brand', 'vehicle.model', 'payments', 'installmentSchedules'])
            ->withCount('installmentSchedules')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn ($partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn ($vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%"));
                });
            })
            ->when($from, fn ($query) => $query->where('purchased_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('purchased_at', '<=', $to))
            ->latest('purchased_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Purchase $purchase) => $this->formatPurchase($purchase));

        return Inertia::render('Purchases/Index', [
            'purchases' => $purchases,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
        ]);
    }

    public function create(BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_PURCHASE);
        $bookings->expireDueBookings();

        return Inertia::render('Purchases/Create', [
            'suppliers' => Party::suppliers()->orderBy('name')->get(['id', 'name', 'phone']),
            'vehicles' => Vehicle::query()
                ->where('status', 'available')
                ->whereDoesntHave('bookings', fn ($query) => $query
                    ->where('status', 'active')
                    ->where('expires_at', '>', now()->utc()))
                ->whereDoesntHave('purchase')
                ->with(['category:id,name', 'brand:id,name', 'model:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (Vehicle $vehicle) => $this->formatVehicleOption($vehicle)),
            'paymentMethods' => Payment::METHODS,
            'defaultPurchasedAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
            'categories' => \App\Models\Category::orderBy('name')->get(['id', 'name', 'slug']),
            'brands' => \App\Models\Brand::orderBy('name')->get(['id', 'name', 'type']),
            'models' => \App\Models\VehicleModel::orderBy('name')->get(['id', 'name', 'brand_id', 'category_id']),
        ]);
    }

    public function store(Request $request, PaymentService $payments, BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_PURCHASE);

        $data = $request->validate([
            'vehicle_mode' => ['nullable', Rule::in(['existing', 'new'])],
            'vehicle_id' => [
                'nullable',
                'required_unless:vehicle_mode,new',
                'integer',
                Rule::exists('vehicles', 'id')->where('status', 'available')->whereNull('deleted_at'),
            ],
            'new_vehicle_category_id' => ['nullable', 'required_if:vehicle_mode,new', 'integer', Rule::exists('categories', 'id')],
            'new_vehicle_brand_id' => ['nullable', 'required_if:vehicle_mode,new', 'integer', Rule::exists('brands', 'id')],
            'new_vehicle_model_id' => ['nullable', 'integer', Rule::exists('vehicle_models', 'id')],
            'new_vehicle_title' => ['nullable', 'required_if:vehicle_mode,new', 'string', 'max:255'],
            'new_vehicle_year' => ['nullable', 'integer', 'min:1900', 'max:'.((int) now()->year + 2)],
            'new_vehicle_condition' => ['nullable', 'string', 'max:50'],
            'new_vehicle_color' => ['nullable', 'string', 'max:100'],
            'new_vehicle_registration_number' => ['nullable', 'string', 'max:100'],
            'new_vehicle_registration_city' => ['nullable', 'string', 'max:100'],
            'new_vehicle_engine_number' => ['nullable', 'string', 'max:100'],
            'new_vehicle_chassis_number' => ['nullable', 'string', 'max:100'],
            'new_vehicle_asking_price' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('parties', 'id')->where('is_supplier', true),
            ],
            'purchased_at' => ['required', 'date'],
            'purchase_price' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'additional_charges' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'payment_type' => ['nullable', Rule::in(['full', 'installment'])],
            'down_payment' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'markup_amount' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'installment_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'initial_payment' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $additionalCharges = Money::toMinorUnits($data['additional_charges'] ?? '0');
        $paymentType = ($data['payment_type'] ?? 'full') === 'installment' ? 'installment' : 'full';
        $isInstallment = $paymentType === 'installment';
        $downPayment = Money::toMinorUnits($data['down_payment'] ?? '0');
        $markupAmount = $isInstallment ? Money::toMinorUnits($data['markup_amount'] ?? '0') : 0;
        $installmentMonths = $isInstallment ? (int) ($data['installment_months'] ?? 0) : null;
        $initialPayment = $isInstallment ? $downPayment : Money::toMinorUnits($data['initial_payment'] ?? '0');

        if ($isInstallment && $installmentMonths < 1) {
            throw ValidationException::withMessages([
                'installment_months' => __('validation.min.numeric', ['attribute' => 'installment months', 'min' => 1]),
            ]);
        }

        if ($initialPayment > 0 && empty($data['payment_method'])) {
            throw ValidationException::withMessages([
                'payment_method' => __('validation.required', ['attribute' => __('ui.purchases.payment_method')]),
            ]);
        }

        $purchasedAt = Carbon::parse($data['purchased_at'], Setting::timezone());
        $bookings->expireDueBookings();

        $purchase = DB::transaction(function () use ($data, $additionalCharges, $paymentType, $isInstallment, $downPayment, $markupAmount, $installmentMonths, $initialPayment, $purchasedAt, $payments, $bookings, $request) {
            $vehicleMode = ($data['vehicle_mode'] ?? 'existing') === 'new' ? 'new' : 'existing';
            $purchasePrice = Money::toMinorUnits((string) $data['purchase_price']);

            if ($vehicleMode === 'new') {
                $askingMinor = Money::toMinorUnits($data['new_vehicle_asking_price'] ?? '0');
                $askingPrice = $askingMinor > 0 ? Money::fromMinorUnits($askingMinor) : Money::fromMinorUnits($purchasePrice);
                $title = trim((string) $data['new_vehicle_title']);
                $baseSlug = \Illuminate\Support\Str::slug($title) ?: 'vehicle';
                $slug = $baseSlug;
                $suffix = 1;
                while (Vehicle::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                $vehicle = Vehicle::create([
                    'category_id' => (int) $data['new_vehicle_category_id'],
                    'brand_id' => (int) $data['new_vehicle_brand_id'],
                    'model_id' => ! empty($data['new_vehicle_model_id']) ? (int) $data['new_vehicle_model_id'] : null,
                    'title' => $title,
                    'slug' => $slug,
                    'year' => ! empty($data['new_vehicle_year']) ? (int) $data['new_vehicle_year'] : null,
                    'condition' => $data['new_vehicle_condition'] ?? null,
                    'color' => $data['new_vehicle_color'] ?? null,
                    'registration_number' => $data['new_vehicle_registration_number'] ?? null,
                    'registration_city' => $data['new_vehicle_registration_city'] ?? null,
                    'engine_number' => $data['new_vehicle_engine_number'] ?? null,
                    'chassis_number' => $data['new_vehicle_chassis_number'] ?? null,
                    'purchase_price' => Money::fromMinorUnits($purchasePrice),
                    'price' => $askingPrice,
                    'price_note' => $askingPrice,
                    'status' => 'available',
                    'user_id' => $request->user()->id,
                ]);
            } else {
                $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
                if ($vehicle->status !== 'available'
                    || $bookings->hasActiveBookingForVehicle($vehicle->id)
                    || Purchase::query()->where('vehicle_id', $vehicle->id)->exists()) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => __('ui.purchases.vehicle_already_purchased'),
                    ]);
                }
            }

            $totalAmount = $purchasePrice + $additionalCharges;
            if ($totalAmount > Money::toMinorUnits('9999999999.99')) {
                throw ValidationException::withMessages([
                    'purchase_price' => __('ui.purchases.total_exceeds_limit'),
                ]);
            }
            if ($initialPayment > $totalAmount) {
                throw ValidationException::withMessages([
                    $isInstallment ? 'down_payment' : 'initial_payment' => __('validation.custom.payment.exceeds_due'),
                ]);
            }

            $remainingPrincipal = max(0, $totalAmount - $downPayment);
            $installmentTotal = $remainingPrincipal + $markupAmount;
            if ($isInstallment && ($totalAmount + $markupAmount) > Money::toMinorUnits('9999999999.99')) {
                throw ValidationException::withMessages([
                    'markup_amount' => __('ui.purchases.total_exceeds_limit'),
                ]);
            }
            $monthlyInstallmentMinor = ($isInstallment && $installmentMonths > 0) ? intdiv($installmentTotal, $installmentMonths) : 0;
            $monthlyRemainder = ($isInstallment && $installmentMonths > 0) ? ($installmentTotal % $installmentMonths) : 0;

            $supplier = Party::suppliers()
                ->whereKey($data['supplier_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $purchase = Purchase::create([
                'invoice_number' => null,
                'party_id' => $supplier->id,
                'vehicle_id' => $vehicle->id,
                'created_by' => $request->user()->id,
                'purchased_at' => $purchasedAt->copy()->utc(),
                'purchase_price' => Money::fromMinorUnits($purchasePrice),
                'additional_charges' => Money::fromMinorUnits($additionalCharges),
                'total_amount' => Money::fromMinorUnits($totalAmount),
                'down_payment' => Money::fromMinorUnits($isInstallment ? $downPayment : $initialPayment),
                'markup_amount' => Money::fromMinorUnits($markupAmount),
                'installment_total' => $isInstallment ? Money::fromMinorUnits($installmentTotal) : null,
                'installment_months' => $isInstallment ? $installmentMonths : null,
                'monthly_installment' => $isInstallment ? Money::fromMinorUnits($monthlyInstallmentMinor + ($monthlyRemainder > 0 ? 1 : 0)) : null,
                'payment_type' => $paymentType,
                'notes' => $data['notes'] ?? null,
            ]);

            $purchase->invoice_number = Setting::referenceNumber('purchase', $purchasedAt, $purchase->id);
            $purchase->save();

            if ($isInstallment && $installmentMonths > 0) {
                $start = $purchasedAt->copy()->timezone(Setting::timezone())->startOfMonth();
                $allocated = 0;
                for ($i = 1; $i <= $installmentMonths; $i++) {
                    $amount = $monthlyInstallmentMinor + ($i <= $monthlyRemainder ? 1 : 0);
                    $allocated += $amount;
                    $purchase->installmentSchedules()->create([
                        'installment_number' => $i,
                        'due_date' => $start->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                        'due_amount' => Money::fromMinorUnits($amount),
                        'paid_amount' => '0.00',
                        'remaining_amount' => Money::fromMinorUnits($amount),
                        'status' => 'upcoming',
                        'paid_at' => null,
                    ]);
                }
                $drift = $installmentTotal - $allocated;
                if ($drift !== 0) {
                    $last = $purchase->installmentSchedules()->orderByDesc('installment_number')->first();
                    if ($last) {
                        $newAmount = Money::toMinorUnits((string) $last->due_amount) + $drift;
                        $last->due_amount = Money::fromMinorUnits(max(0, $newAmount));
                        $last->remaining_amount = $last->due_amount;
                        $last->save();
                    }
                }
            }

            $vehicle->purchase_price = Money::fromMinorUnits($purchasePrice);
            $vehicle->setStatusChangeContext($purchasedAt, 'purchase', $purchase->id);
            $vehicle->status = 'available';
            $vehicle->save();

            if ($initialPayment > 0) {
                $payments->recordPurchasePayment(
                    $purchase,
                    Money::fromMinorUnits($initialPayment),
                    $data['payment_method'],
                    $purchasedAt,
                    $data['payment_reference'] ?? null,
                    $isInstallment ? 'Down payment' : __('ui.purchases.initial_payment_note'),
                    $request->user()->id,
                    !$isInstallment,
                );
            }

            return $purchase;
        });

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('purchases', 'local');
            $purchase->update(['attachment_path' => $path]);
        }

        return redirect()->route('purchases.show', $purchase)->with('success', __('ui.flash.purchase_created'));
    }

    public function show(Request $request, Purchase $purchase)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);
        $filters = $request->validate([
            'payment_search' => ['nullable', 'string', 'max:255'],
        ]);
        $paymentSearch = trim((string) ($filters['payment_search'] ?? ''));

        $purchase->load([
            'party',
            'vehicle.category',
            'vehicle.brand',
            'vehicle.model',
        ]);

        $payments = Payment::query()
            ->where('payable_type', 'purchase')
            ->where('payable_id', $purchase->id)
            ->with(['creator', 'reversesPayment'])
            ->when($paymentSearch !== '', function ($query) use ($paymentSearch) {
                $query->where(function ($query) use ($paymentSearch) {
                    $query->where('payment_number', 'like', "%{$paymentSearch}%")
                        ->orWhere('reference', 'like', "%{$paymentSearch}%");
                });
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Payment $payment) use ($purchase) {
                $payments = $purchase->payments()->orderBy('paid_at')->orderBy('id')->get(['id', 'amount', 'payment_type', 'direction']);
                $running = $purchase->grossPayableInMinorUnits();
                $previous = $running;
                $remaining = $running;
                foreach ($payments as $row) {
                    $previous = $running;
                    $delta = ($row->direction === 'out' && $row->payment_type === 'purchase')
                        ? Money::toMinorUnits((string) $row->amount)
                        : -Money::toMinorUnits((string) $row->amount);
                    $running = max(0, $running - $delta);
                    if ((int) $row->id === (int) $payment->id) {
                        $remaining = $running;
                        break;
                    }
                }
                return [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M y h:i A'),
                'amount' => $payment->amount,
                'payment_type' => $payment->payment_type,
                'direction' => $payment->direction,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
                'previous_due' => Money::fromMinorUnits($previous),
                'remaining_due' => Money::fromMinorUnits($remaining),
                ];
            });

        $purchase->loadMissing(['installmentSchedules.allocations.payment']);
        if (($purchase->payment_type ?? 'full') === 'installment') {
            app(\App\Services\PaymentService::class)->refreshInstallmentStatuses($purchase);
            $purchase->load('installmentSchedules.allocations.payment');
        }

        $tz = Setting::timezone();
        $allocPaymentIds = $purchase->installmentSchedules
            ->flatMap(fn (\App\Models\InstallmentSchedule $s) => $s->allocations->pluck('payment_id'))
            ->filter()
            ->unique()
            ->values();
        $reversedByPayment = $allocPaymentIds->isEmpty()
            ? collect()
            : Payment::query()
                ->whereIn('reverses_payment_id', $allocPaymentIds)
                ->get(['reverses_payment_id', 'amount'])
                ->groupBy('reverses_payment_id')
                ->map(fn ($rows) => $rows->sum(fn (Payment $r) => Money::toMinorUnits((string) $r->amount)));

        $installments = $purchase->installmentSchedules->map(function (\App\Models\InstallmentSchedule $s) use ($tz, $reversedByPayment) {
            $sortedAllocations = $s->allocations
                ->sortBy(fn ($a) => ($a->payment?->paid_at?->utc()->format('YmdHis') ?? '00000000000000') . '-' . str_pad((string) ($a->payment?->id ?? 0), 10, '0', STR_PAD_LEFT))
                ->values();

            $paymentsList = $sortedAllocations->map(function ($a) use ($tz, $reversedByPayment) {
                $p = $a->payment;
                $paidAtTz = $p?->paid_at?->timezone($tz);
                $allocMinor = Money::toMinorUnits((string) $a->allocated_amount);
                $origMinor = $p ? Money::toMinorUnits((string) $p->amount) : 0;
                $revMinor = $p ? (int) ($reversedByPayment[$p->id] ?? 0) : 0;
                $isReversed = $p && $origMinor > 0 && $revMinor >= $origMinor;
                $effectiveMinor = $isReversed
                    ? 0
                    : ($revMinor > 0 && $origMinor > 0
                        ? (int) round($allocMinor * (($origMinor - $revMinor) / $origMinor))
                        : $allocMinor);

                return [
                    'id' => $p?->id,
                    'payment_number' => $p?->payment_number,
                    'paid_at' => $paidAtTz?->format('Y-m-d H:i'),
                    'payment_date' => $paidAtTz?->format('d M y'),
                    'payment_time' => $paidAtTz?->format('h:i A'),
                    'amount' => $a->allocated_amount,
                    'effective_amount' => Money::fromMinorUnits(max(0, $effectiveMinor)),
                    'is_reversed' => $isReversed,
                    'is_partially_reversed' => !$isReversed && $revMinor > 0,
                    'method' => $p?->method,
                    'reference' => $p?->reference,
                    'notes' => $p?->notes,
                ];
            })->values();

            $lastValidPayment = $paymentsList->filter(fn ($p) => !$p['is_reversed'] && $p['payment_date'])->last();

            return [
                'id' => $s->id,
                'installment_number' => $s->installment_number,
                'due_date' => $s->due_date?->format('Y-m-d'),
                'due_date_display' => $s->due_date?->format('d M y'),
                'due_month' => $s->due_date?->format('M Y'),
                'due_amount' => $s->due_amount,
                'paid_amount' => $s->paid_amount,
                'remaining_amount' => $s->remaining_amount,
                'status' => $s->status,
                'paid_at' => $s->paid_at?->timezone($tz)->format('Y-m-d H:i'),
                'last_payment_date' => $lastValidPayment['payment_date'] ?? null,
                'last_payment_time' => $lastValidPayment['payment_time'] ?? null,
                'payments' => $paymentsList,
            ];
        })->values();

        $installmentSummary = null;
        if (($purchase->payment_type ?? 'full') === 'installment') {
            $schedules = $purchase->installmentSchedules;
            $installmentSummary = [
                'total_purchase_price' => $purchase->total_amount,
                'down_payment' => $purchase->down_payment ?? '0.00',
                'markup_amount' => $purchase->markup_amount ?? '0.00',
                'total_installment_payable' => Money::fromMinorUnits($purchase->grossPayableInMinorUnits()),
                'remaining_installment_amount' => $purchase->installment_total ?? '0.00',
                'total_installments' => $schedules->count(),
                'paid_installments' => $schedules->where('status', 'paid')->count(),
                'partially_paid_installments' => $schedules->where('status', 'partially_paid')->count(),
                'pending_installments' => $schedules->whereIn('status', ['upcoming', 'due'])->count(),
                'overdue_installments' => $schedules->where('status', 'overdue')->count(),
                'total_amount_paid' => Money::fromMinorUnits(max(0, $purchase->paidAmountInMinorUnits())),
                'outstanding_balance' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
            ];
        }

        return Inertia::render('Purchases/Show', [
            'purchase' => $this->formatPurchase($purchase, false),
            'showroom' => Setting::showroomDetails(),
            'payments' => $payments,
            'installments' => $installments,
            'installmentSummary' => $installmentSummary,
            'paymentFilters' => ['payment_search' => $paymentSearch],
            'paymentMethods' => Payment::METHODS,
            'defaultPaidAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
        ]);
    }

    public function recordPayment(Request $request, Purchase $purchase, PaymentService $payments)
    {
        $this->authorize(Permissions::CREATE_PURCHASE);

        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_at' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'installment_schedule_id' => ['nullable', 'integer', 'exists:installment_schedules,id'],
        ]);

        $paidAt = isset($data['paid_at'])
            ? Carbon::parse($data['paid_at'], Setting::timezone())
            : now(Setting::timezone());

        $payment = $payments->recordPurchasePayment(
            $purchase,
            (string) $data['amount'],
            $data['method'],
            $paidAt,
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            $request->user()->id,
            true,
            isset($data['installment_schedule_id']) ? (int) $data['installment_schedule_id'] : null,
        );

        return redirect()->route('purchases.show', $purchase)
            ->with('success', __('ui.flash.payment_created'))
            ->with('payment_receipt_url', route('purchases.payments.receipt', $payment));
    }

    public function paymentReceipt(Payment $payment, Request $request)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);

        abort_unless(
            ($payment->payment_type === 'purchase' && $payment->direction === 'out')
            || ($payment->payment_type === 'purchase_reversal' && $payment->direction === 'in'),
            404,
        );
        $purchase = $payment->payable;
        abort_unless($purchase instanceof Purchase, 404);
        $payment->load('party', 'vehicle.category', 'vehicle.brand', 'vehicle.model', 'creator');
        $purchase->loadMissing('party', 'vehicle.category', 'vehicle.brand', 'vehicle.model');

        $amount = Money::toMinorUnits((string) $payment->amount);
        $purchasePayments = $purchase->payments()
            ->where(function ($q) {
                $q->where('payment_type', 'purchase')->where('direction', 'out')
                    ->orWhere(fn ($r) => $r->where('payment_type', 'purchase_reversal')->where('direction', 'in'));
            })
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get(['id', 'amount', 'payment_type', 'direction']);

        $runningDue = Money::toMinorUnits((string) $purchase->total_amount);
        $previousDue = $runningDue;
        $remainingDue = $runningDue;
        $found = false;
        foreach ($purchasePayments as $row) {
            $rowAmount = Money::toMinorUnits((string) $row->amount);
            $delta = ($row->direction === 'out' && $row->payment_type === 'purchase') ? $rowAmount : -$rowAmount;
            $before = $runningDue;
            $after = max(0, $runningDue - $delta);
            if ((int) $row->id === (int) $payment->id) {
                $previousDue = $before;
                $remainingDue = $after;
                $found = true;
                break;
            }
            $runningDue = $after;
        }
        if (!$found) {
            $previousDue = $purchase->dueAmountInMinorUnits();
            $remainingDue = max(0, $previousDue - $amount);
        }

        $receipt = [
            'payment' => [
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M y h:i A'),
                'amount' => $payment->amount,
                'payment_type' => $payment->payment_type,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'created_by' => $payment->creator?->name,
            ],
            'showroom' => Setting::showroomDetails(),
            'purchase' => [
                'invoice_number' => $purchase->invoice_number,
                'purchased_at' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'purchased_at_display' => $purchase->purchased_at?->timezone(Setting::timezone())->format('d M y h:i A'),
                'supplier' => $purchase->party?->name,
                'supplier_phone' => $purchase->party?->phone,
                'supplier_address' => $purchase->party?->address,
                'vehicle' => $purchase->vehicle?->title,
                'vehicle_registration' => $purchase->vehicle?->registration_number,
                'vehicle_brand' => $purchase->vehicle?->brand?->name,
                'vehicle_model' => $purchase->vehicle?->model?->name,
                'vehicle_year' => $purchase->vehicle?->year,
                'vehicle_color' => $purchase->vehicle?->color,
                'vehicle_chassis_number' => $purchase->vehicle?->chassis_number,
                'vehicle_engine_number' => $purchase->vehicle?->engine_number,
                'vehicle_image' => $purchase->vehicle?->image_url,
                'total_amount' => $purchase->total_amount,
                'paid_amount' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
                'due_amount' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
                'previous_due' => Money::fromMinorUnits($previousDue),
                'remaining_due' => Money::fromMinorUnits($remainingDue),
            ],
        ];

        return $request->expectsJson()
            ? response()->json($receipt)
            : Inertia::render('Purchases/PaymentReceipt', $receipt);
    }

    public function invoice(Purchase $purchase)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);
        $purchase->load(['party', 'vehicle.category', 'vehicle.brand', 'vehicle.model', 'payments', 'creator']);

        return Inertia::render('Purchases/Invoice', [
            'purchase' => $this->formatPurchase($purchase, true),
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
        ]);
    }

    public function cancel(Request $request, Purchase $purchase, PurchaseService $purchaseService)
    {
        $this->authorize(Permissions::CREATE_PURCHASE);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'refund_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $purchaseService->cancel(
            $purchase,
            $data['refund_method'] ?? null,
            now(Setting::timezone()),
            $data['refund_reference'] ?? null,
            $data['reason'],
            $request->user()->id,
        );

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase cancelled successfully.');
    }
    private function vehicleDisplayTitle(?Vehicle $vehicle): ?string
    {
        if (!$vehicle) {
            return null;
        }

        $title = trim((string) ($vehicle->title ?? ''));
        $category = trim((string) ($vehicle->category?->name ?? ''));
        $brand = trim((string) ($vehicle->brand?->name ?? ''));
        $model = trim((string) ($vehicle->model?->name ?? ''));

        // Remove duplicated leading category (common in stored titles).
        if ($title !== '' && $category !== '') {
            $prefix = $category . ' ';
            if (\Illuminate\Support\Str::startsWith(\Illuminate\Support\Str::lower($title), \Illuminate\Support\Str::lower($prefix))) {
                $title = trim(substr($title, strlen($prefix)));
            }
        }

        // Collapse duplicated adjacent brand/model tokens, e.g. "Road Prince Road Prince Passenger Rickshaw".
        foreach ([$brand, $model] as $token) {
            if ($token === '') {
                continue;
            }
            $escaped = preg_quote($token, '/');
            $title = preg_replace('/^(?:' . $escaped . '\s+)+' . $escaped . '(\s+|$)/iu', $token . '$1', $title) ?? $title;
            $title = preg_replace('/\b(' . $escaped . ')(\s+\1\b)+/iu', '$1', $title) ?? $title;
        }

        $title = trim(preg_replace('/\s+/', ' ', $title) ?? $title);
        return $title !== '' ? $title : null;
    }

    private function formatVehicleOption(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'title' => $this->vehicleDisplayTitle($vehicle) ?? $vehicle->title,
            'price' => $vehicle->price,
            'purchase_price' => $vehicle->purchase_price,
            'year' => $vehicle->year,
            'registration_number' => $vehicle->registration_number,
            'category' => $vehicle->category?->name,
            'brand' => $vehicle->brand?->name,
            'model' => $vehicle->model?->name,
            'engine_number' => $vehicle->engine_number,
            'chassis_number' => $vehicle->chassis_number,
            'color' => $vehicle->color,
        ];
    }

    private function formatPurchase(Purchase $purchase, bool $withPayments = false): array
    {
        $data = [
            'id' => $purchase->id,
            'invoice_number' => $purchase->invoice_number,
            'purchased_at' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'purchased_at_display' => $purchase->purchased_at?->timezone(Setting::timezone())->format('d M y h:i A'),
            'purchase_price' => $purchase->purchase_price,
            'additional_charges' => $purchase->additional_charges,
            'total_amount' => $purchase->total_amount,
            'paid_amount' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
            'due_amount' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
            'status' => $purchase->status ?? 'completed',
            'cancelled_at' => $purchase->cancelled_at?->timezone(Setting::timezone())->format('d M y h:i A'),
            'cancellation_reason' => $purchase->cancellation_reason,
            'payment_type' => $purchase->payment_type ?? 'full',
            'down_payment' => $purchase->down_payment ?? '0.00',
            'markup_amount' => $purchase->markup_amount ?? '0.00',
            'installment_total' => $purchase->installment_total,
            'installment_months' => $purchase->installment_months,
            'monthly_installment' => $purchase->monthly_installment,
            'installment_count' => $purchase->installment_schedules_count ?? ($purchase->relationLoaded('installmentSchedules') ? $purchase->installmentSchedules->count() : 0),
            'paid_installments_count' => $purchase->relationLoaded('installmentSchedules') ? $purchase->installmentSchedules->where('status', 'paid')->count() : 0,
            'partially_paid_installments_count' => $purchase->relationLoaded('installmentSchedules') ? $purchase->installmentSchedules->where('status', 'partially_paid')->count() : 0,
            'pending_installments_count' => $purchase->relationLoaded('installmentSchedules') ? $purchase->installmentSchedules->whereIn('status', ['upcoming', 'due', 'overdue'])->count() : 0,
            'overdue_installments_count' => $purchase->relationLoaded('installmentSchedules') ? $purchase->installmentSchedules->where('status', 'overdue')->count() : 0,
            'notes' => $purchase->notes,
            'payment_method' => $purchase->relationLoaded('payments') ? ($purchase->payments->first()?->method ?? null) : null,
            'has_attachment' => (bool) $purchase->attachment_path,
            'party' => $purchase->party ? [
                'id' => $purchase->party->id,
                'name' => $purchase->party->name,
                'phone' => $purchase->party->phone,
                'cnic' => $purchase->party->cnic,
                'address' => $purchase->party->address,
            ] : null,
            'vehicle' => $purchase->vehicle ? [
                'id' => $purchase->vehicle->id,
                'title' => $this->vehicleDisplayTitle($purchase->vehicle),
                'year' => $purchase->vehicle->year,
                'registration_number' => $purchase->vehicle->registration_number,
                'category' => $purchase->vehicle->category?->name,
                'brand' => $purchase->vehicle->brand?->name,
                'model' => $purchase->vehicle->model?->name,
                'color' => $purchase->vehicle->color,
                'chassis_number' => $purchase->vehicle->chassis_number,
                'engine_number' => $purchase->vehicle->engine_number,
                'image_url' => $purchase->vehicle->image_url,
            ] : null,
        ];

        if ($withPayments) {
            $data['payments'] = $purchase->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M y h:i A'),
                'amount' => $payment->amount,
                'payment_type' => $payment->payment_type,
                'direction' => $payment->direction,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
            ])->values()->all();
        }

        return $data;
    }
}
