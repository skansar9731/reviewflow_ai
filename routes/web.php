<?php

use App\Http\Controllers\Admin\AdminAiSettingsController;
use App\Http\Controllers\Admin\AdminAppDownloadsController;
use App\Http\Controllers\AppDownloadsController;
use App\Http\Controllers\Admin\AdminBillingController;
use App\Http\Controllers\Admin\AdminBusinessController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminGstSettingsController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\AdminSubscriptionPlanController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessQrController;
use App\Http\Controllers\BusinessSettingController;
use App\Http\Controllers\CustomerInvoiceController;
use App\Http\Controllers\CustomerSubscriptionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleReviewReplyController;
use App\Http\Controllers\GoogleReviewsController;
use App\Http\Controllers\PublicReviewController;
use App\Http\Controllers\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/.well-known/assetlinks.json', function (\App\Services\AppDownloadService $downloads) {
    return response()->json($downloads->digitalAssetLinksPayload());
})->name('well-known.assetlinks');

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

Route::post('/webhooks/razorpay', RazorpayWebhookController::class)
    ->name('webhooks.razorpay');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/subscription', [CustomerSubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/checkout', [CustomerSubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::post('/subscription/verify', [CustomerSubscriptionController::class, 'verify'])->name('subscription.verify');
    Route::post('/subscription/fail', [CustomerSubscriptionController::class, 'fail'])->name('subscription.fail');
    Route::get('/subscription/status/{payment}', [CustomerSubscriptionController::class, 'status'])->name('subscription.status');

    Route::get('/my-invoices', [CustomerInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/my-invoices/{invoice}/pdf', [CustomerInvoiceController::class, 'viewPdf'])->name('invoices.pdf');
    Route::get('/my-invoices/{invoice}/download', [CustomerInvoiceController::class, 'downloadPdf'])->name('invoices.download');

    Route::get('/google-reviews', [GoogleReviewsController::class, 'index'])->name('google-reviews.index');
    Route::get('/app-downloads', [AppDownloadsController::class, 'index'])->name('downloads.index');
    Route::get('/app-downloads/android', [AppDownloadsController::class, 'downloadAndroid'])->name('downloads.android');
    Route::get('/google-reviews/oauth/callback', [GoogleReviewsController::class, 'callback'])->name('google-reviews.callback');
    Route::post('/google-reviews/{business}/connect', [GoogleReviewsController::class, 'connect'])->name('google-reviews.connect');
    Route::post('/google-reviews/{business}/location', [GoogleReviewsController::class, 'selectLocation'])->name('google-reviews.location');
    Route::post('/google-reviews/{business}/sync', [GoogleReviewsController::class, 'sync'])->name('google-reviews.sync');
    Route::post('/google-reviews/{business}/disconnect', [GoogleReviewsController::class, 'disconnect'])->name('google-reviews.disconnect');
    Route::post('/google-reviews/{business}/reviews/{review}/reply/generate', [GoogleReviewReplyController::class, 'generate'])->name('google-reviews.replies.generate');
    Route::post('/google-reviews/{business}/reviews/{review}/reply/draft', [GoogleReviewReplyController::class, 'saveDraft'])->name('google-reviews.replies.draft');
    Route::post('/google-reviews/{business}/reviews/{review}/reply/approve', [GoogleReviewReplyController::class, 'approve'])->name('google-reviews.replies.approve');
    Route::post('/google-reviews/{business}/reviews/{review}/reply/publish', [GoogleReviewReplyController::class, 'publish'])->name('google-reviews.replies.publish');

    Route::middleware('subscribed')->group(function (): void {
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

        Route::get('/plans', [AdminSubscriptionPlanController::class, 'index'])->name('plans.index');
        Route::put('/plans/{plan}', [AdminSubscriptionPlanController::class, 'update'])->name('plans.update');
        Route::patch('/plans/{plan}/toggle', [AdminSubscriptionPlanController::class, 'toggle'])->name('plans.toggle');

        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions/assign', [AdminSubscriptionController::class, 'assign'])->name('subscriptions.assign');
        Route::get('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{subscription}/change-plan', [AdminSubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
        Route::post('/subscriptions/{subscription}/renew', [AdminSubscriptionController::class, 'renew'])->name('subscriptions.renew');
        Route::post('/subscriptions/{subscription}/extend', [AdminSubscriptionController::class, 'extend'])->name('subscriptions.extend');
        Route::post('/subscriptions/{subscription}/payment', [AdminSubscriptionController::class, 'recordPayment'])->name('subscriptions.payment');
        Route::post('/subscriptions/{subscription}/cancel', [AdminSubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('/subscriptions/payments/{payment}/retry-invoice', [AdminSubscriptionController::class, 'retryInvoice'])->name('subscriptions.payment.retry-invoice');

        Route::get('/downloads', AdminAppDownloadsController::class)->name('downloads.index');
        Route::get('/downloads/android', [AdminAppDownloadsController::class, 'downloadAndroid'])->name('downloads.android');

        Route::get('/settings/business-gst', [AdminGstSettingsController::class, 'edit'])->name('settings.gst.edit');
        Route::put('/settings/business-gst', [AdminGstSettingsController::class, 'update'])->name('settings.gst.update');

        Route::get('/ai-settings', [AdminAiSettingsController::class, 'index'])->name('ai-settings.index');
        Route::put('/ai-settings', [AdminAiSettingsController::class, 'updateSettings'])->name('ai-settings.update');
        Route::post('/ai-settings/models', [AdminAiSettingsController::class, 'storeModel'])->name('ai-settings.models.store');
        Route::post('/ai-settings/models/{aiModel}/test', [AdminAiSettingsController::class, 'testModel'])->name('ai-settings.models.test');
        Route::post('/ai-settings/models/{aiModel}/activate', [AdminAiSettingsController::class, 'activateModel'])->name('ai-settings.models.activate');
        Route::post('/ai-settings/models/{aiModel}/deactivate', [AdminAiSettingsController::class, 'deactivateModel'])->name('ai-settings.models.deactivate');
        Route::post('/ai-settings/logs/prune', [AdminAiSettingsController::class, 'pruneLogs'])->name('ai-settings.logs.prune');

        Route::get('/billing', [AdminBillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/{invoice}', [AdminBillingController::class, 'show'])->name('billing.show');
        Route::get('/billing/{invoice}/pdf', [AdminBillingController::class, 'viewPdf'])->name('billing.pdf');
        Route::get('/billing/{invoice}/download', [AdminBillingController::class, 'downloadPdf'])->name('billing.download');
    });
