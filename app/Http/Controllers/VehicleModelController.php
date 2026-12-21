<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Brand;
use App\Models\Category;
use App\Models\VehicleModel;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Inertia\Inertia;

class VehicleModelController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_VEHICLE_MODEL, only: ['index', 'show']),
            new Middleware('permission:'.Permissions::CREATE_VEHICLE_MODEL, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::EDIT_VEHICLE_MODEL, only: ['edit', 'update']),
            new Middleware('permission:'.Permissions::DELETE_VEHICLE_MODEL, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_VEHICLE_MODEL);

        return Inertia::render('VechicleModels/Index', $this->indexProps($request));
    }

    public function create(Request $request)
    {
        $this->authorize(Permissions::CREATE_VEHICLE_MODEL);

        return $this->index($request);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_VEHICLE_MODEL);

        $request->validate($this->rules());

        $model = new VehicleModel();
        $model->user_id = auth()->id();
        $model->brand_id = $request->brand_id;
        $model->category_id = $request->category_id;
        $model->name = $request->name;

        $slugBase = ($request->filled('slug') ? Str::slug($request->slug) : Str::slug($request->name)) ?: 'vehicle-model';
        $slug = $slugBase;
        $counter = 1;
        while (VehicleModel::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }
        $model->slug = $slug;

        $model->description = $request->filled('description') ? $request->description : null;

        if ($request->has('status_checking')) {
            $model->status_checking = $this->resolveStatus($request);
        } else {
            $model->status_checking = 'active';
        }

        $model->save();

        if ($request->hasFile('image')) {
            $media = $model->addMediaFromRequest('image')->toMediaCollection('images');
            $model->image = $media->getUrl();
            $model->saveQuietly();
        }

        return redirect()->route('vehicle_models.index')->with('success', __('ui.flash.vehicle_model_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::VIEW_VEHICLE_MODEL);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_VEHICLE_MODEL);
        $this->authorize(Permissions::VIEW_VEHICLE_MODEL);

        $model = OwnerScope::apply(VehicleModel::query())->with(['media', 'brand', 'category'])->findOrFail($id);

        return Inertia::render('VechicleModels/Index', array_merge($this->indexProps(request()), [
            'editingModel' => $this->formatForForm($model),
        ]));
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_VEHICLE_MODEL);

        $model = OwnerScope::apply(VehicleModel::query())->findOrFail($id);

        $request->validate($this->rules());

        $model->brand_id = $request->brand_id;
        $model->category_id = $request->category_id;
        $model->name = $request->name;

        if ($request->filled('slug')) {
            $slugBase = Str::slug($request->slug) ?: 'vehicle-model';
            $slug = $slugBase;
            $counter = 1;
            while (VehicleModel::withTrashed()->where('slug', $slug)->where('id', '!=', $model->id)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }
            $model->slug = $slug;
        }

        $model->description = $request->filled('description') ? $request->description : null;

        if ($request->has('status_checking')) {
            $model->status_checking = $this->resolveStatus($request);
        }

        $model->save();

        if ($request->hasFile('image')) {
            $model->clearMediaCollection('images');
            $media = $model->addMediaFromRequest('image')->toMediaCollection('images');
            $model->image = $media->getUrl();
            $model->saveQuietly();
        }

        return redirect()->route('vehicle_models.index')->with('success', __('ui.flash.vehicle_model_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_VEHICLE_MODEL);

        $model = OwnerScope::apply(VehicleModel::query())->findOrFail($id);

        $model->delete();

        return redirect()->route('vehicle_models.index')->with('danger', __('ui.flash.vehicle_model_deleted'));
    }

    private function rules(): array
    {
        return [
            'brand_id' => 'required|integer|exists:brands,id',
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => 'nullable|string|max:5000',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ];
    }

    private function resolveStatus(Request $request): string
    {
        return ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
    }

    private function indexProps(?Request $request = null): array
    {
        $request = $request ?? request();
        $name = $request->input('name');

        $models = OwnerScope::apply(VehicleModel::query())->with(['media', 'brand', 'category'])
            ->when($name, function ($query, $name) {
                $query->where('name', 'like', "%{$name}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($m) => $this->formatForForm($m));

        return [
            'vehicleModels' => $models,
            'brands' => OwnerScope::apply(Brand::query())->orderBy('id')->get()
                ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            'categories' => OwnerScope::apply(Category::query())->orderBy('id')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'filters' => [
                'name' => $name ?? '',
            ],
            'editingModel' => null,
        ];
    }

    private function formatForForm(VehicleModel $m): array
    {
        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'brand_id' => $m->brand_id,
            'brand_name' => $m->brand?->name,
            'category_id' => $m->category_id,
            'category_name' => $m->category?->name,
            'name' => $m->name,
            'source_name' => $m->getRawOriginal('name'),
            'slug' => $m->slug,
            'description' => $m->description ?? '',
            'image' => $m->image_url,
            'status_checking' => $m->status_checking ?? 'active',
            'created_at' => $m->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at' => $m->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}