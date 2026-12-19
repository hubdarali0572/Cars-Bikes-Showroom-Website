<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_person_can_be_both_customer_and_supplier_in_one_record(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::CREATE_CUSTOMER,
            Permissions::VIEW_SUPPLIER,
            Permissions::CREATE_SUPPLIER,
        ]);

        $this->actingAs($user)->post(route('parties.store'), [
            'name' => 'Ayesha Khan',
            'phone' => '0300 123-4567',
            'cnic' => '35202-1234567-8',
            'address' => 'Lahore',
            'notes' => 'Prefers calls',
            'is_customer' => true,
            'is_supplier' => true,
        ])->assertRedirect(route('parties.index'));

        $this->assertDatabaseCount('parties', 1);
        $this->assertDatabaseHas('parties', [
            'name' => 'Ayesha Khan',
            'phone' => '03001234567',
            'cnic' => '3520212345678',
            'is_customer' => true,
            'is_supplier' => true,
        ]);
    }

    public function test_duplicate_phone_and_cnic_values_are_rejected_after_normalization(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::CREATE_CUSTOMER,
        ]);
        $this->actingAs($user);

        $this->post(route('parties.store'), [
            'name' => 'First Person',
            'phone' => '0300-111-2233',
            'cnic' => '35202-1234567-8',
            'is_customer' => true,
            'is_supplier' => false,
        ])->assertRedirect(route('parties.index'));

        $this->from(route('parties.index'))->post(route('parties.store'), [
            'name' => 'Second Person',
            'phone' => '0300 111 2233',
            'cnic' => '3520212345678',
            'is_customer' => true,
            'is_supplier' => false,
        ])->assertSessionHasErrors(['phone', 'cnic']);

        $this->assertDatabaseCount('parties', 1);
    }

    public function test_party_list_is_searchable_and_filtered_by_accessible_type(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::VIEW_SUPPLIER,
        ]);
        Party::create([
            'name' => 'Customer One',
            'phone' => '03001110000',
            'is_customer' => true,
        ]);
        Party::create([
            'name' => 'Supplier One',
            'phone' => '03002220000',
            'is_supplier' => true,
        ]);

        $this->actingAs($user)
            ->get(route('parties.index', ['type' => 'customer', 'search' => 'Customer']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Parties/Index')
                ->where('parties.total', 1)
                ->where('parties.data.0.name', 'Customer One')
                ->where('parties.data.0.is_customer', true)
                ->where('parties.data.0.is_supplier', false)
            );
    }

    public function test_party_details_require_the_show_permission(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::SHOW_CUSTOMER,
        ]);
        $party = Party::create([
            'name' => 'Customer One',
            'phone' => '03001110000',
            'address' => 'Lahore',
            'notes' => 'Call before visiting',
            'is_customer' => true,
        ]);

        $this->actingAs($user)
            ->get(route('parties.show', $party))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Parties/Show')
                ->where('party.name', 'Customer One')
                ->where('party.address', 'Lahore')
                ->where('party.notes', 'Call before visiting')
            );
    }

    public function test_party_can_be_updated_and_deleted_with_the_matching_permissions(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::CREATE_CUSTOMER,
            Permissions::EDIT_CUSTOMER,
            Permissions::DELETE_CUSTOMER,
        ]);
        $this->actingAs($user)->post(route('parties.store'), [
            'name' => 'Customer One',
            'phone' => '03001110000',
            'is_customer' => true,
            'is_supplier' => false,
        ])->assertRedirect(route('parties.index'));

        $party = Party::firstOrFail();
        $this->put(route('parties.update', $party), [
            'name' => 'Updated Customer',
            'phone' => '03002220000',
            'is_customer' => true,
            'is_supplier' => false,
        ])->assertRedirect(route('parties.index'));

        $this->assertDatabaseHas('parties', [
            'id' => $party->id,
            'name' => 'Updated Customer',
            'phone' => '03002220000',
        ]);

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.index'));
        $this->assertDatabaseMissing('parties', ['id' => $party->id]);
    }

    public function test_customer_permissions_do_not_grant_supplier_access_or_creation(): void
    {
        $user = $this->createUserWithPermissions([
            Permissions::VIEW_CUSTOMER,
            Permissions::CREATE_CUSTOMER,
        ]);

        $this->actingAs($user)
            ->get(route('parties.index', ['type' => 'supplier']))
            ->assertForbidden();

        $this->actingAs($user)->post(route('parties.store'), [
            'name' => 'Supplier Person',
            'phone' => '03003330000',
            'is_customer' => false,
            'is_supplier' => true,
        ])->assertForbidden();

        $this->assertDatabaseCount('parties', 0);
    }
}
