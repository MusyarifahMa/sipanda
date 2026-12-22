<?php

namespace App\Models;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Document extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    // Do not pass unvalidated request input to fill(); owner/status and
    // timestamps are assigned explicitly by the authorized workflow service.
    protected $fillable = [
        'category_id', 'title', 'document_number', 'document_date', 'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'document_date' => 'immutable_date',
            'submitted_at' => 'immutable_datetime',
            'last_submitted_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Document $document): void {
            if ($document->isDirty('user_id')) {
                throw new LogicException('Document ownership is immutable.');
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    public function latestUploadedAttachment(): HasOne
    {
        return $this->hasOne(DocumentAttachment::class)->ofMany('version', 'max');
    }

    public function approvalHistories(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class);
    }

    /**
     * Use the attachment of this event for review, not latestUploadedAttachment.
     * Includes submit/resubmit only; requeue and decision events are excluded.
     */
    public function latestSubmittedHistory(): HasOne
    {
        return $this->hasOne(ApprovalHistory::class)->ofMany(
            ['id' => 'max'],
            static fn (Builder $query) => $query->whereIn('action', [
                ApprovalAction::Submit->value,
                ApprovalAction::Resubmit->value,
            ]),
        );
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
