<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Middleware\EnsureAccountIsUsable;
use Illuminate\Support\Facades\Route;

// All routes here are served under /api/v1 (see bootstrap/app.php).

Route::get('/health', fn () => ['status' => 'ok']);

Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

// Every signed-in route goes in this group: EnsureAccountIsUsable blocks disabled accounts
// and, until the password is changed, everything except me / logout / password.
Route::middleware(['auth:sanctum', EnsureAccountIsUsable::class])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::post('/auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
});
