<?php

namespace App\Providers;

use App\Models\Brand;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleModel;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Prefetching every lazy route chunk after load creates ~90 extra
        // requests and blocks the main thread on first paint. Load route
        // chunks on demand instead so initial page performance stays high.
        Vite::usePrefetchStrategy(null);

        if ($this->shouldForceHttps()) {
            URL::forceScheme('https');
        }

        Relation::enforceMorphMap([
            'user' => User::class,
            'brand' => Brand::class,
            'role' => \App\Models\Role::class,
            'permission' => \App\Models\Permission::class,
            'category' => \App\Models\Category::class,
            'client' => \App\Models\Client::class,
            'team' => \App\Models\Team::class,
            'service' => Service::class,
            'vehicle_model' => VehicleModel::class,
            'vehicle' => \App\Models\Vehicle::class,
            'gallery' => \App\Models\Gallery::class,
            'purchase' => \App\Models\Purchase::class,
            'sale' => \App\Models\Sale::class,
            'booking' => \App\Models\Booking::class,
            'expense' => \App\Models\Expense::class,
        ]);

        Gate::before(function ($user, ?string $ability = null) {
            return $user instanceof User && $user->isSuperAdmin() ? true : null;
        });

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            return url(route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));
        });
    }

    private function shouldForceHttps(): bool
    {
        if (filter_var(config('app.force_https'), FILTER_VALIDATE_BOOL)) {
            return true;
        }

        return str_starts_with((string) config('app.url'), 'https://');
    }
}
