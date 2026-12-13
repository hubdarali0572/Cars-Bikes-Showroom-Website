<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_are_dynamic(): void
    {
        $user = $this->createSuperAdmin();

        Brand::create(['name' => 'Toyota', 'type' => 'car']);
        Brand::create(['name' => 'Honda Bike', 'type' => 'bike']);

        $category = Category::create(['name' => 'Cars']);

        $brand = Brand::first();
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Corolla',
        ]);
        VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Civic',
        ]);

        foreach (['available', 'available', 'booked', 'sold'] as $status) {
            Vehicle::create([
                'title' => 'Vehicle '.uniqid(),
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'model_id' => $model->id,
                'status' => $status,
                'price' => 1000000,
                'year' => 2024,
            ]);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.brands', 2)
                ->where('stats.vehicle_models', 2)
                ->where('stats.vehicles', 4)
                ->where('stats.vehicles_available', 2)
                ->where('stats.vehicles_booked', 1)
                ->where('stats.vehicles_sold', 1)
                ->where('quickActions.brands', true)
                ->where('quickActions.vehicle_models', true)
                ->where('quickActions.vehicles', true)
                ->where('quickActions.galleries', true)
                ->where('canView.vehicles', true)
            );
    }

    public function test_dashboard_quick_action_routes_exist(): void
    {
        foreach ([
            'users', 'roles', 'categories', 'brands', 'vehicle_models',
            'vehicles', 'services', 'galleries', 'clients', 'teams', 'faqs',
        ] as $module) {
            $this->assertTrue(Route::has("{$module}.index"), "Missing route {$module}.index");
            $this->assertTrue(Route::has("{$module}.create"), "Missing route {$module}.create");
        }
    }
}
