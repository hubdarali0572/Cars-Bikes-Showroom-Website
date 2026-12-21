<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Category;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_CATEGORY, only: ['index', 'show']),
            new Middleware('permission:'.Permissions::CREATE_CATEGORY, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::EDIT_CATEGORY, only: ['edit', 'update']),
            new Middleware('permission:'.Permissions::DELETE_CATEGORY, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_CATEGORY);

        return Inertia::render('Categories/Index', $this->indexProps($request));
    }

    public function create(Request $request)
    {
        $this->authorize(Permissions::CREATE_CATEGORY);

        return $this->index($request);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_CATEGORY);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->whereNull('deleted_at')],
            'type' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'display_order' => 'nullable|integer|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ]);

        $category = new Category();
        $category->user_id = auth()->id();
        $category->name = $request->name;

        $slugBase = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->name);
        $slug = $slugBase;
        $counter = 1;
        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }
        $category->slug = $slug;
        $category->type = $request->type;
        $category->description = $request->filled('description') ? $request->description : null;
        $category->display_order = $request->filled('display_order') ? (int) $request->display_order : 0;

        if ($request->has('status_checking')) {
            $category->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        } else {
            $category->status_checking = 'active';
        }

        $category->save();

        if ($request->hasFile('image')) {
            $media = $category->addMediaFromRequest('image')->toMediaCollection('images');
            $category->image = $media->getUrl();
            $category->saveQuietly();
        }

        return redirect()->route('categories.index')->with('success', __('ui.flash.category_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_CATEGORY);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_CATEGORY);
        $this->authorize(Permissions::VIEW_CATEGORY);

        $category = OwnerScope::apply(Category::query())->with('media')->findOrFail($id);

        return Inertia::render('Categories/Index', array_merge($this->indexProps(request()), [
            'editingCategory' => $this->formatCategoryForForm($category),
        ]));
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_CATEGORY);

        $category = OwnerScope::apply(Category::query())->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->whereNull('deleted_at')->ignore($category->id)],
            'type' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'display_order' => 'nullable|integer|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ]);

        $category->name = $request->name;
        if ($request->filled('slug')) {
            $slugBase = Str::slug($request->slug);
            $slug = $slugBase;
            $counter = 1;
            while (Category::withTrashed()->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }
            $category->slug = $slug;
        }

        $category->type = $request->type;
        $category->description = $request->filled('description') ? $request->description : null;

        if ($request->has('display_order')) {
            $category->display_order = (int) $request->display_order;
        }

        if ($request->has('status_checking')) {
            $category->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        }

        $category->save();

        if ($request->hasFile('image')) {
            $category->clearMediaCollection('images');
            $media = $category->addMediaFromRequest('image')->toMediaCollection('images');
            $category->image = $media->getUrl();
            $category->saveQuietly();
        }

        return redirect()->route('categories.index')->with('success', __('ui.flash.category_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_CATEGORY);

        $category = OwnerScope::apply(Category::query())->findOrFail($id);

        $category->delete();

        return redirect()->route('categories.index')->with('danger', __('ui.flash.category_deleted'));
    }

    private function indexProps(?Request $request = null): array
    {
        $request = $request ?? request();
        $name = $request->input('name');

        $categories = OwnerScope::apply(Category::query())->with('media')
            ->when($name, function ($query, $name) {
                $query->where('name', 'like', "%{$name}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($cat) => $this->formatCategoryForForm($cat));

        return [
            'categories' => $categories,
            'filters' => [
                'name' => $name ?? '',
            ],
            'editingCategory' => null,
        ];
    }

    private function formatCategoryForForm(Category $cat): array
    {
        return [
            'id' => $cat->id,
            'user_id' => $cat->user_id,
            'name' => $cat->name,
            'source_name' => $cat->getRawOriginal('name'),
            'slug' => $cat->slug,
            'display_slug' => $cat->localizedDisplayValue('slug'),
            'type' => $cat->type,
            'display_type' => $cat->localizedDisplayValue('type'),
            'description' => $cat->description ?? '',
            'display_order' => $cat->display_order ?? 0,
            'image' => $cat->image_url,
            'status_checking' => $cat->status_checking ?? 'active',
            'created_at' => $cat->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at' => $cat->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}