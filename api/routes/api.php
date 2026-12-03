<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Public\AdmissionEnquiryController;
use App\Http\Controllers\Api\V1\Public\ContactMessageController;
use App\Http\Controllers\Api\V1\Public\GalleryController;
use App\Http\Controllers\Api\V1\Public\NoticeController;
use App\Http\Controllers\Api\V1\Public\TeacherController;
use App\Http\Middleware\EnsureAccountIsUsable;
use Illuminate\Support\Facades\Route;

// All routes here are served under /api/v1 (see bootstrap/app.php).

Route::get('/health', fn () => ['status' => 'ok']);

// Public website data (no log-in), 60 requests a minute per IP (limiter in AppServiceProvider).
Route::middleware('throttle:public-read')->group(function () {
    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::get('/notices/{notice}', [NoticeController::class, 'show'])->whereNumber('notice')->name('notices.show');
    Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
});

// Public website forms, 5 posts per 10 minutes per IP (both forms together).
Route::middleware('throttle:public-forms')->group(function () {
    Route::post('/admission-enquiries', [AdmissionEnquiryController::class, 'store'])->name('admission-enquiries.store');
    Route::post('/contact-messages', [ContactMessageController::class, 'store'])->name('contact-messages.store');
});

Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

// Every signed-in route goes in this group: EnsureAccountIsUsable blocks disabled accounts
// and, until the password is changed, everything except me / logout / password.
Route::middleware(['auth:sanctum', EnsureAccountIsUsable::class])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::post('/auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
});
