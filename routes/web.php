<?php

use App\Http\Controllers\Admin\AdminBusinessController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessQrController;
use App\Http\Controllers\BusinessSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/r/{businessSlug}', [PublicReviewController::class, 'show'])
    ->name('public.review.show');
Route::post('/r/{businessSlug}/continue', [PublicReviewController::class, 'continue'])
    ->middleware('throttle:30,1')
    ->name('public.review.continue');
Route::get('/r/{businessSlug}/draft', [PublicReviewController::class, 'draft'])
    ->name('public.review.draft');
Route::post('/r/{businessSlug}/regenerate', [PublicReviewController::class, 'regenerate'])
    ->middleware('throttle:10,1')
    ->name('public.review.regenerate');
Route::post('/r/{businessSlug}/handoff', [PublicReviewController::class, 'handoff'])
    ->middleware('throttle:30,1')
    ->name('public.review.handoff');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('businesses', BusinessController::class);
    Route::patch('/businesses/{business}/settings', [BusinessSettingController::class, 'update'])
        ->name('businesses.settings.update');

    Route::get('/businesses/{business}/qr', [BusinessQrController::class, 'show'])
        ->name('businesses.qr.show');
    Route::get('/businesses/{business}/qr/download/{format}', [BusinessQrController::class, 'download'])
        ->whereIn('format', ['png', 'svg'])
        ->name('businesses.qr.download');
    Route::get('/businesses/{business}/qr/print', [BusinessQrController::class, 'print'])
        ->name('businesses.qr.print');
});

Route::middleware(['auth', 'super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/businesses', [AdminBusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [AdminBusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [AdminBusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{business}', [AdminBusinessController::class, 'show'])->name('businesses.show');
        Route::get('/businesses/{business}/edit', [AdminBusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{business}', [AdminBusinessController::class, 'update'])->name('businesses.update');
        Route::patch('/businesses/{business}/status', [AdminBusinessController::class, 'toggleStatus'])->name('businesses.status');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    });
