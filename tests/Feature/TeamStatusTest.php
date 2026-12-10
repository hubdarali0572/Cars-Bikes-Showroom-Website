<?php

namespace Tests\Feature;

use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_can_be_published_with_a_publication_datetime(): void
    {
        $user = $this->createSuperAdmin();
        Carbon::setTestNow('2027-05-18 14:30:00');

        $this->actingAs($user)->post(route('teams.store'), [
            'name' => 'Taylor Morgan',
            'designation' => 'Designer',
            'status' => 'published',
            'status_checking' => 'active',
        ])->assertRedirect(route('teams.index'))->assertSessionHasNoErrors();

        $team = Team::where('name', 'Taylor Morgan')->firstOrFail();

        $this->assertSame('published', $team->status);
        $this->assertSame('active', $team->status_checking);
        $this->assertSame('2027-05-18 14:30', $team->published_at->format('Y-m-d H:i'));
        $this->assertTrue(Team::active()->whereKey($team->id)->exists());
        $this->assertFalse(Schema::hasColumn('teams', 'display_order'));

        $this->actingAs($user)
            ->get(route('teams.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Teams/Index')
                ->where('teams.data.0.status', 'published')
                ->where('teams.data.0.published_at', '2027-05-18T14:30')
            );

        Carbon::setTestNow();
    }

    public function test_scheduled_team_requires_and_stores_selected_publication_datetime(): void
    {
        $user = $this->createSuperAdmin();

        $this->actingAs($user)->post(route('teams.store'), [
            'name' => 'Scheduled Team Member',
            'designation' => 'Engineer',
            'status' => 'scheduled',
            'published_at' => '2027-08-22T09:45',
            'status_checking' => 'active',
        ])->assertRedirect(route('teams.index'))->assertSessionHasNoErrors();

        $team = Team::where('name', 'Scheduled Team Member')->firstOrFail();
        $this->assertSame('2027-08-22 09:45', $team->published_at->format('Y-m-d H:i'));
    }
}
