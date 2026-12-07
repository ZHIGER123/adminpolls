<?php

use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'store'])->name('login.store');

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');
        Route::view('/', 'admin.dashboard')->name('dashboard');

        Route::middleware('can:manage-system')->get('/polls/create', [PollController::class, 'create'])->name('polls.create');

        Route::middleware('can:view-polls')->group(function (): void {
            Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
            Route::get('/polls/trash', [PollController::class, 'trash'])->name('polls.trash');
            Route::get('/polls/{poll}', [PollController::class, 'show'])->whereNumber('poll')->name('polls.show');
        });

        Route::middleware('can:manage-system')->group(function (): void {
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
            Route::get('/polls/{poll}/edit', [PollController::class, 'edit'])->whereNumber('poll')->name('polls.edit');
            Route::put('/polls/{poll}', [PollController::class, 'update'])->whereNumber('poll')->name('polls.update');
            Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->whereNumber('poll')->name('polls.destroy');
            Route::post('/polls/{poll}/duplicate', [PollController::class, 'duplicate'])->whereNumber('poll')->name('polls.duplicate');
            Route::post('/polls/{poll}/status', [PollController::class, 'status'])->whereNumber('poll')->name('polls.status');
        });
    });
});
