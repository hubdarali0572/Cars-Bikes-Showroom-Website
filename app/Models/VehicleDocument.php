<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleDocument extends Model
{
    public const DOCUMENT_TYPES = [
        'registration_book',
        'smart_card',
        'excise_file',
        'token_tax',
        'auction_sheet',
        'import_document',
        'transfer_deed',
        'insurance',
        'seller_cnic',
        'buyer_cnic',
        'inspection_report',
        'other',
    ];

    public const STATUSES = ['available', 'pending', 'not_available', 'handed_over'];

    protected $fillable = [
        'vehicle_id',
        'document_type',
        'title',
        'document_number',
        'status',
        'issued_at',
        'expires_at',
        'handed_over_at',
        'file_path',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'handed_over_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
