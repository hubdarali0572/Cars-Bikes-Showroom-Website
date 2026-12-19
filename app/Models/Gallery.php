<?php

namespace App\Models;

use App\Models\Concerns\TranslatesDatabaseContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Gallery extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes, TranslatesDatabaseContent;

    protected function translatedContentAttributes(): array
    {
        return ['title', 'album', 'caption'];
    }

    public const YOUTUBE_PATTERN = '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})~i';

    protected $fillable = [
        'type',
        'title',
        'album',
        'file',
        'youtube_url',
        'thumbnail',
        'caption',
        'status_checking',
    ];

    protected $attributes = [
        'type'            => 'image',
        'status_checking' => 'active',
    ];

    // ---------- Scopes ----------
    public function scopeActive($query)
    {
        return $query->where('status_checking', 'active');
    }

    // ---------- Media ----------
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')->useDisk('public');
        $this->addMediaCollection('thumbnail')->singleFile()->useDisk('public');
    }

    // ---------- Accessors ----------
    public function getYoutubeIdAttribute(): ?string
    {
        if (! $this->youtube_url) {
            return null;
        }

        return preg_match(self::YOUTUBE_PATTERN, $this->youtube_url, $m) ? $m[1] : null;
    }

    /**
     * Image to show in lists: the image itself, a video's thumbnail,
     * or the YouTube poster when the video is a YouTube link.
     */
    public function getPreviewUrlAttribute(): ?string
    {
        if ($this->type === 'image') {
            return $this->file;
        }

        if ($this->thumbnail) {
            return $this->thumbnail;
        }

        return $this->youtube_id
            ? "https://img.youtube.com/vi/{$this->youtube_id}/hqdefault.jpg"
            : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}