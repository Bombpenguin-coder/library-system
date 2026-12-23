<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublisherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('account.ready')->group(function () {
        Route::get('/change-password', [AuthController::class, 'showChangePassword'])
            ->name('password.change');
        Route::put('/change-password', [AuthController::class, 'updatePassword'])
            ->name('password.update');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::middleware('permission:lookups.manage')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['create', 'show']);
            Route::patch('categories/{id}/restore', [CategoryController::class, 'restore'])->name('categories.restore');

            Route::resource('authors', AuthorController::class)->except(['create', 'show']);
            Route::patch('authors/{id}/restore', [AuthorController::class, 'restore'])->name('authors.restore');

            Route::resource('publishers', PublisherController::class)->except(['create', 'show']);
            Route::patch('publishers/{id}/restore', [PublisherController::class, 'restore'])->name('publishers.restore');
        });
    });
});