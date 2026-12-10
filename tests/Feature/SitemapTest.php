<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_includes_active_categories_and_only_public_published_content(): void
    {
        Category::create([
            'name' => 'Blog Category',
            'slug' => 'blog-category',
            'type' => 'blog',
            'status_checking' => 'active',
        ]);
        Category::create([
            'name' => 'Inactive Category',
            'slug' => 'inactive-category',
            'type' => 'blog',
            'status_checking' => 'inactive',
        ]);

        Content::create([
            'title' => '<h3><strong>Published Article</strong></h3>',
            'slug' => 'published-article',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
            'extra' => ['access_type' => 'public'],
        ]);
        Content::create([
            'title' => 'Private Article',
            'slug' => 'private-article',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
            'extra' => ['access_type' => 'private'],
        ]);
        Content::create([
            'title' => 'Draft Article',
            'slug' => 'draft-article',
            'status' => 'draft',
            'status_checking' => 'active',
        ]);
        Content::create([
            'title' => '<h3><strong>Legacy Article</strong></h3>',
            'slug' => 'h3stronglegacy-articlestrongh3',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);

        Product::create([
            'title' => 'Published Product',
            'slug' => 'published-product',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);
        Product::create([
            'title' => 'Inactive Product',
            'slug' => 'inactive-product',
            'status' => 'published',
            'status_checking' => 'inactive',
            'published_at' => now(),
        ]);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8');

        $response->assertSee(route('publicSite.category', ['type' => 'blog', 'slug' => 'blog-category']), false);
        $response->assertSee(route('publicSite.blog', 'published-article'), false);
        $response->assertDontSee('/blogs/h3strongpublished-articlestrongh3');
        $response->assertSee(route('publicSite.blog', 'legacy-article'), false);
        $this->get(route('publicSite.blog', 'legacy-article'))->assertOk();
        $this->get(route('publicSite.blog.legacy', 'h3stronglegacy-articlestrongh3'))
            ->assertRedirect(route('publicSite.blog', 'legacy-article'));
        $response->assertSee(route('publicSite.product', 'published-product'), false);
        $response->assertDontSee('inactive-category');
        $response->assertDontSee('private-article');
        $response->assertDontSee('draft-article');
        $response->assertDontSee('inactive-product');
        $response->assertSee(route('publicSite.legal', 'privacy-policy'), false);
        $response->assertSee(route('publicSite.legal', 'terms-and-conditions'), false);
    }

    public function test_content_slug_normalization_removes_rich_text_tags_from_display_slug(): void
    {
        $user = $this->createSuperAdmin();
        $content = Content::create([
            'title' => '<h3><strong>How Digital Transformation Helps Businesses Grow</strong></h3>',
            'slug' => 'h3stronghow-digital-transformation-helps-businesses-growstrongh3',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('contents.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('contents.data.0.display_slug', 'how-digital-transformation-helps-businesses-grow')
            );
    }

    public function test_sitemap_normalizes_legacy_solution_slugs_and_includes_published_faqs(): void
    {
        Solution::create([
            'title' => '<h3><strong>Custom Software Development Solutions</strong></h3>',
            'slug' => 'h3strongcustom-software-development-solutionsstrongh3',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);
        Faq::create([
            'question' => 'What is custom software development?',
            'slug' => 'what-is-custom-software-development',
            'answer' => 'Custom software is built for specific needs.',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);
        Faq::create([
            'question' => 'Unpublished question',
            'slug' => 'unpublished-question',
            'answer' => 'This answer is not public.',
            'status' => 'draft',
            'status_checking' => 'active',
        ]);

        $response = $this->get('/sitemap.xml')->assertOk();

        $response->assertSee(url('/solutions/custom-software-development-solutions'), false);
        $response->assertDontSee('/solutions/h3strongcustom-software-development-solutionsstrongh3');
        $this->get(route('publicSite.solution', 'custom-software-development-solutions'))->assertOk();
        $response->assertSee(url('/faq/what-is-custom-software-development'), false);
        $response->assertDontSee('/faq/unpublished-question');
    }

    public function test_sitemap_and_public_record_pages_stop_exposing_soft_deleted_records(): void
    {
        $content = Content::create([
            'title' => 'Removed Article',
            'slug' => 'removed-article',
            'status' => 'published',
            'status_checking' => 'active',
            'published_at' => now(),
        ]);

        $this->get(route('publicSite.blog', 'removed-article'))->assertOk();
        $this->get('/sitemap.xml')->assertSee('removed-article');

        $content->delete();

        $this->get(route('publicSite.blog', 'removed-article'))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('removed-article');
    }
}
