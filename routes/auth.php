<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\PasskeyController;
use Illuminate\Support\Facades\Route;

// Login (throttle chống brute force: 5 lần/phút)
Route::get('/auth/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm']);
Route::post('/auth/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:15,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
Route::post('/login/verify-2fa', [AuthController::class, 'verify2FA'])->name('login.verify-2fa')->middleware('throttle:15,1');
Route::post('/login/passkey/options', [PasskeyController::class, 'loginOptions'])->name('login.passkey.options')->middleware(['guest', 'throttle:10,1']);
Route::post('/login/passkey', [PasskeyController::class, 'login'])->name('login.passkey')->middleware(['guest', 'throttle:10,1']);

// Register (throttle chống đăng ký tràn: 3 lần/phút)
Route::get('/auth/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::get('/register', [AuthController::class, 'showRegisterForm']);
Route::post('/auth/register', [AuthController::class, 'register'])->name('register.post')->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::get('/home', function () {
    return redirect()->route('client.statistics');
});

// Google Login
Route::get('/callback/google', [AuthController::class, 'googleCallback'])->name('google.callback');
Route::post('/login/google', [AuthController::class, 'googleLogin'])->name('login.google');

// Zalo Login
Route::get('/auth/zalo', [AuthController::class, 'zaloRedirect'])->name('zalo.redirect');
Route::get('/callback/zalo', [AuthController::class, 'zaloCallback'])->name('zalo.callback');

// Email Verification
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])->name('verification.send');

// Password Reset (throttle chống spam: 3 lần/phút)
Route::get('/password/forgot', [AuthController::class, 'showForgotPasswordForm'])->name('password.forgot');
Route::post('/password/forgot', [AuthController::class, 'forgotPassword'])->name('password.forgot.post')->middleware('throttle:10,1');
Route::get('/password/reset/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/password/reset', [AuthController::class, 'resetPassword'])->name('password.reset.post')->middleware('throttle:15,1');

// Maintenance Login (accessible during maintenance)
Route::post('/maintenance/login', [AuthController::class, 'maintenanceLogin'])->name('maintenance.login');
Route::post('/maintenance/verify-2fa', [AuthController::class, 'verify2FAMaintenance'])->name('maintenance.verify-2fa');

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');
