<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use App\Models\Team;
use App\Support\Permissions;
use App\Support\OwnerScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TeamController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:' . Permissions::VIEW_TEAM, only: ['index', 'show']),
            new Middleware('permission:' . Permissions::CREATE_TEAM, only: ['create', 'store']),
            new Middleware('permission:' . Permissions::EDIT_TEAM, only: ['edit', 'update']),
            new Middleware('permission:' . Permissions::DELETE_TEAM, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_TEAM);

        $teams = OwnerScope::apply(Team::query())->with('media')
            ->when($request->filled('name'), fn($q) => $q->where('name', 'like', "%{$request->name}%"))
            ->when($request->filled('designation'), fn($q) => $q->where('designation', 'like', "%{$request->designation}%"))
            ->when($request->filled('department'), fn($q) => $q->where('department', 'like', "%{$request->department}%"))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn($item) => $this->formatTeamForForm($item));

        return Inertia::render('Teams/Index', [
            'teams'   => $teams,
            'filters' => [
                'name'        => $request->input('name', ''),
                'designation' => $request->input('designation', ''),
                'department'  => $request->input('department', ''),
                'status'      => $request->input('status', ''),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_TEAM);

        return Inertia::render('Teams/Create');
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_TEAM);

        $this->normalizeJsonInputs($request);

        $request->validate($this->rules());

        $team = new Team();
        $team->user_id          = auth()->id();
        $team->name             = $request->name;
        $team->designation      = $request->designation;
        $team->department       = $request->department;
        $team->bio              = $request->bio;
        $team->email            = $request->email;
        $team->linkedin_url     = $request->linkedin_url;
        $team->experience_years = $request->filled('experience_years') ? (int) $request->experience_years : null;
        $team->status           = $request->input('status', 'published');
        $team->status_checking  = $request->input('status_checking', 'active');
        $team->published_at     = $team->status === 'published'
            ? now()
            : ($team->status === 'scheduled' ? Setting::localDateTime($request->input('published_at')) : null);
        $team->skills           = $this->cleanStrings($request->input('skills'));

        $team->slug = $this->uniqueSlug(
            $request->filled('slug') ? $request->slug : $request->name
        );

        $team->save();

        $this->saveMedia($request, $team);

        return redirect()->route('teams.index')->with('success', __('ui.flash.team_created'));
    }

    public function show(string $id)
    {
        $this->authorize(Permissions::SHOW_TEAM);

        return $this->edit($id);
    }

    public function edit(string $id)
    {
        $this->authorize(Permissions::EDIT_TEAM);
        $this->authorize(Permissions::VIEW_TEAM);

        $team = OwnerScope::apply(Team::query())->with('media')->findOrFail($id);

        return Inertia::render('Teams/Edit', [
            'team' => $this->formatTeamForForm($team),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_TEAM);

        $team = OwnerScope::apply(Team::query())->findOrFail($id);

        $this->normalizeJsonInputs($request);

        $request->validate($this->rules());

        $nameChanged = $request->name !== $team->name;

        $team->name             = $request->name;
        $team->designation      = $request->designation;
        $team->department       = $request->department;
        $team->bio              = $request->bio;
        $team->email            = $request->email;
        $team->linkedin_url     = $request->linkedin_url;
        $team->experience_years = $request->filled('experience_years') ? (int) $request->experience_years : null;

        if ($request->filled('status')) {
            $team->status = $request->status;
        }

        if ($team->status === 'published') {
            $team->published_at = now();
        } elseif ($team->status === 'scheduled') {
            $team->published_at = Setting::localDateTime($request->input('published_at'));
        } else {
            $team->published_at = null;
        }

        if ($request->has('status_checking')) {
            $team->status_checking = $request->input('status_checking');
        }

        // The form sends no key when the list is empty (FormData skips empty
        // arrays), so this is always overwritten. That lets the admin clear it.
        $team->skills = $this->cleanStrings($request->input('skills'));

        if ($request->filled('slug') || $nameChanged) {
            $team->slug = $this->uniqueSlug(
                $request->filled('slug') ? $request->slug : $request->name,
                $team->id
            );
        }

        $team->save();

        $this->saveMedia($request, $team, true);

        return redirect()->route('teams.index')->with('success', __('ui.flash.team_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_TEAM);

        OwnerScope::apply(Team::query())->findOrFail($id)->delete();

        return redirect()->route('teams.index')->with('danger', __('ui.flash.team_deleted'));
    }

    private function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255',
            'designation'      => 'required|string|max:255',
            'department'       => 'nullable|string|max:255',
            'bio'              => 'nullable|string',
            'email'            => 'nullable|string|max:255',
            'linkedin_url'     => 'nullable|url|max:255',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'status'           => 'nullable|in:draft,scheduled,published',
            'published_at'     => 'nullable|date|required_if:status,scheduled',
            'status_checking'  => 'nullable|in:active,inactive',
            'skills'           => 'nullable|array',
            'skills.*'         => 'nullable|string|max:255',
            'photo'            => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,bmp,svg,ico,avif,tif,tiff',
        ];
    }

    private function saveMedia(Request $request, Team $team, bool $replace = false): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        if ($replace) {
            $team->clearMediaCollection('photo');
        }

        $media = $team->addMediaFromRequest('photo')->toMediaCollection('photo');
        $team->photo_path = Team::mediaRouteUrl($media);
        $team->saveQuietly();
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $slugBase = Str::slug($source);
        $slug = $slugBase;
        $counter = 1;

        while (Team::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = "{$slugBase}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatTeamForForm(Team $item): array
    {
        return [
            'id'               => $item->id,
            'user_id'          => $item->user_id,
            'name'             => $item->name,
            'slug'             => $item->slug,
            'display_slug'     => $item->localizedDisplayValue('slug'),
            'designation'      => $item->designation,
            'department'       => $item->department,
            // "image" kept for list pages, "photo" is what the form / view modal read
            'image'            => $item->photo_url,
            'photo'            => $item->photo_url,
            'bio'              => $item->bio,
            'email'            => $item->email,
            'linkedin_url'     => $item->linkedin_url,
            'experience_years' => $item->experience_years,
            'skills'           => $item->skills ?? [],
            'status'           => in_array($item->status, ['draft', 'scheduled', 'published'], true)
                ? $item->status
                : ($item->status === 'inactive' ? 'draft' : 'published'),
            'published_at'     => $item->published_at?->timezone(Setting::timezone())->format('Y-m-d\\TH:i') ?? '',
            'status_checking'  => $item->status_checking ?? (in_array($item->status, ['inactive', 'draft'], true) ? 'inactive' : 'active'),
            'created_at'       => $item->created_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
            'updated_at'       => $item->updated_at?->timezone(Setting::timezone())->format('Y-m-d H:i') ?? '',
        ];
    }

    /**
     * Allow the JSON fields to arrive either as arrays or as JSON strings.
     */
    private function normalizeJsonInputs(Request $request): void
    {
        foreach (['skills'] as $key) {
            if (! $request->has($key)) {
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
        if (! is_array($items)) {
            return null;
        }

        $clean = array_values(array_filter(
            array_map(fn($item) => is_string($item) ? trim($item) : '', $items),
            fn($item) => $item !== '',
        ));

        return $clean === [] ? null : $clean;
    }
}
