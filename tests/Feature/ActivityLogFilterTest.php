<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_logs_can_be_filtered_by_user_and_action(): void
    {
        $admin = $this->createSuperAdmin(['name' => 'Activity Admin']);
        $otherUser = User::factory()->create(['name' => 'Other User']);

        Activity::query()->delete();

        activity()->causedBy($admin)->log('created');
        activity()->causedBy($otherUser)->log('updated');
        activity()->causedBy($admin)->log('deleted');

        $this->actingAs($admin)
            ->get(route('activity.index', [
                'search' => 'Activity Admin',
                'action' => 'deleted',
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('activities.data', 1)
                ->where('activities.data.0.description', 'deleted')
                ->where('activities.data.0.causer.name', 'Activity Admin')
                ->where('filters.search', 'Activity Admin')
                ->where('filters.action', 'deleted')
            );
    }
}
