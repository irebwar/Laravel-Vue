<?php

use App\Http\Controllers\Api\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\PostController as AdminPostController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicPostController;
use App\Http\Middleware\EnsureUserCanAccessPanel;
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

// Protected management endpoints (Admin & Editor; fine-grained via Policies)
Route::prefix('admin')
    ->middleware(['auth', 'throttle:admin-api', EnsureUserCanAccessPanel::class])
    ->group(function (): void {
        Route::get('/stats', AdminDashboardController::class)->name('api.admin.stats');

        Route::apiResource('posts', AdminPostController::class)
            ->except(['show'])
            ->names('api.admin.posts');

        Route::apiResource('categories', AdminCategoryController::class)
            ->except(['show'])
            ->names('api.admin.categories');

        Route::get('/users', [AdminUserController::class, 'index'])->name('api.admin.users.index');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('api.admin.users.update-role');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('api.admin.users.destroy');

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('api.admin.audit-logs.index');
    });
