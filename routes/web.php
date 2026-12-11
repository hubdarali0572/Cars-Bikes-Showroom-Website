<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacebookAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TranslationController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;


require __DIR__ . '/public-site.php';

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

// Clear Cache Route
Route::get('/clearCache', function () {
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('config:cache');
    Artisan::call('optimize:clear');
    return 'Configuration cache cleared and re-cached successfully.';
});

// Google & Facebook Login (auth group ke BAHAR)
Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
});
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
Route::get('/auth/facebook/redirect', [FacebookAuthController::class, 'redirect'])->name('facebook.redirect');
Route::get('/auth/facebook/callback', [FacebookAuthController::class, 'callback'])->name('facebook.callback');


// OTHER ROUTES
Route::middleware('auth')->group(function () {
    Route::get('/translations', [TranslationController::class, 'index'])->name('translations.index');
    Route::put('/translations', [TranslationController::class, 'update'])->name('translations.update');

    Route::get('/media/{media}/{conversion?}', [MediaController::class, 'show'])
        ->name('media.show');

    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');

    // User & Role Management
    Route::resource('users', \App\Http\Controllers\UserController::class);
    Route::resource('roles', \App\Http\Controllers\RoleController::class);
    // Category Management
    Route::resource('categories', \App\Http\Controllers\CategoryController::class);
    // Brand Management
    Route::resource('brands', \App\Http\Controllers\BrandController::class);
    // Vehicle Model Management
    Route::resource('vehicle_models', \App\Http\Controllers\VehicleModelController::class);
    // Vehicle Management
    Route::resource('vehicles', \App\Http\Controllers\VehicleController::class);
    // Service Management
    Route::resource('services', \App\Http\Controllers\ServiceController::class);
    // Gallery Management
    Route::resource('galleries', \App\Http\Controllers\GalleryController::class);
    // Client Management
    Route::resource('clients', \App\Http\Controllers\ClientController::class);
    // team Management
    Route::resource('teams', \App\Http\Controllers\TeamController::class);
    // FAQ Management
    Route::resource('faqs', \App\Http\Controllers\FaqController::class);

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show'])->name('activity.show');
    Route::delete('/activity-logs/{id}', [ActivityLogController::class, 'destroy'])->name('activity.destroy');
    Route::delete('/activity-logs-clear', [ActivityLogController::class, 'clearAll'])->name('activity.clear');
    Route::get('/api/activities/{module}/{id}', [ActivityLogController::class, 'getLogs']);

    // 404 Logs
    Route::get('/not-found-logs', [\App\Http\Controllers\NotFoundLogController::class, 'index'])->name('not-found-logs.index');
    Route::delete('/not-found-logs-clear', [\App\Http\Controllers\NotFoundLogController::class, 'clearAll'])->name('not-found-logs.clear');
    Route::get('/not-found-logs/{notFoundLog}', [\App\Http\Controllers\NotFoundLogController::class, 'show'])->name('not-found-logs.show');
    Route::delete('/not-found-logs/{notFoundLog}', [\App\Http\Controllers\NotFoundLogController::class, 'destroy'])->name('not-found-logs.destroy');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

// Catch every unmatched URL so it can be recorded before showing the 404 page.
Route::fallback([\App\Http\Controllers\NotFoundLogController::class, 'fallback'])->name('not-found');
