<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case RevisionRequired = 'revision_required';
    case Resubmitted = 'resubmitted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Menunggu Persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::RevisionRequired => 'Perlu Revisi',
            self::Resubmitted => 'Dikirim Ulang',
        };
    }

    /**
     * Pure state graph only. Does not grant permission, check metadata/files,
     * persist changes, or perform the atomic resend + requeue transaction.
     */
    public function allowsTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::PendingApproval,
            self::PendingApproval => in_array($next, [
                self::Approved, self::Rejected, self::RevisionRequired,
            ], true),
            self::RevisionRequired => $next === self::Resubmitted,
            self::Resubmitted => $next === self::PendingApproval,
            self::Approved, self::Rejected => false,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected], true);
    }
}
