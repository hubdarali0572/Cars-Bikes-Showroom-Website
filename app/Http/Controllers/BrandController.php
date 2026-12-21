<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Brand;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BrandController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_BRAND, only: ['index', 'show']),
            new Middleware('permission:'.Permissions::CREATE_BRAND, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::EDIT_BRAND, only: ['edit', 'update']),
            new Middleware('permission:'.Permissions::DELETE_BRAND, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_BRAND);

        return Inertia::render('Brands/Index', $this->indexProps($request));
    }

    public function create(Request $request)
    {
        $this->authorize(Permissions::CREATE_BRAND);

        return $this->index($request);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_BRAND);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands', 'slug')->whereNull('deleted_at')],
            'type' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'display_order' => 'nullable|integer|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ]);

        $brand = new Brand();
        $brand->user_id = auth()->id();
        $brand->name = $request->name;

        $slugBase = $request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->name);
        $slug = $slugBase;
        $counter = 1;
        while (Brand::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }
        $brand->slug = $slug;
        $brand->type = $request->type;
        $brand->description = $request->filled('description') ? $request->description : null;
        $brand->display_order = $request->filled('display_order') ? (int) $request->display_order : 0;

        if ($request->has('status_checking')) {
            $brand->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        } else {
            $brand->status_checking = 'active';
        }

        $brand->save();

        if ($request->hasFile('image')) {
            $media = $brand->addMediaFromRequest('image')->toMediaCollection('images');
            $brand->image = $media->getUrl();
            $brand->saveQuietly();
        }

        return redirect()->route('brands.index')->with('success', __('ui.flash.brand_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::VIEW_BRAND);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_BRAND);
        $this->authorize(Permissions::VIEW_BRAND);

        $brand = OwnerScope::apply(Brand::query())->with('media')->findOrFail($id);

        return Inertia::render('Brands/Index', array_merge($this->indexProps(request()), [
            'editingBrand' => $this->formatBrandForForm($brand),
        ]));
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_BRAND);

        $brand = OwnerScope::apply(Brand::query())->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands', 'slug')->whereNull('deleted_at')->ignore($brand->id)],
            'type' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'display_order' => 'nullable|integer|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ]);

        $brand->name = $request->name;
        if ($request->filled('slug')) {
            $slugBase = Str::slug($request->slug);
            $slug = $slugBase;
            $counter = 1;
            while (Brand::withTrashed()->where('slug', $slug)->where('id', '!=', $brand->id)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }
            $brand->slug = $slug;
        }

        $brand->type = $request->type;
        $brand->description = $request->filled('description') ? $request->description : null;

        if ($request->has('display_order')) {
            $brand->display_order = (int) $request->display_order;
        }

        if ($request->has('status_checking')) {
            $brand->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        }

        $brand->save();

        if ($request->hasFile('image')) {
            $brand->clearMediaCollection('images');
            $media = $brand->addMediaFromRequest('image')->toMediaCollection('images');
            $brand->image = $media->getUrl();
            $brand->saveQuietly();
        }

        return redirect()->route('brands.index')->with('success', __('ui.flash.brand_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_BRAND);

        $brand = OwnerScope::apply(Brand::query())->findOrFail($id);

        $brand->delete();

        return redirect()->route('brands.index')->with('danger', __('ui.flash.brand_deleted'));
    }

    private function indexProps(?Request $request = null): array
    {
        $request = $request ?? request();
        $name = $request->input('name');

        $brands = OwnerScope::apply(Brand::query())->with('media')
            ->when($name, function ($query, $name) {
                $query->where('name', 'like', "%{$name}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($brand) => $this->formatBrandForForm($brand));

        return [
            'brands' => $brands,
            'filters' => [
                'name' => $name ?? '',
            ],
            'editingBrand' => null,
        ];
    }

    private function formatBrandForForm(Brand $brand): array
    {
        return [
            'id' => $brand->id,
            'user_id' => $brand->user_id,
            'name' => $brand->name,
            'source_name' => $brand->getRawOriginal('name'),
            'slug' => $brand->slug,
            'display_slug' => $brand->localizedDisplayValue('slug'),
            'type' => $brand->type,
            'display_type' => $brand->localizedDisplayValue('type'),
            'description' => $brand->description ?? '',
            'display_order' => $brand->display_order ?? 0,
            'image' => $brand->image_url,
            'status_checking' => $brand->status_checking ?? 'active',
            'created_at' => $brand->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at' => $brand->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}