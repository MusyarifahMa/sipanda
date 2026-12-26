<?php

namespace App\Services\Authorization;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class DocumentAccess
{
    /** Mandatory starting query for list, detail, search, export and aggregate. */
    public static function visibleTo(User $actor): Builder
    {
        $query = Document::query();
        $role = RoleAccess::role($actor);
        $submitted = [
            DocumentStatus::PendingApproval->value,
            DocumentStatus::Approved->value,
            DocumentStatus::Rejected->value,
            DocumentStatus::RevisionRequired->value,
        ];

        return match ($role) {
            UserRole::Pengirim => $query->where('user_id', $actor->getKey())
                ->whereIn('status', [DocumentStatus::Draft->value, ...$submitted]),
            UserRole::Administrator, UserRole::KepalaCabang => $query
                ->whereIn('status', $submitted)->whereNotNull('submitted_at'),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Always re-read the current persisted row; never trust client/stale state. */
    public static function current(User $actor, Document $document): ?Document
    {
        return $document->exists ? self::visibleTo($actor)->find($document->getKey()) : null;
    }
}
