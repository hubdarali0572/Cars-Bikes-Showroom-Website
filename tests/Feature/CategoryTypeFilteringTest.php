<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryTypeFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_form_receives_blog_categories_and_service_form_receives_active_categories(): void
    {
        $admin = $this->createSuperAdmin();
        $blogCategory = Category::create([
            'name' => 'Blog Category',
            'slug' => 'blog-category',
            'type' => 'blog',
        ]);
        $serviceCategory = Category::create([
            'name' => 'Service Category',
            'slug' => 'service-category',
            'type' => 'service',
        ]);
        Category::create([
            'name' => 'Inactive Service Category',
            'slug' => 'inactive-service-category',
            'type' => 'service',
            'status_checking' => 'inactive',
        ]);
        $legacyCategory = Category::create([
            'name' => 'Legacy Category',
            'slug' => 'legacy-category',
            'type' => 'project',
        ]);
        $blogSubcategory = Subcategory::create([
            'category_id' => $blogCategory->id,
            'name' => 'Blog Subcategory',
        ]);
        $serviceSubcategory = Subcategory::create([
            'category_id' => $serviceCategory->id,
            'name' => 'Service Subcategory',
        ]);
        Subcategory::create([
            'category_id' => $legacyCategory->id,
            'name' => 'Legacy Subcategory',
        ]);

        $this->actingAs($admin)
            ->get(route('contents.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contents/Create')
                ->where('categories', fn ($categories) => collect($categories)->pluck('id')->all() === [$blogCategory->id])
                ->where('subcategories', fn ($subcategories) => collect($subcategories)->pluck('id')->all() === [$blogSubcategory->id])
            );

        $this->actingAs($admin)
            ->get(route('services.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Services/Create')
                ->where('categories', fn ($categories) => collect($categories)->pluck('id')->all() === [
                    $blogCategory->id,
                    $legacyCategory->id,
                    $serviceCategory->id,
                ])
                ->where('subcategories', fn ($subcategories) => collect($subcategories)->pluck('id')->all() === [$serviceSubcategory->id])
            );
    }

    public function test_blog_endpoint_rejects_service_categories_and_service_endpoint_rejects_inactive_categories(): void
    {
        $admin = $this->createSuperAdmin();
        $blogCategory = Category::create([
            'name' => 'Blog Category',
            'slug' => 'blog-category',
            'type' => 'blog',
        ]);
        $serviceCategory = Category::create([
            'name' => 'Service Category',
            'slug' => 'service-category',
            'type' => 'service',
        ]);
        $inactiveServiceCategory = Category::create([
            'name' => 'Inactive Service Category',
            'slug' => 'inactive-service-category',
            'type' => 'service',
            'status_checking' => 'inactive',
        ]);

        $this->actingAs($admin)
            ->post(route('contents.store'), [
                'category_id' => $serviceCategory->id,
                'title' => 'Invalid Blog Category',
            ])
            ->assertSessionHasErrors('category_id');

        $this->actingAs($admin)
            ->post(route('services.store'), [
                'category_id' => $inactiveServiceCategory->id,
                'title' => 'Inactive Service Category',
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_category_type_must_be_blog_or_service(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'name' => 'Unsupported Category',
                'type' => 'project',
            ])
            ->assertSessionHasErrors('type');
    }
}
