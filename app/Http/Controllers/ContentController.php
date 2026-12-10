<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Content;
use App\Support\Permissions;
use App\Support\OwnerScope;
use App\Support\ContentSlug;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ContentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_CONTENT, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_CONTENT, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_CONTENT, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_CONTENT, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_CONTENT);

        $contents = OwnerScope::apply(Content::query())->with(['category', 'media'])
            ->when($request->filled('title'), fn($q) => $q->where('title', 'like', "%{$request->title}%"))
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($item) => $this->formatContentForForm($item));

        $usedCategoryIds = OwnerScope::apply(Content::query())->whereNotNull('category_id')->distinct()->pluck('category_id');

        $categories = OwnerScope::apply(Category::query())->select('id', 'name')
            ->whereIn('id', $usedCategoryIds)
            ->orderBy('name')
            ->get();

        return Inertia::render('Contents/Index', [
            'contents'   => $contents,
            'categories' => $categories,
            'filters'    => [
                'title'       => $request->input('title', ''),
                'category_id' => $request->input('category_id', ''),
                'status'      => $request->input('status', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_CONTENT);

        $categories = OwnerScope::apply(Category::query())->select('id', 'name')
            ->where('type', 'blog')
            ->orderBy('name')
            ->get();

        return Inertia::render('Contents/Create', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_CONTENT);

        $request->validate([
            'category_id'      => ['nullable', Rule::exists('categories', 'id')->where('type', 'blog')],
            'title'            => 'required|string|max:255',
            'author_name'      => 'nullable|string|max:255',
            'slug'             => ['nullable', 'string', 'max:255', Rule::unique('contents', 'slug')->whereNull('deleted_at')],
            'excerpt'          => 'nullable|string',
            'body'             => 'nullable|string',
            'icon'             => 'nullable|string|max:255',
            'status'           => 'nullable|in:draft,scheduled,published',
            'published_at'     => 'nullable|date|required_if:status,scheduled',
            'reading_time'     => 'nullable|integer|min:0|max:65535',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'is_featured'      => 'nullable|boolean',
            'image'            => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ] + $this->audioValidationRules($request));

        $content = new Content();
        $content->user_id          = auth()->id();
        $content->category_id      = $request->category_id;
        $content->title            = $request->title;
        $content->author_name      = $request->author_name;
        $content->excerpt          = $request->excerpt;
        $content->body             = $request->body;
        $content->icon             = $request->icon;
        $content->views            = $request->filled('views') ? (int) $request->views : 0;
        $content->meta_title       = $request->meta_title;
        $content->meta_description = $request->meta_description;
        $content->is_featured      = $request->boolean('is_featured');

        // status + published_at
        $content->status = $request->input('status', 'draft');
        if ($content->status === 'published') {
            $content->published_at = $request->filled('published_at') ? $request->published_at : now();
        } elseif ($content->status === 'scheduled') {
            $content->published_at = $request->published_at;
        } else {
            $content->published_at = null;
        }
        
        // reading time (auto-calculated from body if not provided)
        $content->reading_time = $request->filled('reading_time')
            ? (int) $request->reading_time
            : $this->calculateReadingTime($request->body);

        $slugBase = ContentSlug::from($request->filled('slug') ? $request->slug : $request->title);
        $slug = $slugBase;
        $counter = 1;
        while (Content::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }
        $content->slug = $slug;

        if ($request->has('status_checking')) {
            $content->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        } else {
            $content->status_checking = 'active';
        }

        $content->save();

        $dirty = false;
        if ($request->hasFile('image')) {
            $media = $content->addMediaFromRequest('image')->toMediaCollection('images');
            $content->thumbnail_path = $media->getUrl();
            $dirty = true;
        }

        $audioFiles = $this->audioFiles($request);
        if ($audioFiles !== []) {
            foreach ($audioFiles as $index => $audioFile) {
                $mediaAudio = $content->addMedia($audioFile)->toMediaCollection('audio');
                if ($index === 0) {
                    $content->audio_path = $mediaAudio->getUrl();
                }
            }
            $dirty = true;
        }

        if ($dirty) {
            $content->saveQuietly();
        }

        return redirect()->route('contents.index')->with('success', __('ui.flash.content_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_CONTENT);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_CONTENT);
        $this->authorize(Permissions::VIEW_CONTENT);

        $content = OwnerScope::apply(Content::query())->with(['category', 'media'])->findOrFail($id);
        $categories = OwnerScope::apply(Category::query())->select('id', 'name')->where('type', 'blog')->orderBy('name')->get();
        return Inertia::render('Contents/Edit', [
            'content' => $this->formatContentForForm($content),
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_CONTENT);

        $content = OwnerScope::apply(Content::query())->findOrFail($id);

        $request->validate([
            'category_id'      => ['nullable', Rule::exists('categories', 'id')->where('type', 'blog')],
            'title'            => 'required|string|max:255',
            'author_name'      => 'nullable|string|max:255',
            'slug'             => 'nullable|string|max:255',
            'excerpt'          => 'nullable|string',
            'body'             => 'nullable|string',
            'icon'             => 'nullable|string|max:255',
            'status'           => 'nullable|in:draft,scheduled,published',
            'published_at'     => 'nullable|date|required_if:status,scheduled',
            'reading_time'     => 'nullable|integer|min:0|max:65535',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'is_featured'      => 'nullable|boolean',
            'image'            => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ] + $this->audioValidationRules($request));

        $titleChanged = $request->title !== $content->title;
        $content->category_id      = $request->category_id;
        $content->title            = $request->title;
        $content->author_name      = $request->author_name;
        $content->excerpt          = $request->excerpt;
        $content->body             = $request->body;
        $content->icon             = $request->icon;
        $content->views            = $request->filled('views') ? (int) $request->views : 0;
        $content->meta_title       = $request->meta_title;
        $content->meta_description = $request->meta_description;
        $content->is_featured      = $request->boolean('is_featured');

        // status + published_at
        if ($request->filled('status')) {
            $content->status = $request->status;
        }
        if ($content->status === 'published') {
            $content->published_at = $request->filled('published_at')
                ? $request->published_at
                : ($content->published_at ?? now());
        } elseif ($content->status === 'scheduled') {
            $content->published_at = $request->published_at;
        } else {
            $content->published_at = null;
        }

        // reading time
        $content->reading_time = $request->filled('reading_time')
            ? (int) $request->reading_time
            : $this->calculateReadingTime($request->body);

        if ($request->filled('slug') || $titleChanged) {
            $slugBase = ContentSlug::from(
                $titleChanged ? $request->title : $request->slug,
            );
            $slug = $slugBase;
            $counter = 1;

            while (Content::withTrashed()->where('slug', $slug)
                ->where('id', '!=', $content->id)
                ->exists()
            ) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $content->slug = $slug;
        }

        if ($request->has('status_checking')) {
            $content->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        }

        $content->save();

        $dirty = false;
        if ($request->hasFile('image')) {
            $content->clearMediaCollection('images');
            $media = $content->addMediaFromRequest('image')->toMediaCollection('images');
            $content->thumbnail_path = $media->getUrl();
            $dirty = true;
        }

        $audioFiles = $this->audioFiles($request);
        if ($audioFiles !== []) {
            $content->clearMediaCollection('audio');
            foreach ($audioFiles as $index => $audioFile) {
                $mediaAudio = $content->addMedia($audioFile)->toMediaCollection('audio');
                if ($index === 0) {
                    $content->audio_path = $mediaAudio->getUrl();
                }
            }
            $dirty = true;
        }

        if ($dirty) {
            $content->saveQuietly();
        }

        return redirect()->route('contents.index')->with('success', __('ui.flash.content_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_CONTENT);

        $content = OwnerScope::apply(Content::query())->findOrFail($id);
        $content->delete();

        return redirect()->route('contents.index')->with('danger', __('ui.flash.content_deleted'));
    }

    private function indexProps(): array
    {
        $contents = OwnerScope::apply(Content::query())->with(['category', 'media'])
            ->latest()
            ->paginate(8)
            ->through(fn($item) => $this->formatContentForForm($item));

        $categories = OwnerScope::apply(Category::query())->select('id', 'name')
            ->orderBy('name')
            ->get();

        return [
            'contents' => $contents,
            'categories' => $categories,
            'editingContent' => null,
        ];
    }

    private function formatContentForForm(Content $item): array
    {
        return [
            'id'               => $item->id,
            'user_id'          => $item->user_id,
            'category_id'      => $item->category_id,
            'category'         => $item->category ? [
                'id'   => $item->category->id,
                'name' => $item->category->name,
            ] : null,
            'title'            => $item->title,
            'author_name'      => $item->author_name,
            'slug'             => $item->slug,
            'display_slug'     => $this->displaySlug($item),
            'excerpt'          => $item->excerpt,
            'body'             => $item->body,
            'icon'             => $item->icon,
            'status'           => $item->status ?? 'draft',
            'published_at'     => $item->published_at?->format('Y-m-d\TH:i') ?? '',
            'reading_time'     => $item->reading_time,
            'views'            => $item->views ?? 0,
            'meta_title'       => $item->meta_title,
            'meta_description' => $item->meta_description,
            'is_featured'      => (bool) $item->is_featured,
            'image'            => $item->image_url,
            'audio'            => $item->audio_url,
            'audios'           => $item->audio_urls,
            'status_checking'  => $item->status_checking ?? 'active',
            'created_at'       => $item->created_at?->format('Y-m-d H:i') ?? '',
            'updated_at'       => $item->updated_at?->format('Y-m-d H:i') ?? '',
        ];
    }

    private function displaySlug(Content $item): string
    {
        $slug = $item->localizedDisplayValue('slug');
        $rawSlug = $item->getRawOriginal('slug');
        $cleanSlug = ContentSlug::normalizeLegacyTitleSlug(
            $item->getRawOriginal('title'),
            $rawSlug,
        );

        return $slug === $rawSlug ? $cleanSlug : $slug;
    }

    private function calculateReadingTime(?string $body): ?int
    {
        if (blank($body)) {
            return null;
        }

        $words = str_word_count(strip_tags($body));

        return max(1, (int) ceil($words / 200)); // ~200 words per minute
    }

    private function audioValidationRules(Request $request): array
    {
        $fileRule = 'file|mimes:mp3,wav,ogg,m4a,aac,flac,opus,wma,aiff,amr,3gp,mid,midi';

        if (is_array($request->file('audio'))) {
            return [
                'audio' => 'nullable|array',
                'audio.*' => 'nullable|' . $fileRule,
            ];
        }

        return ['audio' => 'nullable|' . $fileRule];
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function audioFiles(Request $request): array
    {
        $files = $request->file('audio', []);

        if ($files === null) {
            return [];
        }

        return is_array($files) ? array_values($files) : [$files];
    }
}
