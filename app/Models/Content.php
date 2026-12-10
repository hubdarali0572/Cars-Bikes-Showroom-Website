<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use App\Support\ContentSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Content extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['title', 'excerpt', 'body', 'extra', 'meta_title', 'meta_description'];
    }

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'author_name',
        'slug',
        'audio_path',
        'thumbnail_path',
        'status_checking',
        'is_featured',
        'published_at',
        'status',
        'views',
        'reading_time',
        'meta_title',
        'meta_description',
        'icon',
        'excerpt',
        'body',
        'extra',
    ];

    protected function casts(): array
    {
        return [
            'status_checking' => 'string',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'views' => 'integer',
            'reading_time' => 'integer',
            'extra' => 'array',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($content) {
            if (auth()->check() && empty($content->user_id)) {
                $content->user_id = auth()->id();
            }
        });

        static::saving(function ($content) {
            if (empty($content->slug) && ! empty($content->title)) {
                $content->slug = ContentSlug::from($content->title);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->singleFile()
            ->useDisk('public');

        $this->addMediaCollection('audio')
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
            return $this->attributes['thumbnail_path'] ?? null;
        }

        $conversion = $media->hasGeneratedConversion('optimized')
            && is_file($media->getPath('optimized'));

        return route('media.show', array_filter([
            'media' => $media->id,
            'conversion' => $conversion ? 'optimized' : null,
        ]));
    }

    public function getAudioUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('audio');

        if (! $media) {
            return $this->attributes['audio_path'] ?? null;
        }

        return route('media.show', ['media' => $media->id]);
    }

    public function getAudioUrlsAttribute(): array
    {
        $media = $this->getMedia('audio');

        if ($media->isEmpty()) {
            $legacyUrl = $this->attributes['audio_path'] ?? null;

            return $legacyUrl ? [$legacyUrl] : [];
        }

        return $media
            ->map(fn (Media $item) => route('media.show', ['media' => $item->id]))
            ->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'user_id',
                'category_id',
                'title',
                'slug',
                'content_type',
                'description',
                'audio_path',
                'duration_seconds',
                'thumbnail_path',
                'author',
                'narrator',
                'display_order',
                'access_type',
                'status_checking',
                'is_featured',
                'is_new',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
