<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SettingsReferenceTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_invoices_use_saved_prefixes_and_local_time_without_changing_existing_records(): void
    {
        Cache::forget('showroom_settings_all');
        $this->actingAs($this->createSuperAdmin());
        $settings = array_merge(Setting::DEFAULTS, [
            'purchase_prefix' => 'BUY',
            'sale_prefix' => 'SELL',
            'timezone' => 'America/New_York',
        ]);
        $this->post(route('settings.update'), $settings)->assertRedirect()->assertSessionHasNoErrors();

        $category = Category::create(['name' => 'Cars']);
        $brand = Brand::create(['name' => 'Toyota', 'type' => 'car']);
        $model = VehicleModel::create(['name' => 'Corolla', 'brand_id' => $brand->id, 'category_id' => $category->id]);
        $vehicleData = [
            'title' => 'Corolla', 'category_id' => $category->id, 'brand_id' => $brand->id,
            'model_id' => $model->id, 'status' => 'available', 'year' => 2024, 'price' => 100000,
        ];
        $purchaseVehicle = Vehicle::create($vehicleData);
        $saleVehicle = Vehicle::create(array_merge($vehicleData, ['title' => 'Corolla Sale']));
        $party = Party::create(['name' => 'Test Party', 'phone' => '03001112222', 'is_customer' => true, 'is_supplier' => true]);

        $this->post(route('purchases.store'), [
            'vehicle_id' => $purchaseVehicle->id, 'supplier_id' => $party->id,
            'purchased_at' => '2026-12-19T23:30', 'purchase_price' => '10000',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $purchase = Purchase::firstOrFail();
        $this->assertSame('BUY-20261219-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT), $purchase->invoice_number);
        $this->assertSame('2026-12-20 04:30', $purchase->purchased_at->format('Y-m-d H:i'));

        $this->post(route('sales.store'), [
            'vehicle_id' => $saleVehicle->id, 'customer_id' => $party->id,
            'sold_at' => '2026-12-19T23:30', 'sale_price' => '20000',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $sale = Sale::firstOrFail();
        $this->assertSame('SELL-20261219-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT), $sale->invoice_number);
        $this->assertSame('2026-12-20 04:30', $sale->sold_at->format('Y-m-d H:i'));
        $this->get(route('purchases.show', $purchase))->assertInertia(fn ($page) => $page
            ->where('purchase.purchased_at_display', '19 Dec - 2026 11:30 PM'));
        $this->get(route('sales.show', $sale))->assertInertia(fn ($page) => $page
            ->where('sale.sold_at_display', '19 Dec - 2026 11:30 PM'));

        $this->post(route('settings.update'), array_merge($settings, [
            'purchase_prefix' => 'P2', 'sale_prefix' => 'S2', 'timezone' => 'Asia/Tokyo',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertStringStartsWith('BUY-', $purchase->fresh()->invoice_number);
        $this->assertStringStartsWith('SELL-', $sale->fresh()->invoice_number);
        $this->get(route('sales.show', $sale))->assertInertia(fn ($page) => $page
            ->where('sale.sold_at_display', '20 Dec - 2026 01:30 PM'));
        $this->assertSame('P2-20261220-000099', Setting::referenceNumber('purchase', $sale->sold_at, 99));

        $nextPurchaseVehicle = Vehicle::create(array_merge($vehicleData, ['title' => 'Next Purchase']));
        $nextSaleVehicle = Vehicle::create(array_merge($vehicleData, ['title' => 'Next Sale']));
        $this->post(route('purchases.store'), [
            'vehicle_id' => $nextPurchaseVehicle->id, 'supplier_id' => $party->id,
            'purchased_at' => '2026-12-20T00:30', 'purchase_price' => '10000',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('sales.store'), [
            'vehicle_id' => $nextSaleVehicle->id, 'customer_id' => $party->id,
            'sold_at' => '2026-12-20T00:30', 'sale_price' => '20000',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $nextPurchase = Purchase::where('vehicle_id', $nextPurchaseVehicle->id)->firstOrFail();
        $nextSale = Sale::where('vehicle_id', $nextSaleVehicle->id)->firstOrFail();
        $this->assertSame('P2-20261220-'.str_pad((string) $nextPurchase->id, 6, '0', STR_PAD_LEFT), $nextPurchase->invoice_number);
        $this->assertSame('S2-20261220-'.str_pad((string) $nextSale->id, 6, '0', STR_PAD_LEFT), $nextSale->invoice_number);
        $this->assertSame('2026-12-19 15:30', $nextSale->sold_at->format('Y-m-d H:i'));
        $this->get(route('purchases.show', $nextPurchase))->assertInertia(fn ($page) => $page
            ->where('purchase.purchased_at_display', '20 Dec - 2026 12:30 AM'));
    }
}
