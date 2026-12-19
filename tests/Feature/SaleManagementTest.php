<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SaleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_form_includes_complete_vehicle_details_for_the_selected_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        $vehicle = $this->createVehicle();
        $vehicle->engine_number = 'ENG-100';
        $vehicle->chassis_number = 'CHS-200';
        $vehicle->color = 'Blue';
        $vehicle->save();

        $this->actingAs($user)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Create')
                ->where('vehicles.0.engine_number', 'ENG-100')
                ->where('vehicles.0.chassis_number', 'CHS-200')
                ->where('vehicles.0.color', 'Blue')
                ->where('vehicles.0.year', 2024)
            );
    }

    public function test_sale_creates_invoice_initial_receipt_and_sold_status(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();
        $this->actingAs($user);

        $this->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '1250000.50',
            'discount' => '4999.50',
            'initial_payment' => '250000.00',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'TRX-456',
        ]))->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame('1245001.00', $sale->total_amount);
        $this->assertStringStartsWith('SAL-', $sale->invoice_number);
        $this->assertSame('sold', $vehicle->fresh()->status);
        $this->assertDatabaseHas('vehicle_status_histories', [
            'vehicle_id' => $vehicle->id,
            'from_status' => 'available',
            'to_status' => 'sold',
            'source_type' => 'sale',
            'source_id' => $sale->id,
        ]);
        $this->assertDatabaseHas('payments', [
            'payable_type' => $sale->getMorphClass(),
            'payable_id' => $sale->id,
            'payment_type' => 'sale',
            'direction' => 'in',
            'amount' => '250000.00',
            'method' => 'bank_transfer',
            'reference' => 'TRX-456',
        ]);
    }

    public function test_full_payment_sale_has_no_receivable_balance(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();

        $this->actingAs($user)->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '85000.00',
            'initial_payment' => '85000.00',
            'payment_method' => 'cash',
        ]))->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame(0, $sale->dueAmountInMinorUnits());
        $this->assertSame(1, Payment::count());
    }

    public function test_partial_payments_are_limited_to_the_sale_balance(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();
        $this->actingAs($user);
        $this->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '1000.00',
            'discount' => '100.00',
            'initial_payment' => '200.00',
            'payment_method' => 'cash',
        ]))->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->post(route('sales.payments.store', $sale), [
            'amount' => '700.00',
            'method' => 'cheque',
            'paid_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'reference' => 'CHK-9',
        ])->assertRedirect(route('sales.show', $sale));

        $this->from(route('sales.show', $sale))
            ->post(route('sales.payments.store', $sale), [
                'amount' => '0.01',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(2, Payment::count());
        $this->assertSame(0, $sale->fresh()->dueAmountInMinorUnits());

        $this->get(route('sales.show', $sale))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Show')
                ->where('sale.invoice_number', $sale->invoice_number)
                ->where('sale.due_amount', '0.00')
                ->has('sale.payments', 2)
            );
    }

    public function test_sale_cancellation_records_refund_and_restores_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::CANCEL_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();
        $this->actingAs($user);
        $this->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '100000.00',
            'initial_payment' => '12500.00',
            'payment_method' => 'cash',
        ]))->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->post(route('sales.cancel', $sale), [
            'reason' => 'Customer changed their mind',
            'refund_method' => 'bank_transfer',
            'refund_reference' => 'REF-12',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->assertSame('available', $vehicle->fresh()->status);
        $this->assertDatabaseHas('vehicle_status_histories', [
            'vehicle_id' => $vehicle->id,
            'from_status' => 'sold',
            'to_status' => 'available',
            'source_type' => 'sale',
            'source_id' => $sale->id,
        ]);
        $this->assertSame(0, $sale->fresh()->receivedAmountInMinorUnits());
        $this->assertSame(0, $sale->fresh()->dueAmountInMinorUnits());
        $this->assertDatabaseHas('payments', [
            'payable_id' => $sale->id,
            'payment_type' => 'sale_refund',
            'direction' => 'out',
            'amount' => '12500.00',
            'method' => 'bank_transfer',
            'reference' => 'REF-12',
            'notes' => 'Customer changed their mind',
        ]);
        $refund = Payment::where('payment_type', 'sale_refund')->firstOrFail();
        $this->get(route('sales.payments.receipt', $refund))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/PaymentReceipt')
                ->where('payment.direction', 'out')
                ->where('sale.invoice_number', $sale->invoice_number)
            );

        $this->from(route('sales.show', $sale))
            ->post(route('sales.cancel', $sale), ['reason' => 'Repeat'])
            ->assertSessionHasErrors('sale');

        $this->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '95000.00',
            'initial_payment' => '0.00',
        ]))->assertRedirect();
        $this->assertDatabaseCount('sales', 2);
    }

    public function test_an_active_sale_prevents_a_second_sale_of_the_same_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();
        $this->actingAs($user);
        $data = $this->saleData($vehicle, $customer, ['sale_price' => '50000.00']);

        $this->post(route('sales.store'), $data)->assertRedirect();
        $this->from(route('sales.create'))
            ->post(route('sales.store'), $data)
            ->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_vehicle_cost_and_profit_are_only_included_for_authorized_users(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::VIEW_PURCHASE,
            Permissions::VIEW_VEHICLE_PROFIT,
        ]);
        [$vehicle, $customer, $supplier] = $this->createSaleInputs();
        Purchase::create([
            'invoice_number' => 'PUR-TEST-1',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
            'purchased_at' => Carbon::now()->utc(),
            'purchase_price' => '50000.00',
            'additional_charges' => '5000.00',
            'total_amount' => '55000.00',
        ]);

        $this->actingAs($user)->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '45000.00',
        ]))->assertRedirect();
        $sale = Sale::firstOrFail();

        $this->get(route('sales.show', $sale))
            ->assertInertia(fn ($page) => $page
                ->where('sale.vehicle_cost', '55000.00')
                ->where('sale.profit', '-10000.00')
            );

        $restrictedUser = $this->createUserWithPermissions([Permissions::VIEW_SALE]);
        $this->actingAs($restrictedUser)
            ->get(route('sales.show', $sale))
            ->assertInertia(fn ($page) => $page
                ->missing('sale.vehicle_cost')
                ->missing('sale.profit')
            );
    }

    public function test_customer_details_show_sale_history_and_receivable_balance(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::SHOW_CUSTOMER,
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
        ]);
        [$vehicle, $customer] = $this->createSaleInputs();

        $this->actingAs($user)->post(route('sales.store'), $this->saleData($vehicle, $customer, [
            'sale_price' => '100000.00',
            'initial_payment' => '20000.00',
            'payment_method' => 'cash',
        ]))->assertRedirect();

        $this->get(route('parties.show', $customer))
            ->assertInertia(fn ($page) => $page
                ->where('totalReceivable', '80000.00')
                ->has('saleHistory.data', 1)
                ->where('saleHistory.data.0.due_amount', '80000.00')
                ->where('purchaseHistory', null)
            );
    }

    private function saleData(Vehicle $vehicle, Party $customer, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'sold_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'sale_price' => '100000.00',
            'discount' => '0.00',
            'initial_payment' => '0.00',
        ], $overrides);
    }

    private function createSaleInputs(): array
    {
        $customer = Party::create([
            'name' => 'Customer One',
            'phone' => '03001110000',
            'is_customer' => true,
        ]);
        $supplier = Party::create([
            'name' => 'Supplier One',
            'phone' => '03002220000',
            'is_supplier' => true,
        ]);

        return [$this->createVehicle(), $customer, $supplier];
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
