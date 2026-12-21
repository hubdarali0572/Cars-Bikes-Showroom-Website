<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Support\Permissions;
use App\Support\OwnerScope;
use App\Support\Translation\DatabaseContentTranslator;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_USER, only: ['index', 'show']),
            new Middleware('permission:'.Permissions::CREATE_USER, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::EDIT_USER, only: ['edit', 'update']),
            new Middleware('permission:'.Permissions::DELETE_USER, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_USER);

        return Inertia::render('Users/Index', $this->indexProps($request));
    }

    public function create(Request $request)
    {
        $this->authorize(Permissions::CREATE_USER);

        return $this->index($request);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_USER);

        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|confirmed|min:6',
            'role_id' => 'required|exists:roles,id',
            'image' => 'nullable|image',
        ]);

        $role = $this->resolveAssignableRole($request->role_id);

        $user = new User;
        $user->name = $request->name;
        $user->created_by = auth()->id();
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->user_type = 'user';
        $user->role_id = $role->id;
        if ($request->has('status_checking')) {
            $user->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        }
        $user->save();
        $user->syncAssignedRole($role);

        if ($request->hasFile('image')) {
            $user->addMediaFromRequest('image')->toMediaCollection('images');
        }

        return redirect()->route('users.index')->with('success', __('ui.flash.user_created'));
    }

    public function show(Request $request, string $id)
    {
        $this->authorize(Permissions::SHOW_USER);

        return $this->edit($request, $id);
    }

    public function edit(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_USER);
        $this->authorize(Permissions::VIEW_USER);

        $user = OwnerScope::apply(User::query(), 'created_by')->with(['role', 'media'])->findOrFail($id);

        abort_if($user->isSuperAdmin(), 403);

        return Inertia::render('Users/Index', array_merge($this->indexProps($request), [
            'editingUser' => $this->formatUserForForm($user),
        ]));
    }

    public function update(Request $request, string $id)
    {
        $this->authorize(Permissions::EDIT_USER);

        $user = OwnerScope::apply(User::query(), 'created_by')->findOrFail($id);

        abort_if($user->isSuperAdmin(), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|confirmed|min:6',
            'role_id' => 'required|exists:roles,id',
            'image' => 'nullable|image',
        ]);

        $role = $this->resolveAssignableRole($request->role_id);

        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($request->has('status_checking')) {
            $user->status_checking = ($request->boolean('status_checking') || in_array($request->status_checking, ['on', 'active', '1', 1, true, 'true'], true)) ? 'active' : 'inactive';
        }

        $user->save();
        $user->syncAssignedRole($role);

        if ($request->hasFile('image')) {
            $user->clearMediaCollection('images');
            $user->addMediaFromRequest('image')->toMediaCollection('images');
        }

        return redirect()
            ->route('users.index')
            ->with('success', __('ui.flash.user_updated'));
    }

    public function destroy(string $id)
    {
        $this->authorize(Permissions::DELETE_USER);

        $user = OwnerScope::apply(User::query(), 'created_by')->findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('danger', __('ui.flash.cannot_delete_self'));
        }

        if ($user->isSuperAdmin()) {
            return back()->with('danger', __('ui.flash.cannot_delete_superadmin'));
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('danger', __('ui.flash.user_deleted'));
    }

    private function indexProps(?Request $request = null): array
    {
        $users = OwnerScope::apply(User::query(), 'created_by')->whereHas('role', function ($query) {
            $query->whereRaw('LOWER(name) != ?', [Permissions::SUPERADMIN_ROLE]);
        })
            ->when($request?->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $search = '%'.$request->input('search').'%';
                $query->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search);
            }))
            ->with(['role', 'media'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'display_name' => app(DatabaseContentTranslator::class)->translateForLocale(
                    $user->name,
                    app()->getLocale()
                ),
                'email' => $user->email,
                'role_id' => $user->role_id,
                'role' => $user->role ? [
                    'id' => $user->role->id,
                    'name' => app(DatabaseContentTranslator::class)->translateForLocale(
                        $user->role->name,
                        app()->getLocale()
                    ),
                ] : null,
                'profile_image' => $user->profile_image_url,
                'status_checking' => $user->status_checking ?? 'active',
            ]);

        $props = [
            'users' => $users,
            'roles' => [],
            'editingUser' => null,
            'filters' => [
                'search' => $request?->input('search', '') ?? '',
            ],
        ];

        if (
            auth()->user()?->can(Permissions::CREATE_USER)
            || auth()->user()?->can(Permissions::EDIT_USER)
        ) {
            $props['roles'] = $this->assignableRoles();
        }

        return $props;
    }

    private function formatUserForForm(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'profile_image' => $user->profile_image_url,
            'status_checking' => $user->status_checking ?? 'active',
        ];
    }

    private function assignableRoles()
    {
        return Role::whereRaw('LOWER(name) != ?', [Permissions::SUPERADMIN_ROLE])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => app(DatabaseContentTranslator::class)->translateForLocale(
                    $role->name,
                    app()->getLocale()
                ),
            ]);
    }

    private function resolveAssignableRole(int $roleId): Role
    {
        $role = Role::findOrFail($roleId);

        abort_if(Permissions::isSuperAdminRole($role->name), 403);

        return $role;
    }
}
