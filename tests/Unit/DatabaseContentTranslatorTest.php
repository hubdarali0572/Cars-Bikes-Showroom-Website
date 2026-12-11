<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Support\Translation\DatabaseContentTranslator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DatabaseContentTranslatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_it_translates_and_caches_text_without_an_api_key(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'ہیلو دنیا'],
            ]),
        ]);

        $translator = app(DatabaseContentTranslator::class);

        $this->assertSame('ہیلو دنیا', $translator->translate('Hello world', null, true, 'ur'));
        $this->assertSame('ہیلو دنیا', $translator->translate('Hello world', null, true, 'ur'));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['q'] === 'Hello world'
            && $request['langpair'] === 'en|ur'
            && ! str_contains($request->url(), 'key='));
    }

    public function test_it_translates_nested_text_and_preserves_identifiers_and_urls(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => fn (Request $request) => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'ur:'.$request['q']],
            ]),
        ]);

        $result = app(DatabaseContentTranslator::class)->translate([
            'title' => 'English title',
            'author' => 'Jane Doe',
            'url' => 'https://example.test/page',
            'id' => 42,
            'details' => ['description' => 'English description'],
        ], null, true, 'ur');

        $this->assertSame([
            'title' => 'ur:English title',
            'author' => 'Jane Doe',
            'url' => 'https://example.test/page',
            'id' => 42,
            'details' => ['description' => 'ur:English description'],
        ], $result);
        Http::assertSentCount(2);
    }

    public function test_it_splits_long_utf8_text_into_provider_safe_chunks(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => fn (Request $request) => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => $request['q']],
            ]),
        ]);

        $source = str_repeat('å', 600);

        $this->assertSame($source, app(DatabaseContentTranslator::class)->translate($source, null, true, 'ur'));

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => strlen($request['q']) <= 450);
    }

    public function test_it_only_translates_role_labels_for_non_default_locales(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'مدیر'],
            ]),
        ]);

        $translator = app(DatabaseContentTranslator::class);

        $this->assertSame('Editor', $translator->translateForLocale('Editor', 'en'));
        $this->assertSame('مدیر', $translator->translateForLocale('Editor', 'ur'));

        Http::assertSentCount(1);
    }

    public function test_it_localizes_category_type_and_slug_only_for_display(): void
    {
        Http::fake([
            'api.mymemory.translated.net/*' => fn (Request $request) => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'ur:'.$request['q']],
            ]),
        ]);
        app()->setLocale('ur');

        $category = new Category();
        $category->setRawAttributes([
            'id' => 123,
            'type' => 'Technology',
            'slug' => 'web-development',
        ], true);
        $category->exists = true;

        $this->assertSame('ur:Technology', $category->localizedDisplayValue('type'));
        $this->assertSame('ur:web-development', $category->localizedDisplayValue('slug'));
        $this->assertSame('Technology', $category->getRawOriginal('type'));
        $this->assertSame('web-development', $category->getRawOriginal('slug'));
        Http::assertSentCount(2);
    }
}
