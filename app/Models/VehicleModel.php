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

class VehicleModel extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected $table = 'vehicle_models';

    protected function translatedContentAttributes(): array
    {
        return ['name'];
    }

    protected $fillable = [
        'user_id',
        'brand_id',
        'category_id',
        'name',
        'slug',
        'description',
        'image',
        'status_checking',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (auth()->check() && empty($model->user_id)) {
                $model->user_id = auth()->id();
            }
        });

        static::saving(function ($model) {
            if (empty($model->slug) && ! empty($model->name)) {
                $model->slug = Str::slug($model->name) ?: 'vehicle-model';
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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
            ->logOnly(['user_id', 'brand_id', 'category_id', 'name', 'description', 'image', 'status_checking'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}