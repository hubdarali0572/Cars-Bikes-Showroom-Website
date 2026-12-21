<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Services\PaymentService;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvoiceReceiptPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_and_purchase_payment_receipts_return_printable_data(): void
    {
        $user = $this->createUserWithPermissions([Permissions::VIEW_PURCHASE, Permissions::VIEW_SALE]);
        $category = Category::create(['name' => 'Cars']);
        $brand = Brand::create(['name' => 'Toyota', 'type' => 'car']);
        $model = VehicleModel::create(['name' => 'Corolla', 'brand_id' => $brand->id, 'category_id' => $category->id]);
        $vehicle = Vehicle::create([
            'title' => 'Toyota Corolla', 'category_id' => $category->id,
            'brand_id' => $brand->id, 'model_id' => $model->id, 'status' => 'available', 'year' => 2024, 'price' => 120000,
        ]);
        $party = Party::create(['name' => 'Test Party', 'phone' => '03001112222', 'is_customer' => true, 'is_supplier' => true]);
        $purchase = Purchase::create([
            'invoice_number' => 'PUR-TEST', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'created_by' => $user->id, 'purchased_at' => now(), 'purchase_price' => '100000.00',
            'additional_charges' => '0.00', 'total_amount' => '100000.00',
        ]);
        $sale = Sale::create([
            'invoice_number' => 'SAL-TEST', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'created_by' => $user->id, 'sold_at' => now(), 'sale_price' => '120000.00',
            'discount' => '0.00', 'total_amount' => '120000.00', 'status' => 'completed',
        ]);
        $payments = app(PaymentService::class);
        $purchasePayment = $payments->recordPurchasePayment($purchase, '10000.00', 'cash', Carbon::now(), 'PUR-REF', null, $user->id);
        $salePayment = $payments->recordSalePayment($sale, '20000.00', 'cash', Carbon::now(), 'SAL-REF', null, $user->id);
        $this->actingAs($user)
            ->getJson(route('purchases.payments.receipt', $purchasePayment))
            ->assertOk()
            ->assertJsonPath('purchase.invoice_number', 'PUR-TEST')
            ->assertJsonPath('purchase.vehicle', 'Toyota Corolla')
            ->assertJsonPath('payment.reference', 'PUR-REF')
            ->assertJsonStructure(['showroom' => ['name', 'logo']]);
        $this->getJson(route('sales.payments.receipt', $salePayment))
            ->assertOk()
            ->assertJsonPath('sale.invoice_number', 'SAL-TEST')
            ->assertJsonPath('sale.vehicle', 'Toyota Corolla')
            ->assertJsonPath('payment.reference', 'SAL-REF')
            ->assertJsonStructure(['showroom' => ['name', 'logo']]);

        $booking = Booking::create([
            'booking_number' => 'BOK-TEST', 'party_id' => $party->id, 'vehicle_id' => $vehicle->id,
            'created_by' => $user->id, 'booked_at' => now(), 'expires_at' => now()->addDay(),
            'token_amount' => '5000.00', 'status' => 'active',
        ]);
        $token = $payments->recordBookingToken($booking, '5000.00', 'cash', Carbon::now(), 'TOKEN-REF', null, $user->id);
        $booking->update(['status' => 'converted', 'converted_sale_id' => $sale->id]);
        $this->getJson(route('sales.payments.receipt', $token))
            ->assertOk()
            ->assertJsonPath('sale.invoice_number', 'SAL-TEST')
            ->assertJsonPath('payment.reference', 'TOKEN-REF');
    }
}
