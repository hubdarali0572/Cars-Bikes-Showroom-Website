<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Account;
use App\Models\AccountTransfer;
use App\Support\Money;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_PAYMENT), 403);

        $accounts = Account::query()
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->type,
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'opening_balance' => $account->opening_balance,
                'current_balance' => Money::fromMinorUnits($account->currentBalanceInMinorUnits()),
                'is_active' => (bool) $account->is_active,
                'notes' => $account->notes,
            ]);

        $transfers = AccountTransfer::query()
            ->with(['fromAccount:id,name,type', 'toAccount:id,name,type', 'creator:id,name'])
            ->latest('transferred_at')
            ->limit(25)
            ->get()
            ->map(fn (AccountTransfer $transfer) => [
                'id' => $transfer->id,
                'transfer_number' => $transfer->transfer_number,
                'from_account' => $transfer->fromAccount?->name,
                'to_account' => $transfer->toAccount?->name,
                'amount' => $transfer->amount,
                'transferred_at' => $transfer->transferred_at?->timezone(Setting::timezone())->format('Y-m-d H:i'),
                'reference' => $transfer->reference,
                'notes' => $transfer->notes,
                'created_by' => $transfer->creator?->name,
            ]);

        $totalBalanceMinor = $accounts->sum(fn (array $row) => Money::toMinorUnits(str_replace('-', '', $row['current_balance'])) * (str_starts_with($row['current_balance'], '-') ? -1 : 1));

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
            'transfers' => $transfers,
            'totalBalance' => Money::fromMinorUnits($totalBalanceMinor),
            'types' => Account::TYPES,
            'defaultTransferredAt' => now(Setting::timezone())->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_PAYMENT), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Account::create([
            'name' => $data['name'],
            'type' => $data['type'],
            'bank_name' => $data['bank_name'] ?? null,
            'account_number' => $data['account_number'] ?? null,
            'opening_balance' => $data['opening_balance'] ?? 0,
            'is_active' => true,
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('accounts.index')->with('success', 'Account created successfully.');
    }

    public function transfer(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can(Permissions::VIEW_PAYMENT), 403);

        $data = $request->validate([
            'from_account_id' => ['required', 'integer', Rule::exists('accounts', 'id')],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', Rule::exists('accounts', 'id')],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'transferred_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $transferredAt = Carbon::parse($data['transferred_at'], Setting::timezone());

        DB::transaction(function () use ($data, $transferredAt, $request) {
            $from = Account::query()->whereKey($data['from_account_id'])->lockForUpdate()->firstOrFail();
            $to = Account::query()->whereKey($data['to_account_id'])->lockForUpdate()->firstOrFail();

            if (! $from->is_active || ! $to->is_active) {
                throw ValidationException::withMessages([
                    'from_account_id' => 'Both accounts must be active to transfer funds.',
                ]);
            }

            $transfer = AccountTransfer::create([
                'transfer_number' => null,
                'from_account_id' => $from->id,
                'to_account_id' => $to->id,
                'amount' => $data['amount'],
                'transferred_at' => $transferredAt->copy()->utc(),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $transfer->transfer_number = 'TRF-' . $transferredAt->copy()->timezone(Setting::timezone())->format('Ymd') . '-' . str_pad((string) $transfer->id, 6, '0', STR_PAD_LEFT);
            $transfer->save();
        });

        return redirect()->route('accounts.index')->with('success', 'Fund transfer recorded successfully.');
    }
}
