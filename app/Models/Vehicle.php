<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Vehicle extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes, TranslatesDatabaseContent;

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