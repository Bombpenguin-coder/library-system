<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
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

        // Static /books/create MUST be registered before wildcard /books/{book}
        Route::middleware('permission:books.manage')->group(function () {
            Route::get('books/create', [BookController::class, 'create'])->name('books.create');
            Route::post('books', [BookController::class, 'store'])->name('books.store');
            Route::get('books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
            Route::put('books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::delete('books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
            Route::patch('books/{id}/restore', [BookController::class, 'restore'])->name('books.restore');
        });

        Route::middleware('permission:books.view')->group(function () {
            Route::get('books', [BookController::class, 'index'])->name('books.index');
            Route::get('books/{book}', [BookController::class, 'show'])->name('books.show');
            Route::get('copies', [BookCopyController::class, 'index'])->name('copies.index');
        });

        Route::middleware('permission:copies.manage')->group(function () {
            Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('books.copies.store');
            Route::get('copies/{copy}/edit', [BookCopyController::class, 'edit'])->name('copies.edit');
            Route::put('copies/{copy}', [BookCopyController::class, 'update'])->name('copies.update');
            Route::delete('copies/{copy}', [BookCopyController::class, 'destroy'])->name('copies.destroy');
            Route::patch('copies/{id}/restore', [BookCopyController::class, 'restore'])->name('copies.restore');
        });
    });
});