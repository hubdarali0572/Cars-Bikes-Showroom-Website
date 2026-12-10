<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Service extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return [
            'title',
            'short_description',
            'description',
            'features',
            'process_steps',
            'faqs',
            'cta_text',
            'meta_title',
            'meta_description',
        ];
    }

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'icon',
        'short_description',
        'description',
        'thumbnail_path',
        'banner_path',
        'features',
        'process_steps',
        'faqs',
        'gallery',
        'starting_price',
        'cta_text',
        'cta_url',
        'status',
        'published_at',
        'is_featured',
        'meta_title',
        'meta_description',
        'og_image',
    ];

    protected $casts = [
        'features'            => 'array',
        'process_steps'       => 'array',
        'faqs'                => 'array',
        'gallery'             => 'array',
        'is_featured'         => 'boolean',
        'published_at'        => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($service) {
            if (auth()->check() && empty($service->user_id)) {
                $service->user_id = auth()->id();
            }
        });

        static::saving(function ($service) {
            if (empty($service->slug) && ! empty($service->title)) {
                $service->slug = Str::slug($service->title);
            }
        });
    }

    // ---------- Scopes ----------
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    // ---------- Relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // ---------- Media ----------
    public function registerMediaCollections(): void
    {
        // 'images' = thumbnail (same collection name as ContentController)
        $this->addMediaCollection('images')->singleFile()->useDisk('public');
        $this->addMediaCollection('banner')->singleFile()->useDisk('public');
        $this->addMediaCollection('og_image')->singleFile()->useDisk('public');
        $this->addMediaCollection('gallery')->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('optimized')
            ->width(600)
            ->height(400)
            ->sharpen(5)
            ->performOnCollections('images', 'gallery')
            ->nonQueued()
            ->keepOriginalImageFormat();
    }

    public static function mediaRouteUrl(Media $media, bool $optimized = false): string
    {
        $useConversion = $optimized
            && $media->hasGeneratedConversion('optimized')
            && is_file($media->getPath('optimized'));

        return route('media.show', array_filter([
            'media' => $media->id,
            'conversion' => $useConversion ? 'optimized' : null,
        ]));
    }

    protected function resolveMediaUrl(string $collection, ?string $legacyColumn = null, bool $optimized = true): ?string
    {
        $media = $this->getFirstMedia($collection);

        if (! $media) {
            return $legacyColumn ? ($this->attributes[$legacyColumn] ?? null) : null;
        }

        return self::mediaRouteUrl($media, $optimized);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl('images', 'thumbnail_path');
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl('banner', 'banner_path', false);
    }

    public function getOgImageUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl('og_image', 'og_image', false);
    }

    public function getGalleryUrlsAttribute(): array
    {
        return $this->getMedia('gallery')
            ->map(fn(Media $item) => route('media.show', ['media' => $item->id]))
            ->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
