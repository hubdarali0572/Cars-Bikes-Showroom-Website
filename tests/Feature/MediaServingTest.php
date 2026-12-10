<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Service;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaServingTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_images_and_optimized_conversions_can_be_served(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();
        $service = Service::create([
            'title' => 'Website Design',
            'slug' => 'website-design',
        ]);
        $media = $service
            ->addMedia(UploadedFile::fake()->image('service.png', 20, 20))
            ->toMediaCollection('images');

        $this->actingAs($user)
            ->get(route('media.show', [
                'media' => $media->id,
                'conversion' => 'optimized',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_team_photos_are_included_in_index_data_and_can_be_served(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();
        $team = Team::create([
            'user_id' => $user->id,
            'name' => 'Taylor Morgan',
            'slug' => 'taylor-morgan',
            'designation' => 'Designer',
        ]);
        $media = $team
            ->addMedia(UploadedFile::fake()->image('team.png', 20, 20))
            ->toMediaCollection('photo');

        $this->actingAs($user)
            ->get(route('teams.index'))
            ->assertInertia(fn ($page) => $page
                ->component('Teams/Index')
                ->where('teams.data.0.photo', $team->fresh()->photo_url)
                ->where('teams.data.0.image', $team->fresh()->photo_url)
            );

        $this->actingAs($user)
            ->get(route('media.show', ['media' => $media->id]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_product_gallery_media_is_included_in_index_data_and_can_be_served(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();
        $product = Product::create([
            'title' => 'Gallery Product',
            'slug' => 'gallery-product',
        ]);
        $media = $product
            ->addMedia(UploadedFile::fake()->image('product-gallery.png', 20, 20))
            ->toMediaCollection('gallery');
        $galleryUrl = route('media.show', ['media' => $media->id]);

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertInertia(fn ($page) => $page
                ->component('Products/Index')
                ->where('products.data.0.gallery.0', $galleryUrl)
            );

        $this->actingAs($user)
            ->get($galleryUrl)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }
}
