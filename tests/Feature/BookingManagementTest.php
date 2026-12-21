<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_receipt_returns_the_requested_booking_or_payment(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user)
            ->post(route('bookings.store'), $this->bookingData($vehicle, $customer))
            ->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        $this->getJson(route('bookings.receipt', $booking))
            ->assertOk()
            ->assertJsonPath('booking.id', $booking->id)
            ->assertJsonPath('booking.vehicle.title', $vehicle->title)
            ->assertJsonPath('booking.party.name', $customer->name)
            ->assertJsonPath('payment', null)
            ->assertJsonStructure(['showroom' => ['name', 'logo']]);

        $this->getJson(route('bookings.receipt', ['booking' => $booking, 'payment' => $payment->id]))
            ->assertOk()
            ->assertJsonPath('payment.id', $payment->id)
            ->assertJsonPath('payment.payment_number', $payment->payment_number)
            ->assertJsonPath('payment.reference', 'TOKEN-1');

        $this->getJson(route('bookings.receipt', ['booking' => $booking, 'payment' => -1]))
            ->assertNotFound();

        $this->get(route('bookings.show', ['booking' => $booking, 'payment_search' => 'TOKEN-1']))
            ->assertInertia(fn ($page) => $page
                ->where('paymentFilters.payment_search', 'TOKEN-1')
                ->has('booking.payments', 1)
            );
        $this->get(route('bookings.show', ['booking' => $booking, 'payment_search' => 'missing-reference']))
            ->assertInertia(fn ($page) => $page->has('booking.payments', 0));
    }

    public function test_booking_view_provides_receipt_details(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user)
            ->post(route('bookings.store'), $this->bookingData($vehicle, $customer))
            ->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Bookings/Show')
                ->where('booking.booking_number', $booking->booking_number)
                ->where('booking.vehicle.title', $vehicle->title)
                ->where('booking.party.name', $customer->name)
                ->where('booking.booked_at_display', $booking->booked_at->timezone('Asia/Karachi')->format('d M - Y h:i A'))
                ->where('booking.payments.0.payment_type', 'booking_token')
                ->has('booking.payments.0.paid_at_display')
                ->has('showroom.logo')
                ->has('showroom.name')
            );
    }

    public function test_booking_form_includes_complete_vehicle_details_for_the_selected_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
        ]);
        $vehicle = $this->createVehicle();
        $vehicle->engine_number = 'ENG-100';
        $vehicle->chassis_number = 'CHS-200';
        $vehicle->color = 'Blue';
        $vehicle->save();

        $this->actingAs($user)
            ->get(route('bookings.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Bookings/Create')
                ->where('vehicles.0.engine_number', 'ENG-100')
                ->where('vehicles.0.chassis_number', 'CHS-200')
                ->where('vehicles.0.color', 'Blue')
                ->where('vehicles.0.year', 2024)
            );
    }

    public function test_booking_records_token_and_reserves_vehicle_even_if_status_is_manually_reset(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user);

        $this->post(route('bookings.store'), $this->bookingData($vehicle, $customer))->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertStringStartsWith('BOK-', $booking->booking_number);
        $this->assertSame('booked', $vehicle->fresh()->status);
        $this->assertDatabaseHas('vehicle_status_histories', [
            'vehicle_id' => $vehicle->id,
            'from_status' => 'available',
            'to_status' => 'booked',
            'source_type' => 'booking',
            'source_id' => $booking->id,
        ]);
        $this->assertDatabaseHas('payments', [
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'payment_type' => 'booking_token',
            'direction' => 'in',
            'amount' => '20000.00',
        ]);

        $vehicle->update(['status' => 'available']);
        $anotherCustomer = Party::create([
            'name' => 'Second Customer',
            'phone' => '03001112222',
            'is_customer' => true,
        ]);

        $this->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingData($vehicle, $anotherCustomer))
            ->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_cancelling_booking_refunds_token_and_restores_vehicle(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
            Permissions::CANCEL_BOOKING,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user);
        $this->post(route('bookings.store'), $this->bookingData($vehicle, $customer))->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->post(route('bookings.cancel', $booking), [
            'reason' => 'Customer cancelled reservation',
            'refund_method' => 'bank_transfer',
            'refund_reference' => 'REF-BOOK-1',
        ])->assertRedirect(route('bookings.show', $booking));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('available', $vehicle->fresh()->status);
        $this->assertDatabaseHas('vehicle_status_histories', [
            'vehicle_id' => $vehicle->id,
            'from_status' => 'booked',
            'to_status' => 'available',
            'source_type' => 'booking',
            'source_id' => $booking->id,
        ]);
        $this->assertSame(0, $booking->fresh()->tokenReceivedAmountInMinorUnits());
        $this->assertDatabaseHas('payments', [
            'payable_id' => $booking->id,
            'payment_type' => 'booking_refund',
            'direction' => 'out',
            'amount' => '20000.00',
            'reference' => 'REF-BOOK-1',
        ]);
    }

    public function test_expired_booking_releases_vehicle_and_requires_explicit_token_resolution(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
            Permissions::RESOLVE_BOOKING_TOKEN,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user);

        $bookedAt = Carbon::now('Asia/Karachi');
        $this->post(route('bookings.store'), $this->bookingData($vehicle, $customer, [
            'booked_at' => $bookedAt->format('Y-m-d\TH:i'),
            'expires_at' => $bookedAt->copy()->addHour()->format('Y-m-d\TH:i'),
        ]))->assertRedirect();
        $booking = Booking::firstOrFail();

        Carbon::setTestNow($bookedAt->copy()->addHours(2));
        try {
            $this->get(route('bookings.index'))->assertOk();
            $booking->refresh();
            $this->assertSame('expired', $booking->status);
            $this->assertSame('pending', $booking->token_resolution);
            $this->assertSame('available', $vehicle->fresh()->status);
            $this->assertSame(1, Payment::where('payment_type', 'booking_token')->count());

            $this->post(route('bookings.resolve-token', $booking), [
                'resolution' => 'refund',
                'reason' => 'Reservation expired and token was returned',
                'method' => 'cash',
            ])->assertRedirect(route('bookings.show', $booking));

            $this->assertSame('refunded', $booking->fresh()->token_resolution);
            $this->assertDatabaseHas('payments', [
                'payable_id' => $booking->id,
                'payment_type' => 'booking_refund',
                'amount' => '20000.00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_booking_token_is_applied_once_when_converted_and_refunded_on_sale_cancellation(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::CANCEL_SALE,
            Permissions::VIEW_CUSTOMER,
            Permissions::SHOW_CUSTOMER,
        ]);
        [$vehicle, $customer] = $this->createBookingInputs();
        $this->actingAs($user);
        $this->post(route('bookings.store'), $this->bookingData($vehicle, $customer))->assertRedirect();
        $booking = Booking::firstOrFail();

        $this->post(route('sales.store'), [
            'booking_id' => $booking->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'sold_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'sale_price' => '100000.00',
            'discount' => '0.00',
            'initial_payment' => '0.00',
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame('sold', $vehicle->fresh()->status);
        $this->assertSame('converted', $booking->fresh()->status);
        $this->assertSame(2000000, $sale->receivedAmountInMinorUnits());
        $this->assertSame(8000000, $sale->dueAmountInMinorUnits());
        $this->assertSame(1, Payment::where('payment_type', 'booking_token')->count());
        $this->assertSame(0, Payment::where('payment_type', 'sale')->count());
        $this->get(route('sales.show', $sale))
            ->assertInertia(fn ($page) => $page
                ->where('sale.paid_amount', '20000.00')
                ->has('sale.payments', 1)
                ->where('sale.payments.0.payment_type', 'booking_token')
            );
        $this->get(route('parties.show', $customer))
            ->assertInertia(fn ($page) => $page
                ->where('totalReceivable', '80000.00')
                ->where('saleHistory.data.0.due_amount', '80000.00')
            );

        $this->post(route('sales.cancel', $sale), [
            'reason' => 'Sale cancelled after booking conversion',
            'refund_method' => 'cash',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('available', $vehicle->fresh()->status);
        $this->assertSame(0, $sale->fresh()->receivedAmountInMinorUnits());
        $this->assertDatabaseHas('payments', [
            'payable_id' => $booking->id,
            'payment_type' => 'booking_refund',
            'amount' => '20000.00',
        ]);
    }

    public function test_active_booking_blocks_sale_and_purchase_even_if_vehicle_status_was_reset(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_BOOKING,
            Permissions::CREATE_BOOKING,
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        [$vehicle, $customer, $supplier] = $this->createBookingInputs();
        $this->actingAs($user);
        $this->post(route('bookings.store'), $this->bookingData($vehicle, $customer))->assertRedirect();
        $vehicle->update(['status' => 'available']);

        $this->from(route('sales.create'))
            ->post(route('sales.store'), [
                'vehicle_id' => $vehicle->id,
                'customer_id' => $customer->id,
                'sold_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
                'sale_price' => '100000.00',
            ])
            ->assertSessionHasErrors('vehicle_id');

        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'vehicle_id' => $vehicle->id,
                'supplier_id' => $supplier->id,
                'purchased_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
                'purchase_price' => '50000.00',
            ])
            ->assertSessionHasErrors('vehicle_id');

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('purchases', 0);
    }

    private function bookingData(Vehicle $vehicle, Party $customer, array $overrides = []): array
    {
        $bookedAt = Carbon::now('Asia/Karachi');

        return array_merge([
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'booked_at' => $bookedAt->format('Y-m-d\TH:i'),
            'expires_at' => $bookedAt->copy()->addDays(3)->format('Y-m-d\TH:i'),
            'token_amount' => '20000.00',
            'payment_method' => 'cash',
            'payment_reference' => 'TOKEN-1',
        ], $overrides);
    }

    private function createBookingInputs(): array
    {
        $customer = Party::create([
            'name' => 'Booking Customer',
            'phone' => '03001110000',
            'is_customer' => true,
        ]);
        $supplier = Party::create([
            'name' => 'Booking Supplier',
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
