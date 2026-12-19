<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Models\VehicleStatusHistory;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_report_permission_is_required(): void
    {
        $user = $this->createUserWithPermissions([]);
        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertForbidden();
    }

    public function test_stock_purchase_sales_profit_and_expense_reports_use_database_totals(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_FINANCIAL_REPORT,
            Permissions::VIEW_PURCHASE,
            Permissions::VIEW_SALE,
            Permissions::VIEW_EXPENSE,
        ]);
        [$vehicle, $customer, $supplier] = $this->createReportInputs();
        $this->actingAs($user);

        Purchase::create([
            'invoice_number' => 'PUR-REPORT-1',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->utc(),
            'purchase_price' => '60000.00',
            'additional_charges' => '5000.00',
            'total_amount' => '65000.00',
        ]);

        $vehicleCategory = ExpenseCategory::create([
            'name' => 'Repair',
            'type' => 'vehicle',
        ]);
        Expense::create([
            'expense_number' => 'EXP-VEHICLE-1',
            'category_id' => $vehicleCategory->id,
            'vehicle_id' => $vehicle->id,
            'expense_at' => Carbon::now('Asia/Karachi')->utc(),
            'amount' => '10000.00',
            'description' => 'Vehicle repair',
        ]);

        $generalCategory = ExpenseCategory::create([
            'name' => 'Rent',
            'type' => 'general',
        ]);
        Expense::create([
            'expense_number' => 'EXP-GENERAL-1',
            'category_id' => $generalCategory->id,
            'vehicle_id' => null,
            'expense_at' => Carbon::now('Asia/Karachi')->utc(),
            'amount' => '3000.00',
            'description' => 'Monthly rent',
        ]);

        Sale::create([
            'invoice_number' => 'SAL-REPORT-1',
            'party_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'sold_at' => Carbon::now('Asia/Karachi')->utc(),
            'sale_price' => '100000.00',
            'discount' => '5000.00',
            'total_amount' => '95000.00',
            'status' => 'completed',
        ]);

        $this->get(route('reports.index', ['report' => 'stock']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Reports/Index')
                ->where('report', 'stock')
                ->where('totals.vehicles', '1')
                ->has('rows.data', 1)
            );

        $this->get(route('reports.index', ['report' => 'purchases']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('totals.purchase_total', '65000.00')
            );

        $this->get(route('reports.index', ['report' => 'sales']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('totals.sales_total', '95000.00')
            );

        $this->get(route('reports.index', ['report' => 'vehicle_profit']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('totals.vehicle_cost', '75000.00')
                ->where('totals.gross_profit', '20000.00')
            );

        $this->get(route('reports.index', ['report' => 'vehicle_expenses']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('totals.expense_total', '10000.00')
            );

        $this->get(route('reports.index', ['report' => 'general_expenses']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('totals.expense_total', '3000.00')
            );
    }

    public function test_csv_export_returns_report_data(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_FINANCIAL_REPORT,
        ]);
        [$vehicle] = $this->createReportInputs();

        $response = $this->actingAs($user)
            ->get(route('reports.export', ['report' => 'stock']));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Vehicle', $content);
        $this->assertStringContainsString($vehicle->title, $content);
    }

    public function test_stock_report_uses_period_status_history_and_purchase_sales_dates(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_FINANCIAL_REPORT,
        ]);
        [$vehicle, $customer, $supplier] = $this->createReportInputs();

        $date = Carbon::now('Asia/Karachi')->subDays(5)->toDateString();
        $createdAt = Carbon::parse($date, 'Asia/Karachi')->startOfDay()->utc();
        DB::table('vehicles')->where('id', $vehicle->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        VehicleStatusHistory::query()->where('vehicle_id', $vehicle->id)->delete();

        $bookedAt = Carbon::parse($date, 'Asia/Karachi')->setTime(10, 0)->utc();
        $soldAt = $bookedAt->copy()->addDay();
        VehicleStatusHistory::create([
            'vehicle_id' => $vehicle->id,
            'from_status' => 'available',
            'to_status' => 'booked',
            'source_type' => 'booking',
            'source_id' => 100,
            'changed_at' => $bookedAt,
        ]);
        VehicleStatusHistory::create([
            'vehicle_id' => $vehicle->id,
            'from_status' => 'booked',
            'to_status' => 'sold',
            'source_type' => 'sale',
            'source_id' => 100,
            'changed_at' => $soldAt,
        ]);

        Purchase::create([
            'invoice_number' => 'PUR-STOCK-PERIOD',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
            'purchased_at' => $bookedAt,
            'purchase_price' => '60000.00',
            'additional_charges' => '5000.00',
            'total_amount' => '65000.00',
        ]);
        Sale::create([
            'invoice_number' => 'SAL-STOCK-PERIOD',
            'party_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'sold_at' => $soldAt,
            'sale_price' => '100000.00',
            'discount' => '0.00',
            'total_amount' => '100000.00',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('reports.index', ['report' => 'stock', 'from' => $date, 'to' => $date]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stockAsOf', $date)
                ->where('rows.data.0.status', 'Booked')
                ->where('rows.data.0.status_history', fn (string $history) => str_contains($history, 'Available -> Booked'))
                ->where('totals.available', '0')
                ->where('totals.booked', '1')
                ->where('totals.sold', '0')
                ->where('totals.purchase_total', '65000.00')
                ->where('totals.sales_total', '0.00')
            );
    }

    private function createReportInputs(): array
    {
        $customer = Party::create([
            'name' => 'Report Customer',
            'phone' => '03001110001',
            'is_customer' => true,
        ]);
        $supplier = Party::create([
            'name' => 'Report Supplier',
            'phone' => '03002220001',
            'is_supplier' => true,
        ]);

        $category = Category::create(['name' => 'Report Cars '.uniqid()]);
        $brand = Brand::create(['name' => 'Report Toyota '.uniqid(), 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Report Corolla '.uniqid(),
        ]);
        $vehicle = Vehicle::create([
            'title' => 'Report Vehicle '.uniqid(),
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'status' => 'sold',
            'price' => 100000,
            'year' => 2024,
        ]);

        return [$vehicle, $customer, $supplier];
    }
}
