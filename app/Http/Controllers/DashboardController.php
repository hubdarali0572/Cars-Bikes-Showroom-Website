<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Team;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $canView = [
            'users' => $user->can(Permissions::VIEW_USER),
            'categories' => $user->can(Permissions::VIEW_CATEGORY),
            'brands' => $user->can(Permissions::VIEW_BRAND),
            'vehicle_models' => $user->can(Permissions::VIEW_VEHICLE_MODEL),
            'vehicles' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_sold' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_available' => $user->can(Permissions::VIEW_VEHICLE),
            'vehicles_booked' => $user->can(Permissions::VIEW_VEHICLE),
            'faqs' => $user->can(Permissions::VIEW_FAQ),
            'services' => $user->can(Permissions::VIEW_SERVICE),
            'galleries' => $user->can(Permissions::VIEW_GALLERY),
            'clients' => $user->can(Permissions::VIEW_CLIENT),
            'teams' => $user->can(Permissions::VIEW_TEAM),
            'roles' => $user->can(Permissions::VIEW_ROLE),
        ];

        // One grouped query keeps the vehicle status counts consistent.
        $vehicleStatusCounts = $canView['vehicles']
            ? OwnerScope::apply(Vehicle::query())
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        $stats = [
            'users' => $user->isSuperAdmin() && $canView['users']
                    ? OwnerScope::apply(User::query(), 'created_by')
                        ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'superadmin'))
                        ->count()
                    : null,
            'categories' => $canView['categories'] ? OwnerScope::apply(Category::query())->count() : null,
            'brands' => $canView['brands'] ? OwnerScope::apply(Brand::query())->count() : null,
            'vehicle_models' => $canView['vehicle_models'] ? OwnerScope::apply(VehicleModel::query())->count() : null,
            'vehicles' => $canView['vehicles'] ? OwnerScope::apply(Vehicle::query())->count() : null,
            'vehicles_sold' => $canView['vehicles_sold'] ? (int) ($vehicleStatusCounts['sold'] ?? 0) : null,
            'vehicles_available' => $canView['vehicles_available'] ? (int) ($vehicleStatusCounts['available'] ?? 0) : null,
            'vehicles_booked' => $canView['vehicles_booked'] ? (int) ($vehicleStatusCounts['booked'] ?? 0) : null,
            'services' => $canView['services'] ? OwnerScope::apply(Service::query())->count() : null,
            'clients' => $canView['clients'] ? OwnerScope::apply(Client::query())->count() : null,
            'teams' => $canView['teams'] ? OwnerScope::apply(Team::query())->count() : null,
        ];

        $recent = [
            'vehicles' => $canView['vehicles']
                ? OwnerScope::apply(Vehicle::query())->latest()->limit(11)
                    ->get(['id', 'title', 'status', 'published_at', 'created_at'])
                    ->map(fn (Vehicle $vehicle) => [
                        'title' => $vehicle->title,
                        'status' => $vehicle->status,
                        'published_at' => $vehicle->published_at?->format('Y-m-d H:i:s'),
                        'created_at' => $vehicle->created_at?->format('Y-m-d H:i:s'),
                    ])
                : [],
        ];

        $quickActions = [
            'users' => $user->can(Permissions::CREATE_USER),
            'roles' => $user->can(Permissions::CREATE_ROLE),
            'categories' => $user->can(Permissions::CREATE_CATEGORY),
            'brands' => $user->can(Permissions::CREATE_BRAND),
            'vehicle_models' => $user->can(Permissions::CREATE_VEHICLE_MODEL),
            'vehicles' => $user->can(Permissions::CREATE_VEHICLE),
            'faqs' => $user->can(Permissions::CREATE_FAQ),
            'services' => $user->can(Permissions::CREATE_SERVICE),
            'galleries' => $user->can(Permissions::CREATE_GALLERY),
            'clients' => $user->can(Permissions::CREATE_CLIENT),
            'teams' => $user->can(Permissions::CREATE_TEAM),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'canView' => $canView,
            'quickActions' => $quickActions,
            'recent' => $recent,
        ]);
    }
}
