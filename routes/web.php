<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web & Authentication Routes
|--------------------------------------------------------------------------
*/

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Session Actions
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/api/v1/auth/user', [AuthController::class, 'currentUser'])->middleware('auth');

// Protected CRM Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('app');
    });

    // SPA fallback route
    Route::fallback(function () {
        return view('app');
    });
});
