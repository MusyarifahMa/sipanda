<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class ApprovalArtifact extends Model
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const READY = 'ready';
    public const FAILED = 'failed';

    protected $guarded = ['*'];
    protected $hidden = ['private_path', 'lease_token'];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer', 'final_size' => 'integer',
            'lease_until' => 'immutable_datetime', 'next_attempt_at' => 'immutable_datetime',
            'generated_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $artifact): void {
            if ($artifact->getRawOriginal('state') === self::READY
                || $artifact->isDirty(['approval_history_id', 'verification_id', 'source_sha256'])) {
                throw new LogicException('Approval artifact identity and ready result are immutable.');
            }
        });
        static::deleting(static function (): never {
            throw new LogicException('Approval artifact retention requires a separate reviewed operation.');
        });
    }

    public function history(): BelongsTo
    {
        return $this->belongsTo(ApprovalHistory::class, 'approval_history_id');
    }
}
