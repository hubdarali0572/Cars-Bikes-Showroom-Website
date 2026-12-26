<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Expense;
use App\Models\Booking;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PaymentHistoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            $request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_PAYMENT),
            403
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'invoice' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(Payment::TYPES)],
            'direction' => ['nullable', Rule::in(['in', 'out'])],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')],
            'vehicle_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;

        $applyFilters = function (Builder $query) use ($filters, $from, $to): Builder {
            return $query
                ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                    $query->where(function (Builder $query) use ($search) {
                        $query->where('payment_number', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%")
                            ->orWhereHas('party', fn (Builder $partyQuery) => $partyQuery->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->where('title', 'like', "%{$search}%"))
                            ->orWhereHasMorph('payable', [Sale::class, Purchase::class], function (Builder $payableQuery) use ($search) {
                                $payableQuery->whereHas('items.vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->withTrashed()
                                    ->where('title', 'like', "%{$search}%"));
                            });
                    });
                })
                ->when($filters['invoice'] ?? null, function (Builder $query, string $invoice) {
                    $query->whereHasMorph('payable', [Purchase::class, Sale::class, Expense::class, Booking::class], function (Builder $payableQuery, string $type) use ($invoice) {
                        $column = match ($type) {
                            Expense::class => 'expense_number',
                            Booking::class => 'booking_number',
                            default => 'invoice_number',
                        };
                        $payableQuery->where($column, 'like', "%{$invoice}%");
                    });
                })
                ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('payment_type', $type))
                ->when($filters['direction'] ?? null, fn (Builder $query, string $direction) => $query->where('direction', $direction))
                ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('method', $method))
                ->when($filters['party_id'] ?? null, fn (Builder $query, int $partyId) => $query->where('party_id', $partyId))
                ->when($filters['vehicle_id'] ?? null, function (Builder $query, int $vehicleId) {
                    $query->where(function (Builder $query) use ($vehicleId) {
                        $query->where('vehicle_id', $vehicleId)
                            ->orWhereHasMorph('payable', [Sale::class, Purchase::class], function (Builder $payableQuery) use ($vehicleId) {
                                $payableQuery->whereHas('items', fn (Builder $itemQuery) => $itemQuery->where('vehicle_id', $vehicleId));
                            });
                    });
                })
                ->when($from, fn (Builder $query) => $query->where('paid_at', '>=', $from))
                ->when($to, fn (Builder $query) => $query->where('paid_at', '<=', $to));
        };

        $totals = $applyFilters(Payment::query())
            ->reorder()
            ->selectRaw("
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN direction = 'in' THEN 1 ELSE 0 END), 0) as in_count,
                COALESCE(SUM(CASE WHEN direction = 'out' THEN 1 ELSE 0 END), 0) as out_count,
                COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) as money_in,
                COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END), 0) as money_out
            ")
            ->first();

        $payments = $applyFilters(Payment::query())
            ->with([
                'party:id,name,phone',
                'vehicle:id,title,registration_number',
                'creator:id,name',
                'reversesPayment:id,payment_number',
                'payable' => function (MorphTo $morphTo) {
                    $morphTo->morphWith([
                        Purchase::class => ['vehicle:id,title,registration_number'],
                        Sale::class => ['vehicle:id,title,registration_number'],
                        Expense::class => ['vehicle:id,title,registration_number', 'category:id,name,type'],
                        Booking::class => ['vehicle:id,title,registration_number', 'party:id,name,phone', 'sale:id,invoice_number,status'],
                    ]);
                },
            ])
            ->withSum('reversals as reversed_amount', 'amount')
            ->latest('paid_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Payment $payment) => $this->formatPayment(
                $payment,
                $request->user()->isSuperAdmin() || $request->user()->can(Permissions::REVERSE_PAYMENT),
                $request->user()
            ));

        return Inertia::render('Payments/Index', [
            'payments' => $payments,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'invoice' => $filters['invoice'] ?? '',
                'type' => $filters['type'] ?? '',
                'direction' => $filters['direction'] ?? '',
                'method' => $filters['method'] ?? '',
                'party_id' => $filters['party_id'] ?? '',
                'vehicle_id' => $filters['vehicle_id'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'totals' => [
                'count' => (int) ($totals?->total_count ?? 0),
                'in_count' => (int) ($totals?->in_count ?? 0),
                'out_count' => (int) ($totals?->out_count ?? 0),
                'money_in' => Money::fromMinorUnits(Money::toMinorUnits($totals?->money_in ?? '0')),
                'money_out' => Money::fromMinorUnits(Money::toMinorUnits($totals?->money_out ?? '0')),
                'net' => Money::fromMinorUnits(
                    Money::toMinorUnits($totals?->money_in ?? '0') - Money::toMinorUnits($totals?->money_out ?? '0')
                ),
            ],
            'types' => Payment::TYPES,
            'methods' => Payment::METHODS,
            'parties' => Party::query()->orderBy('name')->get(['id', 'name'])->map(fn (Party $party) => [
                'id' => $party->id,
                'name' => $party->name,
            ]),
            'vehicles' => Vehicle::withTrashed()
                ->orderBy('title')
                ->get(['id', 'title', 'registration_number'])
                ->map(fn (Vehicle $vehicle) => [
                    'id' => $vehicle->id,
                    'title' => $vehicle->title,
                    'registration_number' => $vehicle->registration_number,
                ]),
            'canReversePayments' => $request->user()->isSuperAdmin() || $request->user()->can(Permissions::REVERSE_PAYMENT),
        ]);
    }

    public function receipt(Request $request, Payment $payment)
    {
        $payment->load([
            'party',
            'vehicle',
            'creator',
            'reversesPayment',
            'payable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Purchase::class => ['vehicle'],
                    Sale::class => ['vehicle'],
                    Expense::class => ['vehicle', 'category'],
                    Booking::class => ['vehicle', 'party', 'sale'],
                ]);
            },
        ]);

        $user = $request->user();
        if (! $user->isSuperAdmin() && ! $user->can(Permissions::VIEW_PAYMENT)) {
            if ($payment->payable instanceof Purchase) {
                $this->authorize(Permissions::VIEW_PURCHASE);
            } elseif ($payment->payable instanceof Sale) {
                $this->authorize(Permissions::VIEW_SALE);
            } elseif ($payment->payable instanceof Expense) {
                $this->authorize(Permissions::VIEW_EXPENSE);
            } elseif ($payment->payable instanceof Booking) {
                if ($payment->payable->converted_sale_id && $user->can(Permissions::VIEW_SALE)) {
                    $this->authorize(Permissions::VIEW_SALE);
                } else {
                    $this->authorize(Permissions::VIEW_BOOKING);
                }
            } else {
                abort(404);
            }
        }

        return Inertia::render('Payments/Receipt', [
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
            'payment' => [
                'payment_number' => $payment->payment_number,
                'paid_at' => $payment->paid_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'paid_at_display' => $payment->paid_at?->timezone(Setting::timezone())->format('d M - Y h:i A'),
                'amount' => $payment->amount,
                'direction' => $payment->direction,
                'type' => $payment->payment_type,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'reversal_reason' => $payment->reversal_reason,
                'reverses_payment_number' => $payment->reversesPayment?->payment_number,
                'created_by' => $payment->creator?->name,
            ],
            'transaction' => $this->formatTransaction($payment, $user),
            'party' => $payment->party ? [
                'name' => $payment->party->name,
                'phone' => $payment->party->phone,
                'address' => $payment->party->address,
                'cnic' => $payment->party->cnic,
            ] : null,
            'vehicle' => $payment->vehicle ? [
                'title' => $payment->vehicle->title,
                'year' => $payment->vehicle->year,
                'registration_number' => $payment->vehicle->registration_number,
                'brand' => $payment->vehicle->brand?->name,
                'model' => $payment->vehicle->model?->name,
                'color' => $payment->vehicle->color,
                'chassis_number' => $payment->vehicle->chassis_number,
                'engine_number' => $payment->vehicle->engine_number,
                'image_url' => $payment->vehicle->image_url,
            ] : null,
        ]);
    }

    public function reverse(Request $request, Payment $payment, PaymentService $payments)
    {
        abort_unless(
            $request->user()->isSuperAdmin()
                || ($request->user()->can(Permissions::VIEW_PAYMENT) && $request->user()->can(Permissions::REVERSE_PAYMENT)),
            403
        );

        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);

        $payments->reversePayment(
            $payment,
            (string) $data['amount'],
            $data['method'],
            now(Setting::timezone()),
            $data['reference'] ?? null,
            $data['reason'],
            $request->user()->id,
        );

        return redirect()->back()->with('success', __('ui.flash.payment_reversed'));
    }

    private function formatPayment(Payment $payment, bool $canReverse, User $user): array
    {
        $transaction = $this->formatTransaction($payment, $user);
        $reversedAmount = Money::toMinorUnits($payment->reversed_amount ?? '0');
        $payable = $payment->payable;
        $isReversibleType = match ($payment->payment_type) {
            'purchase' => $payable instanceof Purchase && $payment->direction === 'out',
            'sale' => $payable instanceof Sale && $payment->direction === 'in',
            'sale_refund' => $payable instanceof Sale && $payment->direction === 'out',
            'expense_vehicle' => $payable instanceof Expense
                && $payment->direction === 'out'
                && $payable->category?->type === 'vehicle',
            'expense_general' => $payable instanceof Expense
                && $payment->direction === 'out'
                && $payable->category?->type === 'general',
            default => false,
        };
        $remainingReversible = $isReversibleType
            && (! ($payable instanceof Sale) || $payable->status === 'completed')
            ? max(0, Money::toMinorUnits($payment->amount) - $reversedAmount)
            : 0;
        $canViewTransaction = $user->isSuperAdmin() || match (true) {
            $payable instanceof Purchase => $user->can(Permissions::VIEW_PURCHASE),
            $payable instanceof Sale => $user->can(Permissions::VIEW_SALE),
            $payable instanceof Expense => $user->can(Permissions::VIEW_EXPENSE),
            $payable instanceof Booking => $user->can(Permissions::VIEW_BOOKING)
                || ($payable->converted_sale_id && $user->can(Permissions::VIEW_SALE)),
            default => false,
        };

        $amountMinor = Money::toMinorUnits($payment->amount);
        $isReversed = $amountMinor > 0 && $reversedAmount >= $amountMinor;
        $isPartiallyReversed = ! $isReversed && $reversedAmount > 0;
        $transactionStatus = ($payable instanceof Sale || $payable instanceof Purchase || $payable instanceof Booking)
            ? ($payable->status ?? null)
            : null;
        $paidAtTz = $payment->paid_at?->timezone(Setting::timezone());

        return [
            'id' => $payment->id,
            'payment_number' => $payment->payment_number,
            'paid_at' => $paidAtTz?->format('Y-m-d H:i'),
            'paid_at_display' => $paidAtTz?->format('d M y h:i A'),
            'amount' => $payment->amount,
            'reversed_amount' => Money::fromMinorUnits($reversedAmount),
            'is_reversed' => $isReversed,
            'is_partially_reversed' => $isPartiallyReversed,
            'direction' => $payment->direction,
            'type' => $payment->payment_type,
            'method' => $payment->method,
            'reference' => $payment->reference,
            'notes' => $payment->notes,
            'reversal_reason' => $payment->reversal_reason,
            'reverses_payment_number' => $payment->reversesPayment?->payment_number,
            'party' => $payment->party?->name,
            'party_phone' => $payment->party?->phone,
            'vehicle' => $payment->vehicle ? trim($payment->vehicle->title.' '.$payment->vehicle->registration_number) : null,
            'invoice_number' => $transaction['number'],
            'transaction_url' => $canViewTransaction ? $transaction['url'] : null,
            'transaction_status' => $transactionStatus,
            'created_by' => $payment->creator?->name,
            'remaining_reversible_amount' => Money::fromMinorUnits($remainingReversible),
            'can_reverse' => $canReverse && $remainingReversible > 0,
        ];
    }

    private function formatTransaction(Payment $payment, ?User $user = null): array
    {
        $payable = $payment->payable;
        if ($payable instanceof Purchase) {
            return [
                'number' => $payable->invoice_number,
                'url' => route('purchases.show', $payable),
                'party' => $payable->party?->name,
                'vehicle' => $payable->vehicle?->title,
            ];
        }
        if ($payable instanceof Sale) {
            return [
                'number' => $payable->invoice_number,
                'url' => route('sales.show', $payable),
                'party' => $payable->party?->name,
                'vehicle' => $payable->vehicle?->title,
            ];
        }
        if ($payable instanceof Expense) {
            return [
                'number' => $payable->expense_number,
                'url' => route('expenses.show', $payable),
                'party' => null,
                'vehicle' => $payable->vehicle?->title,
            ];
        }
        if ($payable instanceof Booking) {
            $canViewBooking = ! $user || $user->isSuperAdmin() || $user->can(Permissions::VIEW_BOOKING);
            $url = $canViewBooking
                ? route('bookings.show', $payable)
                : ($payable->converted_sale_id && $user->can(Permissions::VIEW_SALE)
                    ? route('sales.show', $payable->converted_sale_id)
                    : null);

            return [
                'number' => $payable->booking_number,
                'url' => $url,
                'party' => $payable->party?->name,
                'vehicle' => $payable->vehicle?->title,
            ];
        }

        return ['number' => null, 'url' => null, 'party' => null, 'vehicle' => null];
    }
}
