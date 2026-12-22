<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class InAppNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'read_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (InAppNotification $notification): void {
            if (array_diff(array_keys($notification->getDirty()), ['read_at']) !== []) {
                throw new LogicException('Only read_at can be changed.');
            }
        });
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approvalHistory(): BelongsTo
    {
        return $this->belongsTo(ApprovalHistory::class, 'approval_history_id');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
