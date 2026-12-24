<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\BookingService;
use App\Services\SaleService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_SALE, only: ['index', 'show', 'paymentReceipt', 'receipt', 'verifyReceiptPassword', 'deliveryNote']),
            new Middleware('permission:'.Permissions::CREATE_SALE, only: ['create', 'store', 'recordPayment']),
            new Middleware('permission:'.Permissions::CANCEL_SALE, only: ['cancel', 'issueRefund']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_SALE);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(['completed', 'cancelled'])],
        ]);

        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;

        $sales = Sale::query()
            ->with(['party', 'vehicle.category', 'vehicle.brand', 'vehicle.model', 'payments', 'bookings.payments', 'canceller'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%"));
                });
            })
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($from, fn (Builder $query) => $query->where('sold_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('sold_at', '<=', $to))
            ->latest('sold_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Sale $sale) => $this->formatSale($sale));

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function create(Request $request, BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_SALE);
        $bookings->expireDueBookings();

        $booking = null;
        if ($request->filled('booking')) {
            $booking = Booking::query()->with(['party:id,name,phone', 'vehicle.category:id,name', 'vehicle.brand:id,name', 'vehicle.model:id,name'])
                ->whereKey($request->integer('booking'))
                ->where('status', 'active')
                ->where('expires_at', '>', now()->utc())
                ->firstOrFail();
        }

        return Inertia::render('Sales/Create', [
            'customers' => Party::customers()->orderBy('name')->get(['id', 'name', 'phone']),
            'vehicles' => Vehicle::query()
                ->where(function ($query) use ($booking) {
                    $query->where('status', 'available');
                    if ($booking) {
                        $query->orWhere('id', $booking->vehicle_id);
                    }
                })
                ->whereDoesntHave('bookings', fn (Builder $query) => $query
                    ->where('status', 'active')
                    ->where('expires_at', '>', now()->utc())
                    ->when($booking, fn (Builder $query) => $query->where('id', '!=', $booking->id)))
                ->whereDoesntHave('sales', fn (Builder $query) => $query->where('status', 'completed'))
                ->with(['category:id,name', 'brand:id,name', 'model:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (Vehicle $vehicle) => $this->formatVehicleOption($vehicle)),
            'booking' => $booking ? [
                'id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'token_amount' => $booking->token_amount,
                'customer_id' => $booking->party_id,
                'customer_name' => $booking->party?->name,
                'vehicle_id' => $booking->vehicle_id,
            ] : null,
            'paymentMethods' => Payment::METHODS,
            'defaultSoldAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request, PaymentService $payments, BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_SALE);

        $data = $request->validate([
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->whereNull('deleted_at'),
            ],
            'booking_id' => ['nullable', 'integer', Rule::exists('bookings', 'id')],
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('parties', 'id')->where('is_customer', true),
            ],
            'sold_at' => ['required', 'date'],
            'sale_price' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'discount' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'initial_payment' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $discount = Money::toMinorUnits($data['discount'] ?? '0');
        $initialPayment = Money::toMinorUnits($data['initial_payment'] ?? '0');
        if ($initialPayment > 0 && empty($data['payment_method'])) {
            throw ValidationException::withMessages([
                'payment_method' => __('validation.required', ['attribute' => __('ui.sales.payment_method')]),
            ]);
        }

        $soldAt = Carbon::parse($data['sold_at'], Setting::timezone());
        $bookings->expireDueBookings();

        $sale = DB::transaction(function () use ($data, $discount, $initialPayment, $soldAt, $payments, $bookings, $request) {
            $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
            $booking = null;
            if (! empty($data['booking_id'])) {
                $booking = $bookings->lockForSale(
                    (int) $data['booking_id'],
                    $vehicle->id,
                    (int) $data['customer_id'],
                );
            }
            if (($booking && ! in_array($vehicle->status, ['available', 'booked'], true))
                || (! $booking && ($vehicle->status !== 'available' || $bookings->hasActiveBookingForVehicle($vehicle->id)))
                || Sale::query()->where('vehicle_id', $vehicle->id)->where('status', 'completed')->exists()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('ui.sales.vehicle_not_available'),
                ]);
            }

            $salePrice = Money::toMinorUnits((string) $data['sale_price']);
            $totalAmount = $salePrice - $discount;
            if ($discount >= $salePrice) {
                throw ValidationException::withMessages([
                    'discount' => __('ui.sales.discount_must_be_less'),
                ]);
            }
            if ($totalAmount > Money::toMinorUnits('9999999999.99')) {
                throw ValidationException::withMessages([
                    'sale_price' => __('ui.sales.total_exceeds_limit'),
                ]);
            }
            if ($initialPayment > $totalAmount) {
                throw ValidationException::withMessages([
                    'initial_payment' => __('validation.custom.payment.exceeds_due'),
                ]);
            }
            if ($booking && $totalAmount < $booking->tokenReceivedAmountInMinorUnits()) {
                throw ValidationException::withMessages([
                    'booking_id' => __('ui.bookings.token_exceeds_sale'),
                ]);
            }
            if ($booking && $initialPayment > $totalAmount - $booking->tokenReceivedAmountInMinorUnits()) {
                throw ValidationException::withMessages([
                    'initial_payment' => __('validation.custom.payment.exceeds_due'),
                ]);
            }

            $customer = Party::customers()
                ->whereKey($data['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $sale = Sale::create([
                'invoice_number' => null,
                'party_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'created_by' => $request->user()->id,
                'sold_at' => $soldAt->copy()->utc(),
                'sale_price' => Money::fromMinorUnits($salePrice),
                'discount' => Money::fromMinorUnits($discount),
                'total_amount' => Money::fromMinorUnits($totalAmount),
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
            ]);

            $sale->invoice_number = Setting::referenceNumber('sale', $soldAt, $sale->id);
            $sale->save();

            $vehicle->setStatusChangeContext($soldAt, 'sale', $sale->id);
            $vehicle->status = 'sold';
            $vehicle->save();

            if ($booking) {
                $bookings->markConverted($booking, $sale);
            }

            if ($initialPayment > 0) {
                $payments->recordSalePayment(
                    $sale,
                    Money::fromMinorUnits($initialPayment),
                    $data['payment_method'],
                    $soldAt,
                    $data['payment_reference'] ?? null,
                    __('ui.sales.initial_payment_note'),
                    $request->user()->id,
                );
            }

            return $sale;
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', __('ui.flash.sale_created'))
            ->with('print_sale_id', $sale->id);
    }

    public function show(Sale $sale, Request $request)
    {
        $this->authorize(Permissions::VIEW_SALE);
        $sale->load([
            'party',
            'vehicle.category',
            'vehicle.brand',
            'vehicle.model',
            'vehicle.purchase',
            'vehicle.expenses.category',
            'payments.creator',
            'payments.reversesPayment',
            'bookings.payments.creator',
            'bookings.payments.reversesPayment',
            'canceller',
        ]);

        $canViewProfit = $request->user()->isSuperAdmin()
            || ($request->user()->can(Permissions::VIEW_PURCHASE)
                && $request->user()->can(Permissions::VIEW_VEHICLE_PROFIT));

        $filters = $request->validate([
            'payment_search' => ['nullable', 'string', 'max:255'],
            'payment_category' => ['nullable', 'string', 'max:50'],
        ]);
        $paymentSearch = trim((string) ($filters['payment_search'] ?? ''));
        $paymentCategory = (string) ($filters['payment_category'] ?? '');

        $basePayments = function () use ($sale, $paymentSearch) {
            return Payment::query()
                ->where(function ($query) use ($sale) {
                    $query->where(function ($q) use ($sale) {
                        $q->where('payable_type', 'sale')->where('payable_id', $sale->id);
                    })->orWhere(function ($q) use ($sale) {
                        $q->where('payable_type', 'booking')
                            ->whereIn('payable_id', $sale->bookings()->pluck('bookings.id'));
                    });
                })
                ->with(['creator', 'reversesPayment'])
                ->when($paymentSearch !== '', function ($query) use ($paymentSearch) {
                    $query->where(function ($query) use ($paymentSearch) {
                        $query->where('payment_number', 'like', "%{$paymentSearch}%")
                            ->orWhere('reference', 'like', "%{$paymentSearch}%");
                    });
                });
        };

        $categoryTypes = [
            'sale' => ['sale'],
            'booking_token' => ['booking_token'],
            'refund' => ['sale_refund', 'booking_refund'],
            'reversal' => ['sale_reversal', 'sale_refund_reversal'],
        ];
        $typeCounts = $basePayments()
            ->selectRaw('payment_type, COUNT(*) as aggregate')
            ->groupBy('payment_type')
            ->pluck('aggregate', 'payment_type');
        $paymentCategories = [];
        foreach ($categoryTypes as $key => $types) {
            $total = collect($types)->sum(fn (string $type) => (int) ($typeCounts[$type] ?? 0));
            if ($total > 0) {
                $paymentCategories[] = ['key' => $key, 'total' => $total];
            }
        }
        $selectedTypes = $categoryTypes[$paymentCategory] ?? null;

        $payments = $basePayments()
            ->when($selectedTypes !== null, fn ($query) => $query->whereIn('payment_type', $selectedTypes))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Payment $payment) use ($sale) {
                $salePayments = $sale->payments
                    ->concat($sale->bookings->where('status', 'converted')->flatMap(fn (Booking $booking) => $booking->payments))
                    ->sortBy(fn (Payment $p) => $p->paid_at?->utc()->format('YmdHis') . '-' . $p->id)
                    ->values();
                $running = Money::toMinorUnits((string) $sale->total_amount);
                $previous = $running;
                $remaining = $running;
                foreach ($salePayments as $row) {
                    $previous = $running;
                    $delta = Money::toMinorUnits((string) $row->amount) * ($row->direction === 'out' ? -1 : 1);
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
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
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

        return Inertia::render('Sales/Show', [
            'sale' => $this->formatSale($sale, false, $canViewProfit),
            'showroom' => Setting::showroomDetails(),
            'payments' => $payments,
            'paymentFilters' => ['payment_search' => $paymentSearch, 'payment_category' => $paymentCategory],
            'paymentCategories' => $paymentCategories,
            'paymentMethods' => Payment::METHODS,
            'defaultPaidAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
            'canCancel' => $request->user()->isSuperAdmin() || $request->user()->can(Permissions::CANCEL_SALE),
            'canIssueRefund' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CANCEL_SALE))
                && $sale->status === 'cancelled'
                && $sale->refundableBalanceInMinorUnits() > 0,
            'canRecordPayment' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CREATE_SALE))
                && $sale->status === 'completed'
                && $sale->dueAmountInMinorUnits() > 0,
        ]);
    }

    public function recordPayment(Request $request, Sale $sale, PaymentService $payments)
    {
        $this->authorize(Permissions::CREATE_SALE);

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

        $payment = $payments->recordSalePayment(
            $sale,
            (string) $data['amount'],
            $data['method'],
            $paidAt,
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            $request->user()->id,
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', __('ui.flash.payment_created'))
            ->with('payment_receipt_url', route('sales.payments.receipt', $payment));
    }

    public function cancel(Request $request, Sale $sale, SaleService $sales)
    {
        $this->authorize(Permissions::CANCEL_SALE);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'refund_amount' => ['nullable', 'decimal:0,2', 'gt:0'],
        ]);

        $sales->cancel(
            $sale,
            $data['refund_method'] ?? null,
            now(Setting::timezone()),
            $data['refund_amount'] ?? null,
            $data['reason'],
            $request->user()->id,
        );

        return redirect()->route('sales.show', $sale)->with('success', __('ui.flash.sale_cancelled'));
    }

    public function issueRefund(Request $request, Sale $sale, SaleService $sales)
    {
        $this->authorize(Permissions::CANCEL_SALE);

        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        $sales->issueRefund(
            $sale,
            $data['amount'],
            $data['method'],
            $data['reason'] ?? null,
            now(Setting::timezone()),
            $request->user()->id,
        );

        return redirect()->route('sales.show', $sale)->with('success', __('ui.flash.refund_issued'));
    }

    public function paymentReceipt(Payment $payment, Request $request)
    {
        $this->authorize(Permissions::VIEW_SALE);
        abort_unless(in_array($payment->payment_type, [
            'sale', 'sale_refund', 'sale_reversal', 'sale_refund_reversal', 'booking_token', 'booking_refund',
        ], true), 404);

        $sale = $payment->payable;
        if ($sale instanceof Booking && $sale->status === 'converted') {
            $sale = $sale->sale;
        }
        abort_unless($sale instanceof Sale, 404);
        $payment->load('party', 'vehicle', 'creator');

        $sale->loadMissing(['party', 'vehicle.category', 'vehicle.brand', 'vehicle.model', 'payments', 'bookings.payments']);
        $salePayments = $sale->payments
            ->concat($sale->bookings->where('status', 'converted')->flatMap(fn (Booking $booking) => $booking->payments))
            ->sortBy(fn (Payment $p) => $p->paid_at?->utc()->format('YmdHis') . '-' . $p->id)
            ->values();
        $total = Money::toMinorUnits($sale->total_amount);
        $running = $total;
        $previousDue = $total;
        $remainingDue = $total;
        foreach ($salePayments as $p) {
            $previousDue = $running;
            $delta = Money::toMinorUnits($p->amount) * ($p->direction === 'out' ? -1 : 1);
            $running = max(0, $running - $delta);
            if ((int) $p->id === (int) $payment->id) {
                $remainingDue = $running;
                break;
            }
        }

        $receipt = [
            'payment' => [
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
                'amount' => $payment->amount,
                'method' => $payment->method,
                'direction' => $payment->direction,
                'payment_type' => $payment->payment_type,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
            ],
            'sale' => [
                'invoice_number' => $sale->invoice_number,
                'sold_at' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'sold_at_display' => $sale->sold_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
                'customer' => $sale->party?->name,
                'customer_phone' => $sale->party?->phone,
                'customer_address' => $sale->party?->address,
                'vehicle' => $sale->vehicle?->title,
                'vehicle_brand' => $sale->vehicle?->brand?->name,
                'vehicle_model' => $sale->vehicle?->model?->name,
                'brand' => $sale->vehicle?->brand?->name,
                'model' => $sale->vehicle?->model?->name,
                'registration_number' => $sale->vehicle?->registration_number,
                'vehicle_year' => $sale->vehicle?->year,
                'vehicle_color' => $sale->vehicle?->color,
                'vehicle_chassis_number' => $sale->vehicle?->chassis_number,
                'vehicle_engine_number' => $sale->vehicle?->engine_number,
                'vehicle_image' => $sale->vehicle?->image_url,
                'total_amount' => $sale->total_amount,
                'paid_amount' => Money::fromMinorUnits(max(0, $sale->receivedAmountInMinorUnits())),
                'due_amount' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
                'previous_due' => Money::fromMinorUnits($previousDue),
                'remaining_due_after_payment' => Money::fromMinorUnits($remainingDue),
            ],
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
        ];

        return $request->expectsJson()
            ? response()->json($receipt)
            : Inertia::render('Sales/PaymentReceipt', $receipt);
    }

    public function verifyReceiptPassword(Request $request, Sale $sale)
    {
        $this->authorize(Permissions::VIEW_SALE);

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $request->session()->put(
            'sale_receipt_verified.' . $sale->id,
            now()->addMinutes(15)->timestamp
        );

        return back();
    }

    public function receipt(Request $request, Sale $sale)
    {
        $this->authorize(Permissions::VIEW_SALE);

        $verifiedUntil = (int) $request->session()->get('sale_receipt_verified.' . $sale->id, 0);
        abort_unless($verifiedUntil >= now()->timestamp, 403);

        $sale->load([
            'party',
            'vehicle.category',
            'vehicle.brand',
            'vehicle.model',
            'payments',
            'bookings.payments',
            'creator',
        ]);

        $canViewProfit = $request->user()->isSuperAdmin()
            || ($request->user()->can(Permissions::VIEW_PURCHASE)
                && $request->user()->can(Permissions::VIEW_VEHICLE_PROFIT));

        $saleData = $this->formatSale($sale, false, $canViewProfit);

        $receipt = [
            'sale' => $saleData,
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
            'printedBy' => $request->user()->name,
        ];

        return $request->expectsJson()
            ? response()->json($receipt)
            : Inertia::render('Sales/Receipt', $receipt);
    }

    public function deliveryNote(Sale $sale)
    {
        $this->authorize(Permissions::VIEW_SALE);
        $sale->load(['party', 'vehicle.category', 'vehicle.brand', 'vehicle.model', 'creator']);

        return Inertia::render('Sales/DeliveryNote', [
            'sale' => $this->formatSale($sale, false, false),
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
        ]);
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

        if ($title !== '' && $category !== '') {
            $prefix = $category . ' ';
            if (\Illuminate\Support\Str::startsWith(\Illuminate\Support\Str::lower($title), \Illuminate\Support\Str::lower($prefix))) {
                $title = trim(substr($title, strlen($prefix)));
            }
        }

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
            // Sale form uses the vehicle's asking/sale price stored in price_note.
            'price' => $vehicle->price_note,
            'price_note' => $vehicle->price_note,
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

    private function formatSale(Sale $sale, bool $withPayments = false, bool $withProfit = false): array
    {
        $vehicle = $sale->vehicle;
        $data = [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'sold_at' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'sold_at_display' => $sale->sold_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
            'sale_price' => $sale->sale_price,
            'discount' => $sale->discount,
            'total_amount' => $sale->total_amount,
            'paid_amount' => Money::fromMinorUnits(max(0, $sale->receivedAmountInMinorUnits())),
            'due_amount' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
            'refundable_balance' => Money::fromMinorUnits($sale->refundableBalanceInMinorUnits()),
            'total_refunded' => Money::fromMinorUnits($sale->refundedAmountInMinorUnits()),
            'status' => $sale->status,
            'notes' => $sale->notes,
            'payment_method' => $sale->relationLoaded('payments') ? ($sale->payments->first()?->method ?? null) : null,
            'cancelled_at' => $sale->cancelled_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'cancellation_reason' => $sale->cancellation_reason,
            'cancelled_by' => $sale->canceller?->name,
            'party' => $sale->party ? [
                'id' => $sale->party->id,
                'name' => $sale->party->name,
                'phone' => $sale->party->phone,
                'cnic' => $sale->party->cnic,
                'address' => $sale->party->address,
            ] : null,
            'vehicle' => $vehicle ? [
                'id' => $vehicle->id,
                'title' => $this->vehicleDisplayTitle($vehicle),
                'year' => $vehicle->year,
                'registration_number' => $vehicle->registration_number,
                'category' => $vehicle->category?->name,
                'brand' => $vehicle->brand?->name,
                'model' => $vehicle->model?->name,
                'color' => $vehicle->color,
                'chassis_number' => $vehicle->chassis_number,
                'engine_number' => $vehicle->engine_number,
                'image_url' => $vehicle->image_url,
            ] : null,
        ];

        if ($withProfit && $vehicle) {
            $baseCost = $vehicle->purchase?->total_amount ?? $vehicle->purchase_price;
            $vehicleExpenses = $vehicle->expenses->sum(fn (Expense $expense) => $expense->category?->type === 'vehicle'
                ? Money::toMinorUnits($expense->amount)
                : 0);
            $data['vehicle_expenses'] = Money::fromMinorUnits($vehicleExpenses);
            $totalVehicleCost = $baseCost === null
                ? null
                : Money::toMinorUnits($baseCost) + $vehicleExpenses;
            $data['vehicle_cost'] = $totalVehicleCost === null
                ? null
                : Money::fromMinorUnits($totalVehicleCost);
            $data['profit'] = $totalVehicleCost === null
                ? null
                : Money::fromMinorUnits(Money::toMinorUnits($sale->total_amount) - $totalVehicleCost);
            $data['cost_source'] = $vehicle->purchase ? 'purchase_invoice' : ($baseCost === null ? null : 'legacy_vehicle_cost');
        }

        if ($withPayments) {
            $salePayments = $sale->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
                'amount' => $payment->amount,
                'method' => $payment->method,
                'direction' => $payment->direction,
                'payment_type' => $payment->payment_type,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'reversal_reason' => $payment->reversal_reason,
                'created_by' => $payment->creator?->name,
            ]);
            $bookingPayments = $sale->bookings
                ->where('status', 'converted')
                ->flatMap(fn (Booking $booking) => $booking->payments->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'direction' => $payment->direction,
                    'payment_type' => $payment->payment_type,
                    'reference' => $payment->reference,
                    'notes' => $payment->notes,
                    'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                    'reversal_reason' => $payment->reversal_reason,
                    'created_by' => $payment->creator?->name,
                ]));
            $data['payments'] = $salePayments->concat($bookingPayments)
                ->sortBy(fn (array $payment) => $payment['paid_at'].'-'.$payment['payment_number'])
                ->values()
                ->all();
        }

        return $data;
    }
}
