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

class Client extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['industry', 'testimonial', 'person_role'];
    }

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'logo_path',
        'website_url',
        'industry',
        'testimonial',
        'person_name',
        'person_role',
        'rating',
        'status',
        'status_checking',
    ];

    protected $casts = [
        'rating'       => 'integer',
        'published_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($client) {
            if (auth()->check() && empty($client->user_id)) {
                $client->user_id = auth()->id();
            }
        });

        static::saving(function ($client) {
            if (empty($client->slug) && ! empty($client->name)) {
                $client->slug = Str::slug($client->name);
            }
        });
    }

    // ---------- Scopes ----------
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('status_checking', 'active');
    }

    // ---------- Relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ---------- Media ----------
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile()->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('optimized')
            ->width(400)
            ->height(400)
            ->sharpen(5)
            ->performOnCollections('logo')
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

    public function getLogoUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl('logo', 'logo_path');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
