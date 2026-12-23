<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BookingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_BOOKING, only: ['index', 'show', 'receipt']),
            new Middleware('permission:'.Permissions::CREATE_BOOKING, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::CANCEL_BOOKING, only: ['cancel', 'issueRefund']),
            new Middleware('permission:'.Permissions::RESOLVE_BOOKING_TOKEN, only: ['resolveToken']),
        ];
    }

    public function index(Request $request, BookingService $bookings)
    {
        $this->authorize(Permissions::VIEW_BOOKING);
        $bookings->expireDueBookings();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'expired', 'converted', 'cancelled'])],
        ]);

        $items = Booking::query()
            ->with([
                'party:id,name,phone',
                'vehicle:id,title,registration_number',
                'payments',
                'creator:id,name',
                'canceller:id,name',
                'tokenResolver:id,name',
                'sale:id,invoice_number',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('booking_number', 'like', "%{$search}%")
                        ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"));
                });
            })
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->latest('booked_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => $this->formatBooking($booking));

        return Inertia::render('Bookings/Index', [
            'bookings' => $items,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function create(BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_BOOKING);
        $bookings->expireDueBookings();

        return Inertia::render('Bookings/Create', [
            'customers' => Party::customers()->orderBy('name')->get(['id', 'name', 'phone']),
            'vehicles' => Vehicle::query()
                ->where('status', 'available')
                ->whereDoesntHave('bookings', fn (Builder $query) => $query
                    ->where('status', 'active')
                    ->where('expires_at', '>', now()->utc()))
                ->whereDoesntHave('sales', fn (Builder $query) => $query->where('status', 'completed'))
                ->with(['category:id,name', 'brand:id,name', 'model:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (Vehicle $vehicle) => [
                    'id' => $vehicle->id,
                    'title' => $vehicle->title,
                    'year' => $vehicle->year,
                    // Asking/sale price is stored in price_note.
                    'price' => $vehicle->price_note,
                    'price_note' => $vehicle->price_note,
                    'registration_number' => $vehicle->registration_number,
                    'category' => $vehicle->category?->name,
                    'brand' => $vehicle->brand?->name,
                    'model' => $vehicle->model?->name,
                    'engine_number' => $vehicle->engine_number,
                    'chassis_number' => $vehicle->chassis_number,
                    'color' => $vehicle->color,
                ]),
            'paymentMethods' => Payment::METHODS,
            'defaultBookedAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
            'defaultExpiresAt' => now(Setting::timezone())->addDays(3)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request, BookingService $bookings)
    {
        $this->authorize(Permissions::CREATE_BOOKING);

        $data = $request->validate([
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where('status', 'available')->whereNull('deleted_at'),
            ],
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('parties', 'id')->where('is_customer', true),
            ],
            'booked_at' => ['required', 'date'],
            'expires_at' => ['required', 'date', 'after:booked_at'],
            'token_amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $bookedAt = Carbon::parse($data['booked_at'], Setting::timezone());
        $bookings->expireDueBookings();
        $booking = $bookings->create(
            (int) $data['vehicle_id'],
            (int) $data['customer_id'],
            $bookedAt,
            Carbon::parse($data['expires_at'], Setting::timezone()),
            (string) $data['token_amount'],
            $data['payment_method'],
            $data['payment_reference'] ?? null,
            $data['notes'] ?? null,
            $request->user()->id,
        );

        return redirect()->route('bookings.show', $booking)->with('success', __('ui.flash.booking_created'));
    }

    public function show(Booking $booking, Request $request, BookingService $bookings)
    {
        $this->authorize(Permissions::VIEW_BOOKING);
        $filters = $request->validate(['payment_search' => ['nullable', 'string', 'max:255']]);
        $paymentSearch = trim((string) ($filters['payment_search'] ?? ''));
        $bookings->expireDueBookings();
        $booking->refresh();
        $this->loadDetails($booking);
        $data = $this->formatBooking($booking, true);
        if ($paymentSearch !== '') {
            $data['payments'] = array_values(array_filter($data['payments'], fn (array $payment) =>
                mb_stripos((string) $payment['payment_number'], $paymentSearch) !== false
                || mb_stripos((string) $payment['reference'], $paymentSearch) !== false
            ));
        }

        return Inertia::render('Bookings/Show', [
            'booking' => $data,
            'showroom' => $this->showroomDetails(),
            'paymentFilters' => ['payment_search' => $paymentSearch],
            'paymentMethods' => Payment::METHODS,
            'canCancel' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CANCEL_BOOKING))
                && $booking->status === 'active',
            'canResolveToken' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::RESOLVE_BOOKING_TOKEN))
                && $booking->status === 'expired'
                && $booking->token_resolution === 'pending',
            'canIssueRefund' => ($request->user()->isSuperAdmin() || $request->user()->can(Permissions::CANCEL_BOOKING))
                && in_array($booking->status, ['cancelled', 'expired'], true)
                && $booking->token_resolution !== 'retained'
                && $booking->refundableBalanceInMinorUnits() > 0,
            'canConvert' => $request->user()->isSuperAdmin() || $request->user()->can(Permissions::CREATE_SALE),
        ]);
    }

    public function receipt(Booking $booking, Request $request)
    {
        $this->authorize(Permissions::VIEW_BOOKING);
        $data = $request->validate(['payment' => ['nullable', 'integer']]);
        $this->loadDetails($booking);
        $details = $this->formatBooking($booking, true);
        $payment = null;
        if (isset($data['payment'])) {
            $payment = collect($details['payments'])->firstWhere('id', (int) $data['payment']);
            abort_if($payment === null, 404);
        }
        unset($details['payments']);

        $payload = [
            'booking' => $details,
            'payment' => $payment,
            'showroom' => $this->showroomDetails(),
        ];

        return $request->expectsJson()
            ? response()->json($payload)
            : Inertia::render('Bookings/Receipt', $payload);
    }

    private function loadDetails(Booking $booking): void
    {
        $booking->load([
            'party', 'vehicle.category', 'vehicle.brand', 'vehicle.model',
            'creator', 'canceller', 'tokenResolver', 'sale',
            'payments.creator', 'payments.reversesPayment',
        ]);
    }

    private function showroomDetails(): array
    {
        return Setting::showroomDetails();
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings)
    {
        $this->authorize(Permissions::CANCEL_BOOKING);
        $bookings->expireDueBookings();

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'refund_amount' => ['nullable', 'decimal:0,2', 'gt:0'],
        ]);

        $bookings->cancel(
            $booking,
            $data['reason'],
            $data['refund_method'] ?? null,
            $data['refund_amount'] ?? null,
            now(Setting::timezone()),
            $request->user()->id,
        );

        return redirect()->route('bookings.show', $booking)->with('success', __('ui.flash.booking_cancelled'));
    }

    public function issueRefund(Request $request, Booking $booking, BookingService $bookings)
    {
        $this->authorize(Permissions::CANCEL_BOOKING);

        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        $bookings->issueRefund(
            $booking,
            $data['amount'],
            $data['method'],
            $data['reason'] ?? null,
            now(Setting::timezone()),
            $request->user()->id,
        );

        return redirect()->route('bookings.show', $booking)->with('success', __('ui.flash.refund_issued'));
    }

    public function resolveToken(Request $request, Booking $booking, BookingService $bookings)
    {
        $this->authorize(Permissions::RESOLVE_BOOKING_TOKEN);
        $bookings->expireDueBookings();

        $data = $request->validate([
            'resolution' => ['required', Rule::in(['refund', 'retain'])],
            'reason' => ['required', 'string', 'max:5000'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'amount' => ['nullable', 'decimal:0,2', 'gt:0'],
        ]);
        if ($data['resolution'] === 'refund' && empty($data['method'])) {
            return back()->withErrors([
                'method' => __('validation.required', ['attribute' => __('ui.bookings.refund_method')]),
            ]);
        }

        $bookings->resolveExpiredToken(
            $booking,
            $data['resolution'],
            $data['method'] ?? null,
            $data['reason'],
            now(Setting::timezone()),
            $request->user()->id,
            $data['amount'] ?? null,
        );

        return redirect()->route('bookings.show', $booking)->with('success', __('ui.flash.booking_token_resolved'));
    }

    private function formatBooking(Booking $booking, bool $withPayments = false): array
    {
        $data = [
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'booked_at' => $booking->booked_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'booked_at_display' => $booking->booked_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
            'expires_at' => $booking->expires_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'expires_at_display' => $booking->expires_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
            'token_amount' => $booking->token_amount,
            'token_received' => Money::fromMinorUnits(max(0, $booking->tokenReceivedAmountInMinorUnits())),
            'refundable_balance' => Money::fromMinorUnits($booking->refundableBalanceInMinorUnits()),
            'total_refunded' => Money::fromMinorUnits($booking->refundedAmountInMinorUnits()),
            'token_resolution' => $booking->token_resolution,
            'token_resolution_reason' => $booking->token_resolution_reason,
            'token_resolved_at' => $booking->token_resolved_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'token_resolved_by' => $booking->tokenResolver?->name,
            'status' => $booking->status,
            'notes' => $booking->notes,
            'payment_method' => $booking->relationLoaded('payments') ? ($booking->payments->first()?->method ?? null) : null,
            'cancellation_reason' => $booking->cancellation_reason,
            'cancelled_at' => $booking->cancelled_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
            'cancelled_by' => $booking->canceller?->name,
            'created_by' => $booking->creator?->name,
            'sale_invoice' => $booking->sale?->invoice_number,
            'party' => $booking->party ? [
                'id' => $booking->party->id,
                'name' => $booking->party->name,
                'phone' => $booking->party->phone,
                'cnic' => $booking->party->cnic,
                'address' => $booking->party->address,
            ] : null,
            'vehicle' => $booking->vehicle ? [
                'id' => $booking->vehicle->id,
                'title' => $booking->vehicle->title,
                'year' => $booking->vehicle->year,
                'registration_number' => $booking->vehicle->registration_number,
                'category' => $booking->vehicle->category?->name,
                'brand' => $booking->vehicle->brand?->name,
                'model' => $booking->vehicle->model?->name,
                'color' => $booking->vehicle->color,
                'chassis_number' => $booking->vehicle->chassis_number,
                'engine_number' => $booking->vehicle->engine_number,
                'price_note' => $booking->vehicle->price_note,
                'image_url' => $booking->vehicle->image_url,
            ] : null,
        ];

        if ($withPayments) {
            $data['payments'] = $booking->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
                'amount' => $payment->amount,
                'direction' => $payment->direction,
                'payment_type' => $payment->payment_type,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
            ])->values()->all();
            $data['refunds'] = collect($data['payments'])
                ->filter(fn (array $payment) => $payment['payment_type'] === 'booking_refund' && $payment['direction'] === 'out')
                ->values()->all();
        }

        return $data;
    }
}
