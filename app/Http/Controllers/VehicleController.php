<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\OwnerScope;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VehicleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_VEHICLE, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_VEHICLE, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_VEHICLE, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_VEHICLE, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_VEHICLE);

        $vehicles = OwnerScope::apply(Vehicle::query())
            ->with(['category', 'brand', 'model', 'media'])
            ->when($request->filled('title'), fn($q) => $q->where('title', 'like', "%{$request->title}%"))
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('brand_id'), fn($q) => $q->where('brand_id', $request->brand_id))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('condition'), fn($q) => $q->where('condition', $request->condition))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($item) => $this->formatVehicle($item));

        $usedCategoryIds = OwnerScope::apply(Vehicle::query())->distinct()->pluck('category_id');
        $usedBrandIds    = OwnerScope::apply(Vehicle::query())->distinct()->pluck('brand_id');

        return Inertia::render('Vechicles/Index', [
            'vehicles'   => $vehicles,
            'categories' => Category::select('id', 'name')->whereIn('id', $usedCategoryIds)->orderBy('name')->get(),
            'brands'     => Brand::select('id', 'name')->whereIn('id', $usedBrandIds)->orderBy('name')->get(),
            'filters'    => [
                'title'       => $request->input('title', ''),
                'category_id' => $request->input('category_id', ''),
                'brand_id'    => $request->input('brand_id', ''),
                'status'      => $request->input('status', ''),
                'condition'   => $request->input('condition', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_VEHICLE);

        return Inertia::render('Vechicles/Create', $this->formLookups());
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_VEHICLE);

        $this->normalizeJsonInputs($request);

        $data = $request->validate($this->rules());

        $vehicle = new Vehicle();
        $vehicle->user_id = auth()->id();
        $vehicle->fill($this->payload($request, $data));
        $vehicle->status = 'available';
        $vehicle->title = $this->resolveVehicleTitle($data);
        $vehicle->price = $request->filled('price') ? $data['price'] : 0;
        $vehicle->slug = $this->uniqueSlug($request->input('slug') ?: $vehicle->title);
        $vehicle->published_at = $request->filled('published_at') ? Setting::localDateTime($request->input('published_at')) : now();
        $vehicle->status_checking = $request->input('status_checking') === 'inactive' ? 'inactive' : 'active';

        DB::transaction(fn () => $vehicle->save());

        $this->syncVehicleMedia($vehicle, $request);
        $this->syncGalleryMedia($vehicle, $request);
        $vehicle->saveQuietly();

        return redirect()->route('vehicles.index')->with('success', 'Vehicle created successfully.');
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_VEHICLE);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_VEHICLE);

        $vehicle = OwnerScope::apply(Vehicle::query())->with(['category', 'brand', 'model', 'media'])->findOrFail($id);

        return Inertia::render('Vechicles/Edit', [
            'vehicle' => $this->formatVehicle($vehicle),
        ] + $this->formLookups($vehicle));
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_VEHICLE);

        $vehicle = OwnerScope::apply(Vehicle::query())->findOrFail($id);

        $this->normalizeJsonInputs($request);

        $data = $request->validate($this->rules($vehicle));

        $existingStatus = $vehicle->status ?? 'available';
        $vehicle->fill($this->payload($request, $data));
        $vehicle->status = $existingStatus;
        $vehicle->title = $this->resolveVehicleTitle($data);
        if ($request->filled('price')) {
            $vehicle->price = $data['price'];
        }
        $vehicle->slug = $this->uniqueSlug($request->input('slug') ?: $vehicle->title, $vehicle->id);
        $vehicle->published_at = $request->filled('published_at') ? Setting::localDateTime($request->input('published_at')) : $vehicle->published_at;

        if ($request->has('status_checking')) {
            $vehicle->status_checking = $request->input('status_checking') === 'inactive' ? 'inactive' : 'active';
        }

        $this->syncVehicleMedia($vehicle, $request);

        DB::transaction(fn () => $vehicle->save());

        if ($this->syncGalleryMedia($vehicle, $request)) {
            $vehicle->saveQuietly();
        }

        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_VEHICLE);

        $vehicle = OwnerScope::apply(Vehicle::query())->findOrFail($id);
        $vehicle->delete(); // soft delete, files are kept so the record can be restored

        return redirect()->route('vehicles.index')->with('danger', 'Vehicle deleted.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function formLookups(?Vehicle $vehicle = null): array
    {
        $brandTypeColumn = Schema::hasColumn('brands', 'type') ? 'type' : 'vehicle_type';
        $categoryTypeColumn = Schema::hasColumn('categories', 'vehicle_type') ? 'vehicle_type' : 'type';
        $categoryColumns = ['id', 'name', 'slug', $categoryTypeColumn . ' as vehicle_type'];
        if ($categoryTypeColumn !== 'type' && Schema::hasColumn('categories', 'type')) {
            $categoryColumns[] = 'type';
        }

        return [
            'categories' => Category::select($categoryColumns)
                ->where('status_checking', 'active')
                ->orderBy('name')
                ->get(),
            'brands' => Brand::select('id', 'name', $brandTypeColumn . ' as vehicle_type')
                ->where('status_checking', 'active')
                ->orderBy('name')
                ->get(),
            'models' => VehicleModel::select('id', 'brand_id', 'category_id', 'name')
                ->where('status_checking', 'active')
                ->orderBy('name')
                ->get(),
        ];
    }

    private function rules(?Vehicle $vehicle = null): array
    {
        $brandTypeColumn = Schema::hasColumn('brands', 'type') ? 'type' : 'vehicle_type';
        $category = Category::find(request('category_id'));
        $categoryType = $category
            ? ($category->vehicle_type ?? $category->type)
            : null;
        $categoryType = $categoryType ?: $category?->slug ?: $category?->name;
        $normalizedCategoryType = $this->normalizeVehicleType($categoryType);

        $rules = [
            'category_id' => ['required', Rule::exists('categories', 'id')
                ->where('status_checking', 'active')
                ->whereNull('deleted_at')],
            'brand_id'    => ['required', Rule::exists('brands', 'id')
                ->where('status_checking', 'active')
                ->whereNull('deleted_at')
                ->where(function ($query) use ($brandTypeColumn, $categoryType, $normalizedCategoryType) {
                    $query->whereIn($brandTypeColumn, array_filter([
                        $categoryType,
                        $normalizedCategoryType,
                        $normalizedCategoryType . 's',
                        'both',
                    ]))->orWhereNull($brandTypeColumn);
                })],
            'model_id'    => ['required', Rule::exists('vehicle_models', 'id')
                ->where('brand_id', request('brand_id'))
                ->where('category_id', request('category_id'))
                ->where('status_checking', 'active')
                ->whereNull('deleted_at')],

            'title'             => 'nullable|string|max:255',
            'slug'              => 'nullable|string|max:255',
            'manufacture_date'  => 'required|date',
            'condition'         => 'required|in:new,used',
            'price'             => 'nullable|numeric|min:0|max:9999999999.99',
            'purchase_price'    => 'nullable|numeric|min:0|max:9999999999.99',
            'price_note'        => 'nullable|string|max:255',
            'city'              => 'nullable|string|max:255',
            'color'             => 'nullable|string|max:255',
            'registration_city' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:255',
            'engine_number'     => 'nullable|string|max:255',
            'chassis_number'    => 'nullable|string|max:255',

            'engine_cc'  => 'nullable|integer|min:0|max:100000',
            'mileage_km' => 'nullable|integer|min:0|max:4294967295',
            'owners'     => 'nullable|integer|min:0|max:255',
            'assembly'   => 'nullable|string|max:255',

            'transmission'     => 'nullable|string|max:255',
            'fuel'             => 'nullable|string|max:255',
            'body_type'        => 'nullable|string|max:255',
            'doors'            => 'nullable|integer|min:0|max:255',
            'seating_capacity' => 'nullable|integer|min:0|max:255',

            'bike_type'    => 'nullable|string|max:255',
            'start_type'   => 'nullable|string|max:255',
            'average_kmpl' => 'nullable|numeric|min:0|max:999.99',

            'description' => 'nullable|string',
            'features'    => 'nullable|array',
            'features.*'  => 'nullable|string|max:255',

            'document_status' => 'nullable|in:available,pending,not_available',
            'status_checking' => 'nullable|in:active,inactive',

            'status'                => 'required|in:available,booked,sold',
            'is_featured'           => 'nullable|boolean',
            'is_verified'           => 'nullable|boolean',
            'is_hot_deal'           => 'nullable|boolean',
            'installment_available' => 'nullable|boolean',

            'inspection_summary'    => 'nullable|string',
            'inspection_pdf'        => 'nullable|file|mimes:pdf|max:10240',
            'remove_inspection_pdf' => 'nullable|boolean',

            'video_url'    => 'nullable|url|max:255',
            'image'        => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,avif|max:5120',
            'images'       => 'nullable|array|max:10',
            'images.*'     => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,avif|max:5120',
            'remove_image' => 'nullable|boolean',
            'remove_images' => 'nullable|boolean',

            'published_at' => 'nullable|date',
        ];

        // Only validate the specification fields that match the chosen category.
        if ($this->isBikeCategory()) {
            unset($rules['transmission'], $rules['body_type'], $rules['doors'], $rules['seating_capacity']);
        } else {
            unset($rules['bike_type'], $rules['start_type'], $rules['average_kmpl']);
        }

        return $rules;
    }

    private function normalizeVehicleType(?string $type): string
    {
        $type = Str::lower(preg_replace('/[^a-z]/i', '', $type ?? ''));

        return Str::endsWith($type, 's') ? substr($type, 0, -1) : $type;
    }

    /**
     * A category is treated as a bike category when its name, slug or type
     * mentions bikes/motorcycles. Everything else falls back to car fields,
     * preserving the previous default behaviour.
     */
    private function isBikeCategory(): bool
    {
        $category = Category::find(request('category_id'));

        if (! $category) {
            return false;
        }

        $haystack = implode(' ', array_filter([
            (string) $category->getRawOriginal('name'),
            (string) $category->slug,
            (string) $category->type,
        ]));

        return (bool) preg_match('/bike|motor|scooter|cycle|two.?wheel/i', $haystack);
    }

    /**
     * Only the vehicles-table columns that come straight from the form.
     * Slug, published_at, files and user_id are handled separately.
     */
    private function payload(Request $request, array $data): array
    {
        $payload = collect($data)->only([
            'category_id', 'brand_id', 'model_id',
            'title', 'manufacture_date', 'condition', 'price', 'purchase_price', 'price_note',
            'city', 'color', 'registration_city',
            'registration_number', 'engine_number', 'chassis_number',
            'engine_cc', 'mileage_km', 'owners', 'assembly',
            'transmission', 'fuel', 'body_type', 'doors', 'seating_capacity',
            'bike_type', 'start_type', 'average_kmpl',
            'description', 'status', 'inspection_summary', 'video_url',
        ])->all();

        // Keep the legacy integer year column in sync with the full date.
        $payload['year'] = Carbon::parse($data['manufacture_date'])->year;

        $payload['document_status'] = $request->filled('document_status')
            ? $request->input('document_status')
            : 'available';

        $payload['features'] = $this->cleanStrings($request->input('features'));

        foreach (['is_featured', 'is_verified', 'is_hot_deal', 'installment_available'] as $flag) {
            $payload[$flag] = $request->boolean($flag);
        }

        return $payload;
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'vehicle';
        $slug = $base;
        $counter = 1;

        while (Vehicle::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function deleteFile(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }

    private function syncVehicleMedia(Vehicle $vehicle, Request $request): void
    {
        if ($request->hasFile('image')) {
            $this->deleteFile($vehicle->getRawOriginal('image'));
            $media = $vehicle->addMediaFromRequest('image')->toMediaCollection('images');
            $vehicle->image = route('media.show', ['media' => $media->id]);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteFile($vehicle->getRawOriginal('image'));
            $vehicle->clearMediaCollection('images');
            $vehicle->image = null;
        }

        if ($request->hasFile('inspection_pdf')) {
            $this->deleteFile($vehicle->getRawOriginal('inspection_pdf'));
            $media = $vehicle->addMediaFromRequest('inspection_pdf')->toMediaCollection('inspection_pdf');
            $vehicle->inspection_pdf = route('media.show', ['media' => $media->id]);
        } elseif ($request->boolean('remove_inspection_pdf')) {
            $this->deleteFile($vehicle->getRawOriginal('inspection_pdf'));
            $vehicle->clearMediaCollection('inspection_pdf');
            $vehicle->inspection_pdf = null;
        }
    }

    private function syncGalleryMedia(Vehicle $vehicle, Request $request): bool
    {
        $changed = false;

        if ($request->boolean('remove_images')) {
            $vehicle->clearMediaCollection('gallery');
            $changed = true;
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $vehicle->addMedia($file)->toMediaCollection('gallery');
            }
            $changed = true;
        }

        if ($changed) {
            $vehicle->images = $this->galleryUrls($vehicle);
        }

        return $changed;
    }

    private function galleryUrls(Vehicle $vehicle): array
    {
        return $vehicle->getMedia('gallery')
            ->map(fn ($media) => route('media.show', ['media' => $media->id]))
            ->values()
            ->all();
    }

    private function normalizeJsonInputs(Request $request): void
    {
        if (! $request->has('features')) {
            return;
        }

        $value = $request->input('features');

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $request->merge([
                'features' => (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null,
            ]);
        }
    }

    private function cleanStrings($items): ?array
    {
        if (! is_array($items)) {
            return null;
        }

        $clean = array_values(array_filter(
            array_map(fn($item) => is_string($item) ? trim($item) : '', $items),
            fn($item) => $item !== '',
        ));

        return $clean === [] ? null : $clean;
    }

    private function resolveVehicleTitle(array $data): string
    {
        if (isset($data['title']) && trim($data['title']) !== '') {
            return trim($data['title']);
        }

        $category = Category::findOrFail($data['category_id']);
        $brand = Brand::findOrFail($data['brand_id']);
        $model = VehicleModel::findOrFail($data['model_id']);
        $title = collect([$category->name, $brand->name, $model->name])
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->implode(' ');

        return Str::limit($title, 255, '');
    }

    private function formatVehicle(Vehicle $item): array
    {
        return [
            'id'          => $item->id,
            'user_id'     => $item->user_id,
            'category_id' => $item->category_id,
            'brand_id'    => $item->brand_id,
            'model_id'    => $item->model_id,
            'category'    => $item->category ? ['id' => $item->category->id, 'name' => $item->category->name] : null,
            'brand'       => $item->brand ? ['id' => $item->brand->id, 'name' => $item->brand->name] : null,
            'model'       => $item->model ? ['id' => $item->model->id, 'name' => $item->model->name] : null,

            'title'             => $item->title,
            'slug'              => $item->slug,
            'year'              => $item->year,
            'manufacture_date'  => $item->manufacture_date?->format('Y-m-d')
                ?? ($item->year ? sprintf('%04d-01-01', $item->year) : null),
            'condition'         => $item->condition,
            'price'             => $item->price,
            'purchase_price'    => $item->purchase_price,
            'price_note'        => $item->price_note,
            'city'              => $item->city,
            'color'             => $item->color,
            'registration_city' => $item->registration_city,
            'registration_number' => $item->registration_number,
            'engine_number'     => $item->engine_number,
            'chassis_number'    => $item->chassis_number,

            'engine_cc'  => $item->engine_cc,
            'mileage_km' => $item->mileage_km,
            'owners'     => $item->owners,
            'assembly'   => $item->assembly,

            'transmission'     => $item->transmission,
            'fuel'             => $item->fuel,
            'body_type'        => $item->body_type,
            'doors'            => $item->doors,
            'seating_capacity' => $item->seating_capacity,

            'bike_type'    => $item->bike_type,
            'start_type'   => $item->start_type,
            'average_kmpl' => $item->average_kmpl,

            'description' => $item->description,
            'features'    => $item->features ?? [],
            'document_status' => $item->document_status ?? 'available',

            'status'                => $item->status ?? 'available',
            'status_checking'       => $item->status_checking ?? 'active',
            'is_featured'           => (bool) $item->is_featured,
            'is_verified'           => (bool) $item->is_verified,
            'is_hot_deal'           => (bool) $item->is_hot_deal,
            'installment_available' => (bool) $item->installment_available,

            'inspection_summary'  => $item->inspection_summary,
            'inspection_pdf'      => $item->inspection_pdf,
            'inspection_pdf_url'  => $item->inspection_pdf_url,
            'video_url'           => $item->video_url,
            'image'               => $item->image,
            'image_url'           => $item->image_url,
            'images'              => $item->images ?? [],
            'gallery'             => $this->galleryUrls($item),

            'view_count'   => $item->view_count,
            'published_at' => $item->published_at?->timezone(Setting::timezone())->format('Y-m-d\TH:i') ?? '',
            'created_at'   => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at'   => $item->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}
