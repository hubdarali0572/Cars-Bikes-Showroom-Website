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

class Team extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['designation', 'department', 'bio', 'skills'];
    }

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'designation',
        'department',
        'photo_path',
        'bio',
        'email',
        'linkedin_url',
        'experience_years',
        'skills',
        'status',
        'published_at',
    ];

    protected $casts = [
        'skills'           => 'array',
        'experience_years' => 'integer',
        'published_at'     => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($team) {
            if (auth()->check() && empty($team->user_id)) {
                $team->user_id = auth()->id();
            }
        });

        static::saving(function ($team) {
            if (empty($team->slug) && ! empty($team->name)) {
                $team->slug = Str::slug($team->name);
            }
        });
    }

    // ---------- Scopes ----------
    public function scopeActive($query)
    {
        return $query->where('status_checking', 'active');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('id');
    }

    // ---------- Relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ---------- Media ----------
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile()->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('optimized')
            ->width(400)
            ->height(400)
            ->sharpen(5)
            ->performOnCollections('photo')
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

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->resolveMediaUrl('photo', 'photo_path');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
