<?php

use App\Enums\UserRole;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Controllers\Documents\ApprovalController;
use App\Http\Controllers\Documents\ApprovalArtifactController;
use App\Http\Controllers\Documents\ReportController;
use App\Http\Controllers\Documents\RevisionController;
use App\Http\Middleware\EnsureValidSipandaSession;
use App\Http\Middleware\RequireSecureAuthTransport;
use App\Http\Middleware\RequireSipandaRole;
use Illuminate\Support\Facades\Route;

Route::middleware([RequireSecureAuthTransport::class, 'auth:web', EnsureValidSipandaSession::class])->group(function (): void {
    Route::get('approval-verification/{reference}', [ApprovalArtifactController::class, 'verify'])
        ->where('reference', '[a-f0-9]{48}')->name('approval-artifacts.verify')->block(30, 10);
    Route::get('approval-artifacts/{reference}/preview', [ApprovalArtifactController::class, 'preview'])
        ->where('reference', '[a-f0-9]{48}')->name('approval-artifacts.preview')->block(30, 10);
    Route::get('approval-artifacts/{reference}/download', [ApprovalArtifactController::class, 'download'])
        ->where('reference', '[a-f0-9]{48}')->name('approval-artifacts.download')->block(30, 10);
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index')->block(30, 10);
    Route::get('documents/reports', [ReportController::class, 'index'])->name('documents.reports')->block(30, 10);
    Route::get('documents/reports/export', [ReportController::class, 'export'])->name('documents.reports.export')->block(30, 10);
    Route::get('documents/{id}', [DocumentController::class, 'show'])->whereNumber('id')->name('documents.show')->block(30, 10);
    Route::get('documents/attachments/{id}/preview', [DocumentController::class, 'preview'])->whereNumber('id')->name('documents.preview')->block(30, 10);
    Route::get('documents/attachments/{id}/download', [DocumentController::class, 'download'])->whereNumber('id')->name('documents.download')->block(30, 10);
    Route::middleware(RequireSipandaRole::class.':'.UserRole::Administrator->value.','.UserRole::KepalaCabang->value)->group(function (): void {
        Route::get('approvals/{id?}', [ApprovalController::class, 'index'])->whereNumber('id')->name('approvals.index')->block(30, 10);
        Route::post('approvals/{id}/{action}', [ApprovalController::class, 'decide'])->whereNumber('id')
            ->whereIn('action', ['review','approve','reject','request_revision'])->name('approvals.decide')->block(30, 10);
    });
    Route::middleware(RequireSipandaRole::class.':'.UserRole::Pengirim->value)->group(function (): void {
        Route::get('revisions/{id}/edit', [RevisionController::class, 'edit'])->whereNumber('id')->name('revisions.edit')->block(30, 10);
        Route::patch('revisions/{id}', [RevisionController::class, 'update'])->whereNumber('id')->name('revisions.update')->block(30, 10);
        Route::post('revisions/{id}/upload', [RevisionController::class, 'upload'])->whereNumber('id')->name('revisions.upload')->block(30, 10);
        Route::post('revisions/{id}/resubmit', [RevisionController::class, 'resubmit'])->whereNumber('id')->name('revisions.resubmit')->block(30, 10);
        Route::post('management/drafts/{id}/upload', [DocumentController::class, 'upload'])->whereNumber('id')->name('management.drafts.upload')->block(30, 10);
        Route::post('management/drafts/{id}/submit', [DocumentController::class, 'submit'])->whereNumber('id')->name('management.drafts.submit')->block(30, 10);
    });
});
