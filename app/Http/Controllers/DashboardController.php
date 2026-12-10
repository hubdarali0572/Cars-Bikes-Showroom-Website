<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\Content;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Team;
use App\Models\User;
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
            'blogs' => $user->can(Permissions::VIEW_CONTENT),
            'faqs' => $user->can(Permissions::VIEW_FAQ),
            'services' => $user->can(Permissions::VIEW_SERVICE),
            'clients' => $user->can(Permissions::VIEW_CLIENT),
            'teams' => $user->can(Permissions::VIEW_TEAM),
        ];

        $stats = [
            'users' => $user->isSuperAdmin() && $canView['users']
                    ? OwnerScope::apply(User::query(), 'created_by')
                        ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'superadmin'))
                        ->count()
                    : null,
            'categories' => $canView['categories'] ? OwnerScope::apply(Category::query())->count() : null,
            'blogs' => $canView['blogs'] ? OwnerScope::apply(Content::query())->count() : null,
           'services' => $canView['services'] ? OwnerScope::apply(Service::query())->count() : null,
           'clients' => $canView['clients'] ? OwnerScope::apply(Client::query())->count() : null,
            'teams' => $canView['teams'] ? OwnerScope::apply(Team::query())->count() : null,
        ];

        $recent = [
            'blogs' => $canView['blogs']
                ? OwnerScope::apply(Content::query())->with('category:id,name')->latest()->limit(2)
                    ->get(['id', 'category_id', 'title', 'status', 'published_at', 'created_at'])
                    ->map(fn (Content $content) => [
                        'title' => $content->title,
                        'category' => $content->category?->name,
                        'status' => $content->status,
                        'published_at' => $content->published_at?->format('Y-m-d H:i:s'),
                        'created_at' => $content->created_at?->format('Y-m-d H:i:s'),
                    ])
                : [],
            'faqs' => $canView['faqs']
                ? OwnerScope::apply(Faq::query())->latest()->limit(2)
                    ->get(['id', 'question', 'status', 'published_at', 'created_at'])
                    ->map(fn (Faq $faq) => [
                        'title' => $faq->question,
                        'status' => $faq->status,
                        'published_at' => $faq->published_at?->format('Y-m-d H:i:s'),
                        'created_at' => $faq->created_at?->format('Y-m-d H:i:s'),
                    ])
                : [],
            'services' => $canView['services']
                ? OwnerScope::apply(Service::query())->with('category:id,name')->latest()->limit(2)
                    ->get(['id', 'category_id', 'title', 'short_description', 'status', 'published_at', 'created_at'])
                    ->map(fn (Service $service) => [
                        'title' => $service->title,
                        'category' => $service->category?->name,
                        'short_description' => $service->short_description,
                        'status' => $service->status,
                        'published_at' => $service->published_at?->format('Y-m-d H:i:s'),
                        'created_at' => $service->created_at?->format('Y-m-d H:i:s'),
                    ])
                : [],
            'clients' => $canView['clients']
                ? OwnerScope::apply(Client::query())->latest()->limit(2)
                    ->get(['id', 'name', 'industry', 'person_role', 'status', 'published_at', 'created_at'])
                    ->map(fn (Client $client) => [
                        'name' => $client->name,
                        'industry' => $client->industry,
                        'person_role' => $client->person_role,
                        'status' => $client->status,
                        'published_at' => $client->published_at?->format('Y-m-d H:i:s'),
                        'created_at' => $client->created_at?->format('Y-m-d H:i:s'),
                    ])
                : [],
        ];

        $quickActions = [
            'users' => $user->can(Permissions::CREATE_USER),
            'categories' => $user->can(Permissions::CREATE_CATEGORY),
            'blogs' => $user->can(Permissions::CREATE_CONTENT),
            'faqs' => $user->can(Permissions::CREATE_FAQ),
            'services' => $user->can(Permissions::CREATE_SERVICE),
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
