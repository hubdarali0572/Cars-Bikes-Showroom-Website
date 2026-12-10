<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientSchedulingAndLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_client_saves_published_at_and_logo_is_available_in_index(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();
        $scheduledAt = '2027-05-18T14:30';

        $this->actingAs($user)->post(route('clients.store'), [
            'name' => 'Northstar',
            'status' => 'scheduled',
            'published_at' => $scheduledAt,
            'status_checking' => 'active',
            'logo' => UploadedFile::fake()->image('northstar.png', 20, 20),
        ])->assertRedirect(route('clients.index'))->assertSessionHasNoErrors();

        $client = Client::where('name', 'Northstar')->firstOrFail();
        $this->assertSame('scheduled', $client->status);
        $this->assertSame('2027-05-18 14:30', $client->published_at->format('Y-m-d H:i'));

        $media = $client->getFirstMedia('logo');
        $this->assertNotNull($media);

        $this->actingAs($user)
            ->get(route('media.show', ['media' => $media->id]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->where('clients.data.0.logo', Client::mediaRouteUrl($media))
                ->where('clients.data.0.published_at', '2027-05-18T14:30')
            );
    }
}
