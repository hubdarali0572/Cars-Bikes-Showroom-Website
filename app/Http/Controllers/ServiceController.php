<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Category;
use App\Models\Service;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ServiceController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_SERVICE, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_SERVICE, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_SERVICE, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_SERVICE, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_SERVICE);

        $services = OwnerScope::apply(Service::query())->with(['category', 'media'])
            ->when($request->filled('title'), fn($q) => $q->where('title', 'like', "%{$request->title}%"))
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn($item) => $this->formatServiceForForm($item));

        $usedCategoryIds = OwnerScope::apply(Service::query())->whereNotNull('category_id')->distinct()->pluck('category_id');

        $categories = OwnerScope::apply(Category::query())->select('id', 'name')
            ->whereIn('id', $usedCategoryIds)
            ->orderBy('name')
            ->get();

        return Inertia::render('Services/Index', [
            'services'   => $services,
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
        $this->authorize(Permissions::CREATE_SERVICE);

        return Inertia::render('Services/Create', [
            'categories' => $this->serviceCategories(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_SERVICE);

        $this->normalizeJsonInputs($request);

        $request->validate([
            'category_id'         => ['nullable', $this->categoryExistsRule()],
            'title'               => 'required|string|max:255',
            'slug'                => ['nullable', 'string', 'max:255', Rule::unique('services', 'slug')->whereNull('deleted_at')],
            'icon'                => 'nullable|string|max:255',
            'short_description'   => 'nullable|string|max:500',
            'description'         => 'nullable|string',
            'starting_price'      => 'nullable|string|max:255',
            'cta_text'            => 'nullable|string|max:255',
            'cta_url'             => 'nullable|string|max:255',
            'status'              => 'nullable|in:draft,scheduled,published,inactive',
            'published_at'        => 'nullable|date|required_if:status,scheduled',
            'is_featured'         => 'nullable|boolean',
            'meta_title'          => 'nullable|string|max:255',
            'meta_description'    => 'nullable|string',
        ] + $this->jsonValidationRules() + $this->fileValidationRules());

        $service = new Service();
        $service->user_id           = auth()->id();
        $service->category_id       = $request->category_id;
        $service->title             = $request->title;
        $service->icon              = $request->icon;
        $service->short_description = $request->short_description;
        $service->description       = $request->description;
        $service->starting_price    = $request->starting_price;
        $service->cta_text          = $request->cta_text;
        $service->cta_url           = $request->cta_url;
        $service->status            = $request->input('status', 'draft');
        if ($service->status === 'published') {
            $service->published_at = $request->filled('published_at') ? Setting::localDateTime($request->input('published_at')) : now();
        } elseif ($service->status === 'scheduled') {
            $service->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $service->published_at = null;
        }
        $service->is_featured       = $request->boolean('is_featured');
        $service->meta_title        = $request->meta_title;
        $service->meta_description  = $request->meta_description;

        $service->features            = $this->cleanStrings($request->input('features'));
        $service->process_steps       = $this->cleanRows($request->input('process_steps'), ['title', 'text']);
        $service->faqs                = $this->cleanRows($request->input('faqs'), ['question', 'answer']);

        $slugBase = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->title);
        $slug = $slugBase;
        $counter = 1;
        while (Service::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }
        $service->slug = $slug;

        $service->save();

        $dirty = false;

        if ($request->hasFile('image')) {
            $media = $service->addMediaFromRequest('image')->toMediaCollection('images');
            $service->thumbnail_path = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        if ($request->hasFile('banner')) {
            $media = $service->addMediaFromRequest('banner')->toMediaCollection('banner');
            $service->banner_path = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        if ($request->hasFile('og_image')) {
            $media = $service->addMediaFromRequest('og_image')->toMediaCollection('og_image');
            $service->og_image = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        $galleryFiles = $this->galleryFiles($request);
        if ($galleryFiles !== []) {
            $service->gallery = $this->storeGallery($service, $galleryFiles, $request);
            $dirty = true;
        }

        if ($dirty) {
            $service->saveQuietly();
        }

        return redirect()->route('services.index')->with('success', __('ui.flash.service_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_SERVICE);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_SERVICE);
        $this->authorize(Permissions::VIEW_SERVICE);

        $service = OwnerScope::apply(Service::query())->with(['category', 'media'])->findOrFail($id);

        return Inertia::render('Services/Edit', [
            'service'    => $this->formatServiceForForm($service),
            // always include the service's current category so it displays
            'categories' => $this->serviceCategories($service->category_id),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_SERVICE);

        $service = OwnerScope::apply(Service::query())->findOrFail($id);

        $this->normalizeJsonInputs($request);

        $request->validate([
            'category_id'         => ['nullable', $this->categoryExistsRule($service->category_id)],
            'title'               => 'required|string|max:255',
            'slug'                => 'nullable|string|max:255',
            'icon'                => 'nullable|string|max:255',
            'short_description'   => 'nullable|string|max:500',
            'description'         => 'nullable|string',
            'starting_price'      => 'nullable|string|max:255',
            'cta_text'            => 'nullable|string|max:255',
            'cta_url'             => 'nullable|string|max:255',
            'status'              => 'nullable|in:draft,scheduled,published,inactive',
            'published_at'        => 'nullable|date|required_if:status,scheduled',
            'is_featured'         => 'nullable|boolean',
            'meta_title'          => 'nullable|string|max:255',
            'meta_description'    => 'nullable|string',
        ] + $this->jsonValidationRules() + $this->fileValidationRules());

        $titleChanged = $request->title !== $service->title;
        $service->category_id       = $request->category_id;
        $service->title             = $request->title;
        $service->icon              = $request->icon;
        $service->short_description = $request->short_description;
        $service->description       = $request->description;
        $service->starting_price    = $request->starting_price;
        $service->cta_text          = $request->cta_text;
        $service->cta_url           = $request->cta_url;
        $service->is_featured       = $request->boolean('is_featured');
        $service->meta_title        = $request->meta_title;

        // The form no longer sends meta_description, so only overwrite it
        // when it is actually present in the request.
        if ($request->has('meta_description')) {
            $service->meta_description = $request->meta_description;
        }

        if ($request->filled('status')) {
            $service->status = $request->status;
        }

        if ($service->status === 'published') {
            $service->published_at = $request->filled('published_at')
                ? Setting::localDateTime($request->input('published_at'))
                : ($service->published_at ?? now());
        } elseif ($service->status === 'scheduled') {
            $service->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $service->published_at = null;
        }

        // JSON fields: only overwrite when the form actually sent them
        if ($request->has('features')) {
            $service->features = $this->cleanStrings($request->input('features'));
        }
        if ($request->has('process_steps')) {
            $service->process_steps = $this->cleanRows($request->input('process_steps'), ['title', 'text']);
        }
        if ($request->has('faqs')) {
            $service->faqs = $this->cleanRows($request->input('faqs'), ['question', 'answer']);
        }

        if ($request->filled('slug') || $titleChanged) {
            $slugBase = Str::slug(
                $titleChanged ? $request->title : $request->slug,
            );
            $slug = $slugBase;
            $counter = 1;

            while (Service::withTrashed()->where('slug', $slug)
                ->where('id', '!=', $service->id)
                ->exists()
            ) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $service->slug = $slug;
        }

        $service->save();

        $dirty = false;

        if ($request->hasFile('image')) {
            $service->clearMediaCollection('images');
            $media = $service->addMediaFromRequest('image')->toMediaCollection('images');
            $service->thumbnail_path = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        if ($request->hasFile('banner')) {
            $service->clearMediaCollection('banner');
            $media = $service->addMediaFromRequest('banner')->toMediaCollection('banner');
            $service->banner_path = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        if ($request->hasFile('og_image')) {
            $service->clearMediaCollection('og_image');
            $media = $service->addMediaFromRequest('og_image')->toMediaCollection('og_image');
            $service->og_image = Service::mediaRouteUrl($media);
            $dirty = true;
        }

        $galleryFiles = $this->galleryFiles($request);
        if ($galleryFiles !== []) {
            $service->clearMediaCollection('gallery');
            $newGallery = $this->storeGallery($service, $galleryFiles, $request);
            // Merge kept existing items + newly uploaded items
            $kept = $this->parseKeepGallery($request);
            $service->gallery = array_merge($kept, $newGallery);
            $dirty = true;
        } elseif ($request->has('keep_gallery')) {
            // No new files but existing gallery may have been modified (items removed)
            $kept = $this->parseKeepGallery($request);
            if ($kept !== ($service->gallery ?? [])) {
                $service->gallery = $kept ?: null;
                $dirty = true;
            }
        }

        if ($dirty) {
            $service->saveQuietly();
        }

        return redirect()->route('services.index')->with('success', __('ui.flash.service_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_SERVICE);

        $service = OwnerScope::apply(Service::query())->findOrFail($id);
        $service->delete();

        return redirect()->route('services.index')->with('danger', __('ui.flash.service_deleted'));
    }

    /**
     * Categories shown in the service form dropdown.
     * The currently selected category is always included so it still displays.
     */
    private function serviceCategories(?int $includeId = null)
    {
        return OwnerScope::apply(Category::query())
            ->select('id', 'name')
            ->where(function ($query) use ($includeId) {
                $query->where('status_checking', 'active');

                if ($includeId) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Validation rule matching the categories offered in the form.
     */
    private function categoryExistsRule(?int $currentId = null)
    {
        return Rule::exists('categories', 'id')->where(function ($query) use ($currentId) {
            $query->where(function ($q) use ($currentId) {
                $q->where('status_checking', 'active');

                if ($currentId) {
                    $q->orWhere('id', $currentId);
                }
            });
        });
    }

    private function formatServiceForForm(Service $item): array
    {
        return [
            'id'                  => $item->id,
            'user_id'             => $item->user_id,
            'category_id'         => $item->category_id,
            'category'            => $item->category ? [
                'id'   => $item->category->id,
                'name' => $item->category->name,
            ] : null,
            'title'               => $item->title,
            'slug'                => $item->slug,
            'display_slug'        => $item->localizedDisplayValue('slug'),
            'icon'                => $item->icon,
            'short_description'   => $item->short_description,
            'description'         => $item->description,
            'thumbnail'           => $item->thumbnail_url,
            'banner'              => $item->banner_url,
            'og_image'            => $item->og_image_url,
            'gallery'             => $item->gallery ?? [],
            'features'            => $item->features ?? [],
            'process_steps'       => $item->process_steps ?? [],
            'faqs'                => $item->faqs ?? [],
            'starting_price'      => $item->starting_price,
            'cta_text'            => $item->cta_text,
            'cta_url'             => $item->cta_url,
            'status'              => $item->status ?? 'draft',
            'published_at'        => $item->published_at?->timezone(Setting::timezone())->format('Y-m-d\\TH:i') ?? '',
            'is_featured'         => (bool) $item->is_featured,
            'meta_title'          => $item->meta_title,
            'meta_description'    => $item->meta_description,
            'created_at'          => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at'          => $item->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }

    private function jsonValidationRules(): array
    {
        return [
            'features'                   => 'nullable|array',
            'features.*'                 => 'nullable|string',
            'process_steps'              => 'nullable|array',
            'process_steps.*.title'      => 'nullable|string|max:255',
            'process_steps.*.text'       => 'nullable|string',
            'faqs'                       => 'nullable|array',
            'faqs.*.question'            => 'nullable|string|max:500',
            'faqs.*.answer'              => 'nullable|string',
        ];
    }

    private function fileValidationRules(): array
    {
        $imageRule = 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff';

        return [
            'image'           => $imageRule,
            'banner'          => $imageRule,
            'og_image'        => $imageRule,
            'gallery'         => 'nullable|array',
            'gallery.*'       => $imageRule,
            'gallery_alts'    => 'nullable|array',
            'gallery_alts.*'  => 'nullable|string|max:255',
        ];
    }

    /**
     * Allow the JSON fields to arrive either as arrays or as JSON strings.
     */
    private function normalizeJsonInputs(Request $request): void
    {
        foreach (['features', 'process_steps', 'faqs'] as $key) {
            if (!$request->has($key)) {
                continue;
            }

            $value = $request->input($key);

            if (is_string($value)) {
                $decoded = json_decode($value, true);
                $request->merge([
                    $key => (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null,
                ]);
            }
        }
    }

    private function cleanStrings($items): ?array
    {
        if (!is_array($items)) {
            return null;
        }

        $clean = array_values(array_filter(
            array_map(fn($item) => is_string($item) ? trim($item) : '', $items),
            fn($item) => $item !== '',
        ));

        return $clean === [] ? null : $clean;
    }

    private function cleanRows($rows, array $keys): ?array
    {
        if (!is_array($rows)) {
            return null;
        }

        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item = [];
            foreach ($keys as $key) {
                $item[$key] = trim((string) ($row[$key] ?? ''));
            }

            // skip rows where every field is empty
            if (array_filter($item, fn($value) => $value !== '') !== []) {
                $clean[] = $item;
            }
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function galleryFiles(Request $request): array
    {
        $files = $request->file('gallery', []);

        if ($files === null) {
            return [];
        }

        return is_array($files) ? array_values($files) : [$files];
    }

    /**
     * Saves the gallery files to the media library and returns the
     * [{"path": "...", "alt": "..."}] structure for the gallery column.
     */
    private function storeGallery(Service $service, array $files, Request $request): array
    {
        $alts = $request->input('gallery_alts', []);
        $gallery = [];

        foreach ($files as $index => $file) {
            $media = $service->addMedia($file)->toMediaCollection('gallery');
            $gallery[] = [
                'path' => Service::mediaRouteUrl($media),
                'alt'  => trim((string) ($alts[$index] ?? '')) ?: $service->title,
            ];
        }

        return $gallery;
    }

    /**
     * Parse the keep_gallery JSON string sent from the form.
     * Returns an array of [{path, alt}] items to retain.
     */
    private function parseKeepGallery(Request $request): array
    {
        $raw = $request->input('keep_gallery', '[]');
        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn($item) => is_array($item) && !empty($item['path'])
                ? ['path' => $item['path'], 'alt' => $item['alt'] ?? '']
                : null,
                $decoded,
            ),
        ));
    }
}