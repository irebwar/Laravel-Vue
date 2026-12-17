<?php

use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\PostController as AdminPostController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicPostController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

// Public content endpoints
Route::prefix('public')
    ->middleware('throttle:public-api')
    ->group(function (): void {
        Route::get('/posts', [PublicPostController::class, 'index'])->name('api.public.posts.index');
        Route::get('/posts/{post:slug}', [PublicPostController::class, 'show'])->name('api.public.posts.show');
        Route::get('/categories', [PublicPostController::class, 'categories'])->name('api.public.categories.index');
    });

// Session authentication endpoints
Route::prefix('auth')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.auth.login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
});

// Protected admin dashboard endpoints
Route::prefix('admin')
    ->middleware(['auth', 'throttle:admin-api', EnsureUserIsAdmin::class])
    ->group(function (): void {
        Route::get('/stats', AdminDashboardController::class)->name('api.admin.stats');

        Route::apiResource('posts', AdminPostController::class)
            ->except(['show'])
            ->names('api.admin.posts');

        Route::apiResource('categories', AdminCategoryController::class)
            ->except(['show'])
            ->names('api.admin.categories');
    });
