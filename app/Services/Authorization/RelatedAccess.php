<?php

namespace App\Services\Authorization;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\ApprovalArtifact;
use App\Models\ApprovalHistory;
use App\Models\DocumentAttachment;
use App\Models\InAppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class RelatedAccess
{
    public static function attachments(User $actor): Builder
    {
        $query = DocumentAttachment::query()->whereIn('document_id',
            DocumentAccess::visibleTo($actor)->select('id'));
        if (RoleAccess::reviewer($actor)) {
            // Only officially submitted versions; never latest unsubmitted revision.
            $query->whereIn('id', ApprovalHistory::query()
                ->whereIn('action', [ApprovalAction::Submit->value, ApprovalAction::Resubmit->value])
                ->select('attachment_id'));
        }

        return $query;
    }

    public static function histories(User $actor): Builder
    {
        return ApprovalHistory::query()->whereIn('document_id', DocumentAccess::visibleTo($actor)->select('id'));
    }

    public static function artifacts(User $actor): Builder
    {
        $approved = DocumentAccess::visibleTo($actor)->where('status', DocumentStatus::Approved->value)->select('id');
        return ApprovalArtifact::query()->whereIn('approval_history_id', self::histories($actor)
            ->where('action', ApprovalAction::Approve->value)->where('new_status', DocumentStatus::Approved->value)
            ->whereIn('document_id', $approved)->whereIn('attachment_id', self::attachments($actor)->select('id'))->select('id'));
    }

    public static function notifications(User $actor): Builder
    {
        $query = InAppNotification::query();
        if (RoleAccess::role($actor) === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('user_id', $actor->getKey())
            ->whereIn('approval_history_id', self::histories($actor)->select('id'));
    }

    public static function logs(User $actor): Builder
    {
        $query = ActivityLog::query();
        if (! RoleAccess::is($actor, UserRole::Administrator)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $scope) use ($actor): void {
            $scope->whereNull('document_id')
                ->orWhereIn('document_id', DocumentAccess::visibleTo($actor)->select('id'));
        });
    }
}
