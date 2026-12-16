<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\Gallery;
use App\Models\Service;
use App\Models\Team;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicSitePageController extends Controller
{
    public function home(): Response
    {
        $serviceItems = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get();

        $services = $serviceItems
            ->groupBy(fn(Service $s) => $s->category_id ?: 'uncategorized')
            ->flatMap(fn($group) => $group->take(3))
            ->values()
            ->map(function (Service $s) {
                $image = $s->thumbnail_url
                    ?: $s->banner_url
                    ?: $s->og_image_url
                    ?: $s->getRawOriginal('thumbnail_path')
                    ?: $s->getRawOriginal('banner_path')
                    ?: $s->getRawOriginal('og_image')
                    ?: $s->getRawOriginal('image');

                $galleryUrls = $s->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                if (!$image && !empty($galleryUrls)) {
                    $image = $galleryUrls[0];
                }

                if (!$image && is_array($s->gallery) && !empty($s->gallery)) {
                    $first = $s->gallery[0] ?? null;
                    $image = is_array($first) ? ($first['path'] ?? null) : $first;
                }

                return [
                    'id' => $s->id,
                    'category_id' => $s->category_id,
                    'title' => $s->title,
                    'meta_title' => $s->meta_title ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->meta_title))), 140),
                    'image' => $this->publicFileUrl($image),
                    'gallery' => $galleryUrls,
                    'icon' => $s->icon,
                ];
            })
            ->values();

        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();

        $galleries = Gallery::query()
            ->active()
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Gallery $g) {
                $files = $g->getMedia('file');
                if ($files->isNotEmpty()) {
                    return $files->map(fn($m) => [
                        'id' => $g->id . '-' . $m->id,
                        'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                        'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                        'category' => $g->album ?: 'Showroom',
                    ]);
                }

                $src = $g->file ?: $g->preview_url;
                if (! $src) {
                    return collect();
                }

                return collect([[
                    'id' => $g->id,
                    'src' => $this->publicFileUrl($src),
                    'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                    'category' => $g->album ?: 'Showroom',
                ]]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        // Include service gallery images too (so service galleries display on home)
        $serviceGalleryImages = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Service $s) {
                return $s->getMedia('gallery')->map(fn($m) => [
                    'id' => 'service-' . $s->id . '-' . $m->id,
                    'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                    'label' => $s->title ?: 'Service image',
                    'category' => 'Services',
                ]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        $galleries = $galleries->concat($serviceGalleryImages)->unique('src')->values();

        return Inertia::render('PublicSite/Home', [
            'services' => $services,
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'galleries' => $galleries,
        ]);
    }

    public function vehicle(): Response
    {


        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        return Inertia::render('PublicSite/Vehicle', [
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
        ]);
    }

    public function client(): Response
    {
        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();


        return Inertia::render('PublicSite/Client', [
            'clients' => $clients
        ]);
    }

      public function team(): Response
    {
        $teams = Team::query()
            ->latest()
            ->get()
            ->map(function (Team $t) {
                $skills = is_array($t->skills)
                    ? $t->skills
                    : (json_decode((string) $t->skills, true) ?: []);

                // Your "email" column currently holds phone numbers, so split the two.
                $contact = trim((string) $t->email);
                $email = filter_var($contact, FILTER_VALIDATE_EMAIL) ?: null;
                $phone = $email ? null : preg_replace('/\D+/', '', $contact);

                // 03001234567 -> 923001234567
                if ($phone && str_starts_with($phone, '0')) {
                    $phone = '92' . substr($phone, 1);
                }

                $bio = html_entity_decode(
                    strip_tags(str_replace('<', ' <', (string) $t->bio)),
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8'
                );

                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'designation' => $t->designation,
                    'department' => $t->department,
                    'bio' => trim(preg_replace('/\s+/u', ' ', $bio)),
                    'photo_url' => $t->photo_path ? $this->publicFileUrl($t->photo_path) : null,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'skills' => array_values($skills),
                    'experience_years' => $t->experience_years,
                    'linkedin_url' => $t->linkedin_url,
                ];
            })
            ->values();

        return Inertia::render('PublicSite/Team', [
            'teams' => $teams,
        ]);
    }
    public function service(): Response
    {
        $serviceItems = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get();

        $services = $serviceItems
            ->groupBy(fn(Service $s) => $s->category_id ?: 'uncategorized')
            ->flatMap(fn($group) => $group->take(3))
            ->values()
            ->map(function (Service $s) {
                $image = $s->thumbnail_url
                    ?: $s->banner_url
                    ?: $s->og_image_url
                    ?: $s->getRawOriginal('thumbnail_path')
                    ?: $s->getRawOriginal('banner_path')
                    ?: $s->getRawOriginal('og_image')
                    ?: $s->getRawOriginal('image');

                $galleryUrls = $s->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                if (!$image && !empty($galleryUrls)) {
                    $image = $galleryUrls[0];
                }

                if (!$image && is_array($s->gallery) && !empty($s->gallery)) {
                    $first = $s->gallery[0] ?? null;
                    $image = is_array($first) ? ($first['path'] ?? null) : $first;
                }

                return [
                    'id' => $s->id,
                    'category_id' => $s->category_id,
                    'title' => $s->title,
                    'meta_title' => $s->meta_title ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->meta_title))), 140),
                    'image' => $this->publicFileUrl($image),
                    'gallery' => $galleryUrls,
                    'icon' => $s->icon,
                ];
            })
            ->values();

        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();

        $galleries = Gallery::query()
            ->active()
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Gallery $g) {
                $files = $g->getMedia('file');
                if ($files->isNotEmpty()) {
                    return $files->map(fn($m) => [
                        'id' => $g->id . '-' . $m->id,
                        'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                        'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                        'category' => $g->album ?: 'Showroom',
                    ]);
                }

                $src = $g->file ?: $g->preview_url;
                if (! $src) {
                    return collect();
                }

                return collect([[
                    'id' => $g->id,
                    'src' => $this->publicFileUrl($src),
                    'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                    'category' => $g->album ?: 'Showroom',
                ]]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        // Include service gallery images too (so service galleries display on home)
        $serviceGalleryImages = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Service $s) {
                return $s->getMedia('gallery')->map(fn($m) => [
                    'id' => 'service-' . $s->id . '-' . $m->id,
                    'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                    'label' => $s->title ?: 'Service image',
                    'category' => 'Services',
                ]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        $galleries = $galleries->concat($serviceGalleryImages)->unique('src')->values();

        return Inertia::render('PublicSite/Service', [
            'services' => $services,
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'galleries' => $galleries,
        ]);
    }

    public function gallery(): Response
    {
        $serviceItems = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get();

        $services = $serviceItems
            ->groupBy(fn(Service $s) => $s->category_id ?: 'uncategorized')
            ->flatMap(fn($group) => $group->take(3))
            ->values()
            ->map(function (Service $s) {
                $image = $s->thumbnail_url
                    ?: $s->banner_url
                    ?: $s->og_image_url
                    ?: $s->getRawOriginal('thumbnail_path')
                    ?: $s->getRawOriginal('banner_path')
                    ?: $s->getRawOriginal('og_image')
                    ?: $s->getRawOriginal('image');

                $galleryUrls = $s->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                if (!$image && !empty($galleryUrls)) {
                    $image = $galleryUrls[0];
                }

                if (!$image && is_array($s->gallery) && !empty($s->gallery)) {
                    $first = $s->gallery[0] ?? null;
                    $image = is_array($first) ? ($first['path'] ?? null) : $first;
                }

                return [
                    'id' => $s->id,
                    'category_id' => $s->category_id,
                    'title' => $s->title,
                    'meta_title' => $s->meta_title ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->meta_title))), 140),
                    'image' => $this->publicFileUrl($image),
                    'gallery' => $galleryUrls,
                    'icon' => $s->icon,
                ];
            })
            ->values();

        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();

        $galleries = Gallery::query()
            ->active()
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Gallery $g) {
                $files = $g->getMedia('file');
                if ($files->isNotEmpty()) {
                    return $files->map(fn($m) => [
                        'id' => $g->id . '-' . $m->id,
                        'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                        'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                        'category' => $g->album ?: 'Showroom',
                    ]);
                }

                $src = $g->file ?: $g->preview_url;
                if (! $src) {
                    return collect();
                }

                return collect([[
                    'id' => $g->id,
                    'src' => $this->publicFileUrl($src),
                    'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                    'category' => $g->album ?: 'Showroom',
                ]]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        // Include service gallery images too (so service galleries display on home)
        $serviceGalleryImages = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Service $s) {
                return $s->getMedia('gallery')->map(fn($m) => [
                    'id' => 'service-' . $s->id . '-' . $m->id,
                    'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                    'label' => $s->title ?: 'Service image',
                    'category' => 'Services',
                ]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        $galleries = $galleries->concat($serviceGalleryImages)->unique('src')->values();

        return Inertia::render('PublicSite/Service', [
            'services' => $services,
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'galleries' => $galleries,
        ]);
    }
    public function about(): Response
    {
        $serviceItems = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get();

        $services = $serviceItems
            ->groupBy(fn(Service $s) => $s->category_id ?: 'uncategorized')
            ->flatMap(fn($group) => $group->take(3))
            ->values()
            ->map(function (Service $s) {
                $image = $s->thumbnail_url
                    ?: $s->banner_url
                    ?: $s->og_image_url
                    ?: $s->getRawOriginal('thumbnail_path')
                    ?: $s->getRawOriginal('banner_path')
                    ?: $s->getRawOriginal('og_image')
                    ?: $s->getRawOriginal('image');

                $galleryUrls = $s->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                if (!$image && !empty($galleryUrls)) {
                    $image = $galleryUrls[0];
                }

                if (!$image && is_array($s->gallery) && !empty($s->gallery)) {
                    $first = $s->gallery[0] ?? null;
                    $image = is_array($first) ? ($first['path'] ?? null) : $first;
                }

                return [
                    'id' => $s->id,
                    'category_id' => $s->category_id,
                    'title' => $s->title,
                    'meta_title' => $s->meta_title ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->meta_title))), 140),
                    'image' => $this->publicFileUrl($image),
                    'gallery' => $galleryUrls,
                    'icon' => $s->icon,
                ];
            })
            ->values();

        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();

        $galleries = Gallery::query()
            ->active()
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Gallery $g) {
                $files = $g->getMedia('file');
                if ($files->isNotEmpty()) {
                    return $files->map(fn($m) => [
                        'id' => $g->id . '-' . $m->id,
                        'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                        'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                        'category' => $g->album ?: 'Showroom',
                    ]);
                }

                $src = $g->file ?: $g->preview_url;
                if (! $src) {
                    return collect();
                }

                return collect([[
                    'id' => $g->id,
                    'src' => $this->publicFileUrl($src),
                    'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                    'category' => $g->album ?: 'Showroom',
                ]]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        // Include service gallery images too (so service galleries display on home)
        $serviceGalleryImages = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Service $s) {
                return $s->getMedia('gallery')->map(fn($m) => [
                    'id' => 'service-' . $s->id . '-' . $m->id,
                    'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                    'label' => $s->title ?: 'Service image',
                    'category' => 'Services',
                ]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        $galleries = $galleries->concat($serviceGalleryImages)->unique('src')->values();

        return Inertia::render('PublicSite/About', [
            'services' => $services,
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'galleries' => $galleries,
        ]);
    }

    public function contact(): Response
    {
        $serviceItems = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get();

        $services = $serviceItems
            ->groupBy(fn(Service $s) => $s->category_id ?: 'uncategorized')
            ->flatMap(fn($group) => $group->take(3))
            ->values()
            ->map(function (Service $s) {
                $image = $s->thumbnail_url
                    ?: $s->banner_url
                    ?: $s->og_image_url
                    ?: $s->getRawOriginal('thumbnail_path')
                    ?: $s->getRawOriginal('banner_path')
                    ?: $s->getRawOriginal('og_image')
                    ?: $s->getRawOriginal('image');

                $galleryUrls = $s->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                if (!$image && !empty($galleryUrls)) {
                    $image = $galleryUrls[0];
                }

                if (!$image && is_array($s->gallery) && !empty($s->gallery)) {
                    $first = $s->gallery[0] ?? null;
                    $image = is_array($first) ? ($first['path'] ?? null) : $first;
                }

                return [
                    'id' => $s->id,
                    'category_id' => $s->category_id,
                    'title' => $s->title,
                    'meta_title' => $s->meta_title ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->meta_title))), 140),
                    'image' => $this->publicFileUrl($image),
                    'gallery' => $galleryUrls,
                    'icon' => $s->icon,
                ];
            })
            ->values();

        $vehicleCategories = Category::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'type' => $c->type,
                'image' => $this->publicFileUrl($c->image_url),
            ])->values();

        $vehicleBrands = Brand::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn(Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'type' => $b->type,
                'image' => $this->publicFileUrl($b->image_url),
            ])->values();

        $vehicleModels = VehicleModel::query()
            ->where('status_checking', 'active')
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn(VehicleModel $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'slug' => $m->slug,
                'brand_id' => $m->brand_id,
                'category_id' => $m->category_id,
                'image' => $this->publicFileUrl($m->image_url),
            ])->values();
        $vehicles = Vehicle::query()
            ->with(['category:id,name,slug,type', 'brand:id,name,slug', 'model:id,name,slug', 'media'])
            ->where(function ($q) {
                $q->where('status_checking', 'active')->orWhereNull('status_checking');
            })
            ->latest()
            ->get()
            ->map(function (Vehicle $v) {
                $gallery = $v->getMedia('gallery')
                    ->map(fn($m) => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)))
                    ->filter()
                    ->values()
                    ->all();

                $mainUrl = $this->publicFileUrl($v->image_url ?: $v->getRawOriginal('image'));
                $images = array_values(array_unique(array_filter(array_merge([$mainUrl], $gallery))));

                $reportUrl = $this->publicFileUrl($v->inspection_pdf_url ?: $v->getRawOriginal('inspection_pdf'));

                $price = $v->price ?: $v->sale_price;
                if (is_string($price)) {
                    $price = trim($price);
                }
                $purchasePrice = $v->purchase_price;
                if (is_string($purchasePrice)) {
                    $purchasePrice = trim($purchasePrice);
                }

                return [
                    'id' => $v->id,
                    'category_id' => $v->category_id,
                    'category' => $v->category?->name,
                    'brand_id' => $v->brand_id,
                    'brand' => $v->brand?->name,
                    'model_id' => $v->model_id,
                    'model' => $v->model?->name,
                    'sale_price' => $price,
                    'purchase_price' => $purchasePrice,
                    'price_note' => $v->price_note,
                    'city' => $v->registration_city ?: $v->city,
                    'color' => $v->color,
                    'status' => ucfirst((string) ($v->status ?? 'available')),
                    'documents' => match ($v->document_status) {
                        'available' => 'Available',
                        'pending' => 'Pending',
                        default => 'Not available',
                    },
                    'year' => $v->year,
                    'condition' => ucfirst((string) ($v->condition ?? 'used')),
                    'report' => $reportUrl,
                    'images' => $images,
                ];
            })
            ->values();

        $clients = Client::query()
            ->published()
            ->with('media')
            ->latest()
            ->get()
            ->map(function (Client $c) {
                $logo = $c->logo_url ?: $c->getRawOriginal('logo_path');

                return [
                    'id' => $c->id,
                    'showroom_name' => $c->name,
                    'person_name' => $c->person_name,
                    'person_role' => $c->person_role,
                    'rating' => $c->rating,
                    'logo_url' => $this->publicFileUrl($logo),
                    'review' => $c->testimonial,
                ];
            })
            ->values();

        $galleries = Gallery::query()
            ->active()
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Gallery $g) {
                $files = $g->getMedia('file');
                if ($files->isNotEmpty()) {
                    return $files->map(fn($m) => [
                        'id' => $g->id . '-' . $m->id,
                        'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                        'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                        'category' => $g->album ?: 'Showroom',
                    ]);
                }

                $src = $g->file ?: $g->preview_url;
                if (! $src) {
                    return collect();
                }

                return collect([[
                    'id' => $g->id,
                    'src' => $this->publicFileUrl($src),
                    'label' => $g->title ?: ($g->caption ?: 'Gallery image'),
                    'category' => $g->album ?: 'Showroom',
                ]]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        // Include service gallery images too (so service galleries display on home)
        $serviceGalleryImages = Service::query()
            ->where('status', 'published')
            ->with('media')
            ->latest()
            ->get()
            ->flatMap(function (Service $s) {
                return $s->getMedia('gallery')->map(fn($m) => [
                    'id' => 'service-' . $s->id . '-' . $m->id,
                    'src' => $this->publicFileUrl(route('media.show', ['media' => $m->id], false)),
                    'label' => $s->title ?: 'Service image',
                    'category' => 'Services',
                ]);
            })
            ->filter(fn($g) => !empty($g['src']))
            ->values();

        $galleries = $galleries->concat($serviceGalleryImages)->unique('src')->values();

        return Inertia::render('PublicSite/Contact', [
            'services' => $services,
            'vehicleCategories' => $vehicleCategories,
            'vehicleBrands' => $vehicleBrands,
            'vehicleModels' => $vehicleModels,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'galleries' => $galleries,
        ]);
    }

    private function publicFileUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', 'data:', '//'])) {
            $appUrl = rtrim((string) config('app.url'), '/');
            if ($appUrl && Str::startsWith($path, $appUrl)) {
                $relative = Str::after($path, $appUrl);
                return '/' . ltrim($relative, '/');
            }

            $parsed = parse_url($path, PHP_URL_PATH);
            if (is_string($parsed) && Str::startsWith($parsed, ['/media/', '/storage/', '/images/'])) {
                return $parsed;
            }

            return $path;
        }

        if (Str::startsWith($path, ['/storage/', '/media/', '/images/'])) {
            return $path;
        }

        if (Str::startsWith($path, ['storage/', 'media/', 'images/'])) {
            return '/' . ltrim($path, '/');
        }

        return '/storage/' . ltrim($path, '/');
    }

    public function contactSubmit(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        return back()->with(
            'success',
            'Thank you. Your message has been received. The relevant office will respond during working hours.'
        );
    }
}
