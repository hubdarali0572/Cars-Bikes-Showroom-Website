<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Vehicle extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes, TranslatesDatabaseContent;

    private ?string $statusBeforeUpdate = null;

    private ?Carbon $statusChangeAt = null;

    private ?string $statusChangeSource = null;

    private ?int $statusChangeSourceId = null;

    protected function translatedContentAttributes(): array
    {
        return [
            'title',
            'description',
            'features',
            'fuel_type',
            'transmission',
            'condition',
            'color',
            'body_type',
            'location',
            'city',
            'registration_city',
            'owner_type',
            'assembly',
            'document_status',
            'price_note',
        ];
    }

    protected $guarded = [];

    protected $casts = [
        'year'                  => 'integer',
        'manufacture_date'      => 'date',
        'price'                 => 'decimal:2',
        'average_kmpl'          => 'decimal:2',
        'features'              => 'array',
        'images'                => 'array',
        'is_featured'           => 'boolean',
        'is_verified'           => 'boolean',
        'is_hot_deal'           => 'boolean',
        'installment_available' => 'boolean',
        'view_count'            => 'integer',
        'published_at'          => 'datetime',
    ];

    protected $appends = ['image_url', 'inspection_pdf_url'];

    protected static function boot()
    {
        parent::boot();

        static::created(function (Vehicle $vehicle) {
            $vehicle->recordStatusHistory(
                null,
                (string) ($vehicle->status ?? 'available'),
                $vehicle->statusChangeAt ?? $vehicle->created_at ?? now(),
                $vehicle->statusChangeSource ?? 'vehicle',
                $vehicle->statusChangeSourceId,
            );
            $vehicle->clearStatusChangeContext();
        });

        static::updating(function (Vehicle $vehicle) {
            $vehicle->statusBeforeUpdate = $vehicle->isDirty('status')
                ? (string) $vehicle->getOriginal('status')
                : null;
        });

        static::updated(function (Vehicle $vehicle) {
            if ($vehicle->wasChanged('status') && $vehicle->statusBeforeUpdate !== null) {
                $vehicle->recordStatusHistory(
                    $vehicle->statusBeforeUpdate,
                    $vehicle->status,
                    $vehicle->statusChangeAt ?? now(),
                    $vehicle->statusChangeSource ?? 'vehicle',
                    $vehicle->statusChangeSourceId,
                );
            }

            $vehicle->statusBeforeUpdate = null;
            $vehicle->clearStatusChangeContext();
        });

        static::creating(function ($vehicle) {
            if (auth()->check() && empty($vehicle->user_id)) {
                $vehicle->user_id = auth()->id();
            }
        });

        static::saving(function ($vehicle) {
            if (empty($vehicle->slug) && ! empty($vehicle->title)) {
                $vehicle->slug = Str::slug($vehicle->title);
            }
        });
    }

    // ---------- Scopes ----------
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    // ---------- Relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'model_id');
    }

    public function purchase(): HasOne
    {
        return $this->hasOne(Purchase::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(VehicleStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseVehicle::class)->orderByDesc('id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleVehicle::class)->orderByDesc('id');
    }

    public function hasCompletedSale(): bool
    {
        return Sale::query()
            ->where('status', 'completed')
            ->where(function ($query) {
                $query->where('vehicle_id', $this->id)
                    ->orWhereHas('items', fn ($itemQuery) => $itemQuery->where('vehicle_id', $this->id));
            })
            ->exists();
    }

    /**
     * Purchase cost of this vehicle in minor units, preferring its own purchase
     * line so multi-vehicle invoices never inflate an individual vehicle's cost.
     */
    public function purchaseCostInMinorUnits(?Carbon $asOf = null): ?int
    {
        $lines = $this->relationLoaded('purchaseItems')
            ? $this->getRelation('purchaseItems')
            : $this->purchaseItems()->with('purchase')->get();

        foreach ($lines as $line) {
            $purchase = $line->purchase;
            if ($purchase && ($purchase->status ?? 'completed') === 'cancelled') {
                continue;
            }
            if ($asOf && $purchase?->purchased_at && $purchase->purchased_at->copy()->utc()->gt($asOf)) {
                continue;
            }

            return Money::toMinorUnits($line->line_total);
        }

        $purchase = $this->relationLoaded('purchase')
            ? $this->getRelation('purchase')
            : $this->purchase;

        if ($purchase && ($purchase->status ?? 'completed') !== 'cancelled'
            && (! $asOf || ! $purchase->purchased_at || $purchase->purchased_at->copy()->utc()->lte($asOf))
            && ! $purchase->items()->exists()) {
            return Money::toMinorUnits($purchase->total_amount);
        }

        return $this->purchase_price !== null ? Money::toMinorUnits($this->purchase_price) : null;
    }

    public function setStatusChangeContext(Carbon $changedAt, string $source, ?int $sourceId = null): void
    {
        $this->statusChangeAt = $changedAt->copy()->utc();
        $this->statusChangeSource = $source;
        $this->statusChangeSourceId = $sourceId;
    }

    private function recordStatusHistory(
        ?string $fromStatus,
        string $toStatus,
        Carbon|string $changedAt,
        string $source,
        ?int $sourceId
    ): void {
        if ($fromStatus === $toStatus) {
            return;
        }

        $changedAt = $changedAt instanceof Carbon ? $changedAt : Carbon::parse($changedAt);
        $changedAt = $changedAt->copy()->utc();
        if ($this->statusHistories()
            ->where('from_status', $fromStatus)
            ->where('to_status', $toStatus)
            ->where('source_type', $source)
            ->where('source_id', $sourceId)
            ->where('changed_at', $changedAt->toDateTimeString())
            ->exists()) {
            return;
        }

        $this->statusHistories()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'source_type' => $source,
            'source_id' => $sourceId,
            'changed_at' => $changedAt,
        ]);
    }

    private function clearStatusChangeContext(): void
    {
        $this->statusChangeAt = null;
        $this->statusChangeSource = null;
        $this->statusChangeSourceId = null;
    }

    // ---------- Media ----------
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->singleFile()
            ->useDisk('public');

        $this->addMediaCollection('gallery')
            ->useDisk('public');

        $this->addMediaCollection('inspection_pdf')
            ->singleFile()
            ->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('optimized')
            ->width(400)
            ->height(400)
            ->sharpen(5)
            ->performOnCollections('images')
            ->nonQueued()
            ->keepOriginalImageFormat();
    }

    // ---------- Accessors ----------
    protected static function fileUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function getImageUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('images');

        if (! $media) {
            return static::fileUrl($this->attributes['image'] ?? null);
        }

        $conversion = $media->hasGeneratedConversion('optimized')
            && is_file($media->getPath('optimized'));

        return route('media.show', array_filter([
            'media' => $media->id,
            'conversion' => $conversion ? 'optimized' : null,
        ]));
    }

    public function getInspectionPdfUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('inspection_pdf');

        if ($media) {
            return route('media.show', ['media' => $media->id]);
        }

        return static::fileUrl($this->attributes['inspection_pdf'] ?? null);
    }
}