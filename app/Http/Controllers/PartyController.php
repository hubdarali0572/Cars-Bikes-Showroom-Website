<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\PartyLedgerService;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PartyController extends Controller
{
    private const TYPES = ['customer', 'supplier'];

    public function index(Request $request)
    {
        $visibleTypes = $this->authorizedTypes('view');
        abort_if($visibleTypes === [], 403);

        return Inertia::render('Parties/Index', $this->indexProps($request, $visibleTypes));
    }

    public function create(Request $request)
    {
        abort_if($this->manageableTypes() === [], 403);

        return Inertia::render('Parties/Index', array_merge($this->indexProps($request), [
            'creatingParty' => true,
        ]));
    }

    public function store(Request $request)
    {
        $this->authorizeRoleChanges(
            $request->boolean('is_customer'),
            $request->boolean('is_supplier'),
            'create'
        );
        $data = $this->validatedData($request);

        $data['created_by'] = $request->user()->id;
        Party::create($data);

        return redirect()->route('parties.index')->with('success', __('ui.flash.party_created'));
    }

    public function show(Party $party)
    {
        $this->authorizePartyType($party, 'show');

        $user = request()->user();
        $canViewPurchases = $party->is_supplier
            && ($user->isSuperAdmin() || $user->can(Permissions::VIEW_PURCHASE));
        $canViewSales = $party->is_customer
            && ($user->isSuperAdmin() || $user->can(Permissions::VIEW_SALE));

        $purchaseHistory = null;
        $totalPayable = null;
        if ($canViewPurchases) {
            $openPurchases = Purchase::query()
                ->where('party_id', $party->id)
                ->with(['payments'])
                ->get();
            $totalPayable = Money::fromMinorUnits($openPurchases->sum(
                fn (Purchase $purchase) => $purchase->dueAmountInMinorUnits()
            ));

            $purchaseHistory = $party->purchases()
                ->with(['vehicle', 'items.vehicle', 'payments'])
                ->latest('purchased_at')
                ->paginate(10, ['*'], 'purchases_page')
                ->withQueryString()
                ->through(fn (Purchase $purchase) => [
                    'id' => $purchase->id,
                    'invoice_number' => $purchase->invoice_number,
                    'date' => $purchase->purchased_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                    'vehicle' => $purchase->lineItems()->pluck('vehicle.title')->filter()->implode(', ') ?: $purchase->vehicle?->title,
                    'total_amount' => $purchase->total_amount,
                    'paid_amount' => Money::fromMinorUnits($purchase->paidAmountInMinorUnits()),
                    'due_amount' => Money::fromMinorUnits($purchase->dueAmountInMinorUnits()),
                ]);
        }

        $saleHistory = null;
        $totalReceivable = null;
        if ($canViewSales) {
            $openSales = Sale::query()
                ->where('party_id', $party->id)
                ->where('status', 'completed')
                ->with(['payments', 'bookings.payments'])
                ->get();
            $totalReceivable = Money::fromMinorUnits($openSales->sum(
                fn (Sale $sale) => $sale->dueAmountInMinorUnits()
            ));

            $saleHistory = $party->sales()
                ->with(['vehicle', 'items.vehicle', 'payments', 'bookings.payments'])
                ->latest('sold_at')
                ->paginate(10, ['*'], 'sales_page')
                ->withQueryString()
                ->through(fn (Sale $sale) => [
                    'id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'date' => $sale->sold_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                    'vehicle' => $sale->lineItems()->pluck('vehicle.title')->filter()->implode(', ') ?: $sale->vehicle?->title,
                    'total_amount' => $sale->total_amount,
                    'paid_amount' => Money::fromMinorUnits(max(0, $sale->receivedAmountInMinorUnits())),
                    'due_amount' => Money::fromMinorUnits($sale->dueAmountInMinorUnits()),
                    'status' => $sale->status,
                ]);
        }

        return Inertia::render('Parties/Show', [
            'party' => $this->formatParty($party, true),
            'purchaseHistory' => $purchaseHistory,
            'saleHistory' => $saleHistory,
            'totalPayable' => $totalPayable,
            'totalReceivable' => $totalReceivable,
        ]);
    }

    public function ledger(Request $request, Party $party, PartyLedgerService $ledgerService)
    {
        $this->authorizePartyType($party, 'show');

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($filters['from'])
            ? Carbon::parse($filters['from'], Setting::timezone())->startOfDay()->utc()
            : null;
        $to = isset($filters['to'])
            ? Carbon::parse($filters['to'], Setting::timezone())->endOfDay()->utc()
            : null;

        $ledger = $ledgerService->build($party, $from, $to);

        return Inertia::render('Parties/Ledger', [
            'party' => $this->formatParty($party, true),
            'rows' => $ledger['rows'],
            'totals' => $ledger['totals'],
            'filters' => [
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'showroom' => Setting::showroomDetails(),
            'printedAt' => now(Setting::timezone())->format('Y-m-d H:i'),
        ]);
    }

    public function edit(Request $request, Party $party)
    {
        $this->authorizePartyType($party, 'edit');

        return Inertia::render('Parties/Index', array_merge($this->indexProps($request), [
            'editingParty' => $this->formatParty($party, true),
        ]));
    }

    public function update(Request $request, Party $party)
    {
        $this->authorizeRoleChanges(
            $request->boolean('is_customer'),
            $request->boolean('is_supplier'),
            'edit',
            $party
        );
        $data = $this->validatedData($request, $party);

        $party->update($data);

        return redirect()->route('parties.index')->with('success', __('ui.flash.party_updated'));
    }

    public function destroy(Party $party)
    {
        $this->authorizePartyType($party, 'delete');
        $party->delete();

        return redirect()->route('parties.index')->with('success', __('ui.flash.party_deleted'));
    }

    private function indexProps(Request $request, ?array $visibleTypes = null): array
    {
        $visibleTypes ??= $this->authorizedTypes('view');
        $filters = $request->validate([
            'type' => ['nullable', 'string', Rule::in(self::TYPES)],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $type = $filters['type'] ?? null;
        $search = trim($filters['search'] ?? '');

        if ($type && ! in_array($type, $visibleTypes, true)) {
            abort(403);
        }

        $parties = Party::query()
            ->where(function ($query) use ($visibleTypes, $type) {
                if ($type) {
                    $query->where('is_'.$type, true);
                } elseif ($visibleTypes !== []) {
                    foreach ($visibleTypes as $visibleType) {
                        $query->orWhere('is_'.$visibleType, true);
                    }
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->when($search !== '', function ($query) use ($search) {
                $search = trim($search);
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('cnic', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Party $party) => $this->formatParty($party));

        return [
            'parties' => $parties,
            'filters' => [
                'search' => $search,
                'type' => $type ?? '',
            ],
            'permissions' => $this->permissionProps(),
            'creatingParty' => false,
            'editingParty' => null,
        ];
    }

    private function authorizedTypes(string $action): array
    {
        return array_values(array_filter(self::TYPES, fn (string $type) => $this->hasPermission($action, $type)));
    }

    private function manageableTypes(): array
    {
        return array_values(array_filter(self::TYPES, fn (string $type) => $this->hasPermission('view', $type)
            && $this->hasPermission('create', $type)));
    }

    private function hasPermission(string $action, string $type): bool
    {
        $user = request()->user();

        return $user->isSuperAdmin() || $user->can($action.' '.$type);
    }

    private function authorizePartyType(Party $party, string $action): void
    {
        $roleTypes = [];
        if ($party->is_customer) {
            $roleTypes[] = 'customer';
        }
        if ($party->is_supplier) {
            $roleTypes[] = 'supplier';
        }

        $hasAccess = $roleTypes !== []
            && collect($roleTypes)->every(fn (string $type) => $this->hasPermission('view', $type)
                && $this->hasPermission($action, $type));

        abort_unless($hasAccess, 403);
    }

    private function authorizeRoleChanges(bool $isCustomer, bool $isSupplier, string $action, ?Party $party = null): void
    {
        abort_if(! $isCustomer && ! $isSupplier, 422, __('ui.parties.type_required'));

        foreach (['customer' => $isCustomer, 'supplier' => $isSupplier] as $type => $isAssigned) {
            $wasAssigned = $type === 'customer' ? $party?->is_customer : $party?->is_supplier;

            if ($isAssigned || $wasAssigned) {
                abort_unless(
                    $this->hasPermission('view', $type) && $this->hasPermission($action, $type),
                    403
                );
            }
        }
    }

    private function validatedData(Request $request, ?Party $party = null): array
    {
        $request->merge([
            'phone' => preg_replace('/[\s().-]/', '', (string) $request->input('phone')),
            'cnic' => $request->filled('cnic')
                ? preg_replace('/\D/', '', (string) $request->input('cnic'))
                : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:32',
                'regex:/^\+?\d{7,20}$/',
                Rule::unique('parties', 'phone')->ignore($party?->id),
            ],
            'cnic' => [
                'nullable',
                'string',
                'regex:/^\d{13}$/',
                Rule::unique('parties', 'cnic')->ignore($party?->id),
            ],
            'address' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_customer' => ['required', 'boolean'],
            'is_supplier' => ['required', 'boolean'],
        ]);
    }

    private function formatParty(Party $party, bool $withDetails = false): array
    {
        return [
            'id' => $party->id,
            'name' => $party->name,
            'phone' => $party->phone,
            'cnic' => $party->cnic ? substr($party->cnic, 0, 5).'-'.substr($party->cnic, 5, 7).'-'.substr($party->cnic, 12, 1) : null,
            'address' => $withDetails ? $party->address : null,
            'notes' => $withDetails ? $party->notes : null,
            'is_customer' => $party->is_customer,
            'is_supplier' => $party->is_supplier,
            'created_at' => $withDetails ? $party->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') : null,
        ];
    }

    private function permissionProps(): array
    {
        $permissions = [];
        foreach (self::TYPES as $type) {
            foreach (['view', 'create', 'show', 'edit', 'delete'] as $action) {
                $permissions[$action.'_'.$type] = $this->hasPermission($action, $type);
            }
        }

        return $permissions;
    }
}
