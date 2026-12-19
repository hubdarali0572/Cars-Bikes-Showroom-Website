<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\BookingService;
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
    private const TIMEZONE = 'Asia/Karachi';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_PURCHASE, only: ['index', 'show', 'paymentReceipt', 'downloadAttachment']),
            new Middleware('permission:'.Permissions::CREATE_PURCHASE, only: ['create', 'store', 'recordPayment']),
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
            ? Carbon::parse($filters['from'], self::TIMEZONE)->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], self::TIMEZONE)->endOfDay()->utc()
            : null;

        $purchases = Purchase::query()
            ->with(['party', 'vehicle.brand', 'vehicle.model', 'payments'])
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
            'defaultPurchasedAt' => now(self::TIMEZONE)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request, PaymentService $payments, BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_PURCHASE);

        $data = $request->validate([
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where('status', 'available')->whereNull('deleted_at'),
            ],
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('parties', 'id')->where('is_supplier', true),
            ],
            'purchased_at' => ['required', 'date'],
            'purchase_price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'additional_charges' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'initial_payment' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $purchasePrice = Money::toMinorUnits($data['purchase_price']);
        $additionalCharges = Money::toMinorUnits($data['additional_charges'] ?? '0');
        $totalAmount = $purchasePrice + $additionalCharges;
        $initialPayment = Money::toMinorUnits($data['initial_payment'] ?? '0');

        if ($totalAmount > Money::toMinorUnits('9999999999.99')) {
            throw ValidationException::withMessages([
                'purchase_price' => __('ui.purchases.total_exceeds_limit'),
            ]);
        }

        if ($initialPayment > $totalAmount) {
            throw ValidationException::withMessages([
                'initial_payment' => __('validation.custom.payment.exceeds_due'),
            ]);
        }
        if ($initialPayment > 0 && empty($data['payment_method'])) {
            throw ValidationException::withMessages([
                'payment_method' => __('validation.required', ['attribute' => __('ui.purchases.payment_method')]),
            ]);
        }

        $purchasedAt = Carbon::parse($data['purchased_at'], self::TIMEZONE);
        $bookings->expireDueBookings();

        $purchase = DB::transaction(function () use ($data, $purchasePrice, $additionalCharges, $totalAmount, $initialPayment, $purchasedAt, $payments, $bookings, $request) {
            $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
            if ($vehicle->status !== 'available'
                || $bookings->hasActiveBookingForVehicle($vehicle->id)
                || Purchase::query()->where('vehicle_id', $vehicle->id)->exists()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('ui.purchases.vehicle_already_purchased'),
                ]);
            }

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
                'notes' => $data['notes'] ?? null,
            ]);

            $purchase->invoice_number = 'PUR-'.$purchasedAt->copy()
                ->timezone(self::TIMEZONE)
                ->format('Ymd').'-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT);
            $purchase->save();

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
                    __('ui.purchases.initial_payment_note'),
                    $request->user()->id,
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

    public function show(Purchase $purchase)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);
        $purchase->load([
            'party',
            'vehicle.category',
            'vehicle.brand',
            'vehicle.model',
            'payments.creator',
            'payments.reversesPayment',
        ]);

        return Inertia::render('Purchases/Show', [
            'purchase' => $this->formatPurchase($purchase, true),
            'paymentMethods' => Payment::METHODS,
            'defaultPaidAt' => now(self::TIMEZONE)->format('Y-m-d\TH:i'),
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
        ]);

        $paidAt = isset($data['paid_at'])
            ? Carbon::parse($data['paid_at'], self::TIMEZONE)
            : now(self::TIMEZONE);

        $payments->recordPurchasePayment(
            $purchase,
            (string) $data['amount'],
            $data['method'],
            $paidAt,
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            $request->user()->id,
        );

        return redirect()->route('purchases.show', $purchase)->with('success', __('ui.flash.payment_created'));
    }

    public function paymentReceipt(Payment $payment)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);

        abort_unless($payment->payment_type === 'purchase' && $payment->direction === 'out', 404);
        $purchase = $payment->payable;
        abort_unless($purchase instanceof Purchase, 404);
        $payment->load('party', 'vehicle', 'creator');

        return Inertia::render('Purchases/PaymentReceipt', [
            'payment' => [
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                'amount' => $payment->amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'created_by' => $payment->creator?->name,
            ],
            'purchase' => [
                'invoice_number' => $purchase->invoice_number,
                'supplier' => $purchase->party?->name,
                'vehicle' => $purchase->vehicle?->title,
            ],
        ]);
    }

    public function downloadAttachment(Purchase $purchase)
    {
        $this->authorize(Permissions::VIEW_PURCHASE);
        abort_unless($purchase->attachment_path && Storage::disk('local')->exists($purchase->attachment_path), 404);

        return Storage::disk('local')->download($purchase->attachment_path);
    }

    private function formatVehicleOption(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'title' => $vehicle->title,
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
            'purchased_at' => $purchase->purchased_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
            'purchase_price' => $purchase->purchase_price,
            'additional_charges' => $purchase->additional_charges,
            'total_amount' => $purchase->total_amount,
            'paid_amount' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
            'due_amount' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
            'notes' => $purchase->notes,
            'has_attachment' => (bool) $purchase->attachment_path,
            'party' => $purchase->party ? [
                'id' => $purchase->party->id,
                'name' => $purchase->party->name,
                'phone' => $purchase->party->phone,
            ] : null,
            'vehicle' => $purchase->vehicle ? [
                'id' => $purchase->vehicle->id,
                'title' => $purchase->vehicle->title,
                'year' => $purchase->vehicle->year,
                'registration_number' => $purchase->vehicle->registration_number,
                'category' => $purchase->vehicle->category?->name,
                'brand' => $purchase->vehicle->brand?->name,
                'model' => $purchase->vehicle->model?->name,
            ] : null,
        ];

        if ($withPayments) {
            $data['payments'] = $purchase->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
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
