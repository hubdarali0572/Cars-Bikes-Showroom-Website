<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PurchaseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_records_supplier_vehicle_total_and_initial_payment(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        [$vehicle, $supplier] = $this->createPurchaseInputs();
        $this->actingAs($user);

        $this->post(route('purchases.store'), [
            'vehicle_id' => $vehicle->id,
            'supplier_id' => $supplier->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'purchase_price' => '1250000.50',
            'additional_charges' => '4999.50',
            'initial_payment' => '250000.00',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'TRX-123',
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame('1255000.00', $purchase->total_amount);
        $this->assertStringStartsWith('PUR-', $purchase->invoice_number);
        $this->assertDatabaseHas('payments', [
            'payable_type' => $purchase->getMorphClass(),
            'payable_id' => $purchase->id,
            'payment_type' => 'purchase',
            'direction' => 'out',
            'amount' => '250000.00',
            'method' => 'bank_transfer',
            'reference' => 'TRX-123',
        ]);
        $this->assertSame('1005000.00', number_format($purchase->dueAmountInMinorUnits() / 100, 2, '.', ''));
        $this->assertSame('available', $vehicle->fresh()->status);
    }

    public function test_purchase_form_lists_suppliers_and_dual_role_parties_only(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        Party::create([
            'name' => 'Supplier One',
            'phone' => '03001110001',
            'is_supplier' => true,
        ]);
        Party::create([
            'name' => 'Customer Supplier',
            'phone' => '03001110002',
            'is_customer' => true,
            'is_supplier' => true,
        ]);
        Party::create([
            'name' => 'Customer Only',
            'phone' => '03001110003',
            'is_customer' => true,
        ]);

        $this->actingAs($user)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Purchases/Create')
                ->has('suppliers', 2)
                ->where('suppliers.0.name', 'Customer Supplier')
                ->where('suppliers.1.name', 'Supplier One')
            );
    }

    public function test_purchase_form_includes_complete_vehicle_details_for_the_selected_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        $vehicle = $this->createVehicle();
        $vehicle->engine_number = 'ENG-100';
        $vehicle->chassis_number = 'CHS-200';
        $vehicle->color = 'Blue';
        $vehicle->save();

        $this->actingAs($user)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Purchases/Create')
                ->where('vehicles.0.engine_number', 'ENG-100')
                ->where('vehicles.0.chassis_number', 'CHS-200')
                ->where('vehicles.0.color', 'Blue')
                ->where('vehicles.0.year', 2024)
            );
    }

    public function test_multiple_payments_are_recorded_and_overpayment_is_rejected(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        [$vehicle, $supplier] = $this->createPurchaseInputs();
        $this->actingAs($user);

        $this->post(route('purchases.store'), [
            'vehicle_id' => $vehicle->id,
            'supplier_id' => $supplier->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'purchase_price' => '1000.00',
            'additional_charges' => '300.00',
            'initial_payment' => '300.00',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->post(route('purchases.payments.store', $purchase), [
            'amount' => '400.00',
            'method' => 'cheque',
            'paid_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'reference' => 'CHK-1',
        ])->assertRedirect(route('purchases.show', $purchase));

        $this->post(route('purchases.payments.store', $purchase), [
            'amount' => '600.00',
            'method' => 'cash',
            'paid_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('purchases.show', $purchase));

        $this->from(route('purchases.show', $purchase))
            ->post(route('purchases.payments.store', $purchase), [
                'amount' => '0.01',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(3, Payment::count());
        $this->assertSame(0, $purchase->fresh()->dueAmountInMinorUnits());

        $this->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Purchases/Show')
                ->where('purchase.invoice_number', $purchase->invoice_number)
                ->has('purchase.payments', 3)
                ->where('purchase.due_amount', '0.00')
            );

        $payment = Payment::firstOrFail();
        $this->get(route('purchases.payments.receipt', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Purchases/PaymentReceipt')
                ->where('payment.payment_number', $payment->payment_number)
                ->where('purchase.invoice_number', $purchase->invoice_number)
            );
    }

    public function test_vehicle_cannot_be_purchased_twice_or_when_not_available(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        [$vehicle, $supplier] = $this->createPurchaseInputs();
        $this->actingAs($user);
        $data = [
            'vehicle_id' => $vehicle->id,
            'supplier_id' => $supplier->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'purchase_price' => '1000.00',
        ];

        $this->post(route('purchases.store'), $data)->assertRedirect();
        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $data)
            ->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('purchases', 1);

        $otherVehicle = $this->createVehicle('booked');
        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), array_merge($data, ['vehicle_id' => $otherVehicle->id]))
            ->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('purchases', 1);
    }

    private function createPurchaseInputs(): array
    {
        $supplier = Party::create([
            'name' => 'Supplier One',
            'phone' => '03001112222',
            'is_supplier' => true,
        ]);

        return [$this->createVehicle(), $supplier];
    }

    private function createVehicle(string $status = 'available'): Vehicle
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
            'status' => $status,
            'price' => 1000000,
            'year' => 2024,
        ]);
    }
}
