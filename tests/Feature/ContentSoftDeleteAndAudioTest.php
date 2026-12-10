<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\Subcategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ContentSoftDeleteAndAudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleted_category_subcategory_and_content_slugs_can_be_reused(): void
    {
        $user = $this->createSuperAdmin();
        $category = Category::create(['name' => 'Sleep', 'slug' => 'sleep', 'type' => 'blog']);
        $subcategory = Subcategory::create([
            'category_id' => $category->id,
            'name' => 'Body Scan',
            'slug' => 'body-scan',
        ]);
        $content = Content::create([
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'title' => 'Deep Body Scan for Sleep',
            'slug' => 'deep-body-scan-for-sleep',
        ]);

        $category->delete();
        $subcategory->delete();
        $content->delete();

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Sleep',
            'slug' => 'sleep',
            'type' => 'blog',
        ])->assertRedirect(route('categories.index'))->assertSessionHasNoErrors();

        $newCategory = Category::where('name', 'Sleep')->firstOrFail();

        $this->actingAs($user)->post(route('subcategories.store'), [
            'category_id' => $newCategory->id,
            'name' => 'Body Scan',
            'slug' => 'body-scan',
        ])->assertRedirect(route('subcategories.index'))->assertSessionHasNoErrors();

        $newSubcategory = Subcategory::where('name', 'Body Scan')->firstOrFail();

        $this->actingAs($user)->post(route('contents.store'), [
            'category_id' => $newCategory->id,
            'subcategory_id' => $newSubcategory->id,
            'title' => 'Deep Body Scan for Sleep',
            'slug' => 'deep-body-scan-for-sleep',
        ])->assertRedirect(route('contents.index'))->assertSessionHasNoErrors();

        $this->assertSame('sleep-1', Category::where('name', 'Sleep')->firstOrFail()->slug);
        $this->assertSame('body-scan-1', Subcategory::where('name', 'Body Scan')->firstOrFail()->slug);
        $this->assertSame(
            'deep-body-scan-for-sleep-1',
            Content::where('title', 'Deep Body Scan for Sleep')->firstOrFail()->slug,
        );
    }

    public function test_content_can_store_multiple_audio_files(): void
    {
        Storage::fake('public');
        $user = $this->createSuperAdmin();

        $this->actingAs($user)->post(route('contents.store'), [
            'title' => 'Multi-track Sleep Session',
            'audio' => [
                UploadedFile::fake()->create('track-one.mp3', 1, 'audio/mpeg'),
                UploadedFile::fake()->create('track-two.mp3', 1, 'audio/mpeg'),
            ],
        ])->assertRedirect(route('contents.index'))->assertSessionHasNoErrors();

        $content = Content::where('title', 'Multi-track Sleep Session')->firstOrFail();

        $this->assertSame(
            2,
            Media::where('model_type', Content::class)
                ->where('model_id', $content->id)
                ->where('collection_name', 'audio')
                ->count(),
        );
        $this->assertCount(2, $content->audio_urls);
        $this->assertNotNull($content->audio_url);
    }
}
