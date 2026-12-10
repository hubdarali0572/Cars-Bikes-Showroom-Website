<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectMediaAndViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_gallery_images_can_be_kept_removed_and_added_and_views_are_editable(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();

        $this->actingAs($user)->post(route('projects.store'), [
            'title' => 'Fitness App',
            'views' => 135,
            'status_checking' => true,
            'gallery' => [
                UploadedFile::fake()->image('first.png', 20, 20),
                UploadedFile::fake()->image('second.png', 20, 20),
            ],
        ])->assertRedirect(route('projects.index'))->assertSessionHasNoErrors();

        $project = Project::where('title', 'Fitness App')->firstOrFail();
        $this->assertSame(135, $project->views);
        $this->assertSame('active', $project->status_checking);
        $this->assertCount(2, $project->gallery);
        $this->assertSame(2, $project->getMedia('gallery')->count());

        $retainedGallery = [$project->gallery[0]];

        $this->actingAs($user)->put(route('projects.update', $project), [
            'title' => $project->title,
            'views' => 246,
            'keep_gallery' => json_encode($retainedGallery),
            'gallery' => [
                UploadedFile::fake()->image('third.png', 20, 20),
            ],
        ])->assertRedirect(route('projects.index'))->assertSessionHasNoErrors();

        $project->refresh();
        $this->assertSame(246, $project->views);
        $this->assertCount(2, $project->gallery);
        $this->assertSame(2, $project->getMedia('gallery')->count());
        $this->assertSame($retainedGallery[0]['path'], $project->gallery[0]['path']);
    }

    public function test_project_gallery_media_can_be_served(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();
        $project = Project::create([
            'title' => 'Portfolio Site',
            'slug' => 'portfolio-site',
        ]);
        $media = $project
            ->addMedia(UploadedFile::fake()->image('gallery.png', 20, 20))
            ->toMediaCollection('gallery');

        $this->actingAs($user)
            ->get(route('media.show', ['media' => $media->id]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }
}
