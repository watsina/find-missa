<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\Auth\ProfilePhotoController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController;
use App\Http\Controllers\Auth\OtherBrowserSessionsController;
use App\Http\Controllers\Auth\GetUserBrowserSessionsController;
use Laravel\Fortify\Http\Controllers\TwoFactorQrCodeController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\TwoFactorSecretKeyController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmedTwoFactorAuthenticationController;

/*
 * Fortify registers these routes itself by default. They are listed here
 * instead so that they sit under /api/v1 with the rest of the API.
 */
Route::middleware('guest')->group(function () {
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login');
    Route::post('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.login');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

// The link in an invitation email is signed. Its signature covers both requests.
Route::middleware('signed:relative')->controller(AcceptInvitationController::class)->group(function () {
    Route::get('invitations/{invitation}', 'show')->name('invitations.show');
    Route::post('invitations/{invitation}', 'store')->name('invitations.accept');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::put('user/profile-information', [ProfileController::class, 'update'])->name('user-profile-information.update');
    Route::delete('auth/profile-photo', [ProfilePhotoController::class, 'destroy'])->name('current-user-photo.destroy');
    Route::put('user/password', [PasswordController::class, 'update'])->name('user-password.update');

    Route::get('user/browser-sessions', GetUserBrowserSessionsController::class)->name('browser-sessions');
    Route::delete('user/other-browser-sessions', [OtherBrowserSessionsController::class, 'destroy'])->name('other-browser-sessions.destroy');

    Route::post('user/confirm-password', [ConfirmablePasswordController::class, 'store']);
    Route::get('user/confirmed-password-status', [ConfirmedPasswordStatusController::class, 'show'])->name('password.confirmation');

    // Changing two-factor settings asks for the password again.
    Route::middleware('password.confirm')->group(function () {
        Route::post('user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'store'])->name('two-factor.enable');
        Route::delete('user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'destroy'])->name('two-factor.disable');
        Route::post('user/confirmed-two-factor-authentication', [ConfirmedTwoFactorAuthenticationController::class, 'store'])->name('two-factor.confirm');
        Route::get('user/two-factor-qr-code', [TwoFactorQrCodeController::class, 'show'])->name('two-factor.qr-code');
        Route::get('user/two-factor-secret-key', [TwoFactorSecretKeyController::class, 'show'])->name('two-factor.secret-key');
        Route::get('user/two-factor-recovery-codes', [RecoveryCodeController::class, 'index'])->name('two-factor.recovery-codes');
        Route::post('user/two-factor-recovery-codes', [RecoveryCodeController::class, 'store']);
    });
});
