<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Middleware\EnsureValidSipandaSession;
use App\Http\Middleware\RequireSecureAuthTransport;
use App\Http\Middleware\ThrottleLoginIp;
use Illuminate\Support\Facades\Route;

// Executed by routes/web.php; the web middleware stack provides session and CSRF.
Route::middleware([RequireSecureAuthTransport::class])->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->block(30, 10)->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware(ThrottleLoginIp::class)->block(30, 10)->name('login.store');
    });

    // All AUTH-02 business routes must reuse BOTH authentication and session validation.
    Route::middleware(['auth:web', EnsureValidSipandaSession::class])->group(function (): void {
        Route::get('/dashboard', [AuthenticatedSessionController::class, 'landing'])->block(30, 10)->name('dashboard');
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->block(30, 10)->name('logout');
    });
});
