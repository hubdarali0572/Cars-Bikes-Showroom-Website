<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Category extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['name'];
    }

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'type',
        'image',
        'display_order',
        'status_checking',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (auth()->check() && empty($category->user_id)) {
                $category->user_id = auth()->id();
            }
        });

        static::saving(function ($category) {
            if (empty($category->slug) && ! empty($category->name)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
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

    public function getImageUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('images');

        if (! $media) {
            return $this->attributes['image'] ?? null;
        }

        $conversion = $media->hasGeneratedConversion('optimized')
            && is_file($media->getPath('optimized'));

        return route('media.show', array_filter([
            'media' => $media->id,
            'conversion' => $conversion ? 'optimized' : null,
        ]));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['user_id', 'name', 'slug', 'type', 'image', 'display_order', 'status_checking'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
