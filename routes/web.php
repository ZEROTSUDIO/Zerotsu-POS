<?php

use App\Http\Controllers\AdminAuthController;
use App\Livewire\Admin\MenuManager;
use App\Livewire\Admin\UsersManager;
use App\Livewire\PosTerminal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('pos');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'index'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AdminAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/pos', PosTerminal::class)
    ->middleware('auth')
    ->name('pos');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.users'))->name('index');
        Route::get('/users', UsersManager::class)->name('users');
        Route::get('/menu', MenuManager::class)->name('menu');
    });

