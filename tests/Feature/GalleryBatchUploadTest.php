<?php

namespace Tests\Feature;

use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GalleryBatchUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_uploaded_files_share_one_gallery_record_and_are_listed_together(): void
    {
        Storage::fake('public');
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $this->post(route('galleries.store'), [
            'title' => 'Honda Civic 2024',
            'album' => 'Cars Collection',
            'files' => [
                UploadedFile::fake()->image('civic-front.png', 20, 20),
                UploadedFile::fake()->image('civic-side.png', 20, 20),
                UploadedFile::fake()->image('civic-interior.png', 20, 20),
            ],
        ])
            ->assertRedirect(route('galleries.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Gallery::count());
        $gallery = Gallery::firstOrFail();
        $this->assertSame('Honda Civic 2024', $gallery->title);
        $this->assertSame('image', $gallery->type);
        $this->assertCount(3, $gallery->getMedia('file'));
        $this->assertSame(
            route('media.show', ['media' => $gallery->getFirstMedia('file')->id]),
            $gallery->file,
        );

        foreach ($gallery->getMedia('file') as $media) {
            $this->assertTrue(Storage::disk('public')->exists($media->getPathRelativeToRoot()));
            $this->get(route('media.show', ['media' => $media->id]))->assertOk();
        }

        $this->get(route('galleries.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Galleries/Index')
                ->where('items.data', fn ($items) => count($items) === 1 && count($items[0]['files']) === 3)
            );

        $this->post(route('galleries.update', $gallery->id), [
            '_method' => 'put',
            'title' => 'Honda Civic 2024',
            'album' => 'Cars Collection',
            'status_checking' => 'active',
            'files' => [
                UploadedFile::fake()->image('civic-updated-front.png', 20, 20),
                UploadedFile::fake()->image('civic-updated-rear.png', 20, 20),
            ],
        ])
            ->assertRedirect(route('galleries.index'))
            ->assertSessionHasNoErrors();

        $gallery->refresh();
        $this->assertSame(1, Gallery::count());
        $this->assertCount(2, $gallery->getMedia('file'));

        $this->get(route('galleries.edit', $gallery->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Galleries/Edit')
                ->where('gallery.files', fn ($files) => count($files) === 2)
            );
    }
}
