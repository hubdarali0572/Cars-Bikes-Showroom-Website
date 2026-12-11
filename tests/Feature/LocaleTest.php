<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_english_is_default_and_urdu_and_sindhi_are_available(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->has('locales', 3)
                ->where('locales.0.code', 'en')
                ->where('locales.1.code', 'ur')
                ->where('locales.2.code', 'si')
            );

        foreach (['ur', 'si'] as $locale) {
            foreach (['auth', 'pagination', 'passwords', 'ui', 'validation'] as $catalog) {
                $this->assertFileExists(lang_path("{$locale}/{$catalog}.php"));
            }
        }
    }

    public function test_urdu_can_be_selected_and_is_used_for_inertia_translations(): void
    {
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'ur'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'ur');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ur')
                ->where('dir', 'rtl')
                ->where('translations.header.language', 'زبان')
            );
    }

    public function test_sindhi_can_be_selected_and_uses_rtl_direction(): void
    {
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'si'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'si');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'si')
                ->where('dir', 'rtl')
                ->where('translations.header.language', 'ٻولي')
            );
    }

    public function test_public_pages_use_the_persisted_locale(): void
    {
        $this->withSession(['locale' => 'ur'])
            ->get('/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ur')
                ->where('dir', 'rtl')
                ->where('isPublicSite', true)
            );
    }

    public function test_urdu_and_sindhi_translation_catalogs_have_the_same_keys_as_english(): void
    {
        foreach (['ur', 'si'] as $locale) {
            foreach (['auth', 'pagination', 'passwords', 'ui', 'validation'] as $catalog) {
                $english = require lang_path("en/{$catalog}.php");
                $translated = require lang_path("{$locale}/{$catalog}.php");

                $englishKeys = $this->translationKeys($english);
                $translatedKeys = $this->translationKeys($translated);
                sort($englishKeys);
                sort($translatedKeys);

                $this->assertSame(
                    $englishKeys,
                    $translatedKeys,
                    "The {$catalog} catalog keys for {$locale} must match English."
                );
            }
        }
    }

    public function test_urdu_database_translations_are_used_without_changing_the_english_source(): void
    {
        $category = new Category();
        $category->setRawAttributes([
            'id' => 99,
            'name' => 'Original category',
        ], true);
        $category->exists = true;

        DB::table('localized_translations')->insert([
            'translatable_type' => Category::class,
            'translatable_id' => 99,
            'locale' => 'ur',
            'attribute' => 'name',
            'value' => json_encode('اصل زمرہ'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Route::middleware('web')->get('/_translation-probe', function () use ($category) {
            return [
                'name' => $category->name,
                'source' => $category->getRawOriginal('name'),
            ];
        })->name('translation-probe.index');

        $this->withSession(['locale' => 'ur'])
            ->get('/_translation-probe')
            ->assertOk()
            ->assertExactJson([
                'name' => 'اصل زمرہ',
                'source' => 'Original category',
            ]);

        $this->withSession(['locale' => 'ur'])->get('/_translation-probe')->assertOk();

        Route::middleware('web')->get('/_translation-form-probe', function () use ($category) {
            return ['name' => $category->name];
        })->name('translation-probe.edit');

        $this->withSession(['locale' => 'ur'])
            ->get('/_translation-form-probe')
            ->assertOk()
            ->assertExactJson(['name' => 'Original category']);

        $this->assertSame('Original category', $category->getRawOriginal('name'));
    }

    public function test_untranslated_database_content_is_translated_without_changing_its_source(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'اردو زمرہ نام'],
            ]),
        ]);

        $category = new Category();
        $category->setRawAttributes([
            'id' => 100,
            'name' => 'English category name',
        ], true);
        $category->exists = true;

        Route::middleware('web')->get('/_automatic-translation-probe', function () use ($category) {
            return [
                'name' => $category->name,
                'source' => $category->getRawOriginal('name'),
            ];
        })->name('automatic-translation-probe.index');

        $this->withSession(['locale' => 'ur'])
            ->get('/_automatic-translation-probe')
            ->assertOk()
            ->assertExactJson([
                'name' => 'اردو زمرہ نام',
                'source' => 'English category name',
            ]);

        Http::assertSentCount(1);
        $this->assertSame('English category name', $category->getRawOriginal('name'));
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return list<string>
     */
    private function translationKeys(array $translations, string $prefix = ''): array
    {
        $keys = [];

        foreach ($translations as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                array_push($keys, ...$this->translationKeys($value, $path));
                continue;
            }

            $keys[] = $path;
        }

        return $keys;
    }
}
