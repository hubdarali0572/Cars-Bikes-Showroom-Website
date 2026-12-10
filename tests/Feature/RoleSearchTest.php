<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_index_filters_roles_by_name(): void
    {
        $admin = $this->createSuperAdmin();
        Role::create(['name' => 'content-editor', 'guard_name' => 'web']);
        Role::create(['name' => 'support-agent', 'guard_name' => 'web']);

        $this->actingAs($admin)
            ->get(route('roles.index', ['name' => 'content']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.name', 'content')
                ->has('roles.data', 1)
                ->where('roles.data.0.name', 'content-editor')
            );
    }
}
