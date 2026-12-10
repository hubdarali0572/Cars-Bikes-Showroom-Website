<?php

namespace Tests\Feature;

use App\Models\NotFoundLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NotFoundLogVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_logs(): void
    {
        $this->get('/not-found-logs')->assertRedirect('/login');
    }

    public function test_super_admin_can_access_index_and_show(): void
    {
        $admin = User::factory()->create(['user_type' => 'superadmin']);

        $log = NotFoundLog::create([
            'requested_url' => 'https://example.test/missing',
            'request_method' => 'GET',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
            'referrer_url' => 'https://example.test/',
            'status_code' => 404,
        ]);

        $this->actingAs($admin)
            ->get('/not-found-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('NotFoundLog/Index'));

        $this->actingAs($admin)
            ->get("/not-found-logs/{$log->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('NotFoundLog/Show'));
    }

    public function test_missing_url_is_logged_and_returns_404_page(): void
    {
        $this->get('/definitely-missing-page-xyz')
            ->assertStatus(404)
            ->assertSee('Page not found');

        $this->assertDatabaseHas('not_found_logs', [
            'request_method' => 'GET',
            'status_code' => 404,
        ]);

        $this->assertDatabaseCount('not_found_logs', 1);
    }

    public function test_inertia_request_to_missing_url_asks_for_full_page_visit(): void
    {
        $response = $this->withHeader('X-Inertia', 'true')
            ->get('/inertia-missing-page-xyz');

        $response->assertStatus(409);
        $response->assertHeader('X-Inertia-Location', url('/inertia-missing-page-xyz'));

        // The 409 handshake is not a real error response. Only the follow-up
        // full-page visit is logged, using the status the visitor receives.
        $this->assertDatabaseCount('not_found_logs', 0);

        $this->flushHeaders();

        $this->get('/inertia-missing-page-xyz')->assertNotFound();

        $this->assertDatabaseCount('not_found_logs', 1);
        $this->assertDatabaseHas('not_found_logs', ['status_code' => 404]);
    }

    public function test_server_error_is_logged_with_its_real_status(): void
    {
        Route::get('/server-error-xyz', function () {
            throw new \RuntimeException('boom');
        });

        $this->get('/server-error-xyz')->assertStatus(500);

        $this->assertDatabaseHas('not_found_logs', [
            'requested_url' => url('/server-error-xyz'),
            'status_code' => 500,
        ]);
    }

    public function test_authenticated_user_is_stored_on_the_log(): void
    {
        $user = User::factory()->create(['user_type' => 'user']);

        $this->actingAs($user)->get('/authenticated-missing-page-xyz')->assertNotFound();

        $this->assertDatabaseHas('not_found_logs', [
            'user_id' => $user->id,
            'status_code' => 404,
        ]);
    }

    public function test_user_without_permission_is_forbidden_and_logged_with_real_status(): void
    {
        $user = User::factory()->create(['user_type' => 'user']);

        $this->actingAs($user)->get('/not-found-logs')->assertForbidden();

        $this->assertDatabaseHas('not_found_logs', [
            'user_id' => $user->id,
            'requested_url' => url('/not-found-logs'),
            'status_code' => 403,
        ]);
    }

    public function test_super_admin_can_clear_all_error_logs(): void
    {
        $admin = User::factory()->create(['user_type' => 'superadmin']);

        foreach (['/first-missing-page', '/second-missing-page'] as $path) {
            NotFoundLog::create([
                'requested_url' => "https://example.test{$path}",
                'request_method' => 'GET',
                'status_code' => 404,
            ]);
        }

        $this->actingAs($admin)
            ->delete(route('not-found-logs.clear'))
            ->assertRedirect();

        $this->assertDatabaseCount('not_found_logs', 0);
    }

    public function test_filters_sorting_and_delete_work(): void
    {
        $admin = User::factory()->create(['user_type' => 'superadmin']);

        $older = NotFoundLog::create([
            'requested_url' => 'https://example.test/alpha',
            'request_method' => 'GET',
            'ip_address' => '10.0.0.1',
            'status_code' => 404,
            'created_at' => now()->subDay(),
        ]);

        $newer = NotFoundLog::create([
            'requested_url' => 'https://example.test/beta',
            'request_method' => 'POST',
            'ip_address' => '10.0.0.2',
            'status_code' => 404,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/not-found-logs?search=alpha')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('NotFoundLog/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.id', $older->id));

        $this->actingAs($admin)
            ->get('/not-found-logs?method=POST')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.id', $newer->id));

        $this->actingAs($admin)
            ->get('/not-found-logs?sort=created_at&direction=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('logs.data.0.id', $older->id));

        $this->actingAs($admin)
            ->delete("/not-found-logs/{$older->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('not_found_logs', ['id' => $older->id]);
    }
}
