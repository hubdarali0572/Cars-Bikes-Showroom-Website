<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\LocalizedTranslation;
use App\Models\Service;
use App\Models\Team;
use App\Support\Locales;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TranslationController extends Controller
{
    /**
     * Locale used by the database translation screen when none is requested.
     */
    private const DEFAULT_TRANSLATION_LOCALE = 'ur';

    /**
     * @var array<string, array{model: class-string<Model>, label: string, permission: string, fields: array<string, array{label: string, json?: bool}>}>
     */
    private const TYPES = [
        'categories' => [
            'model' => Category::class,
            'label' => 'Categories',
            'permission' => Permissions::EDIT_CATEGORY,
            'fields' => ['name' => ['label' => 'Name']],
        ],
        'services' => [
            'model' => Service::class,
            'label' => 'Services',
            'permission' => Permissions::EDIT_SERVICE,
            'fields' => [
                'title' => ['label' => 'Title'],
                'short_description' => ['label' => 'Short description'],
                'description' => ['label' => 'Description'],
                'features' => ['label' => 'Features', 'json' => true],
                'process_steps' => ['label' => 'Process steps', 'json' => true],
                'faqs' => ['label' => 'FAQs', 'json' => true],
                'cta_text' => ['label' => 'Call-to-action text'],
                'meta_title' => ['label' => 'Meta title'],
                'meta_description' => ['label' => 'Meta description'],
            ],
        ],
        'clients' => [
            'model' => Client::class,
            'label' => 'Clients',
            'permission' => Permissions::EDIT_CLIENT,
            'fields' => [
                'name' => ['label' => 'Name'],
                'industry' => ['label' => 'Industry'],
                'testimonial' => ['label' => 'Testimonial'],
                'person_role' => ['label' => 'Person role'],
            ],
        ],
        'teams' => [
            'model' => Team::class,
            'label' => 'Team members',
            'permission' => Permissions::EDIT_TEAM,
            'fields' => [
                'name' => ['label' => 'Name'],
                'designation' => ['label' => 'Designation'],
                'department' => ['label' => 'Department'],
                'bio' => ['label' => 'Biography'],
                'skills' => ['label' => 'Skills', 'json' => true],
            ],
        ],
    ];

    public function index(Request $request): Response
    {
        $types = $this->availableTypes();
        abort_if($types === [], 403);

        $typeKey = $request->query('type', array_key_first($types));
        abort_unless(is_string($typeKey) && isset($types[$typeKey]), 403);

        $this->authorize($types[$typeKey]['permission']);
        $type = $types[$typeKey];
        $modelClass = $type['model'];
        $locale = $this->resolveLocale($request->query('locale'));

        $records = $modelClass::query()
            ->select(array_values(array_unique([
                'id',
                ...array_keys($type['fields']),
            ])))
            ->when($request->filled('search'), function ($query) use ($request, $type): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(function ($query) use ($search, $type): void {
                    foreach (array_keys($type['fields']) as $field) {
                        if ($field === 'name' || $field === 'title') {
                            $query->orWhere($field, 'like', $search);
                        }
                    }
                });
            })
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Model $record): array => [
                'id' => $record->getKey(),
                'label' => $this->recordLabel($record, $type),
            ]);

        $recordId = $request->integer('record_id');
        $selectedRecord = $recordId
            ? $modelClass::query()->find($recordId)
            : null;

        if ($selectedRecord) {
            $fields = $this->fieldValues($selectedRecord, $type, $locale);
        } else {
            $fields = [];
        }

        return Inertia::render('Translations/Index', [
            'types' => collect($types)->map(fn (array $item, string $key): array => [
                'key' => $key,
                'label' => $item['label'],
            ])->values(),
            'selectedType' => $typeKey,
            'selectedRecordId' => $selectedRecord?->getKey(),
            'records' => $records,
            'search' => $request->string('search')->toString(),
            'fields' => $fields,
            'locale' => $locale,
            'translationLocales' => $this->translationLocaleOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', array_keys(self::TYPES))],
            'record_id' => ['required', 'integer', 'min:1'],
            'locale' => ['nullable', 'string', 'in:'.implode(',', $this->translationLocales())],
            'translations' => ['nullable', 'array'],
            'translations.*' => ['nullable', 'string'],
        ]);

        $type = self::TYPES[$validated['type']];
        $locale = $this->resolveLocale($validated['locale'] ?? null);
        $this->authorize($type['permission']);

        $modelClass = $type['model'];
        $model = $modelClass::query()->findOrFail($validated['record_id']);
        $input = $validated['translations'] ?? [];
        $values = [];

        foreach ($type['fields'] as $attribute => $definition) {
            if (! array_key_exists($attribute, $input)) {
                continue;
            }

            $rawTranslation = trim($input[$attribute] ?? '');
            if ($rawTranslation === '') {
                $values[$attribute] = null;
                continue;
            }

            if ($definition['json'] ?? false) {
                try {
                    $translation = json_decode($rawTranslation, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw ValidationException::withMessages([
                        "translations.{$attribute}" => 'Enter valid JSON for this field.',
                    ]);
                }

                $source = json_decode((string) $model->getRawOriginal($attribute), true);
                if (! is_array($translation) || ! $this->hasSameStructure($source, $translation)) {
                    throw ValidationException::withMessages([
                        "translations.{$attribute}" => 'Keep the original JSON structure and translate only its text values.',
                    ]);
                }

                $values[$attribute] = $translation;
                continue;
            }

            if (! is_string($model->getRawOriginal($attribute))) {
                continue;
            }

            $values[$attribute] = $rawTranslation;
        }

        DB::transaction(function () use ($model, $values, $locale): void {
            foreach ($values as $attribute => $value) {
                if ($value === null) {
                    LocalizedTranslation::query()
                        ->where('translatable_type', $model::class)
                        ->where('translatable_id', $model->getKey())
                        ->where('locale', $locale)
                        ->where('attribute', $attribute)
                        ->delete();

                    continue;
                }

                LocalizedTranslation::query()->updateOrCreate(
                    [
                        'translatable_type' => $model::class,
                        'translatable_id' => $model->getKey(),
                        'locale' => $locale,
                        'attribute' => $attribute,
                    ],
                    [
                        'value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]
                );
            }
        });

        Cache::forget($model->localizedContentCacheKey());

        return redirect()
            ->route('translations.index', [
                'type' => $validated['type'],
                'record_id' => $model->getKey(),
                'locale' => $locale,
            ])
            ->with('success', __('ui.translations.saved'));
    }

    /**
     * @return array<string, array{model: class-string<Model>, label: string, permission: string, fields: array<string, array{label: string, json?: bool}>}>
     */
    private function availableTypes(): array
    {
        return array_filter(
            self::TYPES,
            fn (array $type): bool => auth()->user()?->isSuperAdmin()
                || auth()->user()?->can($type['permission'])
        );
    }

    /**
     * @return list<string>
     */
    private function translationLocales(): array
    {
        return collect(Locales::enabled())
            ->pluck('code')
            ->reject(fn (string $code): bool => $code === Locales::default())
            ->values()
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private function translationLocaleOptions(): array
    {
        return collect(Locales::options())
            ->reject(fn (array $locale): bool => $locale['code'] === Locales::default())
            ->map(fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
            ])
            ->values()
            ->all();
    }

    private function resolveLocale(?string $locale): string
    {
        return is_string($locale) && in_array($locale, $this->translationLocales(), true)
            ? $locale
            : self::DEFAULT_TRANSLATION_LOCALE;
    }

    /**
     * @param  array{fields: array<string, array{label: string, json?: bool}>}  $type
     * @return list<array{attribute: string, label: string, source: mixed, translation: mixed, json: bool}>
     */
    private function fieldValues(Model $record, array $type, string $locale): array
    {
        $stored = DB::table('localized_translations')
            ->where('translatable_type', $record::class)
            ->where('translatable_id', $record->getKey())
            ->where('locale', $locale)
            ->pluck('value', 'attribute');

        $fields = [];
        foreach ($type['fields'] as $attribute => $definition) {
            $source = $record->getRawOriginal($attribute);
            $isJson = $definition['json'] ?? false;
            $sourceValue = $isJson && $source !== null ? json_decode($source, true) : $source;
            $translationValue = $stored->has($attribute)
                ? json_decode($stored->get($attribute), true)
                : ($isJson ? $sourceValue : '');

            $fields[] = [
                'attribute' => $attribute,
                'label' => $definition['label'],
                'source' => $sourceValue,
                'translation' => $translationValue,
                'json' => $isJson,
            ];
        }

        return $fields;
    }

    /**
     * @param  array{fields: array<string, array{label: string}>}  $type
     */
    private function recordLabel(Model $record, array $type): string
    {
        foreach (array_keys($type['fields']) as $field) {
            $value = $record->getRawOriginal($field);
            if (is_string($value) && trim($value) !== '') {
                return "#{$record->getKey()} — {$value}";
            }
        }

        return "#{$record->getKey()}";
    }

    private function hasSameStructure(mixed $source, mixed $translation): bool
    {
        if (is_array($source) && is_array($translation)) {
            if (array_keys($source) !== array_keys($translation)) {
                return false;
            }

            foreach ($source as $key => $value) {
                if (! $this->hasSameStructure($value, $translation[$key])) {
                    return false;
                }
            }

            return true;
        }

        if (is_string($source)) {
            return is_string($translation);
        }

        return $source === $translation;
    }
}
