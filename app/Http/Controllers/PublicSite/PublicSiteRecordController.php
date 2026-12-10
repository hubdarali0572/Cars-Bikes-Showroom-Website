<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Client;
use App\Models\Content;
use App\Models\Service;
use App\Models\Team;
use App\Support\ContentSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicSiteRecordController extends Controller
{
    public function category(string $type, string $slug): InertiaResponse
    {
        $category = Category::query()
            ->where('status_checking', 'active')
            ->where('type', $type)
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderRecord($category->name, $category->description, null, $category->updated_at);
    }

    public function blog(string $slug): InertiaResponse
    {
        $content = $this->publishedRecord(Content::class, $slug);

        return $this->renderRecord(
            $content->title,
            $content->excerpt,
            $content->body,
            $content->updated_at,
            $content->published_at,
        );
    }

    public function redirectLegacyBlog(string $slug): RedirectResponse
    {
        $content = $this->publishedRecord(Content::class, $slug);
        $canonicalSlug = ContentSlug::normalizeLegacyTitleSlug($content->title, $content->slug);

        return redirect()->route('publicSite.blog', $canonicalSlug, 301);
    }

    public function service(string $slug): InertiaResponse
    {
        $service = $this->publishedRecord(Service::class, $slug);

        return $this->renderRecord(
            $service->title,
            $service->short_description,
            $service->description,
            $service->updated_at,
            $service->published_at,
        );
    }

    public function client(string $slug): InertiaResponse
    {
        $client = $this->publishedRecord(Client::class, $slug);

        return $this->renderRecord(
            $client->name,
            $client->industry,
            $client->testimonial,
            $client->updated_at,
            $client->published_at,
        );
    }

    public function team(string $slug): InertiaResponse
    {
        $team = $this->publishedRecord(Team::class, $slug);

        return $this->renderRecord(
            $team->name,
            trim(implode(' · ', array_filter([$team->designation, $team->department]))),
            $team->bio,
            $team->updated_at,
            $team->published_at,
        );
    }

    public function legal(string $page): InertiaResponse
    {
        $pages = [
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'body' => 'Technofog uses information submitted through this website to respond to enquiries and provide requested services. Personal information is not sold to third parties.',
            ],
            'terms-and-conditions' => [
                'title' => 'Terms & Conditions',
                'body' => 'Website content is provided for general information about Technofog and its services. Service availability and details may change; agreed work is governed by the applicable proposal or service agreement.',
            ],
            'accessibility' => [
                'title' => 'Accessibility',
                'body' => 'We aim to keep this website usable with keyboard navigation, readable contrast, and descriptive labels. If you encounter a barrier, please contact us through the Contact Us page.',
            ],
        ];

        abort_unless(isset($pages[$page]), Response::HTTP_NOT_FOUND);

        return $this->renderRecord($pages[$page]['title'], null, $pages[$page]['body']);
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function publishedRecord(string $model, string $slug): Model
    {
        $query = $model::query()
            ->where('status', 'published')
            ->where('status_checking', 'active')
            ->where(function ($query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });

        if ($model === Content::class) {
            $query->where(function ($query) {
                $query->whereNull('extra->access_type')
                    ->orWhereIn('extra->access_type', ['public', 'open']);
            });
        }

        $record = (clone $query)->where('slug', $slug)->first();

        if (! $record && $model === Content::class) {
            (clone $query)
                ->select(['id', 'slug', 'title', 'user_id', 'category_id', 'published_at', 'status', 'status_checking', 'updated_at', 'deleted_at', 'extra'])
                ->orderBy('id')
                ->chunkById(500, function ($records) use ($slug, &$record) {
                    $record = $records->first(
                        fn (Content $content) => ContentSlug::normalizeLegacyTitleSlug($content->title, $content->slug) === $slug,
                    );

                    return $record === null;
                });
        }

        abort_if($record === null, 404);

        return $record;
    }

    private function renderRecord(
        string $title,
        ?string $description,
        ?string $body,
        mixed $updatedAt = null,
        mixed $publishedAt = null,
    ): InertiaResponse {
        return Inertia::render('PublicSite/RecordDetail', [
            'record' => [
                'title' => $title,
                'description' => $description,
                'body' => $body,
                'updated_at' => $updatedAt,
                'published_at' => $publishedAt,
            ],
        ]);
    }
}
