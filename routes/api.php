<?php

// use App\Http\Controllers\Api\AuthController;
// use App\Http\Controllers\Api\CategoryController;
// use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;


// Authentication Routes Start
// Route::post('/register', [AuthController::class, 'register']);
// Route::post('/login', [AuthController::class, 'login']);
// Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
// Route::post('/reset-password', [AuthController::class, 'resetPassword']);
// Route::post('/google', [AuthController::class, 'googleLogin']);
// Route::post('/facebook', [AuthController::class, 'facebookLogin']);
// Authentication Routes End


Route::middleware('auth:sanctum')->group(function () {

    // Category Management
    // Route::resource('api-users', UserController::class);
    // Category Management
    // Route::resource('api-categories', CategoryController::class);


    //  logout
    // Route::post('/auth/logout', [AuthController::class, 'logout']);
});
