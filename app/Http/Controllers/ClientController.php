<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Client;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_CLIENT, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_CLIENT, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_CLIENT, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_CLIENT, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_CLIENT);

        $clients = OwnerScope::apply(Client::query())->with('media')
            ->when($request->filled('name'), fn($q) => $q->where('name', 'like', "%{$request->name}%"))
            ->when($request->filled('industry'), fn($q) => $q->where('industry', 'like', "%{$request->industry}%"))
            ->when($request->filled('person_name'), fn($q) => $q->where('person_name', 'like', "%{$request->person_name}%"))
            ->when($request->filled('person_role'), fn($q) => $q->where('person_role', 'like', "%{$request->person_role}%"))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn($item) => $this->formatClientForForm($item));

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => [
                'name'        => $request->input('name', ''),
                'industry'    => $request->input('industry', ''),
                'person_name' => $request->input('person_name', ''),
                'person_role' => $request->input('person_role', ''),
                'status'      => $request->input('status', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_CLIENT);

        return Inertia::render('Clients/Create');
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_CLIENT);

        $request->validate($this->rules());

        $client = new Client();
        $client->user_id         = auth()->id();
        $client->name            = $request->name;
        $client->website_url     = $request->website_url;
        $client->industry        = $request->industry;
        $client->testimonial     = $request->testimonial;
        $client->person_name     = $request->person_name;
        $client->person_role     = $request->person_role;
        $client->rating          = $request->filled('rating') ? (int) $request->rating : null;
        $client->status          = $request->input('status', 'published');
        if ($client->status === 'published') {
            $client->published_at = $request->filled('published_at')
                ? Setting::localDateTime($request->input('published_at'))
                : now();
        } elseif ($client->status === 'scheduled') {
            $client->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $client->published_at = null;
        }
        $client->status_checking = $request->input('status_checking', 'active');

        $client->slug = $this->uniqueSlug(
            $request->filled('slug') ? $request->slug : $request->name
        );

        $client->save();

        $this->saveMedia($request, $client);

        return redirect()->route('clients.index')->with('success', __('ui.flash.client_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_CLIENT);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_CLIENT);
        $this->authorize(Permissions::VIEW_CLIENT);

        $client = OwnerScope::apply(Client::query())->with('media')->findOrFail($id);

        return Inertia::render('Clients/Edit', [
            'client' => $this->formatClientForForm($client),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_CLIENT);

        $client = OwnerScope::apply(Client::query())->findOrFail($id);

        $request->validate($this->rules());

        $nameChanged = $request->name !== $client->name;

        $client->name        = $request->name;
        $client->website_url = $request->website_url;
        $client->industry    = $request->industry;
        $client->testimonial = $request->testimonial;
        $client->person_name = $request->person_name;
        $client->person_role = $request->person_role;
        // The form sends no key when no rating is chosen, so it is always
        // overwritten. That lets the admin clear it.
        $client->rating      = $request->filled('rating') ? (int) $request->rating : null;

        if ($request->has('status_checking')) {
            $client->status_checking = $request->input('status_checking');
        }

        if ($request->filled('status')) {
            $client->status = $request->status;
        }

        if ($client->status === 'published') {
            $client->published_at = $request->filled('published_at')
                ? Setting::localDateTime($request->input('published_at'))
                : ($client->published_at ?? now());
        } elseif ($client->status === 'scheduled') {
            $client->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $client->published_at = null;
        }

        if ($request->filled('slug') || $nameChanged) {
            $client->slug = $this->uniqueSlug(
                $request->filled('slug') ? $request->slug : $request->name,
                $client->id
            );
        }

        $client->save();

        $this->saveMedia($request, $client, true);

        return redirect()->route('clients.index')->with('success', __('ui.flash.client_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_CLIENT);

        OwnerScope::apply(Client::query())->findOrFail($id)->delete();

        return redirect()->route('clients.index')->with('danger', __('ui.flash.client_deleted'));
    }

    private function rules(): array
    {
        return [
            'name'            => 'required|string|max:255',
            'slug'            => 'nullable|string|max:255',
            'website_url'     => 'nullable|url|max:255',
            'industry'        => 'nullable|string|max:255',
            'testimonial'     => 'nullable|string',
            'person_name'     => 'nullable|string|max:255',
            'person_role'     => 'nullable|string|max:255',
            'rating'          => 'nullable|integer|between:1,5',
            'status'          => 'nullable|in:draft,scheduled,published',
            'published_at'    => 'nullable|date|required_if:status,scheduled',
            'status_checking' => 'nullable|in:active,inactive',
            'logo'            => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff|max:4096',
        ];
    }

    private function saveMedia(Request $request, Client $client, bool $replace = false): void
    {
        if (! $request->hasFile('logo')) {
            return;
        }

        if ($replace) {
            $client->clearMediaCollection('logo');
        }

        $media = $client->addMediaFromRequest('logo')->toMediaCollection('logo');
        $client->logo_path = Client::mediaRouteUrl($media);
        $client->saveQuietly();
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $slugBase = Str::slug($source);
        $slug = $slugBase;
        $counter = 1;

        while (Client::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatClientForForm(Client $item): array
    {
        return [
            'id'              => $item->id,
            'user_id'         => $item->user_id,
            'name'            => $item->name,
            'slug'            => $item->slug,
            'display_slug'     => $item->localizedDisplayValue('slug'),
            // "image" kept for list pages, "logo" is what the form / view modal read
            'image'           => $item->logo_url,
            'logo'            => $item->logo_url,
            'website_url'     => $item->website_url,
            'industry'        => $item->industry,
            'testimonial'     => $item->testimonial,
            'person_name'     => $item->person_name,
            'person_role'     => $item->person_role,
            'rating'          => $item->rating,
            'status'          => $item->status ?? 'draft',
            'published_at'    => $item->published_at?->timezone(Setting::timezone())->format('Y-m-d\\TH:i') ?? '',
            'status_checking' => $item->status_checking ?? 'active',
            'created_at'      => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at'      => $item->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }
}
