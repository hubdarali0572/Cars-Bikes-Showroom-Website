<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        foreach (['purchases', 'sales', 'expenses', 'payments'] as $module) {
            $this->assertTrue(Route::has("{$module}.index"), "Missing route {$module}.index");
        }
    }

    public function test_dashboard_financial_widgets_are_dynamic(): void
    {
        $user = $this->createSuperAdmin();
        $customer = Party::create([
            'name' => 'Dashboard Customer',
            'phone' => '03001110020',
            'is_customer' => true,
        ]);
        $supplier = Party::create([
            'name' => 'Dashboard Supplier',
            'phone' => '03002220020',
            'is_supplier' => true,
        ]);
        $category = Category::create(['name' => 'Dashboard Cars']);
        $brand = Brand::create(['name' => 'Dashboard Toyota', 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Dashboard Corolla',
        ]);
        $vehicle = Vehicle::create([
            'title' => 'Dashboard Vehicle',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'status' => 'available',
            'price' => 100000,
            'year' => 2024,
        ]);

        Purchase::create([
            'invoice_number' => 'PUR-DASH-1',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->utc(),
            'purchase_price' => '60000.00',
            'additional_charges' => '5000.00',
            'total_amount' => '65000.00',
        ]);

        Sale::create([
            'invoice_number' => 'SAL-DASH-1',
            'party_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'sold_at' => Carbon::now('Asia/Karachi')->utc(),
            'sale_price' => '100000.00',
            'discount' => '5000.00',
            'total_amount' => '95000.00',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => Carbon::now('Asia/Karachi')->format('Y-m')]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.total_purchases', '65000.00')
                ->where('stats.total_sales', '95000.00')
                ->where('stats.total_receivable', '95000.00')
                ->where('stats.total_payable', '65000.00')
                ->where('financialMonth', Carbon::now('Asia/Karachi')->format('Y-m'))
            );
    }
}
