<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_category_can_be_created_updated_and_deleted_while_unused(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE_CATEGORY,
            Permissions::CREATE_EXPENSE_CATEGORY,
            Permissions::EDIT_EXPENSE_CATEGORY,
            Permissions::DELETE_EXPENSE_CATEGORY,
        ]);
        $this->actingAs($user);

        $this->post(route('expense-categories.store'), [
            'name' => 'Office supplies',
            'type' => 'general',
        ])->assertRedirect(route('expense-categories.index'));

        $category = ExpenseCategory::firstOrFail();
        $this->put(route('expense-categories.update', $category), [
            'name' => 'Office costs',
            'type' => 'general',
        ])->assertRedirect(route('expense-categories.index'));
        $this->assertDatabaseHas('expense_categories', [
            'id' => $category->id,
            'name' => 'Office costs',
        ]);

        $this->delete(route('expense-categories.destroy', $category->fresh()))
            ->assertRedirect(route('expense-categories.index'));
        $this->assertDatabaseMissing('expense_categories', ['id' => $category->id]);
    }

    public function test_vehicle_expense_creates_outgoing_ledger_payment_and_private_receipt(): void
    {
        Storage::fake('local');
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE,
            Permissions::CREATE_EXPENSE,
        ]);
        $category = ExpenseCategory::create(['name' => 'Maintenance', 'type' => 'vehicle']);
        $vehicle = $this->createVehicle();

        $this->actingAs($user)->post(route('expenses.store'), [
            'category_id' => $category->id,
            'vehicle_id' => $vehicle->id,
            'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'amount' => '12500.75',
            'method' => 'bank_transfer',
            'reference' => 'TX-EXP-1',
            'description' => 'Repair and parts',
            'attachment' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $expense = Expense::firstOrFail();
        $this->assertStringStartsWith('EXP-', $expense->expense_number);
        $this->assertSame((int) $vehicle->id, (int) $expense->vehicle_id);
        $this->assertDatabaseHas('payments', [
            'payable_type' => $expense->getMorphClass(),
            'payable_id' => $expense->id,
            'payment_type' => 'expense_vehicle',
            'direction' => 'out',
            'party_id' => null,
            'vehicle_id' => $vehicle->id,
            'amount' => '12500.75',
            'method' => 'bank_transfer',
            'reference' => 'TX-EXP-1',
        ]);
        $this->assertTrue(Storage::disk('local')->exists($expense->attachment_path));
        $this->get(route('expenses.attachment', $expense))->assertOk();

        $this->actingAs($this->createUserWithPermissions([]))
            ->get(route('expenses.attachment', $expense))
            ->assertForbidden();
    }

    public function test_general_expense_is_not_linked_to_a_vehicle_and_filtering_works(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE,
            Permissions::CREATE_EXPENSE,
        ]);
        $category = ExpenseCategory::create(['name' => 'Rent', 'type' => 'general']);
        $vehicle = $this->createVehicle();
        $this->actingAs($user);

        $this->post(route('expenses.store'), [
            'category_id' => $category->id,
            'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'amount' => '45000.00',
            'method' => 'cash',
            'description' => 'Monthly showroom rent',
        ])->assertRedirect();

        $expense = Expense::firstOrFail();
        $this->assertNull($expense->vehicle_id);
        $this->assertDatabaseHas('payments', [
            'payable_id' => $expense->id,
            'payment_type' => 'expense_general',
            'direction' => 'out',
            'vehicle_id' => null,
        ]);

        $this->from(route('expenses.create'))
            ->post(route('expenses.store'), [
                'category_id' => $category->id,
                'vehicle_id' => $vehicle->id,
                'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
                'amount' => '1000.00',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('expenses', 1);

        $this->get(route('expenses.index', [
            'type' => 'general',
            'category_id' => $category->id,
            'vehicle_id' => $vehicle->id,
            'from' => Carbon::now('Asia/Karachi')->format('Y-m-d'),
            'to' => Carbon::now('Asia/Karachi')->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Expenses/Index')
                ->where('expenses.total', 0)
            );
    }

    public function test_vehicle_expense_requires_a_vehicle_and_categories_in_use_are_immutable(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE,
            Permissions::CREATE_EXPENSE,
            Permissions::VIEW_EXPENSE_CATEGORY,
            Permissions::CREATE_EXPENSE_CATEGORY,
            Permissions::EDIT_EXPENSE_CATEGORY,
            Permissions::DELETE_EXPENSE_CATEGORY,
        ]);
        $category = ExpenseCategory::create(['name' => 'Repairs', 'type' => 'vehicle']);
        $vehicle = $this->createVehicle();
        $this->actingAs($user);

        $this->from(route('expenses.create'))
            ->post(route('expenses.store'), [
                'category_id' => $category->id,
                'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
                'amount' => '500.00',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('vehicle_id');

        $this->post(route('expenses.store'), [
            'category_id' => $category->id,
            'vehicle_id' => $vehicle->id,
            'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'amount' => '500.00',
            'method' => 'cash',
        ])->assertRedirect();

        $this->put(route('expense-categories.update', $category), [
            'name' => 'Repairs',
            'type' => 'general',
        ])->assertSessionHasErrors('type');

        $this->from(route('expense-categories.index'))
            ->delete(route('expense-categories.destroy', $category))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('expense_categories', ['id' => $category->id, 'type' => 'vehicle']);
    }

    public function test_vehicle_expenses_increase_authorized_vehicle_cost_and_reduce_profit(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE,
            Permissions::CREATE_EXPENSE,
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::VIEW_PURCHASE,
            Permissions::VIEW_VEHICLE_PROFIT,
        ]);
        $supplier = Party::create([
            'name' => 'Supplier',
            'phone' => '03001110000',
            'is_supplier' => true,
        ]);
        $customer = Party::create([
            'name' => 'Customer',
            'phone' => '03002220000',
            'is_customer' => true,
        ]);
        $vehicle = $this->createVehicle();
        $category = ExpenseCategory::create(['name' => 'Transfer fee', 'type' => 'vehicle']);
        Purchase::create([
            'invoice_number' => 'PUR-EXP-1',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
            'purchased_at' => Carbon::now()->utc(),
            'purchase_price' => '50000.00',
            'additional_charges' => '5000.00',
            'total_amount' => '55000.00',
        ]);
        $this->actingAs($user)->post(route('sales.store'), [
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'sold_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'sale_price' => '75000.00',
            'discount' => '0.00',
            'initial_payment' => '0.00',
        ])->assertRedirect();
        $sale = \App\Models\Sale::firstOrFail();

        $this->post(route('expenses.store'), [
            'category_id' => $category->id,
            'vehicle_id' => $vehicle->id,
            'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'amount' => '5000.00',
            'method' => 'cash',
        ])->assertRedirect();

        $this->get(route('sales.show', $sale))
            ->assertInertia(fn ($page) => $page
                ->where('sale.vehicle_cost', '60000.00')
                ->where('sale.vehicle_expenses', '5000.00')
                ->where('sale.profit', '15000.00')
            );
    }

    private function createVehicle(): Vehicle
    {
        $category = Category::create(['name' => 'Cars '.uniqid()]);
        $brand = Brand::create(['name' => 'Toyota '.uniqid(), 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Corolla '.uniqid(),
        ]);

        return Vehicle::create([
            'title' => 'Corolla '.uniqid(),
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'status' => 'available',
            'price' => 100000,
            'purchase_price' => '50000.00',
            'year' => 2024,
        ]);
    }
}
