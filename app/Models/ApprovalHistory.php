<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalHistory extends Model
{
    use HasFactory, AppendOnly;

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
            'previous_status' => DocumentStatus::class,
            'new_status' => DocumentStatus::class,
            'actor_role_snapshot' => UserRole::class,
            'metadata_snapshot' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachment(): BelongsTo
    {
        // The database composite FK also requires the same document_id.
        return $this->belongsTo(DocumentAttachment::class, 'attachment_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class, 'approval_history_id');
    }
}
