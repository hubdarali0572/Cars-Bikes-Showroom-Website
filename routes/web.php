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
Route::get('/media/{media}/{conversion?}', [MediaController::class, 'show'])
    ->name('media.show');

Route::middleware('auth')->group(function () {
    Route::get('/translations', [TranslationController::class, 'index'])->name('translations.index');
    Route::put('/translations', [TranslationController::class, 'update'])->name('translations.update');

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
    Route::get('/vehicles/{vehicle}/documents', [\App\Http\Controllers\VehicleDocumentController::class, 'index'])->name('vehicles.documents.index');
    Route::post('/vehicles/{vehicle}/documents', [\App\Http\Controllers\VehicleDocumentController::class, 'store'])->name('vehicles.documents.store');
    Route::get('/vehicles/{vehicle}/documents/{document}/download', [\App\Http\Controllers\VehicleDocumentController::class, 'download'])->name('vehicles.documents.download');
    Route::delete('/vehicles/{vehicle}/documents/{document}', [\App\Http\Controllers\VehicleDocumentController::class, 'destroy'])->name('vehicles.documents.destroy');
    // Customer and supplier records share one party table.
    Route::resource('parties', \App\Http\Controllers\PartyController::class);
    Route::get('/parties/{party}/ledger', [\App\Http\Controllers\PartyController::class, 'ledger'])->name('parties.ledger');
    // Purchase invoices and their payments share the central payment ledger.
    Route::get('/purchases', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [\App\Http\Controllers\PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/purchases/{purchase}/invoice', [\App\Http\Controllers\PurchaseController::class, 'invoice'])->name('purchases.invoice');
    Route::post('/purchases/{purchase}/cancel', [\App\Http\Controllers\PurchaseController::class, 'cancel'])->name('purchases.cancel');
    Route::post('/purchases/{purchase}/payments', [\App\Http\Controllers\PurchaseController::class, 'recordPayment'])->name('purchases.payments.store');
    Route::get('/purchases/{purchase}/attachment', [\App\Http\Controllers\PurchaseController::class, 'downloadAttachment'])->name('purchases.attachment');
    Route::get('/purchase-payments/{payment}/receipt', [\App\Http\Controllers\PurchaseController::class, 'paymentReceipt'])->name('purchases.payments.receipt');
    // Sale invoices, payment receipts, and audited cancellation refunds.
    Route::get('/sales', [\App\Http\Controllers\SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [\App\Http\Controllers\SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [\App\Http\Controllers\SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{sale}', [\App\Http\Controllers\SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/delivery-note', [\App\Http\Controllers\SaleController::class, 'deliveryNote'])->name('sales.delivery-note');
    Route::post('/sales/{sale}/payments', [\App\Http\Controllers\SaleController::class, 'recordPayment'])->name('sales.payments.store');
    Route::post('/sales/{sale}/cancel', [\App\Http\Controllers\SaleController::class, 'cancel'])->name('sales.cancel');
    Route::post('/sales/{sale}/refunds', [\App\Http\Controllers\SaleController::class, 'issueRefund'])->name('sales.refunds.store');
    Route::post('/sales/{sale}/receipt/verify', [\App\Http\Controllers\SaleController::class, 'verifyReceiptPassword'])->name('sales.receipt.verify');
    Route::get('/sales/{sale}/receipt', [\App\Http\Controllers\SaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('/sale-payments/{payment}/receipt', [\App\Http\Controllers\SaleController::class, 'paymentReceipt'])->name('sales.payments.receipt');
    // Vehicle bookings use the shared payment ledger for token receipts and refunds.
    Route::get('/bookings', [\App\Http\Controllers\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [\App\Http\Controllers\BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [\App\Http\Controllers\BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [\App\Http\Controllers\BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/receipt', [\App\Http\Controllers\BookingController::class, 'receipt'])->name('bookings.receipt');
    Route::post('/bookings/{booking}/cancel', [\App\Http\Controllers\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/refunds', [\App\Http\Controllers\BookingController::class, 'issueRefund'])->name('bookings.refunds.store');
    Route::post('/bookings/{booking}/resolve-token', [\App\Http\Controllers\BookingController::class, 'resolveToken'])->name('bookings.resolve-token');
    // Expense categories and paid/credit expense transactions share the payment ledger.
    Route::resource('expense-categories', \App\Http\Controllers\ExpenseCategoryController::class)->except(['show']);
    Route::get('/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/report', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.report');
    Route::get('/expenses/create', [\App\Http\Controllers\ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/expenses/{expense}/payments', [\App\Http\Controllers\ExpenseController::class, 'recordPayment'])->name('expenses.payments.store');
    Route::post('/expenses/{expense}/void', [\App\Http\Controllers\ExpenseController::class, 'void'])->name('expenses.void');
    Route::get('/expenses/{expense}/voucher', [\App\Http\Controllers\ExpenseController::class, 'voucher'])->name('expenses.voucher');
    Route::get('/expenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'show'])->name('expenses.show');
    Route::get('/expenses/{expense}/attachment', [\App\Http\Controllers\ExpenseController::class, 'downloadAttachment'])->name('expenses.attachment');
    // Cash & Bank Management
    Route::get('/accounts', [\App\Http\Controllers\AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [\App\Http\Controllers\AccountController::class, 'store'])->name('accounts.store');
    Route::post('/accounts/transfers', [\App\Http\Controllers\AccountController::class, 'transfer'])->name('accounts.transfers.store');
    // Workshop Job Management (standalone module)
    Route::get('/workshop-jobs', [\App\Http\Controllers\WorkshopJobController::class, 'index'])->name('workshop-jobs.index');
    Route::post('/workshop-jobs', [\App\Http\Controllers\WorkshopJobController::class, 'store'])->name('workshop-jobs.store');
    Route::put('/workshop-jobs/{workshopJob}', [\App\Http\Controllers\WorkshopJobController::class, 'update'])->name('workshop-jobs.update');
    Route::delete('/workshop-jobs/{workshopJob}', [\App\Http\Controllers\WorkshopJobController::class, 'destroy'])->name('workshop-jobs.destroy');
    // Showroom Settings (Superadmin)
    Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
    Route::get('/payments', [\App\Http\Controllers\PaymentHistoryController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/receipt', [\App\Http\Controllers\PaymentHistoryController::class, 'receipt'])->name('payments.receipt');
    Route::post('/payments/{payment}/reverse', [\App\Http\Controllers\PaymentHistoryController::class, 'reverse'])->name('payments.reverse');
    // Centralized accounting and operational reports.
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [\App\Http\Controllers\ReportController::class, 'export'])->name('reports.export');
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
