<?php

namespace App\Models\Concerns;

use App\Support\Locales;
use App\Support\Translation\DatabaseContentTranslator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait TranslatesDatabaseContent
{
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if (! $this->shouldUseLocalizedContent() || ! in_array($key, $this->translatedContentAttributes(), true)) {
            return $value;
        }

        return $this->localizedAttribute($key, $value);
    }

    public function attributesToArray()
    {
        $attributes = parent::attributesToArray();

        if (! $this->shouldUseLocalizedContent()) {
            return $attributes;
        }

        foreach (Arr::only($attributes, $this->translatedContentAttributes()) as $key => $sourceValue) {
            $attributes[$key] = $this->localizedAttribute($key, $sourceValue);
        }

        return $attributes;
    }

    protected static function bootTranslatesDatabaseContent(): void
    {
        static::saved(function ($model): void {
            $changedAttributes = array_intersect(
                array_keys($model->getChanges()),
                $model->translatedContentAttributes()
            );

            if ($changedAttributes === []) {
                return;
            }

            DB::table('localized_translations')
                ->where('translatable_type', $model::class)
                ->where('translatable_id', $model->getKey())
                ->whereIn('attribute', $changedAttributes)
                ->delete();

            Cache::forget($model->localizedContentCacheKey());
        });

        static::deleted(function ($model): void {
            Cache::forget($model->localizedContentCacheKey());
        });
    }

    public function localizedContentCacheKey(): string
    {
        return 'localized-content:'.$this::class.':'.$this->getKey().':'.app()->getLocale();
    }

    public function localizedDisplayValue(string $attribute): mixed
    {
        return app(DatabaseContentTranslator::class)->translateForLocale(
            $this->getRawOriginal($attribute),
            app()->getLocale()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function localizedContent(): array
    {
        if (! $this->exists) {
            return [];
        }

        return Cache::remember(
            $this->localizedContentCacheKey(),
            now()->addYear(),
            fn () => DB::table('localized_translations')
                ->where('translatable_type', static::class)
                ->where('translatable_id', $this->getKey())
                ->where('locale', app()->getLocale())
                ->pluck('value', 'attribute')
                ->map(fn (string $value) => json_decode($value, true, 512, JSON_THROW_ON_ERROR))
                ->all()
        );
    }

    /**
     * @return list<string>
     */
    abstract protected function translatedContentAttributes(): array;

    protected function shouldUseLocalizedContent(): bool
    {
        $locale = app()->getLocale();

        if ($locale === Locales::default() || ! Locales::isSupported($locale) || ! request()->isMethod('GET')) {
            return false;
        }

        $routeName = request()->route()?->getName();

        return ! is_string($routeName)
            || ! str_ends_with($routeName, '.edit');
    }

    private function localizedAttribute(string $key, mixed $sourceValue): mixed
    {
        $localized = $this->localizedContent();

        if (array_key_exists($key, $localized)) {
            return $localized[$key];
        }

        return app(DatabaseContentTranslator::class)->translate($sourceValue, $key, true, app()->getLocale());
    }
}
