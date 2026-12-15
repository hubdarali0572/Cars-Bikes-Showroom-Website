<?php

use App\Http\Controllers\PublicSite\PublicSitePageController;
use App\Http\Controllers\PublicSite\PublicSiteRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, '__invoke'])
    ->name('sitemap');

Route::controller(PublicSitePageController::class)->group(function () {
    // Home route
    Route::get('/', 'home')->name('publicSite.home');
    // vehicle route
    Route::get('/vehicle', 'vehicle')->name('publicSite.vehicles');
   Route::get('/client', 'client')->name('publicSite.clients');
   Route::get('/team', 'team')->name('publicSite.Teams');
    Route::get('/about', 'about')->name('publicSite.about');
    Route::get('/academics', 'academics')->name('publicSite.academics');
    Route::get('/admissions', 'admissions')->name('publicSite.admissions');
    Route::get('/campus-life', 'campus')->name('publicSite.campus');
    Route::get('/news', 'news')->name('publicSite.news');
    Route::get('/contact', 'contact')->name('publicSite.contact');
    Route::post('/contact', 'contactSubmit')->name('publicSite.contact.submit');
});

Route::controller(PublicSiteRecordController::class)->group(function () {
    Route::get('/category/{type}/{slug}', 'category')->name('publicSite.category');
    Route::get('/blogs/{slug}', 'blog')->name('publicSite.blog');
    Route::get('/news/{slug}', 'redirectLegacyBlog')->name('publicSite.blog.legacy');
    Route::get('/service/{slug}', 'service')->name('publicSite.service');
    Route::get('/client/{slug}', 'client')->name('publicSite.client');
    Route::get('/team/{slug}', 'team')->name('publicSite.team');
    Route::get('/{page}', 'legal')->whereIn('page', [
        'privacy-policy',
        'terms-and-conditions',
        'accessibility',
    ])->name('publicSite.legal');
});
