<?php

namespace App\Enums;

enum ActivityType: string
{
    case Login = 'login';
    case Logout = 'logout';
    case LoginFailed = 'login_failed';
    case DocumentCreated = 'document_created';
    case DocumentSubmitted = 'document_submitted';
    case FileUploaded = 'file_uploaded';
    case DocumentApproved = 'document_approved';
    case DocumentRejected = 'document_rejected';
    case RevisionRequested = 'revision_requested';
    case DocumentResubmitted = 'document_resubmitted';
    case UserCreated = 'user_created';
    case UserUpdated = 'user_updated';
    case PasswordReset = 'password_reset';
    case UserDeactivated = 'user_deactivated';
    case CategoryCreated = 'category_created';
    case CategoryUpdated = 'category_updated';
    case CategoryDeactivated = 'category_deactivated';
    case DocumentReviewed = 'document_reviewed';
    case ApprovalArtifactReady = 'approval_artifact_ready';
    case ApprovalArtifactFailed = 'approval_artifact_failed';
    case ApprovalArtifactRetry = 'approval_artifact_retry';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::LoginFailed => 'Login gagal',
            self::DocumentCreated => 'Pembuatan dokumen',
            self::DocumentSubmitted => 'Pengiriman dokumen',
            self::FileUploaded => 'Upload berkas',
            self::DocumentApproved => 'Persetujuan',
            self::DocumentRejected => 'Penolakan',
            self::RevisionRequested => 'Permintaan revisi',
            self::DocumentResubmitted => 'Pengiriman ulang',
            self::UserCreated => 'Pembuatan akun',
            self::UserUpdated => 'Perubahan akun/role',
            self::PasswordReset => 'Reset kata sandi',
            self::UserDeactivated => 'Penonaktifan akun',
            self::CategoryCreated => 'Pembuatan kategori',
            self::CategoryUpdated => 'Perubahan kategori',
            self::CategoryDeactivated => 'Penonaktifan kategori',
            self::ApprovalArtifactReady => 'PDF final dibuat',
            self::ApprovalArtifactFailed => 'Pembuatan PDF final gagal',
            self::ApprovalArtifactRetry => 'Pembuatan PDF final dijadwalkan ulang',
            self::DocumentReviewed => 'Pemeriksaan (audit tambahan usulan)',
        };
    }
}
