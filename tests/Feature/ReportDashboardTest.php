<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ReportDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_recalculates_from_filtered_records(): void
    {
        Cache::forget('showroom_settings_all');
        Setting::setValue('timezone', 'UTC');
        $this->actingAs($this->createUserWithPermissions([Permissions::VIEW_FINANCIAL_REPORT]));
        $category = Category::create(['name' => 'Cars']);
        $otherCategory = Category::create(['name' => 'Bikes']);
        $brand = Brand::create(['name' => 'Toyota', 'type' => 'car']);
        $model = VehicleModel::create(['name' => 'Corolla', 'brand_id' => $brand->id, 'category_id' => $category->id]);
        $vehicle = Vehicle::create([
            'title' => 'Corolla', 'category_id' => $category->id, 'brand_id' => $brand->id,
            'model_id' => $model->id, 'status' => 'available', 'year' => 2024, 'price' => 100000,
        ]);
        $party = Party::create(['name' => 'Party', 'phone' => '03001112222', 'is_customer' => true, 'is_supplier' => true]);
        Purchase::create([
            'invoice_number' => 'P1', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'purchased_at' => '2026-12-01 12:00:00', 'purchase_price' => '60000',
            'additional_charges' => '5000', 'total_amount' => '65000',
        ]);
        $sale = Sale::create([
            'invoice_number' => 'S1', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'sold_at' => '2026-12-19 12:00:00', 'sale_price' => '100000', 'discount' => '5000',
            'total_amount' => '95000', 'status' => 'completed',
        ]);
        $expenseCategory = ExpenseCategory::create(['name' => 'Repairs', 'type' => 'vehicle']);
        $expense = Expense::create([
            'expense_number' => 'E1', 'category_id' => $expenseCategory->id, 'vehicle_id' => $vehicle->id,
            'expense_at' => '2026-12-19 13:00:00', 'amount' => '1000', 'description' => 'Repair',
        ]);
        Booking::create([
            'booking_number' => 'B1', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'booked_at' => '2026-12-19 10:00:00', 'expires_at' => '2026-12-20 10:00:00',
            'token_amount' => '5000', 'status' => 'converted', 'converted_sale_id' => $sale->id,
        ]);
        $query = ['report' => 'overview', 'period' => 'custom', 'from' => '2026-12-19', 'to' => '2026-12-19'];
        $this->getJson(route('reports.index', $query))->assertOk()
            ->assertJsonPath('summary.revenue', 9500000)
            ->assertJsonPath('summary.expenses', 100000)
            ->assertJsonPath('summary.profit', 2900000)
            ->assertJsonPath('summary.sold', 1)
            ->assertJsonPath('summary.bookings', 1)
            ->assertJsonPath('trend.0.revenue', 9500000);
        $this->getJson(route('reports.index', $query + ['vehicle_category_id' => $otherCategory->id]))
            ->assertOk()->assertJsonPath('summary.revenue', 0)->assertJsonPath('summary.expenses', 0);
        $this->getJson(route('reports.index', $query + ['status' => 'cancelled']))
            ->assertOk()->assertJsonPath('summary.sold', 0)->assertJsonPath('summary.revenue', 0);
        $this->getJson(route('reports.index', $query + ['booking_status' => 'active']))
            ->assertOk()->assertJsonPath('summary.bookings', 0);
        $expense->update(['status' => 'voided']);
        $this->getJson(route('reports.index', $query))->assertOk()
            ->assertJsonPath('summary.expenses', 0)->assertJsonPath('summary.profit', 3000000);
        $this->get(route('reports.export', $query))->assertOk()->assertDownload();
    }
}
