<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const TYPES = ['cash', 'bank'];

    protected $fillable = [
        'name',
        'type',
        'bank_name',
        'account_number',
        'opening_balance',
        'is_active',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(AccountTransfer::class, 'from_account_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(AccountTransfer::class, 'to_account_id');
    }

    public function currentBalanceInMinorUnits(): int
    {
        $opening = Money::toMinorUnits((string) ($this->opening_balance ?? '0'));

        $paymentsIn = (int) round((float) $this->payments()->where('direction', 'in')->where('clearance_status', '!=', 'bounced')->sum('amount') * 100);
        $paymentsOut = (int) round((float) $this->payments()->where('direction', 'out')->where('clearance_status', '!=', 'bounced')->sum('amount') * 100);
        $transfersIn = (int) round((float) $this->incomingTransfers()->sum('amount') * 100);
        $transfersOut = (int) round((float) $this->outgoingTransfers()->sum('amount') * 100);

        return $opening + $paymentsIn - $paymentsOut + $transfersIn - $transfersOut;
    }
}
