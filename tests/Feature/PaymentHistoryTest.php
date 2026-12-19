<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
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

class PaymentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_history_filters_prints_receipts_and_audits_partial_reversals(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_PAYMENT,
            Permissions::REVERSE_PAYMENT,
            Permissions::VIEW_PURCHASE,
            Permissions::CREATE_PURCHASE,
        ]);
        [$vehicle, $supplier] = $this->createPurchaseInputs();
        $this->actingAs($user);

        $this->post(route('purchases.store'), [
            'vehicle_id' => $vehicle->id,
            'supplier_id' => $supplier->id,
            'purchased_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'purchase_price' => '2000.00',
            'initial_payment' => '1000.00',
            'payment_method' => 'cash',
            'payment_reference' => 'CASH-ORIGINAL',
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->get(route('payments.index', [
            'invoice' => $purchase->invoice_number,
            'type' => 'purchase',
            'direction' => 'out',
            'method' => 'cash',
            'party_id' => $supplier->id,
            'vehicle_id' => $vehicle->id,
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Payments/Index')
                ->where('payments.total', 1)
                ->where('payments.data.0.payment_number', $payment->payment_number)
                ->where('payments.data.0.can_reverse', true)
                ->where('totals.money_out', '1000.00')
            );

        $this->get(route('payments.receipt', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Payments/Receipt')
                ->where('transaction.number', $purchase->invoice_number)
                ->where('payment.payment_number', $payment->payment_number)
            );

        $this->post(route('payments.reverse', $payment), [
            'amount' => '250.00',
            'method' => 'bank_transfer',
            'reference' => 'REV-250',
            'reason' => 'Correcting a partial overpayment',
        ])->assertRedirect();

        $reversal = Payment::query()->where('reverses_payment_id', $payment->id)->firstOrFail();
        $this->assertSame('purchase_reversal', $reversal->payment_type);
        $this->assertSame('in', $reversal->direction);
        $this->assertSame('250.00', $reversal->amount);
        $this->assertSame('Correcting a partial overpayment', $reversal->reversal_reason);
        $this->assertSame((int) $user->id, (int) $reversal->created_by);
        $this->assertSame(75000, $purchase->fresh()->paidAmountInMinorUnits());
        $this->assertSame(125000, $purchase->fresh()->dueAmountInMinorUnits());

        $this->from(route('payments.index'))
            ->post(route('payments.reverse', $payment), [
                'amount' => '800.00',
                'method' => 'cash',
                'reason' => 'This exceeds the remaining amount',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 2);
        $this->get(route('payments.receipt', $reversal))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('payment.reverses_payment_number', $payment->payment_number)
                ->where('payment.reversal_reason', 'Correcting a partial overpayment')
            );
    }

    public function test_payment_history_and_reversals_require_their_permissions(): void
    {
        $reader = $this->createUserWithPermissions([]);
        $this->actingAs($reader)
            ->get(route('payments.index'))
            ->assertForbidden();
    }

    public function test_reversal_requires_its_separate_permission(): void
    {
        $reader = $this->createUserWithPermissions([Permissions::VIEW_PAYMENT]);
        $payment = Payment::create([
            'payment_number' => 'PAY-PERMISSION-1',
            'payable_type' => Purchase::class,
            'payable_id' => 999,
            'payment_type' => 'purchase',
            'direction' => 'out',
            'amount' => '100.00',
            'method' => 'cash',
            'paid_at' => Carbon::now()->utc(),
            'created_by' => $reader->id,
        ]);

        $this->actingAs($reader)
            ->post(route('payments.reverse', $payment), [
                'amount' => '10.00',
                'method' => 'cash',
                'reason' => 'Permission check',
            ])
            ->assertForbidden();
    }

    public function test_reversed_expense_payment_can_be_settled_again_without_overpayment(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_EXPENSE,
            Permissions::CREATE_EXPENSE,
            Permissions::VIEW_PAYMENT,
            Permissions::REVERSE_PAYMENT,
        ]);
        $vehicle = $this->createVehicle();
        $category = ExpenseCategory::create(['name' => 'Payment repair', 'type' => 'vehicle']);
        $this->actingAs($user);

        $this->post(route('expenses.store'), [
            'category_id' => $category->id,
            'vehicle_id' => $vehicle->id,
            'expense_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'amount' => '100.00',
            'method' => 'cash',
        ])->assertRedirect();

        $expense = Expense::firstOrFail();
        $payment = Payment::firstOrFail();
        $this->post(route('payments.reverse', $payment), [
            'amount' => '30.00',
            'method' => 'bank_transfer',
            'reason' => 'Partial refund from the repair shop',
        ])->assertRedirect();
        $this->assertSame(7000, $expense->fresh()->paidAmountInMinorUnits());
        $this->assertSame(3000, $expense->fresh()->dueAmountInMinorUnits());

        $this->post(route('expenses.payments.store', $expense), [
            'amount' => '30.00',
            'method' => 'cash',
            'notes' => 'Paid the remaining balance',
        ])->assertRedirect(route('expenses.show', $expense));
        $this->assertSame(10000, $expense->fresh()->paidAmountInMinorUnits());
        $this->assertSame(0, $expense->fresh()->dueAmountInMinorUnits());

        $this->from(route('expenses.show', $expense))
            ->post(route('expenses.payments.store', $expense), [
                'amount' => '0.01',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 3);
    }

    public function test_sale_payment_reversal_restores_receivable_and_cannot_exceed_received_money(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_SALE,
            Permissions::CREATE_SALE,
            Permissions::VIEW_PAYMENT,
            Permissions::REVERSE_PAYMENT,
        ]);
        $vehicle = $this->createVehicle();
        $customer = Party::create([
            'name' => 'Payment History Customer',
            'phone' => '03002223333',
            'is_customer' => true,
        ]);
        $this->actingAs($user);

        $this->post(route('sales.store'), [
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'sold_at' => Carbon::now('Asia/Karachi')->format('Y-m-d\TH:i'),
            'sale_price' => '2000.00',
            'initial_payment' => '1000.00',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $payment = Payment::firstOrFail();
        $this->post(route('payments.reverse', $payment), [
            'amount' => '250.00',
            'method' => 'bank_transfer',
            'reason' => 'Customer receipt correction',
        ])->assertRedirect();

        $this->assertSame(75000, $sale->fresh()->receivedAmountInMinorUnits());
        $this->assertSame(125000, $sale->fresh()->dueAmountInMinorUnits());

        $this->from(route('payments.index'))
            ->post(route('payments.reverse', $payment), [
                'amount' => '800.00',
                'method' => 'cash',
                'reason' => 'Cannot return more than the remaining receipt',
            ])
            ->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 2);
    }

    private function createPurchaseInputs(): array
    {
        $supplier = Party::create([
            'name' => 'Payment History Supplier',
            'phone' => '03001112222',
            'is_supplier' => true,
        ]);

        return [$this->createVehicle(), $supplier];
    }

    private function createVehicle(): Vehicle
    {
        $category = Category::create(['name' => 'Payment Cars '.uniqid()]);
        $brand = Brand::create(['name' => 'Payment Toyota '.uniqid(), 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Payment Model '.uniqid(),
        ]);

        return Vehicle::create([
            'title' => 'Payment Vehicle '.uniqid(),
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'status' => 'available',
            'price' => 100000,
            'year' => 2024,
        ]);
    }
}
