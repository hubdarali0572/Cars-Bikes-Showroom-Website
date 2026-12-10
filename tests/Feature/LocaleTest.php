<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Solution;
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

    public function test_english_and_swedish_are_available_and_urdu_is_preserved_but_disabled(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->has('locales', 2)
                ->where('locales.0.code', 'en')
                ->where('locales.1.code', 'sv')
            );

        foreach (['auth', 'pagination', 'passwords', 'ui', 'validation'] as $catalog) {
            $this->assertFileExists(lang_path("ur/{$catalog}.php"));
        }
    }

    public function test_swedish_can_be_selected_and_is_used_for_inertia_translations(): void
    {
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'sv'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'sv');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'sv')
                ->where('dir', 'ltr')
                ->where('translations.header.language', 'Språk')
            );
    }

    public function test_public_pages_use_the_persisted_locale(): void
    {
        $this->withSession(['locale' => 'sv'])
            ->get('/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'sv')
                ->where('dir', 'ltr')
                ->where('isPublicSite', true)
            );
    }

    public function test_swedish_translation_catalogs_have_the_same_keys_as_english(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'ui', 'validation'] as $catalog) {
            $english = require lang_path("en/{$catalog}.php");
            $swedish = require lang_path("sv/{$catalog}.php");

            $englishKeys = $this->translationKeys($english);
            $swedishKeys = $this->translationKeys($swedish);
            sort($englishKeys);
            sort($swedishKeys);

            $this->assertSame($englishKeys, $swedishKeys, "The {$catalog} catalog keys must match.");
        }
    }

    public function test_swedish_database_translations_are_used_without_changing_the_english_source(): void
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
            'locale' => 'sv',
            'attribute' => 'name',
            'value' => json_encode('Ursprunglig kategori'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Route::middleware('web')->get('/_translation-probe', function () use ($category) {
            return [
                'name' => $category->name,
                'source' => $category->getRawOriginal('name'),
            ];
        })->name('translation-probe.index');

        $this->withSession(['locale' => 'sv'])
            ->get('/_translation-probe')
            ->assertOk()
            ->assertExactJson([
                'name' => 'Ursprunglig kategori',
                'source' => 'Original category',
            ]);

        $this->withSession(['locale' => 'sv'])->get('/_translation-probe')->assertOk();

        Route::middleware('web')->get('/_translation-form-probe', function () use ($category) {
            return ['name' => $category->name];
        })->name('translation-probe.edit');

        $this->withSession(['locale' => 'sv'])
            ->get('/_translation-form-probe')
            ->assertOk()
            ->assertExactJson(['name' => 'Original category']);

        $this->assertSame('Original category', $category->getRawOriginal('name'));
    }

    public function test_stored_product_and_solution_titles_are_shown_in_admin_lists_and_public_detail_pages(): void
    {
        $admin = $this->createSuperAdmin();
        $product = Product::create([
            'title' => 'Complete Digital Marketing Solution',
            'slug' => 'complete-digital-marketing-solution',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);
        $solution = Solution::create([
            'title' => 'Complete Digital Marketing Solution',
            'slug' => 'digital-marketing-solution',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);

        foreach ([
            ['products', $product, 'Produktöversättning'],
            ['solutions', $solution, 'Lösningsöversättning'],
        ] as [$type, $record, $translation]) {
            $this->actingAs($admin)
                ->put(route('translations.update'), [
                    'type' => $type,
                    'record_id' => $record->id,
                    'translations' => ['title' => $translation],
                ])
                ->assertRedirect(route('translations.index', [
                    'type' => $type,
                    'record_id' => $record->id,
                ]));
        }

        $this->actingAs($admin)
            ->withSession(['locale' => 'sv'])
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->where('products.data.0.title', 'Produktöversättning')
            );

        $this->actingAs($admin)
            ->withSession(['locale' => 'sv'])
            ->get(route('solutions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Solutions/Index')
                ->where('solutions.data.0.title', 'Lösningsöversättning')
            );

        $this->withSession(['locale' => 'sv'])
            ->get(route('publicSite.product', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PublicSite/ProductDetail')
                ->where('product.title', 'Produktöversättning')
            );

        $this->withSession(['locale' => 'sv'])
            ->get(route('publicSite.solution', $solution->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PublicSite/SolutionDetail')
                ->where('solution.title', 'Lösningsöversättning')
            );
    }

    public function test_solution_slug_display_removes_rich_text_title_tags(): void
    {
        $admin = $this->createSuperAdmin();
        Solution::create([
            'title' => '<h3><strong>Custom Software Development Solutions</strong></h3>',
            'slug' => 'h3strongcustom-software-development-solutionsstrongh3',
            'status' => 'draft',
            'status_checking' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('solutions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('solutions.data.0.display_slug', 'custom-software-development-solutions')
            );
    }

    public function test_untranslated_database_content_is_translated_without_changing_its_source(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'Svenskt kategorinamn'],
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

        $this->withSession(['locale' => 'sv'])
            ->get('/_automatic-translation-probe')
            ->assertOk()
            ->assertExactJson([
                'name' => 'Svenskt kategorinamn',
                'source' => 'English category name',
            ]);

        Http::assertSentCount(1);
        $this->assertSame('English category name', $category->getRawOriginal('name'));
    }

    public function test_urdu_cannot_be_selected_while_its_translation_files_remain_available(): void
    {
        $this->from('/login')
            ->post(route('locale.update'), ['locale' => 'ur'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('locale');

        foreach (['auth', 'pagination', 'passwords', 'ui', 'validation'] as $catalog) {
            $this->assertFileExists(lang_path("ur/{$catalog}.php"));
        }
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
