<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\SystemUtilityController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AcquisitionController;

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
            
            Route::middleware('permission:settings.manage,audit_logs.view')->group(function () {
    Route::get('system-utilities', [SystemUtilityController::class, 'index'])
        ->name('system-utilities.index');
});

Route::middleware('permission:settings.manage')->group(function () {
    Route::put('system-utilities/settings', [SystemUtilityController::class, 'updateSettings'])
        ->name('system-utilities.settings.update');
});

Route::get('/reports', [ReportController::class, 'index'])
    ->middleware('permission:reports.view')
    ->name('reports.index');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

            Route::middleware('permission:books.manage')->group(function () {
    Route::get('acquisitions', [AcquisitionController::class, 'index'])->name('acquisitions.index');
    Route::post('acquisitions', [AcquisitionController::class, 'store'])->name('acquisitions.store');
    Route::delete('acquisitions/{acquisition}', [AcquisitionController::class, 'destroy'])->name('acquisitions.destroy');
});

            Route::middleware('permission:lookups.manage')->group(function () {
    Route::resource('suppliers', SupplierController::class)->except(['create', 'show']);
    Route::patch('suppliers/{id}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore');
});

        Route::middleware('permission:lookups.manage')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['create', 'show']);
            Route::patch('categories/{id}/restore', [CategoryController::class, 'restore'])->name('categories.restore');

            Route::resource('authors', AuthorController::class)->except(['create', 'show']);
            Route::patch('authors/{id}/restore', [AuthorController::class, 'restore'])->name('authors.restore');

            Route::resource('publishers', PublisherController::class)->except(['create', 'show']);
            Route::patch('publishers/{id}/restore', [PublisherController::class, 'restore'])->name('publishers.restore');
        });

        Route::middleware('permission:roles.manage')->group(function () {
    Route::get('roles', [RoleManagementController::class, 'index'])->name('roles.index');
    Route::post('roles', [RoleManagementController::class, 'store'])->name('roles.store');
    Route::put('roles/{role}', [RoleManagementController::class, 'update'])->name('roles.update');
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

        Route::middleware('permission:borrowers.view')->group(function () {
            Route::get('borrowers', [BorrowerController::class, 'index'])->name('borrowers.index');
        });

        Route::middleware('permission:borrowers.manage')->group(function () {
            Route::get('borrowers/create', [BorrowerController::class, 'create'])->name('borrowers.create');
            Route::post('borrowers', [BorrowerController::class, 'store'])->name('borrowers.store');
            Route::get('borrowers/{borrower}/edit', [BorrowerController::class, 'edit'])->name('borrowers.edit');
            Route::put('borrowers/{borrower}', [BorrowerController::class, 'update'])->name('borrowers.update');
            Route::delete('borrowers/{borrower}', [BorrowerController::class, 'destroy'])->name('borrowers.destroy');
            Route::patch('borrowers/{id}/restore', [BorrowerController::class, 'restore'])->name('borrowers.restore');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('users', UserManagementController::class)
                ->except(['show'])
                ->parameters(['users' => 'user']);
            Route::patch('users/{id}/restore', [UserManagementController::class, 'restore'])->name('users.restore');
        });

        Route::middleware(['auth'])->prefix('transactions')->name('transactions.')->group(function () {
            Route::get('/', [TransactionController::class, 'index'])->name('index');
            Route::get('/borrow', [TransactionController::class, 'create'])->name('create');
            Route::post('/borrow', [TransactionController::class, 'store'])->name('store');
            Route::get('/{loan}', [TransactionController::class, 'show'])->name('show');

            Route::post('/items/{loanItem}/return', [TransactionController::class, 'returnItem'])->name('items.return');
            Route::post('/items/{loanItem}/renew', [TransactionController::class, 'renewItem'])->name('items.renew');

            Route::post('/fines/{fine}/pay', [TransactionController::class, 'payFine'])->name('fines.pay');
            Route::post('/fines/{fine}/waive', [TransactionController::class, 'waiveFine'])->name('fines.waive');
        });
    });
});