<?php

namespace App\Services\ApprovalArtifacts;

use RuntimeException;

final class ArtifactFailure extends RuntimeException
{
    public const CODES = ['source_missing', 'source_mismatch', 'invalid_approval', 'render_failed',
        'render_timeout', 'unsafe_output', 'storage_failed', 'lease_expired', 'internal_error'];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(in_array($reason, self::CODES, true) ? $reason : 'internal_error');
    }
}
