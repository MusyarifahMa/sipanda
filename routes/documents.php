<?php

use App\Enums\UserRole;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Middleware\EnsureValidSipandaSession;
use App\Http\Middleware\RequireSecureAuthTransport;
use App\Http\Middleware\RequireSipandaRole;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireSecureAuthTransport::class, 'auth:web', EnsureValidSipandaSession::class])->group(function (): void {
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index')->block(30, 10);
    Route::get('documents/{id}', [DocumentController::class, 'show'])->whereNumber('id')->name('documents.show')->block(30, 10);
    Route::get('documents/attachments/{id}/preview', [DocumentController::class, 'preview'])->whereNumber('id')->name('documents.preview')->block(30, 10);
    Route::get('documents/attachments/{id}/download', [DocumentController::class, 'download'])->whereNumber('id')->name('documents.download')->block(30, 10);
    Route::middleware(RequireSipandaRole::class.':'.UserRole::Pengirim->value)->group(function (): void {
        Route::post('management/drafts/{id}/upload', [DocumentController::class, 'upload'])->whereNumber('id')->name('management.drafts.upload')->block(30, 10);
        Route::post('management/drafts/{id}/submit', [DocumentController::class, 'submit'])->whereNumber('id')->name('management.drafts.submit')->block(30, 10);
    });
});
