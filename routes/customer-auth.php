<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerEmailVerificationController;
use App\Http\Middleware\EnsureAdaptiveRecaptcha;
use Illuminate\Support\Facades\Route;

Route::prefix('/barbershops/{barbershop:slug}')->middleware('auth')->name('customer.join.')->group(function (): void {
    Route::get('/join', [CustomerAuthController::class, 'showJoin'])->name('show');
    Route::post('/join', [CustomerAuthController::class, 'storeJoin'])->middleware('throttle:10,1')->name('store');
});

Route::prefix('/barbershops/{barbershop:slug}')->name('customer.auth.')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'createCustomer'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'storeCustomer'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('login.store');

    Route::get('/register', [CustomerAuthController::class, 'createRegistration'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('register');
    Route::post('/register', [CustomerAuthController::class, 'storeRegistration'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'createCustomer'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'storeCustomer'])
        ->middleware(['guest', EnsureAdaptiveRecaptcha::class])
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'createCustomer'])
        ->middleware('guest')
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'storeCustomer'])
        ->middleware('guest')
        ->name('password.store');

    Route::get('/verify-email', [CustomerEmailVerificationController::class, 'show'])
        ->name('verification.notice');
    Route::post('/verify-email', [CustomerEmailVerificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/verify-email/confirm', [CustomerEmailVerificationController::class, 'verify'])
        ->middleware('throttle:20,1')
        ->name('verification.verify');
});
