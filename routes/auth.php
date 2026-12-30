<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RoleDashboardController;
use App\Http\Controllers\Management\ActivityLogController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Middleware\RequireSipandaRole;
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
        Route::get('/dashboard', [RoleDashboardController::class, 'landing'])->block(30, 10)->name('dashboard');
        foreach (UserRole::cases() as $role) {
            Route::get('/dashboard/'.$role->value, [RoleDashboardController::class, 'show'])
                ->middleware(RequireSipandaRole::class.':'.$role->value)
                ->block(30, 10)->name('dashboard.'.$role->value);
        }
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->block(30, 10)->name('logout');
        Route::get('/notifications', [NotificationController::class, 'index'])->block(30, 10)->name('notifications.index');
        Route::get('/notifications/{id}', [NotificationController::class, 'show'])->whereNumber('id')->block(30, 10)->name('notifications.show');
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id')->block(30, 10)->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAll'])->block(30, 10)->name('notifications.read-all');
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->block(30, 10)->name('activity-logs.index');
    });
});
