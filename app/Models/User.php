<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasMedia
{
    use HasApiTokens, HasFactory, HasRoles, InteractsWithMedia, LogsActivity, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'image',
        'role_id',
        'user_type',
        'status_checking',
        'google_id',
        'facebook_id',
        'avatar',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_type === Permissions::SUPERADMIN_ROLE
            || $this->hasRole(Permissions::SUPERADMIN_ROLE);
    }

    public function syncAssignedRole(Role $role): void
    {
        $this->role_id = $role->id;

        // Persist only when role_id actually changed so we get one activity log,
        // and avoid empty update logs when the role is unchanged.
        if ($this->isDirty('role_id') || ! $this->exists) {
            $this->save();
        }

        $this->syncRoles([$role]);
        $this->unsetRelation('roles');
        $this->unsetRelation('permissions');
        $this->unsetRelation('role');
        $this->forgetCachedPermissions();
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

    public function getProfileImageUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('images');

        if (! $media) {
            return null;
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
            ->logOnly(['name', 'email', 'image', 'role_id', 'status_checking', 'google_id', 'facebook_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Store role names (not IDs) in activity properties for readable diffs.
     */
    public function tapActivity(ActivityContract $activity, string $eventName): void
    {
        $properties = $activity->properties?->toArray() ?? [];

        foreach (['attributes', 'old'] as $bucket) {
            if (! array_key_exists('role_id', $properties[$bucket] ?? [])) {
                continue;
            }

            $roleId = $properties[$bucket]['role_id'];
            $properties[$bucket]['role'] = $roleId
                ? Role::query()->find($roleId)?->name
                : null;
            unset($properties[$bucket]['role_id']);
        }

        $activity->properties = $properties;
    }
}
