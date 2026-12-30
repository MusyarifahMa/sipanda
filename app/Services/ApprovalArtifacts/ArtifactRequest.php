<?php

namespace App\Services\ApprovalArtifacts;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Models\ApprovalArtifact;
use App\Models\ApprovalHistory;
use App\Models\DocumentAttachment;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ArtifactRequest
{
    public static function register(ApprovalHistory $history, DocumentAttachment $file): ApprovalArtifact
    {
        if (DB::transactionLevel() < 1 || $history->action !== ApprovalAction::Approve
            || $history->new_status !== DocumentStatus::Approved
            || $history->attachment_id !== $file->id || $history->document_id !== $file->document_id) {
            throw new RuntimeException('Invalid artifact registration.');
        }
        $artifact = new ApprovalArtifact;
        if (! $artifact->forceFill([
            'approval_history_id' => $history->id,
            'verification_id' => bin2hex(random_bytes(24)),
            'state' => ApprovalArtifact::PENDING,
            'source_sha256' => ArtifactFiles::sourceHash($file),
            'next_attempt_at' => now(),
        ])->saveOrFail()) { throw new RuntimeException('Artifact registration cancelled.'); }
        return $artifact;
    }
}
