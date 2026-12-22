<?php

namespace App\Enums;

enum ApprovalAction: string
{
    case Submit = 'submit';
    case Review = 'review';
    case Approve = 'approve';
    case Reject = 'reject';
    case RequestRevision = 'request_revision';
    case Resubmit = 'resubmit';
    case Requeue = 'requeue';

    public function label(): string
    {
        return match ($this) {
            self::Submit => 'Pengiriman',
            self::Review => 'Pemeriksaan',
            self::Approve => 'Persetujuan',
            self::Reject => 'Penolakan',
            self::RequestRevision => 'Permintaan revisi',
            self::Resubmit => 'Pengiriman ulang',
            self::Requeue => 'Kembali ke antrean otomatis',
        };
    }
}
