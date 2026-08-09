<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WeddingController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware(ValidateCsrfToken::class)->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/index.php', [HomeController::class, 'index']);
    Route::get('/templates/preview.php', [HomeController::class, 'templatePreview']);
    Route::get('/install.php', [HomeController::class, 'install'])->name('install');
    Route::post('/install.php', [HomeController::class, 'install']);
    Route::get('/manifest.php', [HomeController::class, 'manifest'])->name('manifest');

    Route::get('/auth/login.php', [AuthController::class, 'login'])->name('login');
    Route::post('/auth/login.php', [AuthController::class, 'login']);
    Route::get('/auth/register.php', [AuthController::class, 'register'])->name('register');
    Route::post('/auth/register.php', [AuthController::class, 'register']);
    Route::get('/auth/forgot-password.php', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/auth/forgot-password.php', [AuthController::class, 'forgotPassword']);
    Route::get('/auth/reset-password.php', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/auth/reset-password.php', [AuthController::class, 'resetPassword']);
    Route::post('/auth/logout.php', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard/index.php', [DashboardController::class, 'index']);
    Route::get('/dashboard/billing.php', [DashboardController::class, 'billing']);
    Route::post('/dashboard/billing.php', [DashboardController::class, 'billing']);
    Route::get('/dashboard/guests.php', [DashboardController::class, 'guests']);
    Route::post('/dashboard/guests.php', [DashboardController::class, 'guests']);
    Route::get('/dashboard/payouts.php', [DashboardController::class, 'payouts']);
    Route::post('/dashboard/payouts.php', [DashboardController::class, 'payouts']);
    Route::get('/dashboard/notifications.php', [DashboardController::class, 'notifications']);
    Route::post('/dashboard/notifications.php', [DashboardController::class, 'notifications']);
    Route::get('/dashboard/responses.php', [DashboardController::class, 'responses']);
    Route::post('/dashboard/responses.php', [DashboardController::class, 'responses']);
    Route::get('/dashboard/templates.php', [DashboardController::class, 'templates']);
    Route::post('/dashboard/templates.php', [DashboardController::class, 'templates']);
    Route::get('/dashboard/templates/preview.php', [DashboardController::class, 'templatePreview']);

    Route::get('/dashboard/weddings/index.php', [WeddingController::class, 'index']);
    Route::get('/dashboard/weddings/create.php', [WeddingController::class, 'create']);
    Route::post('/dashboard/weddings/create.php', [WeddingController::class, 'create']);
    Route::get('/dashboard/weddings/edit.php', [WeddingController::class, 'edit']);
    Route::post('/dashboard/weddings/edit.php', [WeddingController::class, 'edit']);
    Route::get('/dashboard/weddings/media.php', [WeddingController::class, 'media']);
    Route::post('/dashboard/weddings/media.php', [WeddingController::class, 'media']);
    Route::get('/dashboard/weddings/share.php', [WeddingController::class, 'share']);
    Route::post('/dashboard/weddings/share.php', [WeddingController::class, 'share']);
    Route::post('/dashboard/weddings/delete.php', [WeddingController::class, 'delete']);

    Route::get('/dashboard/admin/activity-logs.php', [AdminController::class, 'activityLogs']);
    Route::get('/dashboard/admin/ads.php', [AdminController::class, 'ads']);
    Route::post('/dashboard/admin/ads.php', [AdminController::class, 'ads']);
    Route::get('/dashboard/admin/billing.php', [AdminController::class, 'billing']);
    Route::post('/dashboard/admin/billing.php', [AdminController::class, 'billing']);
    Route::get('/dashboard/admin/branding.php', [AdminController::class, 'branding']);
    Route::post('/dashboard/admin/branding.php', [AdminController::class, 'branding']);
    Route::get('/dashboard/admin/demo-accounts.php', [AdminController::class, 'demoAccounts']);
    Route::post('/dashboard/admin/demo-accounts.php', [AdminController::class, 'demoAccounts']);
    Route::get('/dashboard/admin/landing.php', [AdminController::class, 'landing']);
    Route::post('/dashboard/admin/landing.php', [AdminController::class, 'landing']);
    Route::get('/dashboard/admin/packages.php', [AdminController::class, 'packages']);
    Route::post('/dashboard/admin/packages.php', [AdminController::class, 'packages']);
    Route::get('/dashboard/admin/payouts.php', [AdminController::class, 'payouts']);
    Route::post('/dashboard/admin/payouts.php', [AdminController::class, 'payouts']);
    Route::get('/dashboard/admin/system-check.php', [AdminController::class, 'systemCheck']);
    Route::get('/dashboard/admin/components.php', [AdminController::class, 'components']);
    Route::post('/dashboard/admin/components.php', [AdminController::class, 'components']);
    Route::get('/dashboard/admin/templates.php', [AdminController::class, 'templates']);
    Route::post('/dashboard/admin/templates.php', [AdminController::class, 'templates']);
    Route::get('/dashboard/admin/template-studio.php', [AdminController::class, 'templateStudio']);
    Route::get('/dashboard/admin/template-preview.php', [AdminController::class, 'templatePreview']);
    Route::get('/dashboard/admin/themes.php', [AdminController::class, 'themes']);
    Route::post('/dashboard/admin/themes.php', [AdminController::class, 'themes']);
    Route::get('/dashboard/admin/upgrades.php', [AdminController::class, 'upgrades']);
    Route::post('/dashboard/admin/upgrades.php', [AdminController::class, 'upgrades']);
    Route::get('/dashboard/admin/users.php', [AdminController::class, 'users']);
    Route::post('/dashboard/admin/users.php', [AdminController::class, 'users']);
    Route::get('/dashboard/admin/payment-proof.php', [AdminController::class, 'paymentProof']);

    Route::get('/api/midtrans-health.php', [ApiController::class, 'midtransHealth']);
    Route::post('/api/builder-autosave.php', [ApiController::class, 'builderAutosave']);
    Route::post('/api/builder-media-upload.php', [ApiController::class, 'builderMediaUpload']);
    Route::post('/api/template-autosave.php', [ApiController::class, 'templateAutosave']);
    Route::post('/api/template-media-upload.php', [ApiController::class, 'templateMediaUpload']);
    Route::post('/api/comment.php', [ApiController::class, 'comment']);
    Route::post('/api/gift-confirmation.php', [ApiController::class, 'giftConfirmation']);
    Route::post('/api/guest-mark-sent.php', [ApiController::class, 'guestMarkSent']);
    Route::post('/api/midtrans-notification.php', [ApiController::class, 'midtransNotification']);
    Route::post('/api/iris-notification.php', [ApiController::class, 'irisNotification']);
    Route::post('/api/rsvp.php', [ApiController::class, 'rsvp']);
    Route::post('/api/share-track.php', [ApiController::class, 'shareTrack']);

    Route::get('/u.php', [WeddingController::class, 'show']);
    Route::post('/u.php', [WeddingController::class, 'show']);
    Route::get('/u/{slug?}', [WeddingController::class, 'show'])->where('slug', '.*')->name('wedding.public');
    Route::post('/u/{slug?}', [WeddingController::class, 'show'])->where('slug', '.*');
    Route::get('/wedding/index.php', [WeddingController::class, 'show']);
    Route::post('/wedding/index.php', [WeddingController::class, 'show']);
    Route::get('/wedding/preview.php', [WeddingController::class, 'preview'])->name('wedding.preview');
});
