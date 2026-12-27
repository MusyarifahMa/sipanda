<?php

use App\Enums\UserRole;
use App\Http\Controllers\Management\CategoryController;
use App\Http\Controllers\Management\DraftController;
use App\Http\Controllers\Management\UserController;
use App\Http\Middleware\EnsureValidSipandaSession;
use App\Http\Middleware\RequireSecureAuthTransport;
use App\Http\Middleware\RequireSipandaRole;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireSecureAuthTransport::class, 'auth:web', EnsureValidSipandaSession::class])
    ->prefix('management')->name('management.')->group(function (): void {
        Route::middleware(RequireSipandaRole::class.':'.UserRole::Administrator->value)->group(function (): void {
            foreach (['users' => UserController::class, 'categories' => CategoryController::class] as $name => $controller) {
                Route::get($name, [$controller, 'index'])->name($name.'.index')->block(30, 10);
                Route::get($name.'/create', [$controller, 'create'])->name($name.'.create')->block(30, 10);
                Route::post($name, [$controller, 'store'])->name($name.'.store')->block(30, 10);
                Route::get($name.'/{id}/edit', [$controller, 'edit'])->whereNumber('id')->name($name.'.edit')->block(30, 10);
                Route::patch($name.'/{id}', [$controller, 'update'])->whereNumber('id')->name($name.'.update')->block(30, 10);
                Route::post($name.'/{id}/deactivate', [$controller, 'deactivate'])->whereNumber('id')->name($name.'.deactivate')->block(30, 10);
            }
            Route::post('users/{id}/transfer-head', [UserController::class, 'transferHead'])->whereNumber('id')->name('users.transfer-head')->block(30, 10);
            Route::post('users/{id}/role', [UserController::class, 'assignRole'])->whereNumber('id')->name('users.role')->block(30, 10);
        });
        Route::middleware(RequireSipandaRole::class.':'.UserRole::Pengirim->value)->group(function (): void {
            Route::get('drafts', [DraftController::class, 'index'])->name('drafts.index')->block(30, 10);
            Route::get('drafts/create', [DraftController::class, 'create'])->name('drafts.create')->block(30, 10);
            Route::post('drafts', [DraftController::class, 'store'])->name('drafts.store')->block(30, 10);
            Route::get('drafts/{id}/edit', [DraftController::class, 'edit'])->whereNumber('id')->name('drafts.edit')->block(30, 10);
            Route::patch('drafts/{id}', [DraftController::class, 'update'])->whereNumber('id')->name('drafts.update')->block(30, 10);
        });
    });
