<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFaqActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_offers_faq_creation_and_shows_two_recent_faqs(): void
    {
        $user = $this->createSuperAdmin();

        foreach (['First FAQ', 'Second FAQ', 'Third FAQ'] as $index => $question) {
            $date = now()->addMinutes($index);
            $faq = Faq::create([
                'question' => $question,
                'slug' => str($question)->slug()->toString(),
                'answer' => 'Answer for '.$question,
                'status' => 'published',
                'status_checking' => 'active',
                'published_at' => $date,
            ]);
            $faq->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('quickActions.faqs', true)
                ->has('recent.faqs', 2)
                ->where('recent.faqs.0.title', 'Third FAQ')
                ->where('recent.faqs.1.title', 'Second FAQ')
            );
    }

    public function test_dashboard_shows_two_recent_brands_and_vehicles(): void
    {
        $user = $this->createSuperAdmin();

        foreach (['First Brand', 'Second Brand', 'Third Brand'] as $index => $name) {
            $brand = Brand::create([
                'name' => $name,
                'type' => 'car',
                'status_checking' => 'active',
            ]);
            $brand->forceFill(['created_at' => now()->addMinutes($index)])->saveQuietly();
        }

        $category = Category::create(['name' => 'Cars']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Corolla',
        ]);

        foreach (['First Vehicle', 'Second Vehicle', 'Third Vehicle'] as $index => $title) {
            $vehicle = Vehicle::create([
                'title' => $title,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'model_id' => $model->id,
                'status' => 'available',
                'price' => 1000000,
                'year' => 2024,
            ]);
            $vehicle->forceFill(['created_at' => now()->addMinutes($index)])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('recent.brands', 2)
                ->where('recent.brands.0.name', 'Third Brand')
                ->where('recent.brands.1.name', 'Second Brand')
                ->has('recent.vehicles', 2)
                ->where('recent.vehicles.0.title', 'Third Vehicle')
                ->where('recent.vehicles.1.title', 'Second Vehicle')
            );
    }
}
