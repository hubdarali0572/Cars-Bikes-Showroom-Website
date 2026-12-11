<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'year'                  => 'integer',
        'price'                 => 'decimal:2',
        'average_kmpl'          => 'decimal:2',
        'features'              => 'array',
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
        return static::fileUrl($this->attributes['image'] ?? null);
    }

    public function getInspectionPdfUrlAttribute(): ?string
    {
        return static::fileUrl($this->attributes['inspection_pdf'] ?? null);
    }
}