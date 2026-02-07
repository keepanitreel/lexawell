<?php

use App\Http\Controllers\Settings\ApiCredentialController;
use App\Http\Controllers\Settings\AuditLogController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SubscriptionController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::resource('settings/api-credentials', ApiCredentialController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('settings.api-credentials')
        ->middleware('throttle:api-credentials');

    Route::get('settings/subscription', [SubscriptionController::class, 'show'])
        ->name('subscription.show');
    Route::post('settings/subscription/checkout/{plan}', [SubscriptionController::class, 'checkout'])
        ->name('subscription.checkout');
    Route::get('settings/subscription/portal', [SubscriptionController::class, 'portal'])
        ->name('subscription.portal');

    Route::get('settings/audit-log', [AuditLogController::class, 'index'])
        ->name('settings.audit-log');
});
