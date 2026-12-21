<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\Locales;
use App\Support\Permissions;
use App\Support\Translation\DatabaseContentTranslator;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;
use Spatie\Permission\PermissionRegistrar;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function rootView(Request $request): string
    {
        return $this->isPublicSite($request) ? 'public-site' : 'app';
    }

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            // Load roles/permissions from the authenticated user's current
            // database connection so multi-school/tenant setups stay in sync.
            $user->loadMissing(['role']);
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        }

        $isPublicSite = $this->isPublicSite($request);

        return [
            ...parent::share($request),
            'isPublicSite' => $isPublicSite,
            'showroom' => fn () => Setting::showroomDetails(),
            'timezone' => fn () => Setting::timezone(),
            'institution' => $isPublicSite ? (object) [] : null,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'user_type' => $user->user_type,
                    'role_name' => app(DatabaseContentTranslator::class)->translateForLocale(
                        $user->role?->name ?? $user->getRoleNames()->first(),
                        app()->getLocale()
                    ),
                    'email_verified_at' => $user->email_verified_at,
                ] : null,
                'permissions' => $user
                    ? ($user->isSuperAdmin()
                        ? Permissions::all()
                        : $user->getAllPermissions()
                            ->pluck('name')
                            ->reject(fn ($name) => str_contains($name, 'activity'))
                            ->values()
                            ->all())
                    : [],
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'is_superadmin' => $user?->isSuperAdmin() ?? false,
            ],
            'locale' => app()->getLocale(),
            'dir' => Locales::direction(),
            'locales' => Locales::options(),
            'translations' => trans('ui'),
            'canLogin' => fn () => Route::has('login'),
            'canRegister' => fn () => Route::has('register'),
            'laravelVersion' => fn () => Application::VERSION,
            'phpVersion' => fn () => PHP_VERSION,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'danger' => fn () => $request->session()->get('danger'),
                'error' => fn () => $request->session()->get('error'),
                'print_sale_id' => fn () => $request->session()->get('print_sale_id'),
                'payment_receipt_url' => fn () => $request->session()->get('payment_receipt_url'),
            ],
            'recaptcha_site_key' => env('GOOGLE_RECAPTCHA_KEY'),
        ];
    }

    protected function isPublicSite(Request $request): bool
    {
        $name = $request->route()?->getName();

        return is_string($name) && str_starts_with($name, 'publicSite.');
    }
}
